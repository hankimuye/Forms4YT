// From the Forms4YT root. Requires Node 18+, PHP, Playwright and Chromium.
// All HTML comes from local templates. Fetch is intercepted in memory and CSP blocks outside connections.
'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const {execFileSync} = require('node:child_process');

function renderFixtures() {
    // Use the real editor's defaults, with the same YOOtheme builder double as the editor tests.
    let tabs;
    const window = {crypto:require('node:crypto').webcrypto,Vue:{events:{on:(_,cb)=>{tabs=cb;}}}};
    const document = {readyState:'complete',getElementById:()=>null};
    vm.runInNewContext(fs.readFileSync('yt-forms/assets/editor.js','utf8'),{window,document});
    const component=tabs({result:[]})[0].component;
    const builder={types:{ytf_subscription:{},ytf_field:{}},make:type=>({type,props:{field_width:'1-1'},children:[]})};
    const presets={};
    for (const mode of ['subscribe','mixed']) {
        component.methods.choose.call({builder,$emit:(event,node)=>{
            assert.equal(event,'resolve');
            presets[mode]=node;
        }},mode);
        assert.equal(presets[mode].type,'ytf_subscription');
    }
    const data=Buffer.from(JSON.stringify(presets)).toString('base64');
    // The render test supplies a synthetic notice, WordPress functions, and an opaque test ticket.
    const php=`
        ob_start();
        require getcwd().'/tests/subscription-render-test.php';
        ob_end_clean();
        $presets=json_decode(base64_decode('${data}'),true);
        $preview=false;
        foreach (['live','absent'] as $testCase) {
            foreach ($presets as $mode=>$preset) {
                $props=array_replace($type['defaults'],$preset['props']);
                $children=array_map(static function($field){return (object)$field;},$preset['children']);
                echo '<section id="'.$testCase.'-'.$mode.'">'.$view->render($path,$props,$children).'</section>';
            }
        }`;
    const html=execFileSync(process.env.PHP_BINARY || 'php',['-r',php],{encoding:'utf8'});
    assert.match(html,/id="live-subscribe"/);
    assert.doesNotMatch(html,/Warning:|Fatal error:|Deprecated:/);
    return html;
}

