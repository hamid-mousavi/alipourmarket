#!/usr/bin/env node
/**
 * Live UI preview builder — Alipour Store theme.
 *
 * Every registered step in preview/steps.json is built from the CURRENT theme
 * CSS/JS working tree, so each step folder is a frozen snapshot of how the real
 * theme looked when that step was registered. Pages are static HTML that mirrors
 * the real WordPress/WooCommerce markup (header, footer, loops, cart, checkout,
 * account) and load the theme's own stylesheets, not a copy.
 *
 * Usage:
 *   node preview/build.mjs            # build every registered step
 *   node preview/build.mjs 01-tokens  # build one step (others stay untouched)
 *
 * Add a step to steps.json, then rebuild, whenever the design advances.
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const PREVIEW = path.join(ROOT, 'preview');
const THEME_CSS = path.join(ROOT, 'theme/alipour-store/assets/css');
const THEME_JS = path.join(ROOT, 'theme/alipour-store/assets/js');
const TEMPLATES = path.join(PREVIEW, '_templates');

// Same order as inc/assets.php, so the preview reproduces the real cascade.
const CSS_ORDER = [
  'fonts.css',
  'tokens.css',
  'base.css',
  'components/buttons.css',
  'components/header.css',
  'components/bottom-nav.css',
  'components/footer.css',
  'foundation.css',
  'components/product-card.css',
  'pages/home.css',
  'pages/woo-products.css',
  'pages/woo-flow.css',
];
const JS_FILES = ['header.js', 'home.js'];

const PAGES = [
  { file: 'home.html', label: 'خانه', body: 'home page' },
  { file: 'shop.html', label: 'دسته‌بندی', body: 'archive woocommerce' },
  { file: 'product.html', label: 'محصول', body: 'single-product woocommerce' },
  { file: 'cart.html', label: 'سبد خرید', body: 'woocommerce-cart woocommerce' },
  { file: 'checkout.html', label: 'تسویه حساب', body: 'woocommerce-checkout woocommerce' },
  { file: 'account.html', label: 'حساب کاربری', body: 'woocommerce-account woocommerce' },
  { file: 'login.html', label: 'ورود', body: 'woocommerce-account woocommerce' },
];

const SNAPSHOT_ORDER = ['fonts.css','tokens.css','base.css','components/buttons.css','components/header.css','components/bottom-nav.css','components/footer.css','foundation.css','components/product-card.css','pages/home.css','pages/woo-products.css','pages/woo-flow.css'];

/**
 * A step's CSS comes from its frozen snapshot (preview/_snapshots/<id>/), which is
 * captured once from the theme and then never regenerated. That is what makes the
 * A/B board honest: older steps keep showing the older design even after the theme
 * moves on. `--recapture <id>` is the only way to overwrite a snapshot, and it is
 * meant for the step you are actively editing.
 */
function readCss(step) {
  const snapDir = path.join(PREVIEW, '_snapshots', step.id);
  const parts = SNAPSHOT_ORDER.map((rel) => {
    const snap = path.join(snapDir, rel);
    const live = path.join(THEME_CSS, rel);
    if (!fs.existsSync(snapDir)) {
      // No snapshot yet -> capture the live theme for this step.
      const file = live;
      if (!fs.existsSync(file)) throw new Error(`Missing theme stylesheet: ${rel}`);
      const dir = path.dirname(snap);
      fs.mkdirSync(dir, { recursive: true });
      fs.copyFileSync(file, snap);
    }
    const file = fs.existsSync(snap) ? snap : live;
    if (!fs.existsSync(file)) throw new Error(`Missing stylesheet for ${step.id}: ${rel}`);
    return `/* ===== ${rel} ===== */\n` + fs.readFileSync(file, 'utf8');
  });
  const bundle = parts.join('\n');
  // theme css lives in assets/css/, preview bundles live in <step>/assets/.
  return bundle.replaceAll("url('../fonts/", "url('../../../fonts/");
}

function recaptureSnapshot(id) {
  const snapDir = path.join(PREVIEW, '_snapshots', id);
  fs.rmSync(snapDir, { recursive: true, force: true });
  fs.mkdirSync(snapDir, { recursive: true });
  for (const rel of SNAPSHOT_ORDER) {
    const src = path.join(THEME_CSS, rel);
    if (!fs.existsSync(src)) throw new Error(`Missing theme stylesheet: ${rel}`);
    const dest = path.join(snapDir, rel);
    fs.mkdirSync(path.dirname(dest), { recursive: true });
    fs.copyFileSync(src, dest);
  }
  console.log('recaptured snapshot', id);
}

