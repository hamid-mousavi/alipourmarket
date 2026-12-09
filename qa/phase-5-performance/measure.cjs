#!/usr/bin/env node
/*
 * Repeatable, sequential Lighthouse measurements for the disposable fixture.
 * NEVER point this at a real, shared, or public site. The fixture mutates data.
 * See PERFORMANCE.md for installation, versions and interpretation.
 */
'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const os = require('node:os');
const { spawnSync } = require('node:child_process');
const { gzipSync } = require('node:zlib');
const { chromium } = require('playwright-core');

const phase = process.argv[2];
if (!['before', 'after'].includes(phase)) throw new Error('Usage: node measure.cjs before|after');
const root = path.resolve(__dirname, '../..');
const resultDir = path.resolve(process.env.QA_RESULTS_DIR || path.join(__dirname, 'results'));
const target = new URL(process.env.QA_ORIGIN || 'http://127.0.0.1:9400');
if (target.protocol !== 'http:' || !['127.0.0.1', 'localhost', '[::1]'].includes(target.hostname) || target.username || target.password || target.pathname !== '/' || target.search || target.hash) {
  throw new Error('Only an HTTP loopback origin without credentials, path or query is permitted.');
}
const origin = target.origin;
const lighthouse = process.env.LIGHTHOUSE_BIN || 'lighthouse';
const executablePath = process.env.CHROME_PATH;
if (!executablePath) throw new Error('Set CHROME_PATH to the Chromium executable.');
const routes = { home: '/', shop: '/seo-qa-shop/', product: '/product/seo-qa-product-01/' };
const runs = Number(process.env.QA_RUNS || 3);
if (!Number.isInteger(runs) || runs < 3 || runs > 10) throw new Error('QA_RUNS must be an integer between 3 and 10.');
fs.mkdirSync(resultDir, { recursive: true });
if (fs.existsSync(path.join(resultDir, `${phase}-summary.json`))) throw new Error(`Refusing to overwrite the ${phase} summary.`);

async function getJSON(url) {
  const response = await fetch(url, { redirect: 'manual', headers: { Connection: 'close' }, signal: AbortSignal.timeout(30000) });
  assert.equal(response.status, 200, `${url}: expected HTTP 200`);
  return response.json();
}

async function warm(pathname) {
  const response = await fetch(origin + pathname, { redirect: 'manual', headers: { Connection: 'close' }, signal: AbortSignal.timeout(30000) });
  assert.equal(response.status, 200, `${pathname}: warm-up must be HTTP 200`);
  await response.arrayBuffer();
}

