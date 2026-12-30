// Render the real confirmation and exercise its Bootstrap transition without a server.
const {execFileSync} = require('child_process');
const assert = require('assert');
const fs = require('fs');
const path = require('path');
const root = path.resolve(__dirname, '..');
const playwright = require(process.env.PLAYWRIGHT_MODULE_PATH || '/Users/mac/.cache/codex-runtimes/codex-primary-runtime/dependencies/node/node_modules/playwright');
const html = execFileSync('php', ['-r', `
    define('BASEPATH', 'system/');
    function html_escape($s) { return htmlspecialchars($s); }
    function form_open($url) { return '<form method="post" action="'.$url.'">'; }
    function form_close() { return '</form>'; }
    require 'application/helpers/app_helper.php';
    $trip_id=42;
    require 'application/views/admin/travellers/modal/not_received.php';
`], {cwd:root,encoding:'utf8'});
const source = fs.readFileSync(path.join(root,'assets/admin/custom/js/admin_script.js'),'utf8');
const handler = source.slice(source.indexOf("    $(document).on('click', '.open-not-received'"),
    source.indexOf("    $(document).on('click', '.open-arrival-delivery'"));
(async () => {
    const browser = await playwright.chromium.launch({headless:true, executablePath:process.env.CHROME_EXECUTABLE || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'});
    try {
        const page = await browser.newPage({viewport:{width:390,height:844}});
        page.setDefaultTimeout(4000);
        await page.setContent(html + '<div class="modal" id="options"><div class="modal-dialog"><div class="modal-content"><button class="open-not-received" data-reference="SMBTEST001" data-booking-id="73">Parcel Not Received</button></div></div></div>');
        for (const file of ['vendors/bootstrap/dist/css/bootstrap.min.css','custom/css/admin-tables.css']) {
            await page.addStyleTag({path:path.join(root,'assets/admin',file)});
        }
        for (const file of ['jquery/dist/jquery.min.js','bootstrap/dist/js/bootstrap.min.js']) {
            await page.addScriptTag({path:path.join(root,'assets/admin/vendors',file)});
        }
        await page.addScriptTag({content:handler});
        const form = page.locator('#notReceivedModal form');
        for (let pass=0; pass<2; pass++) {
            await page.evaluate(() => { $('#options').modal('show'); });
            await page.locator('.open-not-received').click();
            await form.waitFor();
            assert.strictEqual(await form.locator('[data-reference]').textContent(),'SMBTEST001');
            assert.strictEqual(await form.locator('[name=booking_id]').inputValue(),'73');
            assert.strictEqual(await form.locator('[name=arrival_id]').inputValue(),'42');
            assert.strictEqual(await form.evaluate(f => f.checkValidity()),false);
            await form.locator('[name=confirm]').check();
            assert(await form.evaluate(f => f.checkValidity()));
            await form.locator('[data-dismiss]').click();
            await form.waitFor({state:'hidden'});
            await page.locator('.modal-backdrop').waitFor({state:'detached'});
        }
        console.log('PASS: booking and trip binding, required acknowledgement and reset on reopening.');
    } finally { await browser.close(); }
})().catch(error=>{console.error(error);process.exit(1);});