function readJs() {
  return JS_FILES.map((file) => `/* ===== ${file} ===== */\n` + fs.readFileSync(path.join(THEME_JS, file), 'utf8')).join('\n');
}

const PARTIAL = /\{\{\s*>\s*([\w./-]+)\s*\}\}/g;
const VAR = /\{\{\s*([A-Z_]+)\s*\}\}/g;
const MACRO = /\{\{\s*(home-cards|home-card|loop-cards|loop-card):([\w,-]+)\s*\}\}/g;

let macroSet = null;

/** Load the step's frozen macro set, or the shared one. */
async function loadMacros(stepId) {
  const override = path.join(TEMPLATES, '_steps', stepId || '', 'macros.mjs');
  const file = fs.existsSync(override) ? override : path.join(TEMPLATES, 'macros.mjs');
  return import('file://' + file + '?v=' + encodeURIComponent(stepId || 'shared'));
}

function applyMacros(text) {
  const { homeCard, loopCard, list } = macroSet;
  return text.replace(MACRO, (_, kind, keys) => {
    switch (kind) {
      case 'home-card': return homeCard(keys.trim());
      case 'home-cards': return list(keys, homeCard);
      case 'loop-card': return loopCard(keys.trim());
      case 'loop-cards': return list(keys, loopCard);
      default: throw new Error(`Unknown macro: ${kind}`);
    }
  });
}

/**
 * Markup also evolves between steps (e.g. the product card gained a real CTA in
 * step 3). A step can freeze its own copy under _templates/_steps/<id>/; when it
 * has none, the shared template is used.
 */
function resolveTemplate(stepId, rel) {
  if (stepId) {
    const override = path.join(TEMPLATES, '_steps', stepId, rel);
    if (fs.existsSync(override)) return override;
  }
  const shared = path.join(TEMPLATES, rel);
  if (!fs.existsSync(shared)) throw new Error(`Missing template: ${rel}`);
  return shared;
}

function render(template, vars, depth = 0) {
  if (depth > 6) throw new Error('Partial include depth exceeded');
  const withPartials = template.replace(PARTIAL, (_, name) => {
    const rel = name + (name.endsWith('.html') ? '' : '.html');
    const file = resolveTemplate(vars.STEP_ID, rel);
    return render(fs.readFileSync(file, 'utf8'), vars, depth + 1);
  });
  return applyMacros(withPartials).replace(VAR, (match, key) => (key in vars ? String(vars[key]) : match));
}

const FLAG = `<div class="preview-flag" role="note">
  <span class="preview-flag__dot"></span>
  <span>{{STEP_LABEL}}</span>
  <a href="../../index.html" class="preview-flag__link">همه گام‌ها</a>
</div>
<style>
  .preview-flag{position:fixed;top:10px;left:10px;z-index:99999;display:inline-flex;align-items:center;gap:8px;
    padding:6px 12px;border-radius:999px;background:rgba(17,24,28,.88);color:#fff;font:500 12px/1.6 Vazirmatn,Tahoma,sans-serif;
    box-shadow:0 6px 20px rgba(0,0,0,.25);backdrop-filter:blur(6px);direction:rtl}
  .preview-flag__dot{width:8px;height:8px;border-radius:50%;background:#ffcf5c}
  .preview-flag__link{color:#ffcf5c;text-decoration:none;border-inline-start:1px solid rgba(255,255,255,.25);padding-inline-start:8px}
  .preview-flag__link:hover{text-decoration:underline}
  @media (max-width:520px){.preview-flag{top:auto;bottom:78px;font-size:11px;padding:5px 10px}}
</style>
`;

