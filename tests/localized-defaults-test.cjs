/* Exercise both insertion paths without connecting a list or saving a page. */
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const script = fs.readFileSync('yt-forms/assets/editor.js', 'utf8');
const privacy = 'I agree to the processing of my information to respond to my message.';
const optIn = 'I would like to receive this newsletter.';
const defaults = {button_label:'Send message', mail_subject:'Website form submission'};
const fixture = {
    editor: {
        ui:{Forms:'Formulare'},
        content:{Name:'Nome', 'Send message':'Enviar mensagem', Subscribe:'Assinar',
            'Email address':'Endereço de e-mail', [optIn]:'Gostaria de receber esta newsletter.',
            [privacy]:'Concordo com o tratamento dos meus dados para que possam responder à minha mensagem.',
            'Website contact form':'Formulário de contato do site'}
    },
    elements: {
        ytf_contact:{defaults:{...defaults, name_label:'Name', consent_text:privacy}},
        ytf_form:{defaults},
        ytf_subscription:{defaults:{...defaults, newsletter_mode:'subscribe', newsletter_key:'',
            newsletter_target:'', button_label:'Subscribe'}},
        ytf_field:{defaults:{field_type:'text', label:'Novo campo'}}
    }
};

function exercise({editor, elements}) {
    const handlers = {};
    const window = {
        Vue:{events:{on:(name, fn)=>{handlers[name]=fn;}}, set:(obj,k,v)=>{obj[k]=v;}},
        crypto:require('node:crypto').webcrypto
    };
    const document = {readyState:'complete', getElementById:()=>({textContent:JSON.stringify(editor)})};
    vm.runInNewContext(script, {window,document});
    const text = key => editor.content[key] ?? key;
    const original = JSON.stringify(elements);
    const builder = {
        types:elements,
        make(type) {
            const props = {...elements[type].defaults};
            for (const [k,v] of Object.entries(elements[type].fields || {})) {
                if (v && Object.hasOwn(v,'default') && !(k in props)) props[k] = v.default;
            }
            return {type,props,children:[]};
        }
    };
    const insert = node => {handlers.addNode({result:node},builder); return node;};
    const contact = insert(builder.make('ytf_contact'));
    assert.equal(contact.props.name_label,text('Name'));
    assert.equal(contact.props.consent_text,text(privacy));
    assert.equal(insert(builder.make('ytf_form')).props.button_label,text('Send message'));
    const subscription = insert(builder.make('ytf_subscription'));
    assert.equal(subscription.props.button_label,text('Subscribe'));
    assert.match(subscription.props.newsletter_key,/^[a-f0-9]{32}$/);
    assert.deepEqual(Array.from(subscription.children,f=>f.props.label),[text('Email address'),text(optIn)]);
    assert.equal(subscription.props.newsletter_email,'f1');
    assert.equal(subscription.props.newsletter_consent,'f2');
    const custom = builder.make('ytf_contact');
    custom.props.name_label = 'Saved name';
    for (const node of [custom,subscription,{type:'headline',props:{button_label:'Send message'}}]) {
        const before = JSON.stringify(node);
        assert.equal(JSON.stringify(insert(node)),before);
    }
    const [tab] = handlers.elementsModalTabs({result:[]});
    assert.equal(tab.name,editor.ui.Forms);
    for (const preset of ['blank','contact','subscribe','mixed']) {
        let saved;
        tab.component.methods.choose.call({builder,$emit:(event,node)=>{saved=node;}},preset);
        insert(saved);
        assert.equal(saved.props.button_label,text(preset==='subscribe'?'Subscribe':'Send message'));
        if (preset==='contact') assert.equal(saved.props.mail_subject,text('Website contact form'));
        if (preset==='mixed' || preset==='subscribe') {
            assert.equal(saved.props.newsletter_target,'');
            const mixed = preset==='mixed';
            const check = saved.children[mixed?3:1].props;
            assert.equal(check.label,text(optIn));
            assert.equal(check.required,!mixed);
            assert.equal(saved.props.newsletter_email,mixed?'f2':'f1');
            assert.equal(saved.props.newsletter_consent,mixed?'f4':'f2');
        }
    }
    assert.equal(JSON.stringify(elements),original);
}

exercise(fixture);
// Optionally replay local serialized builder types and dictionaries for other locale pairs.
for (const path of process.argv.slice(2)) exercise(JSON.parse(fs.readFileSync(path,'utf8')));
console.log('PASS site language on Elements and Forms tabs, saved labels, newsletter mappings and optional consent');
