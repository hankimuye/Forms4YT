/* YT Forms: YOOtheme Pro 5.0.58 editor adapter. */
(function () {
    'use strict';
    let ready = false;
    const ContactTab = {
        name: 'YTFContactTab',
        props: {builder: {type: Object, required: true}},
        render(h) {
            const type = Object.values(this.builder.types || {}).find(item => item && item.name === 'ytf_contact');
            if (!type || type.name !== 'ytf_contact') {
                return h('p', {attrs: {role: 'alert'}}, 'Contact Form is unavailable. Check the YT Forms plugin and reload the builder.');
            }
            return h('section', {attrs: {'aria-label': 'Forms'}}, [
                h('h2', {class: 'uk-modal-title uk-margin-small-bottom'}, 'Forms'),
                h('div', {style: {display:'grid', gridTemplateColumns:'repeat(auto-fill,minmax(210px,250px))',gap:'16px'}}, [
                    h('button', {class:'uk-button uk-button-default',style:{padding:'18px',textAlign:'left',textTransform:'none',lineHeight:'1.5',whiteSpace:'normal'},attrs:{type:'button'},on:{click: () => this.$emit('resolve', this.builder.make('ytf_contact'))}}, [
                        h('img', {attrs:{src:type.icon,alt:'',width:'36',height:'36'}}),
                        h('strong', {style:{display:'block',marginTop:'8px'}}, 'Contact Form'),
                        h('span', {style:{display:'block',fontWeight:'normal',marginTop:'4px'}}, 'Name, email, subject and message. Sends to an email address.')
                    ])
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
