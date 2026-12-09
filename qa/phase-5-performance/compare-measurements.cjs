#!/usr/bin/env node
'use strict';
// Validate the recorded runs and compare stable page data, not volatile assets.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { gunzipSync } = require('node:zlib');
const dir = path.resolve(process.env.QA_RESULTS_DIR || path.join(__dirname, 'results'));
const before = require(path.join(dir, 'before-summary.json'));
const after = require(path.join(dir, 'after-summary.json'));
assert.equal(before.phase, 'before');
assert.equal(after.phase, 'after');
assert.deepEqual(before.fixture, after.fixture);
assert.deepEqual(before.seo, after.seo);
assert.equal(before.node, after.node);
assert.equal(before.platform, after.platform);
assert.equal(before.chromeVersion, after.chromeVersion);
assert.equal(before.lighthouseVersion, after.lighthouseVersion);
const keys = ['title', 'h1', 'canonical', 'robots', 'shelves', 'homeCards', 'shopCount', 'resultCount', 'shopCards', 'productTitle', 'productPrice', 'sku', 'addToCart', 'related'];
let settings;
let reportCount = 0;
for (const name of ['home', 'shop', 'product']) {
  for (const key of keys) assert.deepEqual(before.observations[name][key], after.observations[name][key], `${name}: data changed (${key})`);
  if (name === 'home') {
    for (const key of ['src', 'currentSrc', 'srcset', 'loading', 'priority', 'hidden', 'width']) {
      assert.deepEqual(before.observations.home.hero.map(image => image[key]), after.observations.home.hero.map(image => image[key]), `hero ${key}`);
    }
  }
  const runs = before.summaries[name].length;
  assert(runs >= 3 && runs <= 10 && runs === after.summaries[name].length, `${name}: matching run count between 3 and 10`);
  for (const phase of ['before', 'after']) {
    const summary = phase === 'before' ? before : after;
    for (let i = 1; i <= runs; i++) {
      reportCount++;
      const report = JSON.parse(gunzipSync(fs.readFileSync(path.join(dir, `${phase}-${name}-${i}.lhr.json.gz`))));
      assert.equal(report.lighthouseVersion, '12.8.2');
      assert(!report.runtimeError && !report.runWarnings.length);
      assert(report.environment.hostUserAgent.includes(`HeadlessChrome/${summary.chromeVersion}`));
      if (!settings) settings = report.configSettings;
      assert.deepEqual(report.configSettings, settings, `${phase}/${name}/${i}: settings changed`);
      assert.equal(report.finalDisplayedUrl, summary.summaries[name][i - 1].finalUrl);
      assert.equal(report.audits['largest-contentful-paint'].numericValue, summary.summaries[name][i - 1].lcpMs);
      assert.equal(report.audits['cumulative-layout-shift'].numericValue, summary.summaries[name][i - 1].cls);
    }
  }
}
console.log(`PASS: matching fixture, plugins, browser, Lighthouse settings, stable page data and ${reportCount} complete, warning-free reports.`);
for (const name of ['home', 'shop', 'product']) {
  const a = before.medians[name], b = after.medians[name];
  console.log(`${name}: score ${a.performanceScore} -> ${b.performanceScore}; LCP ${(a.lcpMs / 1000).toFixed(3)} -> ${(b.lcpMs / 1000).toFixed(3)} s; CLS ${a.cls.toFixed(4)} -> ${b.cls.toFixed(4)}; bytes ${a.transferBytes} -> ${b.transferBytes}`);
}
