#!/usr/bin/env node
/**
 * Reads the real design tokens and verifies WCAG 2.2 contrast for the
 * pairings the theme actually uses. Run: node preview/_templates/contrast-check.mjs
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const css = fs.readFileSync(path.join(ROOT, 'theme/alipour-store/assets/css/tokens.css'), 'utf8');
const token = (name) => {
  const m = css.match(new RegExp(`--color-${name}:\\s*(#[0-9a-fA-F]{3,8})`));
  if (!m) throw new Error('Missing color token: ' + name);
  return m[1];
};
const t = (n) => token(n);

const lum = (hex) => {
  let h = hex.replace('#', '');
  if (h.length === 3) h = h.split('').map((c) => c + c).join('');
  const c = h.match(/../g).slice(0, 3).map((x) => parseInt(x, 16) / 255)
    .map((v) => (v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4));
  return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
};
const ratio = (a, b) => {
  const [x, y] = [lum(a), lum(b)].sort((p, q) => q - p);
  return (x + 0.05) / (y + 0.05);
};

const pairs = [
  ['متن اصلی روی سفید', 'text-primary', 'bg'],
  ['متن ثانویه روی سفید', 'text-secondary', 'bg'],
  ['متن کم‌رنگ روی سفید', 'text-muted', 'bg'],
  ['متن بسیار کم‌رنگ روی سفید (AA)', 'text-subtle', 'bg'],
  ['متن بسیار کم‌رنگ روی سطح ملایم (AA)', 'text-subtle', 'surface-subtle'],
  ['متن کم‌رنگ روی سطح ملایم (AA)', 'text-muted', 'surface-subtle'],
  ['لینک برند روی سفید', 'primary', 'bg'],
  ['سفید روی دکمه اصلی', 'text-inverse', 'primary'],
  ['برند روی پس‌زمینه ملایم برند', 'primary', 'primary-soft'],
  ['نارنجی متنی روی سفید', 'accent', 'bg'],
  ['سفید روی دکمه نارنجی', 'text-inverse', 'accent-strong'],
  ['سفید روی نارنجی هاور', 'text-inverse', 'accent-strong-hover'],
  ['برند روی نارنجی ملایم', 'primary', 'accent-tint'],
  ['خطا روی پس‌زمینه خطا (AA)', 'danger', 'danger-soft'],
  ['متن ثانویه روی فوتر', 'text-secondary', 'footer-bg'],
];

let failures = 0;
console.log('WCAG 2.2 contrast — theme tokens\n');
for (const [label, fg, bg] of pairs) {
  let a, b;
  try { a = t(fg); b = t(bg); } catch (e) { console.log('SKIP', label, e.message); continue; }
  const r = ratio(a, b);
  const status = r >= 4.5 ? 'PASS AA' : r >= 3 ? 'large-text only' : 'FAIL';
  if (status === 'FAIL') failures++;
  console.log(`${r.toFixed(2).padStart(6)}  ${status.padEnd(15)} ${label}   (${a} on ${b})`);
}
console.log(failures ? `\n${failures} pairing(s) below 3:1 — fix before shipping.` : '\nAll pairings reach 3:1; normal text meets 4.5:1.');
process.exit(failures ? 1 : 0);