async function exercise() {
    const results=[];
    const check=(test,description)=>{if (!test) throw new Error(description);};
    const requests=[];
    let release;
    window.fetch=(url,options)=>{
        requests.push({url,options});
        return new Promise(resolve=>{release=(json,status)=>resolve(new Response(JSON.stringify(json),{status}));});
    };
    const form=id=>document.querySelector('#'+id+' form');
    const single=form('live-subscribe'), mixed=form('live-mixed'), fallback=form('absent-mixed');
    const button=f=>f.querySelector('button[type=submit]');
    const box=f=>f.querySelector('input[type=checkbox]');
    const status=f=>f.querySelector('.ytf-status');
    const email=f=>f.querySelector('input[type=email]');
    const fill=f=>{
        email(f).value='reader@example.invalid';
        if (f!==single) {
            f.elements.namedItem('ytf_fields[f1]').value='Test Reader';
            f.elements.namedItem('ytf_fields[f3]').value='Contact only';
        }
    };
    for (const f of [single,mixed,fallback]) {
        check(f && f.dataset.ytfContact==='live' && !button(f).disabled,'live submit enabled');
        check(f.action instanceof HTMLInputElement && f.getAttribute('action')==='/wp-admin/admin-ajax.php','WordPress action shadowing');
        check(status(f).getAttribute('role')==='status' && status(f).getAttribute('aria-live')==='polite','live region');
        check(email(f).required,'required email');
    }
    for (const f of [single,mixed]) {
        const consent=box(f);
        check(consent && !consent.checked && consent.required===(f===single),'unchecked consent with correct requirement');
        const notice=document.getElementById(consent.getAttribute('aria-describedby'));
        check(notice && f.contains(notice) && notice.textContent.includes('Dutch news <example>') &&
            notice.textContent.includes(f===single?'confirm your subscription by email':'confirm by email'),'form-specific accessible consent notice');
    }
    check(!form('absent-subscribe') && !box(fallback) && fallback.textContent.includes('Newsletter signup is unavailable.'),'missing notice');
    results.push('preset requirements and accessible notices');
    fill(single);
    button(single).click();
    check(box(single).validity.valueMissing && !single.checkValidity() && !requests.length,'standalone consent required');
    results.push('unchecked standalone blocked before request');

    async function submit(f,checked,response,expected,style,code=200) {
        const start=requests.length;
        fill(f);
        if (checked) box(f).click();
        check(f.checkValidity(),'fixture valid');
        button(f).click();
        check(f.dataset.busy==='1' && button(f).getAttribute('aria-disabled')==='true','busy');
        button(f).click();
        check(requests.length===start+1,'duplicate guard');
        const {url,options}=requests[start];
        check(url==='/wp-admin/admin-ajax.php' && options.method==='POST' && options.credentials==='same-origin','AJAX endpoint');
        const body=options.body;
        check(body instanceof URLSearchParams && body.get('action')==='ytf_subscription' && body.get('token')==='opaque-ticket','action and ticket');
        const values=[...body].filter(([k])=>k.startsWith('ytf_fields['));
        const fields=f===single ? [['ytf_fields[f1]','reader@example.invalid']] :
            [['ytf_fields[f1]','Test Reader'],['ytf_fields[f2]','reader@example.invalid'],['ytf_fields[f3]','Contact only']];
        if (checked) fields.push([f===single?'ytf_fields[f2]':'ytf_fields[f4]','1']);
        check(JSON.stringify(values)===JSON.stringify(fields),'independent field payload '+JSON.stringify(values));
        release(response,code);
        for(let i=0; i<60 && f.dataset.busy; i++) await new Promise(r=>setTimeout(r,5));
        check(!f.dataset.busy && !button(f).disabled && !button(f).hasAttribute('aria-disabled'),'button restored');
        check(status(f).textContent===expected,'expected '+expected+', saw '+status(f).textContent);
        check(status(f).classList.contains('uk-text-'+style),'feedback severity');
        check(requests.length===start+1,'no replay');
        if (response.success) check(!email(f).value && (!box(f) || !box(f).checked),'success resets values and consent');
        else check(email(f).value==='reader@example.invalid','keep email on error');
    }
    const signup='If your newsletter request is eligible, you will need to confirm it by email.';
    const sent='Your contact message was sent.';
    const unavailable='Newsletter signup is unavailable. Please reload the page or contact the site owner.';
    const received=(contact,subscription='received')=>({success:true,data:{code:'newsletter',contact,subscription}});
    await submit(single,true,received('none'),signup,'success');
    check(!status(mixed).textContent,'isolated status');
    results.push('standalone confirmation and reset');
    for (const f of [mixed,fallback]) {
        await submit(f,false,{success:true,data:{code:'sent'}},'Thank you. Your message has been sent.','success');
    }
    results.push('contact without opt-in and without a notice');
    await submit(mixed,true,received('sent'),sent+' '+signup,'success');
    await submit(mixed,true,received('failed'),'Your contact message could not be sent. '+signup,'warning');
    await submit(mixed,true,received('partial'),'Your contact message was received, but a follow-up action failed. Please do not resend it. '+signup,'warning');
    await submit(mixed,true,received('sent','unavailable'),sent+' '+unavailable,'warning');
    await submit(mixed,true,received('sent','uncertain'),sent+' We could not verify your newsletter request. Please contact the site owner before trying again.','warning');
    results.push('separate contact and newsletter outcomes across five response combinations');
    await submit(single,true,received('none','unavailable'),unavailable,'warning');
    await submit(single,true,{success:false,data:{code:'token'}},'This form has changed or expired. Please reload the page.','danger',403);
    await submit(mixed,true,{success:false,data:{code:'unexpected'}},'We could not verify the submission. Please contact the site owner before trying again.','danger',502);
    results.push('unavailable service, expired token and ambiguous server errors');
    results.push(requests.length+' intercepted requests with correct routing, field mapping and no duplicates');
    return results;
}

const fixture=`<!doctype html><html lang="en"><meta charset="utf-8">
<meta http-equiv="Content-Security-Policy" content="default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; form-action 'none'">
<style>${fs.readFileSync('yt-forms/assets/signup.css','utf8')}</style>
<body>${renderFixtures()}<script>${fs.readFileSync('yt-forms/assets/contact.js','utf8')}</script>`;
const html=`${fixture}
<script>document.addEventListener('DOMContentLoaded',async()=>{
    try {document.title='FINISH '+(await (${exercise.toString()})()).join(' | ');}
    catch (e) {document.title='FAIL '+e.message;}
});</script></body></html>`;

