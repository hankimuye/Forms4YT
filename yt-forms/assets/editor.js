/* YT Forms: YOOtheme Pro 5.0.58/5.0.59 editor adapter. */
(function () {
    'use strict';
    let ready = false;
    const ContactTab = {
        name: 'YTFContactTab',
        props: {builder: {type: Object, required: true}},
        methods: {
            choose(preset) {
                const node = this.builder.make('ytf_form');
                if (preset === 'contact') {
                    node.children = [
                        {label:'Name',field_type:'text',required:true,field_width:'1-2'},
                        {label:'Email address',field_type:'email',required:true,field_width:'1-2'},
                        {label:'Subject',field_type:'text'},
                        {label:'Message',field_type:'textarea',required:true}
                    ].map(props => {
                        const field = this.builder.make('ytf_field');
                        field.props = {...field.props, ...props};
                        return field;
                    });
                    node.props.mail_subject = 'Website contact form';
                }
                this.$emit('resolve', node);
            }
        },
        render(h) {
            const type = this.builder.types && this.builder.types.ytf_form;
            if (!type || !this.builder.types.ytf_field) {
                return h('p', {attrs: {role: 'alert'}}, 'Form Builder is unavailable. Check the YT Forms plugin and reload the builder.');
            }
            const card = (name, description, preset) => h('button', {class:'uk-button uk-button-default',style:{padding:'18px',textAlign:'left',textTransform:'none',lineHeight:'1.5',whiteSpace:'normal'},attrs:{type:'button'},on:{click: () => this.choose(preset)}}, [
                h('img', {attrs:{src:type.icon,alt:'',width:'36',height:'36'}}),
                h('strong', {style:{display:'block',marginTop:'8px'}}, name),
                h('span', {style:{display:'block',fontWeight:'normal',marginTop:'4px'}}, description)
            ]);
            return h('section', {attrs: {'aria-label': 'Forms'}}, [
                h('h2', {class: 'uk-modal-title uk-margin-small-bottom'}, 'Forms'),
                h('div', {style: {display:'grid', gridTemplateColumns:'repeat(auto-fill,minmax(210px,250px))',gap:'16px'}}, [
                    card('Blank Form','Start with an empty form and add your own fields.','blank'),
                    card('Contact Form','Start with name, email, subject and message. Edit or reorder any field.','contact')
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
            if (tabs.some(tab => tab && tab.name === 'Forms')) return;
            return [{name:'Forms',component:ContactTab}, ...tabs];
        }, -1000);
        ready = true;
    }
    register();
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', register, {once:true});
})();
