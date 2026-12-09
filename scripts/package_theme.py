#!/usr/bin/env python3
"""Build or verify the installable Alipour Store theme ZIP using only Python 3.

The archive is a snapshot of the current working tree, including uncommitted
changes. It deliberately fails on suspicious/unknown files instead of silently
including or omitting them. Review the source before producing a release.
"""

from __future__ import annotations

import argparse
import hashlib
import os
from pathlib import Path
import re
import stat
import sys
import tempfile
import zipfile


REPOSITORY = Path(__file__).resolve().parent.parent
THEME = REPOSITORY / "theme" / "alipour-store"
ARCHIVE_ROOT = "alipour-store"
REQUIRED = {"style.css", "index.php", "functions.php"}
ALLOWED_SUFFIXES = {
    ".php", ".css", ".js", ".json", ".txt", ".md",
    ".woff", ".woff2", ".ttf", ".otf", ".svg", ".png", ".jpg",
    ".jpeg", ".gif", ".webp", ".avif", ".ico", ".po", ".pot", ".mo",
}
FORBIDDEN_NAMES = {"wp-config.php", "node_modules", "vendor", "uploads", "__pycache__"}


class PackageError(Exception):
    """An unsafe or inconsistent source or archive was found."""


def collect_files(theme: Path) -> dict[str, Path]:
    if not theme.is_dir() or theme.is_symlink():
        raise PackageError(f"Theme directory is missing or is a symlink: {theme}")
    files: dict[str, Path] = {}
    for root, dirs, names in os.walk(theme, followlinks=False):
        root_path = Path(root)
        for name in sorted(dirs + names):
            path = root_path / name
            relative = path.relative_to(theme).as_posix()
            if path.is_symlink():
                raise PackageError(f"Symlinks are not packaged: {relative}")
            if name.startswith(".") or name.lower() in FORBIDDEN_NAMES:
                raise PackageError(f"Unexpected hidden or excluded path: {relative}")
            if path.is_dir():
                continue
            if not stat.S_ISREG(path.stat().st_mode):
                raise PackageError(f"Not a regular file: {relative}")
            if path.suffix.lower() not in ALLOWED_SUFFIXES:
                raise PackageError(f"Unexpected file type; review before packaging: {relative}")
            files[relative] = path
    missing = REQUIRED - files.keys()
    if missing:
        raise PackageError(f"Missing required theme files: {', '.join(sorted(missing))}")
    return dict(sorted(files.items()))


def theme_version(files: dict[str, Path]) -> str:
    style = files["style.css"].read_text(encoding="utf-8")
    name = re.search(r"^\s*Theme Name:\s*(.+?)\s*$", style, re.MULTILINE)
    version = re.search(r"^\s*Version:\s*(\d+(?:\.\d+)*(?:[-+][\w.-]+)?)\s*$", style, re.MULTILINE)
    if not name or name.group(1) != "Alipour Store" or not version:
        raise PackageError("Invalid Theme Name or Version in style.css")
    return version.group(1)


def digest_stream(stream) -> str:
    digest = hashlib.sha256()
    while True:
        chunk = stream.read(1024 * 1024)
        if not chunk:
            return digest.hexdigest()
        digest.update(chunk)


def verify_package(archive: Path, files: dict[str, Path]) -> str:
    expected = {f"{ARCHIVE_ROOT}/{name}": path for name, path in files.items()}
    try:
        with zipfile.ZipFile(archive, "r") as bundle:
            entries = bundle.infolist()
            names = [entry.filename for entry in entries]
            if len(names) != len(set(names)):
                raise PackageError("The ZIP has duplicate entry names")
            if set(names) != set(expected):
                missing = sorted(set(expected) - set(names))
                extra = sorted(set(names) - set(expected))
                raise PackageError(f"ZIP entries differ from theme (missing={missing}, extra={extra})")
            for entry in entries:
                if entry.is_dir() or stat.S_ISLNK(entry.external_attr >> 16):
                    raise PackageError(f"Invalid archive entry: {entry.filename}")
                with bundle.open(entry) as inside, expected[entry.filename].open("rb") as source:
                    if digest_stream(inside) != digest_stream(source):
                        raise PackageError(f"ZIP content differs from source: {entry.filename}")
        with archive.open("rb") as stream:
            return digest_stream(stream)
    except (OSError, zipfile.BadZipFile, RuntimeError) as error:
        raise PackageError(f"Cannot read or validate ZIP: {error}") from error


def build_package(archive: Path, files: dict[str, Path]) -> str:
    archive.parent.mkdir(parents=True, exist_ok=True)
    temporary = None
    try:
        with tempfile.NamedTemporaryFile(prefix=".alipour-package-", suffix=".zip", dir=archive.parent, delete=False) as handle:
            temporary = Path(handle.name)
        with zipfile.ZipFile(temporary, "w", compression=zipfile.ZIP_DEFLATED, compresslevel=9, strict_timestamps=False) as bundle:
            for relative, source in files.items():
                bundle.write(source, f"{ARCHIVE_ROOT}/{relative}")
        checksum = verify_package(temporary, files)
        os.replace(temporary, archive)
        temporary = None
        return checksum
    finally:
        if temporary is not None:
            temporary.unlink(missing_ok=True)


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--output", type=Path, help="ZIP path (default: releases/alipour-store-VERSION.zip)")
    parser.add_argument("--check", action="store_true", help="Verify an existing ZIP without rewriting it")
    args = parser.parse_args()
    try:
        files = collect_files(THEME)
        version = theme_version(files)
        archive = (args.output or REPOSITORY / "releases" / f"{ARCHIVE_ROOT}-{version}.zip").resolve()
        if archive.suffix.lower() != ".zip":
            raise PackageError("Output must have a .zip extension")
        try:
            archive.relative_to(THEME.resolve())
        except ValueError:
            pass
        else:
            raise PackageError("Output must be outside the theme directory")
        checksum = verify_package(archive, files) if args.check else build_package(archive, files)
        print(f"{'Verified' if args.check else 'Built'} {archive}")
        print(f"Theme {version}; {len(files)} files; SHA-256 {checksum}")
        return 0
    except (PackageError, OSError, UnicodeError) as error:
        print(f"Package error: {error}", file=sys.stderr)
        return 1


if __name__ == "__main__":
    sys.exit(main())
