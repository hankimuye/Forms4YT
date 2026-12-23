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
        && window.crypto && typeof window.crypto.getRandomValues === 'function';
    const ContactTab = {
        name: 'YTFContactTab',
        props: {builder: {type: Object, required: true}},
        methods: {
            choose(preset) {
                const newsletter = preset === 'subscribe' || preset === 'mixed';
                if (newsletter && !canAddNewsletter(this.builder)) return;
                const node = this.builder.make(newsletter ? 'ytf_subscription' : 'ytf_form');
                const field = props => {
                    const child = this.builder.make('ytf_field');
                    child.props = {...child.props, ...props};
                    return child;
                };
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
                    const identifier = new Uint8Array(16);
                    window.crypto.getRandomValues(identifier);
                    Object.assign(node.props, {
                        newsletter_key:Array.from(identifier,n=>n.toString(16).padStart(2,'0')).join(''),
                        newsletter_mode:preset,newsletter_target:'',
                        newsletter_email:mixed ? 'f2' : 'f1',newsletter_consent:mixed ? 'f4' : 'f2',
                        button_label:tr(mixed ? 'Send message' : 'Subscribe','content')
                    });
                    const email = field({label:tr('Email address','content'),field_type:'email',required:true});
                    const consent = field({label:tr('I would like to receive this newsletter.','content'),
                        field_type:'checkbox',required:!mixed});
                    node.children = mixed ? [
                        field({label:tr('Name','content'),field_type:'text',required:true}), email,
                        field({label:tr('Message','content'),field_type:'textarea',required:true}), consent
                    ] : [email,consent];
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
    function register() {
        if (ready) return;
        const bus = window.Vue && window.Vue.events;
        if (!bus || typeof bus.on !== 'function') return;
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
