/* The dedicated type is the only way to insert a subscription preset. No browser or external calls. */
'use strict';
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
let tabs, emitted;
const dictionary = {
    ui:{'Newsletter Subscription':'Nieuwsbriefaanmelding','Contact + Newsletter':'Contact en nieuwsbrief'},
    content:{'Email address':'E-mailadres','Subscribe':'Aanmelden','Send message':'Verzenden','Message':'Bericht',
        'I would like to receive this newsletter.':'Ik wil deze nieuwsbrief ontvangen.'}
};
const window = {crypto:require('node:crypto').webcrypto,Vue:{events:{on:(name,fn)=>{tabs=fn;}}}};
const document = {readyState:'complete',getElementById:()=>({textContent:JSON.stringify(dictionary)})};
vm.runInNewContext(fs.readFileSync('yt-forms/assets/editor.js','utf8'),{window,document});
const component = tabs({result:[]})[0].component;
const builder = {types:{ytf_form:{icon:'test.svg'},ytf_field:{},ytf_subscription:{}},
    make:type=>({type,props:{field_width:'1-1'},children:[]})};
const instance = {builder,$emit:(event,node)=>{assert.equal(event,'resolve');emitted=node;}};
instance.choose=component.methods.choose.bind(instance);
const h=(tag,props,children)=>({tag,props,children});
const cards=()=>component.render.call(instance,h).children[1].children;
const choose=index=>{cards()[index].props.on.click();return emitted;};
assert.equal(cards().length,4);
assert.equal(cards()[2].children[1].children,'Nieuwsbriefaanmelding');
assert.equal(cards()[3].children[1].children,'Contact en nieuwsbrief');
const plain=choose(1);
assert.equal(plain.type,'ytf_form');
assert.ok(!Object.hasOwn(plain.props,'newsletter_key'));
console.log('PASS ordinary contact stays separate and the newsletter cards use editor translations');
const single=choose(2);
assert.equal(single.type,'ytf_subscription');
assert.match(single.props.newsletter_key,/^[0-9a-f]{32}$/);
assert.notEqual(single.props.newsletter_key,choose(2).props.newsletter_key);
assert.equal(single.props.newsletter_target,'');
assert.equal(single.props.newsletter_mode,'subscribe');
assert.equal(single.props.button_label,'Aanmelden');
assert.equal(single.props.newsletter_email,'f1');
assert.equal(single.props.newsletter_consent,'f2');
assert.deepEqual(Array.from(single.children,f=>f.props.label),['E-mailadres','Ik wil deze nieuwsbrief ontvangen.']);
assert.deepEqual(Array.from(single.children,f=>f.props.field_type),['email','checkbox']);
assert.ok(single.children.every(f=>f.type==='ytf_field' && f.props.required===true && !f.props.checked));
console.log('PASS fresh keys, no list selected, localized subscription fields and required unchecked consent');
const mixed=choose(3);
assert.equal(mixed.type,'ytf_subscription');
assert.equal(mixed.props.newsletter_mode,'mixed');
assert.notEqual(mixed.props.newsletter_key,single.props.newsletter_key);
assert.equal(mixed.props.newsletter_email,'f2');
assert.equal(mixed.props.newsletter_consent,'f4');
assert.equal(mixed.props.button_label,'Verzenden');
assert.deepEqual(Array.from(mixed.children,f=>f.props.field_type),['text','email','textarea','checkbox']);
assert.equal(mixed.children[1].props.required,true);
assert.equal(mixed.children[3].props.required,false);
assert.ok(!mixed.children[3].props.checked);
console.log('PASS contact mode uses a separate optional signup checkbox and required email');
delete window.crypto;
assert.equal(cards().length,2);
emitted=null;
instance.choose('subscribe');
assert.equal(emitted,null);
assert.equal(choose(0).type,'ytf_form');
console.log('PASS unavailable newsletter insertion leaves both ordinary presets working');
