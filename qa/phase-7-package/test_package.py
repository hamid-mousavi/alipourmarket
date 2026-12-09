"""Offline tests for the theme packager; no WordPress or network required."""

import importlib.util
from pathlib import Path
import tempfile
import unittest
import warnings
import zipfile


ROOT = Path(__file__).resolve().parents[2]
spec = importlib.util.spec_from_file_location("package_theme", ROOT / "scripts" / "package_theme.py")
package = importlib.util.module_from_spec(spec)
spec.loader.exec_module(package)


class ThemePackageTests(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)
        self.root = Path(self.tmp.name)
        self.theme = self.root / "alipour-store"
        self.theme.mkdir()
        (self.theme / "style.css").write_text("/*\nTheme Name: Alipour Store\nVersion: 0.1.0\n*/\n", encoding="utf-8")
        (self.theme / "index.php").write_text("<?php // index\n", encoding="utf-8")
        (self.theme / "functions.php").write_text("<?php // functions\n", encoding="utf-8")
        (self.theme / "assets").mkdir()
        (self.theme / "assets" / "front.css").write_text("body { color: black; }\n", encoding="utf-8")
        self.zip = self.root / "theme.zip"

    def create_package(self):
        files = package.collect_files(self.theme)
        package.build_package(self.zip, files)
        return files

    def test_build_round_trip_and_version(self):
        files = self.create_package()
        self.assertEqual(package.theme_version(files), "0.1.0")
        self.assertEqual(len(package.verify_package(self.zip, files)), 64)
        with zipfile.ZipFile(self.zip) as bundle:
            self.assertEqual(bundle.namelist(), [f"alipour-store/{name}" for name in files])
            self.assertIsNone(bundle.testzip())
            self.assertIn(b"Theme Name: Alipour Store", bundle.read("alipour-store/style.css"))

    def test_changed_source_is_detected(self):
        self.create_package()
        (self.theme / "assets" / "front.css").write_text("changed", encoding="utf-8")
        with self.assertRaisesRegex(package.PackageError, "content differs"):
            package.verify_package(self.zip, package.collect_files(self.theme))

    def test_added_or_removed_source_is_detected(self):
        self.create_package()
        (self.theme / "new.php").write_text("<?php", encoding="utf-8")
        with self.assertRaisesRegex(package.PackageError, "entries differ"):
            package.verify_package(self.zip, package.collect_files(self.theme))
        (self.theme / "new.php").unlink()
        (self.theme / "index.php").unlink()
        with self.assertRaisesRegex(package.PackageError, "Missing required"):
            package.collect_files(self.theme)

    def test_extra_or_traversal_entry_is_rejected(self):
        files = self.create_package()
        with zipfile.ZipFile(self.zip, "a") as bundle:
            bundle.writestr("../outside.txt", "must not be extracted")
        with self.assertRaisesRegex(package.PackageError, "entries differ"):
            package.verify_package(self.zip, files)

    def test_duplicate_entry_is_rejected(self):
        files = self.create_package()
        with warnings.catch_warnings():
            warnings.simplefilter("ignore", UserWarning)
            with zipfile.ZipFile(self.zip, "a") as bundle:
                bundle.writestr("alipour-store/style.css", "duplicate")
        with self.assertRaisesRegex(package.PackageError, "duplicate"):
            package.verify_package(self.zip, files)

    def test_hidden_excluded_and_unknown_files_fail_closed(self):
        for name in (".env", "wp-config.php", "unexpected.zip"):
            with self.subTest(name=name):
                path = self.theme / name
                path.write_text("do not ship", encoding="utf-8")
                with self.assertRaises(package.PackageError):
                    package.collect_files(self.theme)
                path.unlink()
        (self.theme / "node_modules").mkdir()
        with self.assertRaisesRegex(package.PackageError, "excluded path"):
            package.collect_files(self.theme)

    def test_symlink_is_rejected(self):
        try:
            (self.theme / "outside.php").symlink_to(self.root / "not-in-theme.php")
        except (OSError, NotImplementedError):
            self.skipTest("Symlinks not supported")
        with self.assertRaisesRegex(package.PackageError, "Symlinks"):
            package.collect_files(self.theme)

    def test_failed_build_does_not_replace_existing_archive(self):
        self.zip.write_bytes(b"old archive")
        files = package.collect_files(self.theme)
        (self.theme / "assets" / "front.css").unlink()
        with self.assertRaises(OSError):
            package.build_package(self.zip, files)
        self.assertEqual(self.zip.read_bytes(), b"old archive")
        self.assertEqual(list(self.root.glob(".alipour-package-*.zip")), [])

    def test_invalid_header_is_rejected(self):
        (self.theme / "style.css").write_text("/* no theme header */", encoding="utf-8")
        with self.assertRaisesRegex(package.PackageError, "Invalid Theme Name or Version"):
            package.theme_version(package.collect_files(self.theme))


if __name__ == "__main__":
    unittest.main(verbosity=2)
