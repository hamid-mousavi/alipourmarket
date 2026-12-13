#!/usr/bin/env node
/* Run ONLY against the doubly gated disposable Playground fixture in README.md. */
'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright-core');

const target = new URL(process.env.QA_ORIGIN || 'http://127.0.0.1:9400');
assert(target.protocol === 'http:' && ['127.0.0.1', 'localhost', '[::1]'].includes(target.hostname) && !target.username && !target.password && target.pathname === '/' && !target.search && !target.hash, 'Only an isolated loopback fixture is allowed.');
assert(process.env.CHROME_PATH, 'Set CHROME_PATH to a compatible Chromium executable.');
const origin = target.origin;
// Optional private-server token. The browser uses a host-only HttpOnly cookie;
// cookies are not port-scoped, so this still requires an isolated machine.
const token = process.env.QA_LOOPBACK_TOKEN;
assert(!token || /^[a-f0-9]{64}$/.test(token), 'QA_LOOPBACK_TOKEN must be 64 lowercase hex characters.');
const localHeaders = token ? { 'x-alipour-local-qa-token': token } : {};
const red = 'rgb(217, 48, 37)';
const checks = [];
let browser;
function pass(message) { checks.push(`PASS ${message}`); console.log(`PASS ${message}`); }
function warn(message) { checks.push(`WARN ${message}`); console.warn(`WARN ${message}`); }
async function makePage(width, options = {}) {
  const context = await browser.newContext({ viewport: { width, height: 900 }, deviceScaleFactor: 1, reducedMotion: 'reduce', ...options });
  if (token) await context.addCookies([{ name: 'alipour_local_qa_token', value: token, url: origin, httpOnly: true, sameSite: 'Strict' }]);
  const page = await context.newPage();
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  return { page, context, errors };
}
async function closePage(test) {
  assert.deepEqual(test.errors, [], `Unexpected page errors: ${test.errors.join(', ')}`);
  await test.context.close();
}
async function open(page, url) {
  const response = await page.goto(origin + url, { waitUntil: 'load', timeout: 90000 });
  assert.equal(response.status(), 200, `${url}: HTTP status`);
  await page.evaluate(() => document.fonts.ready);
}
async function noOverflow(page, label) {
  const dimensions = await page.evaluate(() => ({ document: document.documentElement.scrollWidth, viewport: innerWidth }));
  assert(dimensions.document <= dimensions.viewport, `${label}: horizontal document overflow ${JSON.stringify(dimensions)}`);
}
async function centeredClick(locator) {
  // This deliberately simulates manual scrolling, not a keyboard-focus fix.
  await locator.evaluate(el => el.scrollIntoView({ block: 'center', inline: 'nearest', behavior: 'instant' }));
  await locator.click({ timeout: 45000 });
}
async function style(locator) {
  return locator.evaluate(el => {
    const css = getComputedStyle(el);
    const rect = el.getBoundingClientRect();
    return { border: css.borderColor, radius: css.borderRadius, outline: css.outlineColor, outlineStyle: css.outlineStyle, outlineWidth: css.outlineWidth, appearance: css.appearance, image: css.backgroundImage, height: rect.height, left: rect.left, right: rect.right };
  });
}
async function addVariable(page, choice = '1 metre') {
  await open(page, '/product/qa-cable-length/?qa_ui_rtl=1');
  await page.locator('select[name="attribute_length"]').selectOption(choice);
  await page.waitForFunction(() => Number(document.querySelector('input.variation_id')?.value) > 0 && !document.querySelector('form.cart .single_add_to_cart_button')?.classList.contains('disabled'), null, { timeout: 30000 });
  const button = page.locator('form.cart .single_add_to_cart_button');
  await button.evaluate(el => el.scrollIntoView({ block: 'center', behavior: 'instant' }));
  await Promise.all([page.waitForNavigation({ waitUntil: 'load', timeout: 60000 }), button.click()]);
  assert.match(await page.locator('.woocommerce-message').first().innerText(), /QA Cable with Length Options/);
}
async function addSimple(page) {
  await open(page, '/product/seo-qa-product-03/?qa_ui_rtl=1');
  const button = page.locator('form.cart .single_add_to_cart_button');
  await button.evaluate(el => el.scrollIntoView({ block: 'center', behavior: 'instant' }));
  await Promise.all([page.waitForNavigation({ waitUntil: 'load', timeout: 60000 }), button.click()]);
}
async function save(page, name) {
  if (!process.env.QA_OUTPUT_DIR) return;
  const dir = path.resolve(process.env.QA_OUTPUT_DIR);
  fs.mkdirSync(dir, { recursive: true });
  await page.screenshot({ path: path.join(dir, name), fullPage: true, animations: 'disabled' });
}

