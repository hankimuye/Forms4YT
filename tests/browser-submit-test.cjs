// Run with Playwright and Chromium installed. Optional CHROMIUM_PATH overrides bundled Chromium.
const { chromium } = require('playwright');
const fs = require('node:fs');
const assert = require('node:assert/strict');
const script = fs.readFileSync('yt-forms/assets/contact.js','utf8');
(async () => {
    const browser = await chromium.launch({headless:true, ...(process.env.CHROMIUM_PATH?{executablePath:process.env.CHROMIUM_PATH}:{})});
    try {
        const page = await browser.newPage();
        const calls=[];
        await page.route('https://ytf-test.invalid/**', async route=>{
            const url=new URL(route.request().url());
            if(url.pathname==='/wp-admin/admin-ajax.php'){
                calls.push({url:url.pathname,method:route.request().method(),body:route.request().postData()});
                return route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({success:true,data:{code:'sent'}})});
            }
            if(url.pathname!=='/test-page/') return route.fulfill({status:404,body:'Not found'});
            return route.fulfill({status:200,contentType:'text/html',body:`<!doctype html><meta charset="utf-8">
              <form id="legacy" action="/wp-admin/admin-ajax.php" data-ytf-contact="live" data-success="Sent" data-error="Failed">
                <input type="hidden" name="action" value="ytf_contact"><input type="hidden" name="token" value="legacy-test">
                <input name="name" value="Test"><button type="submit" disabled>Send</button><div class="ytf-status"></div>
              </form>
              <form id="custom" action="/wp-admin/admin-ajax.php" data-ytf-contact="live" data-success="Sent" data-error="Failed">
                <input type="hidden" name="action" value="ytf_form"><input type="hidden" name="token" value="custom-test">
                <input name="ytf_fields[f1]" value="Test"><button type="submit" disabled>Send</button><div class="ytf-status"></div>
              </form>
              <script>${script}</script>`});
        });
        await page.goto('https://ytf-test.invalid/test-page/');
        for(const [id,action,token] of [['legacy','ytf_contact','legacy-test'],['custom','ytf_form','custom-test']]){
            const form=page.locator('#'+id);
            assert.equal(await form.evaluate(f=>String(f.action)),'[object HTMLInputElement]');
            assert.equal(await form.evaluate(f=>f.getAttribute('action')),'/wp-admin/admin-ajax.php');
            await form.locator('button').click();
            await form.locator('.ytf-status').filter({hasText:'Sent'}).waitFor();
            const call=calls[calls.length-1];
            assert.equal(call.url,'/wp-admin/admin-ajax.php');assert.equal(call.method,'POST');
            const body=new URLSearchParams(call.body);
            assert.equal(body.get('action'),action);assert.equal(body.get('token'),token);
            console.log('PASS real Chromium: '+id+' POST reaches correct URL with WordPress action and token');
        }
        assert.equal(calls.length,2);
    } finally {await browser.close();}
})().catch(err=>{console.error(err);process.exit(1)});