async function inspect(browser) {
  const observations = {};
  for (const [name, pathname] of Object.entries(routes)) {
    const context = await browser.newContext({ viewport: { width: 412, height: 823 }, deviceScaleFactor: 1.75, isMobile: true, hasTouch: true });
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    const response = await page.goto(origin + pathname, { waitUntil: 'load', timeout: 60000 });
    assert.equal(response.status(), 200, `${name}: HTTP status`);
    assert.equal(page.url(), origin + pathname, `${name}: redirected URL`);
    const state = await page.evaluate(() => {
      const text = node => (node?.innerText || '').replace(/\s+/g, ' ').trim();
      const productCards = selector => [...document.querySelectorAll(selector)].map(card => ({
        title: text(card.querySelector('h2, h3')),
        price: text(card.querySelector('.price, .product-card__price-row')),
        href: card.querySelector('a[href]')?.getAttribute('href') || ''
      }));
      return {
        title: document.title,
        h1: [...document.querySelectorAll('h1')].map(text),
        canonical: [...document.querySelectorAll('link[rel=canonical]')].map(link => link.href),
        robots: document.querySelector('meta[name=robots]')?.content || '',
        assets: [...document.querySelectorAll('link[rel=stylesheet][href], script[src]')].map(node => ({ kind: node.tagName === 'LINK' ? 'css' : 'js', url: node.href || node.src })),
        inlineCss: [...document.querySelectorAll('style')].map(node => node.textContent || ''),
        inlineJs: [...document.querySelectorAll('script:not([src])')].filter(node => !node.type || /^(?:text|application)\/(?:java|ecma)script$/i.test(node.type) || node.type === 'module').map(node => node.textContent || ''),
        hero: [...document.querySelectorAll('.hero-banner__img')].map(node => ({
          src: node.src, currentSrc: node.currentSrc, srcset: node.srcset, sizes: node.sizes,
          loading: node.loading, priority: node.fetchPriority, hidden: !!node.closest('[hidden]'),
          width: node.getBoundingClientRect().width
        })),
        shelves: [...document.querySelectorAll('.product-section')].map(section => ({ title: text(section.querySelector('h2')), count: section.querySelectorAll('.product-card').length })),
        homeCards: productCards('.product-section .product-card'),
        shopCount: document.querySelectorAll('ul.products li.product').length,
        resultCount: text(document.querySelector('.woocommerce-result-count')),
        shopCards: productCards('ul.products li.product'),
        productTitle: text(document.querySelector('.product_title')),
        productPrice: text(document.querySelector('.summary .price')),
        sku: text(document.querySelector('.summary .sku')),
        addToCart: !!document.querySelector('form.cart button.single_add_to_cart_button'),
        related: productCards('.related.products li.product')
      };
    });
    assert.deepEqual(errors, [], `${name}: JavaScript errors`);
    assert.equal(state.h1.length, 1, `${name}: one h1`);
    assert.equal(state.canonical.length, 1, `${name}: one canonical`);
    if (name === 'home') {
      assert.equal(state.hero.length, 2, 'home: two hero images');
      assert.equal(state.hero[0].loading, 'eager');
      assert.equal(state.hero[0].priority, 'high');
      assert.equal(state.hero[0].hidden, false);
      assert.equal(state.hero[1].hidden, true);
      assert.equal(state.hero[1].loading, 'lazy');
      assert.match(state.hero[0].srcset, /300w/);
      assert.match(state.hero[0].srcset, /768w/);
      assert.match(state.hero[0].srcset, /1024w/);
      assert.match(state.hero[0].srcset, /1200w/);
      assert.match(state.hero[0].currentSrc, /768x432/);
      assert.deepEqual(state.shelves.map(s => s.count), [8, 8]);
      assert(state.homeCards.some(card => /907\.00/.test(card.price)), 'home: fixture sale prices');
    } else if (name === 'shop') {
      assert.equal(state.shopCount, 24);
      assert.match(state.resultCount, /32/);
    } else {
      assert.equal(state.productTitle, 'SEO QA Product 01');
      assert.equal(state.sku, 'qa-simple-01');
      assert.match(state.productPrice, /1,001\.00/);
      assert.match(state.productPrice, /901\.00/);
      assert(state.addToCart, 'product: real WooCommerce add-to-cart form');
      assert.deepEqual(state.related.map(card => card.title), Array.from({ length: 8 }, (_, i) => `SEO QA Product ${String(i + 3).padStart(2, '0')}`));
    }
    observations[name] = state;
    await context.close();
  }
  return observations;
}

async function estimateAssets(home) {
  const estimate = { css: { requests: 0, rawBytes: 0, gzipBodyBytes: 0 }, js: { requests: 0, rawBytes: 0, gzipBodyBytes: 0 }, inline: {}, external: [] };
  for (const asset of home.assets) {
    const url = new URL(asset.url);
    if (url.origin !== origin) { estimate.external.push(asset.url); continue; }
    const response = await fetch(asset.url, { redirect: 'manual', headers: { Connection: 'close' }, signal: AbortSignal.timeout(30000) });
    assert.equal(response.status, 200, `asset ${asset.url}: HTTP status`);
    const bytes = Buffer.from(await response.arrayBuffer());
    estimate[asset.kind].requests++;
    estimate[asset.kind].rawBytes += bytes.length;
    estimate[asset.kind].gzipBodyBytes += gzipSync(bytes, { level: 9 }).length;
  }
  for (const kind of ['Css', 'Js']) {
    const text = home[`inline${kind}`].join('\n');
    const bytes = Buffer.from(text);
    estimate.inline[kind.toLowerCase()] = { count: home[`inline${kind}`].length, rawBytes: bytes.length, gzipBodyBytes: gzipSync(bytes, { level: 9 }).length };
  }
  return estimate;
}

function summarize(lhr) {
  assert(!lhr.runtimeError, `Lighthouse runtime error: ${JSON.stringify(lhr.runtimeError)}`);
  assert.equal(lhr.lighthouseVersion, '12.8.2');
  const a = lhr.audits;
  const network = a['network-requests'].details.items;
  const transfer = kind => network.filter(item => !kind || item.resourceType === kind).reduce((sum, item) => sum + (item.transferSize || 0), 0);
  const node = a['largest-contentful-paint-element']?.details?.items?.[0]?.items?.[0]?.node;
  assert(node, 'Lighthouse must report an LCP element');
  return {
    fetchTime: lhr.fetchTime,
    finalUrl: lhr.finalDisplayedUrl,
    performanceScore: 100 * lhr.categories.performance.score,
    fcpMs: a['first-contentful-paint'].numericValue,
    lcpMs: a['largest-contentful-paint'].numericValue,
    cls: a['cumulative-layout-shift'].numericValue,
    tbtMs: a['total-blocking-time'].numericValue,
    ttfbMs: a['server-response-time'].numericValue,
    speedIndexMs: a['speed-index'].numericValue,
    requests: network.length,
    transferBytes: transfer(),
    cssTransferBytes: transfer('Stylesheet'),
    jsTransferBytes: transfer('Script'),
    lcpElement: node,
    lcpPhases: a['largest-contentful-paint-element']?.details?.items?.[1]?.items || [],
    layoutShifts: a['layout-shifts']?.details?.items || [],
    renderBlocking: a['render-blocking-resources']?.details?.items || [],
    unusedCss: a['unused-css-rules']?.details?.items || [],
    textCompression: a['uses-text-compression']?.details?.items || [],
    warnings: lhr.runWarnings,
    waterfall: network.map(({ url, resourceType, mimeType, statusCode, priority, networkRequestTime, networkEndTime, transferSize, resourceSize }) => ({ url, resourceType, mimeType, statusCode, priority, networkRequestTime, networkEndTime, transferSize, resourceSize }))
  };
}

