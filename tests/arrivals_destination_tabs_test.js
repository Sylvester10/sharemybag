// Production view + destination handlers with an intercepted table adapter; no live data.
const fs = require('fs');
const path = require('path');
const assert = require('assert');
const {execFileSync} = require('child_process');
const root = path.resolve(__dirname, '..');
const playwright = require(process.env.PLAYWRIGHT_MODULE_PATH || '/Users/mac/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const source = fs.readFileSync(path.join(root, 'assets/admin/custom/js/admin_script.js'), 'utf8').replace(/\r\n/g, '\n');
const start = source.indexOf("    if ($('#arrivals_travellers_table').length)");
assert(start !== -1);
const handlers = source.slice(start, source.indexOf('    /////////////////////////////////////////////////////////', start));
const html = execFileSync('php', [path.join(root, 'tests/arrivals_destination_test.php'), '--render'], {encoding: 'utf8'});
(async () => {
  const browser = await playwright.chromium.launch({headless: true, executablePath: process.env.CHROME_EXECUTABLE || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'});
  try {
    const page = await browser.newPage({viewport: {width: 1100, height: 850}});
    const errors = []; page.on('pageerror', error => errors.push(error.message));
    await page.route('**/*', route => route.request().url().startsWith('http://smb-arrivals-fixture.test/')
      ? route.fulfill({contentType: 'text/html', body: '<!doctype html><meta name="viewport" content="width=device-width, initial-scale=1"><main>' + html + '</main>'}) : route.abort());
    async function install() {
      await page.addStyleTag({path: path.join(root, 'assets/admin/vendors/bootstrap/dist/css/bootstrap.min.css')});
      await page.addStyleTag({path: path.join(root, 'assets/admin/custom/css/custom.css')});
      await page.addScriptTag({path: path.join(root, 'assets/admin/vendors/jquery/dist/jquery.min.js')});
      await page.addScriptTag({content: `var base_url='http://smb-arrivals-fixture.test/'; window.requests=[];
        function pinTableColumns() {}
        function initializeDataTable(selector,url,label,filter){
          function capture(){var request={};filter(request);window.requests.push(request);}
          $(selector+'_filters').removeAttr('hidden');
          capture();
          return {ajax:{reload:capture}};
        }\n` + handlers});
    }
    await page.goto('http://smb-arrivals-fixture.test/'); await install();
    const initialUrl = page.url();
    const select = page.getByRole('combobox', {name: 'Filter arrivals by destination'});
    assert.strictEqual(await select.inputValue(), 'Nigeria');
    assert.deepStrictEqual(await page.evaluate(() => requests[0]), {destination: 'Nigeria'});
    await select.selectOption('United Kingdom');
    await select.selectOption('');
    assert.deepStrictEqual(await page.evaluate(() => requests.slice(1)), [{destination: 'United Kingdom'}, {destination: ''}]);
    assert.strictEqual(page.url(), initialUrl);
    await page.reload(); await install();
    assert.strictEqual(await select.inputValue(), '');
    await page.setViewportSize({width: 390, height: 844});
    const bounds = await select.boundingBox();
    assert(bounds && bounds.x >= 0 && bounds.x + bounds.width <= 391);
    await page.evaluate(() => sessionStorage.setItem('smb_arrivals_destination', 'invalid-country'));
    await page.reload(); await install();
    assert.strictEqual(await select.inputValue(), 'Nigeria');
    await page.reload();
    await page.evaluate(() => Object.defineProperty(window, 'sessionStorage', {configurable: true, get() {throw new DOMException('Blocked', 'SecurityError');}}));
    await install();
    await select.selectOption('United Kingdom');
    assert.strictEqual(await page.evaluate(() => requests.at(-1).destination), 'United Kingdom');
    assert.deepStrictEqual(errors, []);
    console.log('PASS: Nigeria/UK/All switching, destination-only requests, mobile control, no navigation, restored selection and unavailable storage.');
  } finally {await browser.close();}
})().catch(error => {console.error(error); process.exit(1);});