async function checkLayout(page) {
    await page.setContent(fixture + '</body></html>');
    await page.evaluate(()=>{
        window.attempts=0;
        window.fetch=()=>{window.attempts++;return Promise.reject(new Error('Unexpected request'));};
        document.addEventListener('submit',e=>{window.attempts++;e.preventDefault();},true);
    });
    const section=page.locator('#live-subscribe');
    const form=section.locator('form.ytf-signup');
    const box=form.getByRole('checkbox');
    const label=form.locator('label:has(input[type=checkbox]) span');
    const summary=form.locator('details > summary');
    const notice=form.locator('.ytf-signup-notice');
    const policy=notice.getByRole('link',{name:'Privacy policy'});
    const fits=()=>section.evaluate(container=>{
        const bounds=container.getBoundingClientRect();
        return container.scrollWidth<=container.clientWidth &&
            [...container.querySelectorAll('input[type=email],input[type=checkbox],button,summary,details[open] a')].every(el=>{
                const r=el.getBoundingClientRect();
                return r.width>0 && r.left>=bounds.left && r.right<=bounds.right;
            });
    });
    for (const [width,wide] of [[720,true],[280,false]]) {
        // Keep the viewport fixed so a narrow footer column also exercises container sizing.
        await section.evaluate((container,w)=>{container.style.width=w+'px';},width);
        const input=await form.getByRole('textbox',{name:'Email address'}).boundingBox();
        const button=await form.getByRole('button',{name:'Subscribe'}).boundingBox();
        const consent=await box.boundingBox();
        assert.ok(input && button && consent && await fits(),'visible controls fit the signup column');
        assert.ok(consent.y>=input.y+input.height,'consent follows the email field');
        if (wide) {
            assert.ok(button.x>=input.x+input.width && button.y<input.y+input.height && input.y<button.y+button.height,
                'wide layout places the button beside the email field');
        } else {
            assert.ok(button.y>=consent.y+consent.height,'narrow layout stacks the button below consent');
        }
        assert.equal(await notice.isVisible(),false);
        assert.equal(await box.isChecked(),false);
        await summary.press('Enter');
        assert.ok(await notice.isVisible() && await policy.isVisible() && await fits(),'expanded details fit the column');
        assert.match(await notice.innerText(),/Dutch updates <weekly>.*A & B[\s\S]*Dutch news <example>[\s\S]*Second line[\s\S]*confirm your subscription by email/);
        assert.equal(await policy.getAttribute('href'),'https://example.invalid/privacy/');
        assert.equal(await box.isChecked(),false);
        await summary.press('Space');
        assert.equal(await notice.isVisible(),false);
        assert.equal(await box.isChecked(),false);
        if (wide) await label.click(); else await label.tap();
        assert.equal(await box.isChecked(),true);
        await label.click();
        assert.equal(await box.isChecked(),false);
        assert.equal(await page.evaluate(()=>window.attempts),0);
        console.log('PASS '+(wide?'Wide':'Narrow')+' signup fits, keyboard details and privacy stay separate from consent, no request');
    }
    const mixed=page.locator('#live-mixed form');
    assert.equal(await mixed.locator('details,.ytf-signup-grid').count(),0);
    assert.ok(await mixed.getByText('Dutch news <example>',{exact:false}).isVisible());
    assert.equal(await mixed.getByRole('checkbox').isChecked(),false);
    console.log('PASS Mixed form keeps its inline notice and independent checkbox');
}

async function run() {
    if (process.argv.includes('--html')) {process.stdout.write(html);return;}
    const {chromium}=require('playwright');
    const browser=await chromium.launch({headless:true,...(process.env.CHROMIUM_PATH?{executablePath:process.env.CHROMIUM_PATH}:{})});
    try {
        const page=await browser.newPage({offline:true});
        const errors=[];
        page.on('pageerror',e=>errors.push(e.message));
        await page.setContent(html);
        await page.waitForFunction(()=>/^(FINISH|FAIL) /.test(document.title),null,{timeout:30000});
        assert.deepEqual(errors,[]);
        const result=await page.title();
        assert.ok(result.startsWith('FINISH '),result);
        for (const line of result.slice(7).split(' | ')) console.log('PASS '+line);
        const layout=await browser.newPage({offline:true,hasTouch:true});
        layout.on('pageerror',e=>errors.push(e.message));
        await checkLayout(layout);
        assert.deepEqual(errors,[]);
    } finally {await browser.close();}
}
run().catch(err=>{console.error(err);process.exitCode=1;});