async function buildStep(step, steps) {
  macroSet = await loadMacros(step.id);
  const dir = path.join(PREVIEW, 'steps', step.id);
  fs.rmSync(dir, { recursive: true, force: true });
  fs.mkdirSync(path.join(dir, 'assets'), { recursive: true });
  fs.mkdirSync(path.join(dir, 'pages'), { recursive: true });

  fs.writeFileSync(path.join(dir, 'assets/styles.css'), readCss(step));
  fs.writeFileSync(path.join(dir, 'assets/app.js'), readJs());

  const vars = {
    STEP_LABEL: step.label,
    STEP_NOTE: step.note || '',
    STEP_ID: step.id,
    DATE: step.date || '',
    PAGES: PAGES.map((p) => `<a class="step-page-link" href="pages/${p.file}">${p.label}</a>`).join('\n'),
  };

  for (const page of PAGES) {
    const source = fs.readFileSync(resolveTemplate(step.id, path.join('pages', page.file)), 'utf8');
    const pageVars = { ...vars, TITLE: page.label, PAGE_FILE: page.file, BODY_CLASS: page.body || '' };
    let html = render(source, pageVars);
    html = html.replace('</body>', FLAG.replace('{{STEP_LABEL}}', step.label) + '</body>');
    fs.writeFileSync(path.join(dir, 'pages', page.file), html);
  }

  const hub = fs.readFileSync(path.join(TEMPLATES, 'hub.html'), 'utf8');
  fs.writeFileSync(
    path.join(dir, 'index.html'),
    render(hub, { ...vars, PAGES: PAGES.map((p) => `<button type="button" class="hub-page" data-page="pages/${p.file}">${p.label}</button>`).join('\n') })
  );

  fs.writeFileSync(path.join(dir, 'step.json'), JSON.stringify(step, null, 2) + '\n');
  return { dir, step };
}

const steps = JSON.parse(fs.readFileSync(path.join(PREVIEW, 'steps.json'), 'utf8'));
const args = process.argv.slice(2).filter((a) => a !== '--recapture');
const recapture = process.argv.includes('--recapture');
const only = args[0];
if (only && !steps.some((s) => s.id === only)) throw new Error(`Unknown step id: ${only}`);
if (recapture) {
  if (!only) throw new Error('--recapture needs a step id, e.g. node preview/build.mjs 06-finish --recapture');
  recaptureSnapshot(only);
}

const built = [];
for (const step of steps) {
  if (only && step.id !== only) continue;
  built.push(await buildStep(step, steps));
}

// Root gallery: newest step first, each card links to its frozen preview.
const rootTemplate = fs.readFileSync(path.join(TEMPLATES, 'root.html'), 'utf8');
const cards = [...steps]
  .reverse()
  .map((step, index) => {
    const latest = index === 0;
    return `<a class="step-card${latest ? ' step-card--latest' : ''}" href="steps/${step.id}/index.html">
      <span class="step-card__badge">${latest ? 'آخرین وضعیت' : 'اسنپ‌شات'}</span>
      <strong class="step-card__title">${step.label}</strong>
      <span class="step-card__note">${step.note || ''}</span>
      <span class="step-card__id" dir="ltr">${step.id}</span>
    </a>`;
  })
  .join('\n');
fs.writeFileSync(path.join(PREVIEW, 'index.html'), render(rootTemplate, { STEP_CARDS: cards, STEP_COUNT: String(steps.length) }));

for (const { dir } of built) console.log('built', path.relative(ROOT, dir));
console.log(`\n→ ${path.relative(ROOT, path.join(PREVIEW, 'index.html'))} (${steps.length} steps)`);