function median(values) {
  const ordered = [...values].sort((a, b) => a - b);
  const mid = Math.floor(ordered.length / 2);
  return ordered.length % 2 ? ordered[mid] : (ordered[mid - 1] + ordered[mid]) / 2;
}

(async () => {
  const fixture = await getJSON(`${origin}/?qa_performance_status=1`);
  assert.deepEqual(fixture, { fixture: true, wordpress: '7.1.5', php: '8.2.36', woo: '11.3.1', heroes: 2, products: 32, related: 8, responsive: true });
  const seo = await getJSON(`${origin}/?qa_seo_status=1`);
  assert.equal(seo.fixture, true);
  assert.deepEqual(seo.plugins, ['woocommerce/woocommerce.php']);
  const browser = await chromium.launch({ executablePath, args: ['--no-sandbox', '--disable-dev-shm-usage'] });
  const chromeVersion = browser.version();
  const observations = await inspect(browser);
  await browser.close();
  const estimatedAssets = await estimateAssets(observations.home);
  const summaries = {};
  const temporary = fs.mkdtempSync(path.join(os.tmpdir(), 'alipour-lighthouse-'));
  for (const [name, pathname] of Object.entries(routes)) {
    summaries[name] = [];
    for (let i = 1; i <= runs; i++) {
      await warm(pathname);
      const reportPath = path.join(temporary, `${name}-${i}.json`);
      const args = [origin + pathname, '--only-categories=performance', '--form-factor=mobile', '--throttling-method=devtools',
        '--throttling.rttMs=150', '--throttling.throughputKbps=1638.4', '--throttling.cpuSlowdownMultiplier=4',
        '--screenEmulation.mobile', '--screenEmulation.width=412', '--screenEmulation.height=823', '--screenEmulation.deviceScaleFactor=1.75',
        '--chrome-flags=--headless --no-sandbox --disable-dev-shm-usage', '--max-wait-for-load=90000',
        '--disable-full-page-screenshot', '--output=json', `--output-path=${reportPath}`, '--quiet'];
      console.log(`${phase} ${name} ${i}/${runs}: starting`);
      const run = spawnSync(lighthouse, args, { encoding: 'utf8', timeout: 180000, env: process.env });
      if (run.error || run.status !== 0) throw new Error(`Lighthouse ${name} ${i} failed: ${run.error || run.stderr || run.stdout}`);
      const raw = fs.readFileSync(reportPath);
      const lhr = JSON.parse(raw);
      assert.equal(lhr.finalDisplayedUrl, origin + pathname, `${name}: final URL`);
      const summary = summarize(lhr);
      fs.writeFileSync(path.join(resultDir, `${phase}-${name}-${i}.lhr.json.gz`), gzipSync(raw, { level: 9 }));
      summaries[name].push(summary);
      console.log(`${phase} ${name} ${i}/${runs}: score ${summary.performanceScore}, LCP ${(summary.lcpMs / 1000).toFixed(2)}s, CLS ${summary.cls.toFixed(4)}, ${summary.requests} requests`);
    }
  }
  const keys = ['performanceScore', 'fcpMs', 'lcpMs', 'cls', 'tbtMs', 'ttfbMs', 'speedIndexMs', 'requests', 'transferBytes', 'cssTransferBytes', 'jsTransferBytes'];
  const medians = Object.fromEntries(Object.entries(summaries).map(([name, items]) => [
    name,
    Object.fromEntries(keys.map(key => [key, median(items.map(item => item[key]))]))
  ]));
  const output = { phase, fixture, seo, node: process.version, platform: `${os.platform()} ${os.arch()}`, chromeVersion, lighthouseVersion: '12.8.2', observations, estimatedAssets, summaries, medians };
  fs.writeFileSync(path.join(resultDir, `${phase}-summary.json`), JSON.stringify(output, null, 2) + '\n');
  console.log(JSON.stringify({ phase, chromeVersion, estimatedAssets, medians }, null, 2));
})().catch(error => { console.error(error); process.exitCode = 1; });
