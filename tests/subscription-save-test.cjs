/* Isolated newsletter editor contract. No theme, network, WordPress, or live lists required. */
'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const handlers = new Map(), notices = [], calls = [];
const Vue = {
    set(obj, key, value) { obj[key] = value; },
    events:{on(name, callback) { handlers.set(name, callback); }}
};
const invoke = (name, ...args) => handlers.get(name)(...args);
const target = '7:' + 'a'.repeat(64);
const page = {id:17};
const hash = 'b'.repeat(32);
const window = {
    Vue, crypto:require('node:crypto').webcrypto,
    ytfNewsletter:{saveUrl:'https://example.invalid/ajax', nonce:'fixture'},
    yootheme:{
        uikit:{notify:(text, status) => notices.push([text, status])},
        store:{usePreviewStore:() => ({data:{page}})}
    }
};
const document = {readyState:'complete', getElementById:() => null};
let ok = true;
const fetch = async (url, opts) => {
    calls.push({url, opts, data:Object.fromEntries(opts.body)});
    return {ok, json:async () => ({success:ok})};
};
vm.runInNewContext(fs.readFileSync('yt-forms/assets/editor.js','utf8'), {window,document,fetch,URLSearchParams});
const forms = [];
const builder = {
    types:{ytf_subscription:{}, ytf_field:{}}, prefix:'page#',
    make:type=>({type,props:{}}),
    parent:item=>forms.find(form => form.children?.includes(item)),
    all:()=>forms
};
const bare = () => ({type:'ytf_subscription',props:{newsletter_mode:'subscribe', newsletter_target:''}});
function edit(node) {
    let change;
    const origin = {builder,node,$on(event, fn) {
        assert.equal(event,'change');
        assert.equal(change,undefined, 'panel listener registered only once');
        change = fn;
    }};
    const source = Object.freeze({name:'newsletter_target',description:'Default',options:{Empty:'',Weekly:target}});
    for (let i=0; i<2; ++i) {
        const fields = [source];
        invoke('prepareFields', {origin}, fields);
        if (node.props.newsletter_mode==='mixed') assert.match(fields[0].description,/review the recipient/);
        else if (node.props.newsletter_target) assert.match(fields[0].description,/To reconnect/);
        assert.equal(source.description,'Default');
    }
    return (value, name='newsletter_target') => {
        node.props[name] = value;
        change(value,{name,options:{Empty:'',Weekly:target}});
    };
}
async function save(id=page.id) {
    invoke('savedPage', {}, {id,collision:{contentHash:hash}});
    await new Promise(resolve => setImmediate(resolve));
}
(async () => {
    const fresh = bare();
    invoke('addNode', {result:fresh}, builder);
    assert.match(fresh.props.newsletter_key,/^[a-f0-9]{32}$/);
    assert.deepEqual(Array.from(fresh.children, child => child.props.field_type), ['email','checkbox']);
    assert(fresh.children.every(child => child.props.required === true));
    const old = bare();
    old.props.newsletter_target = target;
    forms.push(old);
    const choose = edit(old);
    await save();
    assert.equal(calls.length,0);
    assert.equal(old.children,undefined);
    choose('');
    choose(target);
    assert.equal(old.children.length,2);
    const key = old.props.newsletter_key, choice = old.props.newsletter_choice;
    assert.match(key,/^[a-f0-9]{32}$/);
    assert.match(choice,/^[a-f0-9]{32}$/);
    const label = edit(old.children[0]);
    label('Address','label');
    assert.equal(calls.length,0);
    await save();
    assert.equal(calls.length,1);
    assert.equal(calls[0].url,window.ytfNewsletter.saveUrl);
    assert.equal(calls[0].opts.method,'POST');
    assert.equal(calls[0].opts.mode,'same-origin');
    assert.equal(calls[0].opts.redirect,'error');
    assert.deepEqual(calls[0].data,{action:'ytf_newsletter_save',nonce:'fixture',page:'17',hash,key,target,choice});
    assert.equal(notices.at(-1)[1],'success');
    await save();
    assert.equal(calls.length,1,'choice is consumed once');
    label('Another label','label');
    await save();
    assert.deepEqual(calls.at(-1).data,{action:'ytf_newsletter_save',nonce:'fixture',page:'17',hash,key,target,refresh:'1'});
    choose('');
    choose(target);
    assert.notEqual(choice,old.props.newsletter_choice);
    assert.equal(old.props.newsletter_key,key);
    assert.equal(old.children[0].props.label,'Another label');
    ok = false;
    await save();
    assert.equal(calls.length,3);
    assert.equal(notices.at(-1)[1],'danger');
    choose(target);
    forms.push(structuredClone(old));
    await save();
    assert.match(notices.at(-1)[0],/duplicated/);
    forms.pop();
    choose(target);
    await save(18);
    choose(target);
    choose('');
    await save();
    choose(target);
    old.props.newsletter_mode='mixed';
    await save();
    edit(old)(target);
    await save();
    old.props.newsletter_mode='subscribe';
    choose(target);
    forms[0]=structuredClone(old);
    await save();
    assert.equal(calls.length,3,'no activation after copying, duplicate, page change, cleared target or mixed mode');
    console.log('PASS native subscriptions, legacy reconnection, explicit selection, refresh-only edits, errors and stale forms');
})().catch(error => {console.error(error);process.exitCode=1;});