// ---- Comparison board -------------------------------------------------------
// A/B split view between any two registered steps, same page on both sides.
const cmp = `<!doctype html>
<html lang="fa-IR" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>مقایسه بصری — قالب علی‌پور</title>
<style>
  * { box-sizing:border-box; margin:0; }
  body { font-family: Vazirmatn, Tahoma, sans-serif; background:#1b2126; color:#fff; height:100vh; display:flex; flex-direction:column; }
  .bar { display:flex; flex-wrap:wrap; align-items:center; gap:8px 12px; padding:9px 14px; background:#111719; border-bottom:1px solid #2c353b; }
  .bar h1 { font-size:13px; font-weight:700; white-space:nowrap; }
  .bar a { color:#ffcf5c; font-size:12px; text-decoration:none; }
  .bar a:hover { text-decoration:underline; }
  .spacer { flex:1 1 auto; }
  .seg { display:flex; flex-wrap:wrap; background:#232c31; border-radius:999px; padding:3px; }
  .seg button, .seg select { padding:6px 13px; border-radius:999px; font:500 12px Vazirmatn,Tahoma,sans-serif; color:#c7d3d9; background:transparent; border:0; cursor:pointer; }
  .seg button.on { background:#184242; color:#fff; }
  .seg select { background:#232c31; color:#e8eef1; padding:6px 10px; }
  .stage { flex:1; display:grid; grid-template-columns:1fr 1fr; gap:1px; background:#2c353b; min-height:0; }
  .stage.solo { grid-template-columns:1fr; }
  .stage.solo .pane--hidden { display:none; }
  .pane { display:flex; flex-direction:column; min-width:0; background:#fff; }
  .pane__label { display:flex; justify-content:space-between; align-items:center; padding:6px 12px; background:#0f1517; font-size:12px; }
  .pane__label span:last-child { color:#8fa3ab; font-size:11px; direction:ltr; }
  iframe { flex:1; width:100%; border:0; background:#fff; }
  @media (max-width:820px){ .stage { grid-template-columns:1fr; } .bar h1 { display:none; } }
</style>
</head>
<body>
<div class="bar">
  <h1>مقایسه بصری</h1>
  <div class="seg" id="pages"></div>
  <div class="spacer"></div>
  <div class="seg">
    <select id="selA">${[...steps].reverse().map(s => `<option value="${s.id}">${s.label}</option>`).join('')}</select>
    <select id="selB">${[...steps].map(s => `<option value="${s.id}"${s === steps[steps.length - 1] ? ' selected' : ''}>${s.label}</option>`).join('')}</select>
  </div>
  <div class="seg" id="mode">
    <button data-mode="split" class="on">دو ستونه</button>
    <button data-mode="a">چپ</button>
    <button data-mode="b">راست</button>
  </div>
  <a href="./index.html">همه گام‌ها</a>
</div>
<div class="stage" id="stage">
  <div class="pane" id="paneA"><div class="pane__label"><span id="labA"></span><span id="idA"></span></div><iframe id="frameA"></iframe></div>
  <div class="pane" id="paneB"><div class="pane__label"><span id="labB"></span><span id="idB"></span></div><iframe id="frameB"></iframe></div>
</div>
<script>
const PAGES = ${JSON.stringify(PAGES.map((p) => ({ file: p.file, label: p.label })))};
const STEPS = ${JSON.stringify(steps.map((s) => ({ id: s.id, label: s.label })))};
const qs = new URLSearchParams(location.search);
const state = { page: qs.get('page') || 'home.html', a: qs.get('a') || STEPS[0].id, b: qs.get('b') || STEPS[STEPS.length - 1].id };
const $ = (id) => document.getElementById(id);
function paint() {
  const a = STEPS.find((s) => s.id === state.a) || STEPS[0];
  const b = STEPS.find((s) => s.id === state.b) || STEPS[STEPS.length - 1];
  $('labA').textContent = a.label; $('idA').textContent = a.id;
  $('labB').textContent = b.label; $('idB').textContent = b.id;
  $('selA').value = a.id; $('selB').value = b.id;
  $('frameA').src = 'steps/' + a.id + '/pages/' + state.page;
  $('frameB').src = 'steps/' + b.id + '/pages/' + state.page;
  history.replaceState(null, '', '?page=' + state.page + '&a=' + a.id + '&b=' + b.id);
}
PAGES.forEach((p, i) => {
  const btn = document.createElement('button');
  btn.textContent = p.label;
  if (p.file === state.page) btn.classList.add('on');
  btn.onclick = () => { state.page = p.file; [...$('pages').children].forEach((x) => x.classList.remove('on')); btn.classList.add('on'); paint(); };
  $('pages').append(btn);
});
$('selA').onchange = (e) => { state.a = e.target.value; paint(); };
$('selB').onchange = (e) => { state.b = e.target.value; paint(); };
document.querySelectorAll('#mode button').forEach((btn) => btn.onclick = () => {
  document.querySelectorAll('#mode button').forEach((x) => x.classList.remove('on'));
  btn.classList.add('on');
  const mode = btn.dataset.mode;
  $('stage').className = mode === 'split' ? 'stage' : 'stage solo';
  $('paneA').classList.toggle('pane--hidden', mode === 'b');
  $('paneB').classList.toggle('pane--hidden', mode === 'a');
});
paint();
</script>
</body>
</html>`;
fs.writeFileSync(path.join(PREVIEW, 'compare.html'), cmp);
console.log(`→ ${path.relative(ROOT, path.join(PREVIEW, 'compare.html'))} (A/B board)`);
