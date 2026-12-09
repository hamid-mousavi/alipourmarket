#!/usr/bin/env node
/*
 * Patch ONLY a private, disposable @wp-playground/cli 3.1.67 installation.
 * This is a defence in depth for local QA, not a replacement for an isolated
 * machine and network firewall. See README.md before using any fixture.
 */
'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

assert(process.argv.length === 3, 'Pass the path to the disposable @wp-playground/cli package directory.');
const directory = path.resolve(process.argv[2]);
const pkg = JSON.parse(fs.readFileSync(path.join(directory, 'package.json'), 'utf8'));
assert(pkg.name === '@wp-playground/cli' && pkg.version === '3.1.67', 'Unexpected Playground CLI package/version; refusing to patch.');
const bundle = path.join(directory, 'run-cli-CVJQhuSd.js');
let source = fs.readFileSync(bundle, 'utf8');

const replacements = [
  ['const r = ke().listen(e);', 'const r = ke().listen(e, "127.0.0.1");'],
  ['const l = t.listen(e.port, () => {', 'const l = t.listen(e.port, "127.0.0.1", () => {']
];
const needle = '  t.use("/", async (s, a) => {\n';
const gate = `  // Test-only private gate. The sandbox may proxy even a loopback listener.
  t.use((req, res, next) => {
    const token = process.env.ALIPOUR_LOCAL_QA_TOKEN;
    const cookie = (req.get("cookie") || "").split(";").some(value => value.trim() === "alipour_local_qa_token=" + token);
    if (!/^[a-f0-9]{64}$/.test(token || "") || (req.get("x-alipour-local-qa-token") !== token && !cookie)) {
      res.status(403).end();
      return;
    }
    next();
  });
`;
const count = (text, part) => text.split(part).length - 1;
const alreadyProtected = replacements.every(([, patched]) => count(source, patched) === 1) && count(source, gate + needle) === 1;
if (alreadyProtected) {
  console.log('Disposable Playground CLI is already protected.');
  process.exit(0);
}
for (const [original, patched] of replacements) {
  assert(count(source, original) === 1 && count(source, patched) === 0, 'Unexpected CLI listener; refusing to patch.');
}
assert(count(source, needle) === 1 && !source.includes(gate), 'Unexpected CLI request handler; refusing to patch.');
for (const [original, patched] of replacements) source = source.replace(original, patched);
source = source.replace(needle, gate + needle);
fs.writeFileSync(bundle, source);
console.log('Disposable Playground CLI restricted to loopback and gated by ALIPOUR_LOCAL_QA_TOKEN.');
