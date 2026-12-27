/* YT Forms: YOOtheme Pro 5.0.58+ editor adapter. */
(function () {
    'use strict';
    let ready = false;
    let locale={};
    try {
        const node=document.getElementById && document.getElementById('ytf-editor-locale');
        if (node) locale=JSON.parse(node.textContent)||{};
    } catch (_) {}
    const tr=(key,kind='ui')=>locale[kind] && typeof locale[kind][key]==='string' ? locale[kind][key] : key;
    const formsTitle=tr('Forms');
    const canAddNewsletter = builder => builder.types && builder.types.ytf_subscription
        && builder.types.ytf_field && window.crypto && typeof window.crypto.getRandomValues === 'function';
    function identifier() {
        const bytes = window.crypto.getRandomValues(new Uint8Array(16));
        return Array.from(bytes, n => n.toString(16).padStart(2,'0')).join('');
    }
    function makeField(builder, props) {
        const child = builder.make('ytf_field');
        child.props = {...child.props, ...props};
        return child;
    }
    function newsletterFields(builder, mixed) {
        const field = props => makeField(builder, props);
        const email = field({label:tr('Email address','content'),field_type:'email',required:true});
        const consent = field({label:tr('I would like to receive this newsletter.','content'),
            field_type:'checkbox',required:!mixed});
        return mixed ? [
            field({label:tr('Name','content'),field_type:'text',required:true}), email,
            field({label:tr('Message','content'),field_type:'textarea',required:true}), consent
        ] : [email,consent];
    }
    // The Elements tab creates nodes with the builder's canonical defaults.
    // Only initialize empty, newly inserted forms. Do not edit imported or configured nodes.
    function localizeNewForm(node, builder, Vue) {
        if (!['ytf_contact','ytf_form','ytf_subscription'].includes(node?.type)
            || !node.props || node.children?.length) return;
        const defaults = builder?.types?.[node.type]?.defaults;
        if (!defaults || Object.keys(node.props).some(key => node.props[key] !== defaults[key])) return;
        const fields = ['mail_subject','name_label','email_label','subject_label','message_label',
            'button_label','consent_text','success_message','error_message','confirmation_subject','confirmation_body'];
        for (const key of fields) {
            const value = defaults[key];
            if (typeof value !== 'string') continue;
            const translated = tr(value,'content');
            if (translated !== value) Vue.set(node.props, key, translated);
        }
    }
    const ContactTab = {
        name: 'YTFContactTab',
        props: {builder: {type: Object, required: true}},
        methods: {
            choose(preset) {
                const newsletter = preset === 'subscribe' || preset === 'mixed';
                if (newsletter && !canAddNewsletter(this.builder)) return;
                const node = this.builder.make(newsletter ? 'ytf_subscription' : 'ytf_form');
                const field = props => makeField(this.builder, props);
                // Set localized text explicitly only on newly created presets.
                // Keep server defaults and all saved form content unchanged.
                const defaults={mail_subject:'Website form submission',button_label:'Send message',
                    success_message:'Thank you. Your message has been sent.',
                    error_message:'Your message could not be sent. Please try again later.',
                    confirmation_subject:'Thank you for your message',
                    confirmation_body:'We have received your message and will respond as soon as possible.'};
                for (const [key,value] of Object.entries(defaults)) {
                    const localized=tr(value,'content');
                    if (localized!==value) node.props[key]=localized;
                }
                if (newsletter) {
                    const mixed = preset === 'mixed';
                    Object.assign(node.props, {
                        newsletter_key:identifier(),
                        newsletter_mode:preset,newsletter_target:'',
                        newsletter_email:mixed ? 'f2' : 'f1',newsletter_consent:mixed ? 'f4' : 'f2',
                        button_label:tr(mixed ? 'Send message' : 'Subscribe','content')
                    });
                    node.children = newsletterFields(this.builder, mixed);
                } else if (preset === 'contact') {
                    node.children = [
                        {label:tr('Name','content'),field_type:'text',required:true,field_width:'1-2'},
                        {label:tr('Email address','content'),field_type:'email',required:true,field_width:'1-2'},
                        {label:tr('Subject','content'),field_type:'text'},
                        {label:tr('Message','content'),field_type:'textarea',required:true}
                    ].map(field);
                    node.props.mail_subject = tr('Website contact form','content');
                }
                this.$emit('resolve', node);
            }
        },
        render(h) {
            const type = this.builder.types && this.builder.types.ytf_form;
            if (!type || !this.builder.types.ytf_field) {
                return h('p', {attrs: {role: 'alert'}}, tr('Form Builder is unavailable. Check the YT Forms plugin and reload the builder.'));
            }
            const card = (name, description, preset) => h('button', {class:'uk-button uk-button-default',style:{padding:'18px',textAlign:'left',textTransform:'none',lineHeight:'1.5',whiteSpace:'normal'},attrs:{type:'button'},on:{click: () => this.choose(preset)}}, [
                h('img', {attrs:{src:type.icon,alt:'',width:'36',height:'36'}}),
                h('strong', {style:{display:'block',marginTop:'8px'}}, name),
                h('span', {style:{display:'block',fontWeight:'normal',marginTop:'4px'}}, description)
            ]);
            return h('section', {attrs: {'aria-label': formsTitle}}, [
                h('h2', {class: 'uk-modal-title uk-margin-small-bottom'}, formsTitle),
                h('div', {style: {display:'grid', gridTemplateColumns:'repeat(auto-fill,minmax(210px,250px))',gap:'16px'}}, [
                    card(tr('Blank Form'),tr('Start with an empty form and add your own fields.'),'blank'),
                    card(tr('Contact Form'),tr('Start with name, email, subject and message. Edit or reorder any field.'),'contact'),
                    ...(canAddNewsletter(this.builder) ? [
                        card(tr('Newsletter Subscription'),tr('Collect newsletter requests for one YT News list. Each visitor must confirm by email.'),'subscribe'),
                        card(tr('Contact + Newsletter'),tr('Send a contact message and offer a separate, optional newsletter signup.'),'mixed')
                    ] : [])
                ])
            ]);
        }
    };
    function newsletterEditor(bus, Vue) {
        const standalone = node => node?.type === 'ytf_subscription' && node.props?.newsletter_mode === 'subscribe';
        const empty = node => !node.children || (Array.isArray(node.children) && !node.children.length);
        const missingKey = node => node.props.newsletter_key == null || node.props.newsletter_key === '';
        function initialize(builder, node) {
            if (missingKey(node)) Vue.set(node.props, 'newsletter_key', identifier());
            if (empty(node)) {
                Vue.set(node, 'children', newsletterFields(builder, false));
                Vue.set(node.props, 'newsletter_email', 'f1');
                Vue.set(node.props, 'newsletter_consent', 'f2');
            }
        }
        // The default Elements tab creates a bare container. It doesn't use our Forms presets.
        bus.on('addNode', (event, builder) => {
            const node = event.result;
            localizeNewForm(node, builder, Vue);
            if (standalone(node) && missingKey(node) && !node.props.newsletter_target
                && empty(node) && canAddNewsletter(builder)) initialize(builder, node);
        }, -10);

        const config = window.ytfNewsletter;
        if (!config?.saveUrl || !config.nonce) return;
        const panels = new WeakSet();
        const pending = new Map();
        const pageId = () => window.yootheme?.store?.usePreviewStore?.()?.data?.page?.id;
        const notify = (message, status) => window.yootheme?.uikit?.notify?.(tr(message), status);
        const failed = () => notify('The page was saved, but the newsletter form could not be connected. Check the list and review the form in Settings → Newsletter forms.', 'danger');

        // Opening a panel or loading a saved layout is never an activation request.
        bus.on('prepareFields', ({origin:panel}, fields) => {
            const builder = panel?.builder;
            const item = panel?.node;
            if (builder?.prefix !== 'page#' || !canAddNewsletter(builder)
                || !['ytf_subscription','ytf_field'].includes(item?.type)) return;
            const index = fields.findIndex(field => field.name === 'newsletter_target');
            if (index >= 0 && item.type === 'ytf_subscription') {
                const selector = fields[index];
                if (item.props.newsletter_mode === 'mixed') {
                    fields[index] = {...selector, description:tr('For contact forms, review the recipient and consent settings under Settings → Newsletter forms after publishing.')};
                } else if (item.props.newsletter_target && Object.values(selector.options || {}).includes(item.props.newsletter_target)) {
                    fields[index] = {...selector, description:tr('To reconnect, choose the empty option, then select the mailing list again and save the page.')};
                }
            }
            if (panels.has(panel)) return;
            panels.add(panel);
            panel.$on('change', (value, field) => {
                const node = item.type === 'ytf_field' ? builder.parent(item) : item;
                const page = pageId();
                if (!standalone(node) || !Number.isSafeInteger(page) || page < 1 || field.name === 'newsletter_mode') {
                    pending.delete(node);
                    return;
                }
                const target = node.props.newsletter_target;
                const selection = item === node && field.name === 'newsletter_target';
                if (selection) pending.delete(node);
                if (!/^[1-9][0-9]{0,17}:[a-f0-9]{64}$/.test(target)) return;
                if (selection) {
                    if (value !== target || !Object.values(field.options || {}).includes(target)) return;
                    // Re-selecting the same list must still enable Save, even on an old form.
                    initialize(builder, node);
                    Vue.set(node.props, 'newsletter_choice', identifier());
                    notify('Save the published page to connect this newsletter form.', 'primary');
                } else if (pending.has(node)) {
                    return; // Keep the explicit choice across subsequent edits.
                }
                const key = node.props.newsletter_key;
                if (!/^[0-9a-f]{32}$/.test(key)) return;
                const intent = selection ? {choice:node.props.newsletter_choice} : {refresh:'1'};
                pending.set(node, {builder, page, key, target, intent});
            });
        }, -10);

        async function connect(data) {
            try {
                const response = await fetch(config.saveUrl, {
                    method:'POST', mode:'same-origin', credentials:'same-origin', cache:'no-store', redirect:'error',
                    body:new URLSearchParams({action:'ytf_newsletter_save', nonce:config.nonce, ...data})
                });
                if (!response.ok || (await response.json())?.success !== true) return failed();
                notify('Newsletter form connected.', 'success');
            } catch (_) { failed(); }
        }
        bus.on('savedPage', (event, reply) => {
            const hash = reply?.collision?.contentHash;
            for (const [node, {builder, page, key, target, intent}] of pending) {
                pending.delete(node);
                if (page !== reply?.id || page !== pageId() || !/^[0-9a-f]{32}$/.test(hash)
                    || !standalone(node) || node.props.newsletter_target !== target
                    || node.props.newsletter_key !== key || (intent.choice && intent.choice !== node.props.newsletter_choice)) continue;
                const matches = Array.from(builder.all()).filter(n => n.type === 'ytf_subscription' && n.props?.newsletter_key === key);
                if (!matches.includes(node)) continue;
                if (matches.length !== 1) {
                    notify('This newsletter form is duplicated. Add a new form and choose its list.', 'danger');
                    continue;
                }
                connect({page, hash, key, target, ...intent});
            }
        });
    }
    function register() {
        if (ready) return;
        const bus = window.Vue && window.Vue.events;
        if (!bus || typeof bus.on !== 'function') return;
        if (typeof window.Vue.set === 'function') newsletterEditor(bus, window.Vue);
        bus.on('elementsModalTabs', event => {
            const prior = event && event.result;
            if (prior !== undefined && !Array.isArray(prior)) return;
            const tabs = prior || [];
            if (tabs.some(tab => tab && (tab.name === formsTitle || tab.name === 'Forms'))) return;
            return [{name:formsTitle,component:ContactTab}, ...tabs];
        }, -1000);
        ready = true;
    }
    register();
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', register, {once:true});
})();