(async () => {
  const response = await fetch(`${origin}/?qa_ui_status=1`, { headers: { Connection: 'close', ...localHeaders }, redirect: 'manual', signal: AbortSignal.timeout(60000) });
  assert.equal(response.status, 200);
  const marker = await response.json();
  assert(marker.fixture === 'alipour-ui' && marker.woo === '11.3.1' && marker.setup?.product > 0 && marker.setup?.coupon === 'uiqa10' && marker.setup?.shipping_instance > 0, 'Wrong, incomplete or unsafe fixture.');
  browser = await chromium.launch({ executablePath: process.env.CHROME_PATH, args: ['--no-sandbox', '--disable-dev-shm-usage'] });

  for (const width of [320, 390, 768, 1366]) {
    const t = await makePage(width);
    const p = t.page;
    await open(p, '/product/qa-cable-length/?qa_ui_rtl=1&qa_ui_extra_tab=1');
    const select = p.locator('select[name="attribute_length"]');
    await select.waitFor({ state: 'visible' });
    const field = await style(select);
    const box = await p.locator('.alipour-buybox').boundingBox();
    assert.equal(field.radius, '8px');
    assert(field.height >= 42 && field.image.includes('data:image/svg+xml'));
    assert(field.left >= box.x && field.right <= box.x + box.width, `${width}: select escapes buybox`);
    assert.equal(await select.evaluate(el => el.labels.length), 1, 'Native variation label stays connected.');
    await select.selectOption('2 metres');
    await p.waitForFunction(() => Number(document.querySelector('input.variation_id')?.value) > 0, null, { timeout: 30000 });
    await p.locator('.woocommerce-variation-price').waitFor({ state: 'visible' });
    await p.waitForFunction(() => !document.querySelector('.single_add_to_cart_button')?.classList.contains('disabled'), null, { timeout: 30000 });
    assert.match(await p.locator('.woocommerce-variation-price').innerText(), /2,500/);
    const qty = p.locator('form.variations_form .qty');
    assert.equal(await qty.getAttribute('max'), '2');
    await qty.fill('3');
    assert.equal(await qty.evaluate(el => el.checkValidity()), false);
    await qty.fill('2');
    assert.equal(await qty.evaluate(el => el.checkValidity()), true);
    await centeredClick(p.locator('form.variations_form .reset_variations'));
    await p.waitForFunction(() => document.querySelector('select[name="attribute_length"]')?.value === '' && Number(document.querySelector('input.variation_id')?.value) === 0 && document.querySelector('.single_add_to_cart_button')?.classList.contains('disabled'), null, { timeout: 30000 });
    await centeredClick(p.locator('#tab-title-ui_qa_extension a'));
    assert.match(await p.locator('#tab-title-ui_qa_extension').getAttribute('class'), /active/);
    assert(await p.locator('#tab-ui_qa_extension').isVisible());
    await centeredClick(p.locator('#tab-title-reviews a'));
    const review = p.locator('#review_form textarea');
    await review.waitFor({ state: 'visible' });
    assert.equal((await style(review)).radius, '8px');
    await noOverflow(p, `product ${width}`);
    if (width === 320 || width === 1366) await save(p, `product-${width}.png`);
    await closePage(t);
  }
  pass('Product at 320/390/768/1366: native length select, price/stock/quantity/reset, real and extension tabs, review form, RTL and no document overflow.');

  {
    const t = await makePage(390);
    const p = t.page;
    await open(p, '/product/seo-qa-variable-product/?qa_ui_rtl=1');
    const redChoice = p.locator('.alipour-product-colours__option').filter({ hasText: 'Red' });
    await redChoice.waitFor({ state: 'visible', timeout: 30000 });
    await centeredClick(redChoice);
    await p.waitForFunction(() => Number(document.querySelector('input.variation_id')?.value) > 0, null, { timeout: 30000 });
    assert.match(await p.locator('.woocommerce-variation-price').innerText(), /1,500/);
    await p.waitForFunction(() => !document.querySelector('.single_add_to_cart_button')?.classList.contains('disabled'), null, { timeout: 30000 });
    await centeredClick(p.locator('.reset_variations'));
    await p.waitForFunction(() => Number(document.querySelector('input.variation_id')?.value) === 0 && document.querySelector('.single_add_to_cart_button')?.classList.contains('disabled'), null, { timeout: 30000 });
    await open(p, '/product/ui-qa-grouped/?qa_ui_rtl=1');
    const qty = p.locator('.grouped_form .quantity .qty').first();
    const sizes = await qty.evaluate(el => ({ input: el.getBoundingClientRect().width, cell: el.closest('td').getBoundingClientRect().width }));
    assert(sizes.input <= sizes.cell);
    await qty.fill('2');
    const button = p.locator('.grouped_form .single_add_to_cart_button');
    await button.evaluate(el => el.scrollIntoView({ block: 'center', behavior: 'instant' }));
    await Promise.all([p.waitForNavigation({ waitUntil: 'load', timeout: 60000 }), button.click()]);
    assert.match(await p.locator('.woocommerce-message').first().innerText(), /SEO QA Product 01/);
    await noOverflow(p, 'grouped product');
    await closePage(t);
    pass('Existing colour enhancement and reset still mirror WooCommerce; grouped product quantity fits and adds the real item.');
  }

  {
    const t = await makePage(390, { javaScriptEnabled: false });
    await open(t.page, '/product/qa-cable-length/?qa_ui_rtl=1');
    assert(await t.page.locator('select[name="attribute_length"]').isVisible());
    assert.equal(await t.page.locator('select[name="attribute_length"]').evaluate(el => el.labels.length), 1);
    await noOverflow(t.page, 'no-JS product');
    await closePage(t);
    const forced = await makePage(390, { forcedColors: 'active' });
    await open(forced.page, '/product/qa-cable-length/?qa_ui_rtl=1');
    const field = await style(forced.page.locator('select[name="attribute_length"]'));
    assert.equal(field.appearance, 'auto');
    assert.equal(field.image, 'none');
    await closePage(forced);
    pass('Native select remains labelled without JavaScript and returns to a native arrow in forced-colors mode; variable purchase without JS is not claimed.');
  }

  // No synthetic scroll: Tab must bring the real button clear of fixed chrome.
  for (const [width, height, javaScriptEnabled, reducedMotion] of [
    [320, 650, true, 'no-preference'], [390, 900, true, 'no-preference'], [768, 650, true, 'no-preference'],
    [320, 650, false, 'no-preference'], [390, 900, false, 'no-preference'], [768, 650, false, 'no-preference'],
    [390, 900, true, 'reduce'], [390, 900, false, 'reduce']
  ]) {
    const t = await makePage(width, { viewport: { width, height }, hasTouch: true, javaScriptEnabled, reducedMotion });
    const p = t.page;
    await open(p, '/product/seo-qa-product-01/?qa_ui_rtl=1');
    let focused = false;
    for (let i = 0; i < 100; i++) {
      await p.keyboard.press('Tab');
      if (await p.evaluate(() => document.activeElement.matches('form.cart .single_add_to_cart_button'))) {
        focused = true;
        break;
      }
    }
    assert(focused, `add-to-cart not reachable by Tab at ${width}x${height}, JS ${javaScriptEnabled}`);
    // Scroll-behavior may animate the native focus scroll. Never scroll it manually.
    // In a JS-disabled page requestAnimationFrame polling cannot advance, so let
    // the browser's native animation finish before sampling the focus position.
    const focusClear = () => {
      const button = document.activeElement;
      if (!button.matches('form.cart .single_add_to_cart_button')) return false;
      const box = button.getBoundingClientRect();
      const header = document.querySelector('.site-header').getBoundingClientRect();
      const nav = document.querySelector('.bottom-nav').getBoundingClientRect();
      const hit = document.elementFromPoint((box.left + box.right) / 2, (box.top + box.bottom) / 2);
      return box.top >= header.bottom && box.bottom <= nav.top && (hit === button || button.contains(hit));
    };
    if (javaScriptEnabled) {
      await p.waitForFunction(focusClear, null, { timeout: 5000 });
    } else {
      await p.waitForTimeout(1200);
      assert(await p.evaluate(focusClear), `focus obscured at ${width}x${height}, JS off`);
    }
    await closePage(t);
  }
  pass('Native Tab focus clears the mobile header and bottom nav at 320/390/768, with and without JavaScript and with reduced motion.');

  {
    const t = await makePage(1366);
    const p = t.page;
    await addVariable(p);
    const toggle = p.locator('.mini-cart-toggle');
    assert.equal(await toggle.locator('svg[aria-hidden="true"]').count(), 1);
    await toggle.focus();
    await p.keyboard.press('Enter');
    await p.waitForFunction(() => document.querySelector('.mini-cart-toggle')?.getAttribute('aria-expanded') === 'true');
    await p.locator('#mini-cart .woocommerce-mini-cart-item').first().waitFor({ state: 'visible', timeout: 60000 });
    assert.match(await p.locator('#mini-cart').innerText(), /QA Cable with Length Options/);
    await p.keyboard.press('Escape');
    assert.equal(await toggle.getAttribute('aria-expanded'), 'false');
    assert.equal(await p.evaluate(() => document.activeElement.classList.contains('mini-cart-toggle')), true);
    await closePage(t);
    pass('Mini-cart icon keeps the real cart link, keyboard disclosure, refreshed contents and Escape/focus behavior.');
  }

  for (const width of [320, 390, 1366]) {
    const t = await makePage(width);
    const p = t.page;
    await addVariable(p);
    await open(p, '/seo-qa-cart/?qa_block_flow=1&qa_ui_rtl=1');
    const coupon = p.locator('.wc-block-cart__sidebar .wc-block-components-totals-coupon');
    assert.equal(await coupon.count(), 1, 'The one native block coupon remains in the summary.');
    const input = coupon.locator('input');
    const couponToggle = coupon.locator('.wc-block-components-panel__button');
    await couponToggle.waitFor({ state: 'visible', timeout: 60000 });
    assert.equal(await couponToggle.getAttribute('aria-expanded'), 'false', 'The coupon panel starts closed.');
    assert.equal(await input.isVisible(), false, 'The coupon field stays hidden until requested.');
    assert.equal(await p.evaluate(() => document.activeElement?.matches('.wc-block-components-totals-coupon__input input') || false), false, 'The coupon field does not receive initial focus.');
    await centeredClick(couponToggle);
    await input.waitFor({ state: 'visible', timeout: 60000 });
    const button = coupon.locator('.wc-block-components-totals-coupon__button');
    assert(await button.isDisabled());
    const quantity = p.locator('.wc-block-components-quantity-selector__input');
    await quantity.waitFor({ state: 'visible' });
    await centeredClick(p.locator('.wc-block-components-quantity-selector__button--plus'));
    await p.waitForFunction(() => document.querySelector('.wc-block-components-quantity-selector__input')?.value === '2', null, { timeout: 30000 });
    await input.fill('not-a-valid-code');
    await centeredClick(button);
    await p.waitForFunction(() => document.querySelector('.wc-block-components-totals-coupon__input input')?.getAttribute('aria-invalid') === 'true', null, { timeout: 45000 });
    assert(await coupon.locator('.wc-block-components-validation-error').isVisible());
    await input.focus();
    await p.waitForFunction(() => { const field = document.querySelector('.wc-block-components-totals-coupon__input input'); const css = field && getComputedStyle(field); return field === document.activeElement && css.outlineWidth === '2px' && css.outlineColor === 'rgb(217, 48, 37)'; }, null, { timeout: 10000 });
    const invalid = await style(input);
    assert.equal(invalid.border, red);
    assert.equal(invalid.outline, red);
    await input.fill('uiqa10');
    await centeredClick(button);
    await p.locator('.wc-block-components-totals-discount__coupon-list').waitFor({ state: 'visible', timeout: 45000 });
    assert.match(await p.locator('.wc-block-components-totals-discount__coupon-list').innerText(), /uiqa10/);
    await noOverflow(p, `block cart ${width}`);
    if (width !== 390) await centeredClick(p.locator('.wc-block-components-chip__remove'));
    if (width !== 390) await p.locator('.wc-block-components-totals-discount__coupon-list').waitFor({ state: 'hidden', timeout: 45000 });
    if (width === 320 || width === 1366) await save(p, `block-cart-${width}.png`);
    await open(p, '/seo-qa-checkout/?qa_block_flow=1&qa_ui_rtl=1');
    const blockOrderItem = p.locator('.wc-block-components-order-summary-item').first();
    await blockOrderItem.waitFor({ state: 'attached', timeout: 60000 });
    assert.equal(await blockOrderItem.evaluate(el => getComputedStyle(el).borderBottomWidth), '1px');
    const email = p.locator('#email');
    await email.waitFor({ state: 'visible', timeout: 60000 });
    assert.equal((await style(email)).radius, '8px');
    const country = p.locator('#shipping-country');
    await country.waitFor({ state: 'visible' });
    assert.equal((await style(country)).radius, '8px');
    await country.selectOption('CA');
    assert.equal(await country.inputValue(), 'CA');
    await country.selectOption('US');
    await centeredClick(p.locator('.wc-block-components-checkout-place-order-button'));
    await p.waitForFunction(() => document.querySelector('#email')?.getAttribute('aria-invalid') === 'true', null, { timeout: 45000 });
    assert(await p.locator('.wc-block-components-validation-error').count() > 0);
    await email.focus();
    await p.waitForFunction(() => { const field = document.querySelector('#email'); const css = field && getComputedStyle(field); return field === document.activeElement && css.outlineWidth === '2px' && css.outlineColor === 'rgb(217, 48, 37)'; }, null, { timeout: 10000 });
    const invalidEmail = await style(email);
    assert.equal(invalidEmail.border, red);
    assert.equal(invalidEmail.outline, red);
    await noOverflow(p, `block checkout ${width}`);
    if (width === 320 || width === 1366) await save(p, `block-checkout-${width}.png`);
    await closePage(t);
  }
  pass('Block cart/checkout at 320/390/1366: quantity, invalid/valid/remove coupon, real summary placement, country selection and visible validation/focus.');

  for (const width of [320, 390, 1366]) {
    const t = await makePage(width);
    const p = t.page;
    await addVariable(p, '2 metres');
    await open(p, '/seo-qa-cart/?qa_ui_rtl=1');
    assert.equal((await style(p.locator('.woocommerce-cart-form .qty').first())).radius, '8px');
    const coupon = p.locator('#coupon_code');
    await coupon.fill('not-real');
    await centeredClick(p.locator('button[name="apply_coupon"]'));
    await p.locator('.coupon [role="alert"]').first().waitFor({ state: 'visible', timeout: 45000 });
    await coupon.fill('uiqa10');
    await centeredClick(p.locator('button[name="apply_coupon"]'));
    await p.locator('.cart-discount').first().waitFor({ state: 'visible', timeout: 45000 });
    assert.match(await p.locator('.cart-discount').innerText(), /250/);
    await noOverflow(p, `classic cart ${width}`);
    await open(p, '/seo-qa-checkout/?qa_ui_rtl=1');
    const classicOrderItem = p.locator('.woocommerce-checkout-review-order-table .cart_item > td').first();
    await classicOrderItem.waitFor({ state: 'attached', timeout: 60000 });
    assert.equal(await classicOrderItem.evaluate(el => getComputedStyle(el).borderBottomWidth), '1px');
    const selection = p.locator('#billing_country_field .select2-selection');
    await selection.waitFor({ state: 'visible', timeout: 60000 });
    assert.equal((await style(selection)).radius, '8px');
    await centeredClick(selection);
    await p.locator('.select2-container--open .select2-search__field').fill('Canada');
    await centeredClick(p.locator('.select2-results__option').filter({ hasText: 'Canada' }).first());
    await p.waitForFunction(() => document.querySelector('#billing_country')?.value === 'CA', null, { timeout: 30000 });
    await centeredClick(selection);
    await p.locator('.select2-container--open .select2-search__field').fill('United States');
    await centeredClick(p.locator('.select2-results__option').filter({ hasText: 'United States (US)' }).first());
    await p.waitForFunction(() => document.querySelector('#billing_country')?.value === 'US', null, { timeout: 30000 });
    await centeredClick(p.locator('#place_order'));
    await p.locator('#billing_first_name_field.woocommerce-invalid').waitFor({ state: 'visible', timeout: 45000 });
    const firstName = p.locator('#billing_first_name');
    await firstName.focus();
    await p.waitForFunction(() => { const field = document.querySelector('#billing_first_name'); const css = field && getComputedStyle(field); return field === document.activeElement && css.outlineWidth === '2px' && css.outlineColor === 'rgb(217, 48, 37)'; }, null, { timeout: 10000 });
    const invalid = await style(firstName);
    assert.equal(invalid.border, red);
    assert.equal(invalid.outline, red);
    await noOverflow(p, `classic checkout ${width}`);
    if (width === 320 || width === 1366) await save(p, `classic-checkout-${width}.png`);
    await closePage(t);
  }
  pass('Classic cart/checkout at 320/390/1366: quantity, invalid/valid coupon, Select2 search/country change and WooCommerce validation/focus.');

  for (const width of [320, 1366]) {
    const t = await makePage(width);
    const p = t.page;
    await open(p, '/seo-qa-shop/?qa_ui_rtl=1');
    assert.equal((await style(p.locator('.woocommerce-ordering select'))).radius, '8px');
    await centeredClick(p.locator('.shop-filters summary'));
    const min = p.locator('.shop-filter-widget input[name="min_price"]');
    await min.waitFor({ state: 'visible' });
    assert.equal((await style(min)).radius, '8px');
    const category = p.locator('.shop-filter-widget .select2-selection');
    assert.equal((await style(category)).radius, '8px');
    await centeredClick(category);
    // WooCommerce hides the category search when there are only a few options.
    const search = p.locator('.select2-container--open .select2-search__field');
    if (await search.isVisible()) await search.fill('QA Category');
    const option = p.locator('.select2-results__option').filter({ hasText: 'QA Category' }).first();
    await option.evaluate(el => el.scrollIntoView({ block: 'center', behavior: 'instant' }));
    await Promise.all([p.waitForNavigation({ waitUntil: 'load', timeout: 60000 }), option.click()]);
    assert.match(p.url(), /product-category\/seo-qa-category/);
    await open(p, '/seo-qa-shop/?qa_ui_rtl=1');
    await centeredClick(p.locator('.shop-filters summary'));
    await min.fill('1000');
    await p.locator('.shop-filter-widget input[name="max_price"]').fill('2000');
    const button = p.locator('.shop-filter-widget.widget_price_filter button[type="submit"]');
    await button.evaluate(el => el.scrollIntoView({ block: 'center', behavior: 'instant' }));
    await Promise.all([p.waitForNavigation({ waitUntil: 'load', timeout: 60000 }), button.click()]);
    assert.match(p.url(), /min_price=1000/);
    await noOverflow(p, `shop filters ${width}`);
    await closePage(t);
  }
  pass('Archive sort, labelled price fields, real price filtering and Select2 category selection are themed and usable at 320/1366.');

  {
    const t = await makePage(390);
    const p = t.page;
    await open(p, '/seo-qa-myaccount/?qa_ui_rtl=1');
    const login = p.locator('form.login input.input-text').first();
    assert.equal((await style(login)).radius, '8px');
    await open(p, '/seo-qa-myaccount/lost-password/?qa_ui_rtl=1');
    assert(await p.locator('form.lost_reset_password input.input-text').first().isVisible());
    await noOverflow(p, 'guest account');
    if (process.env.QA_ADMIN_USER && process.env.QA_ADMIN_PASSWORD) {
      await open(p, '/wp-login.php');
      await p.locator('#user_login').fill(process.env.QA_ADMIN_USER);
      await p.locator('#user_pass').fill(process.env.QA_ADMIN_PASSWORD);
      await Promise.all([p.waitForNavigation({ waitUntil: 'load', timeout: 60000 }), p.locator('#wp-submit').click()]);
      assert.match(p.url(), /wp-admin/);
      await open(p, '/seo-qa-myaccount/edit-account/?qa_ui_rtl=1');
      assert.equal((await style(p.locator('#account_first_name'))).radius, '8px');
      await open(p, '/seo-qa-myaccount/edit-address/billing/?qa_ui_rtl=1');
      assert.equal((await style(p.locator('#billing_country_field .select2-selection'))).radius, '8px');
      await noOverflow(p, 'account edit forms');
      pass('Guest login/lost-password and authenticated account/address controls render in the disposable fixture.');
    } else {
      warn('Authenticated account/address UI skipped: QA_ADMIN_USER and QA_ADMIN_PASSWORD were not provided for the disposable fixture.');
    }
    await closePage(t);
  }

  if (process.env.QA_PLACE_ORDERS === '1') {
    for (const type of ['block', 'classic']) {
      console.log(`CHECK ${type} offline test order`);
      const t = await makePage(1366);
      const p = t.page;
      await addSimple(p);
      await open(p, `/seo-qa-checkout/?qa_ui_rtl=1${type === 'block' ? '&qa_block_flow=1' : ''}`);
      const fields = type === 'block'
        ? [['#email', 'qa@example.test'], ['#shipping-first_name', 'QA'], ['#shipping-last_name', 'Customer'], ['#shipping-address_1', '123 Test Street'], ['#shipping-city', 'San Francisco'], ['#shipping-postcode', '94105'], ['#shipping-phone', '4155550100']]
        : [['#billing_first_name', 'QA'], ['#billing_last_name', 'Customer'], ['#billing_address_1', '123 Test Street'], ['#billing_city', 'San Francisco'], ['#billing_postcode', '94105'], ['#billing_phone', '4155550100'], ['#billing_email', 'qa@example.test']];
      for (const [selector, value] of fields) await p.locator(selector).fill(value, { timeout: 60000 });
      if (type === 'block') await p.locator('#shipping-state').selectOption('CA');
      const button = p.locator(type === 'block' ? '.wc-block-components-checkout-place-order-button' : '#place_order');
      await centeredClick(button);
      try {
        await p.waitForURL(/order-received/, { timeout: 180000 });
      } catch (error) {
        const alerts = await p.locator('.woocommerce-error, .wc-block-components-validation-error, [role="alert"]').allTextContents();
        await save(p, `order-${type}-failure.png`);
        throw new Error(`${type} offline test order did not complete; visible alerts: ${alerts.join(' | ') || '(none)'}`, { cause: error });
      }
      const content = await p.locator('.woocommerce-order').innerText();
      assert.match(content, /SEO QA Product 03/);
      assert.match(content, /QA cash on delivery/);
      assert.match(content, /QA flat rate/);
      await closePage(t);
    }
    pass('Separate block and classic test orders reach order-received with the synthetic flat rate and offline cash-on-delivery gateway. No real payment.');
  } else {
    warn('Optional disposable offline order submissions were not run (QA_PLACE_ORDERS is not 1).');
  }

  await browser.close();
  if (process.env.QA_OUTPUT_DIR) {
    const dir = path.resolve(process.env.QA_OUTPUT_DIR);
    fs.mkdirSync(dir, { recursive: true });
    fs.writeFileSync(path.join(dir, 'browser-check.txt'), `WooCommerce ${marker.woo}; local WordPress Playground; simulated RTL.\n${checks.join('\n')}\n`);
  }
})().catch(async error => {
  console.error(error);
  if (browser) await browser.close();
  process.exitCode = 1;
});
