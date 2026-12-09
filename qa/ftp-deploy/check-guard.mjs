// Offline validation of the FTP job guard; no GitHub or FTP requests are made.
// Set QA_NODE_MODULES to a disposable directory containing the pinned packages
// described in qa/ftp-deploy/README.md.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const modules = process.env.QA_NODE_MODULES;
if (!modules || !path.isAbsolute(modules)) {
  throw new Error('Set QA_NODE_MODULES to an absolute node_modules directory; see qa/ftp-deploy/README.md');
}
const load = (relative) => import(pathToFileURL(path.join(modules, relative)).href);
const { parse } = await load('yaml/dist/index.js');
const { Lexer, Parser, Evaluator, data } = await load('@actions/expressions/dist/index.js');
const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const file = path.join(root, '.github/workflows/deploy-theme-ftp.yml');
const content = readFileSync(file, 'utf8');
const workflow = parse(content);
const branch = 'arena/c5a33047-alipourmarket';
assert.deepEqual(workflow.on.push.branches, [branch]);
assert.ok(Object.hasOwn(workflow.on, 'workflow_dispatch'));
const expression = workflow.jobs.deploy.if;
assert.equal(typeof expression, 'string');
const ast = new Parser(new Lexer(expression).lex().tokens, ['github', 'vars'], []).parse();

function evaluate({ ref = `refs/heads/${branch}`, eventName = 'push', message, enabled = 'true' } = {}) {
  const event = message === undefined ? {} : { head_commit: { message } };
  const variables = enabled === undefined || enabled === null ? {} : { ALIPOUR_FTP_DEPLOY_ENABLED: enabled };
  const context = JSON.parse(JSON.stringify({ github: { ref, event_name: eventName, event }, vars: variables }), data.reviver);
  return new Evaluator(ast, context).evaluate().coerceString() === 'true';
}
const cases = [
  ['marked push is skipped', { message: 'Document phase 7 [skip-theme-deploy]' }, false],
  ['marker in multiline head message is skipped', { message: 'Docs\n\n[skip-theme-deploy]\n' }, false],
  ['marker comparison is case-insensitive', { message: 'Docs [SKIP-THEME-DEPLOY]' }, false],
  ['unmarked push can deploy when enabled', { message: 'Update theme' }, true],
  ['missing head commit fails closed', {}, false],
  ['empty head message fails closed', { message: '' }, false],
  ['null head message fails closed', { message: null }, false],
  ['disabled variable skips unmarked push', { message: 'Update', enabled: 'false' }, false],
  ['absent variable skips unmarked push', { message: 'Update', enabled: null }, false],
  ['GitHub string equality also accepts uppercase TRUE', { message: 'Update', enabled: 'TRUE' }, true],
  ['another branch cannot deploy', { message: 'Update', ref: 'refs/heads/main' }, false],
  ['manual run ignores marker but requires opt-in', { eventName: 'workflow_dispatch', message: '[skip-theme-deploy]' }, true],
  ['manual run with disabled variable is skipped', { eventName: 'workflow_dispatch', enabled: 'false' }, false],
  ['manual run from main is skipped', { eventName: 'workflow_dispatch', ref: 'refs/heads/main' }, false],
  ['an unrelated event fails closed', { eventName: 'pull_request', message: 'Update' }, false],
];
for (const [label, input, expected] of cases) {
  assert.equal(evaluate(input), expected, label);
  console.log(`PASS ${label}`);
}
if (process.env.QA_HEAD_MESSAGE !== undefined) {
  assert.equal(evaluate({ message: process.env.QA_HEAD_MESSAGE }), false, 'The provided head commit message would deploy when enabled');
  assert.ok(process.env.QA_HEAD_MESSAGE.toLowerCase().includes('[skip-theme-deploy]'), 'Head commit does not contain the safety marker');
  console.log('PASS supplied head commit is protected even with FTP opt-in enabled');
}
console.log(`PASS YAML and ${cases.length} local expression scenarios; no FTP connection was made`);
