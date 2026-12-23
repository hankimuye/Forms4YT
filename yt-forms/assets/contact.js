(function () {
    'use strict';
    const translations=new WeakMap();
    function translate(form,key) {
        if (!translations.has(form)) {
            let map={};
            try { map=JSON.parse(form.dataset.ytfMessages || '{}') || {}; } catch (_) {}
            translations.set(form,map);
        }
        const map=translations.get(form);
        return Object.prototype.hasOwnProperty.call(map,key) && typeof map[key]==='string' ? map[key] : key;
    }
    const verification = new WeakMap();
    const turnstileStates=new WeakMap();
    let turnstileLoader=null;
    function loadTurnstile() {
        if (turnstileLoader) return turnstileLoader;
        if (window.turnstile && typeof window.turnstile.render==='function') return Promise.resolve(window.turnstile);
        if (!turnstileLoader) {
            turnstileLoader=new Promise((resolve,reject)=>{
                const script=document.createElement('script');
                script.src='https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
                script.async=true;
                const fail=()=>{clearTimeout(timer);script.remove();reject(new Error('Turnstile unavailable'));};
                const timer=setTimeout(fail,15000);
                script.onerror=fail;
                script.onload=()=>{
                    if (!window.turnstile || typeof window.turnstile.ready!=='function') { fail(); return; }
                    window.turnstile.ready(()=>{clearTimeout(timer);resolve(window.turnstile);});
                };
                document.head.appendChild(script);
            }).catch(error=>{turnstileLoader=null;throw error;});
        }
        return turnstileLoader;
    }
    function turnstileStatus(form,text) {
        const node=form.querySelector('[data-ytf-turnstile-status]');
        if (node) node.textContent=text;
    }
    async function initTurnstile(form) {
        if (form.dataset.ytfSpam!=='turnstile') return null;
        if (turnstileStates.has(form)) return turnstileStates.get(form);
        const box=form.querySelector('[data-ytf-turnstile]');
        if (!box) return null;
        const state={id:null,token:'',api:null,failed:false};
        turnstileStates.set(form,state);
        try {
            state.api=await loadTurnstile();
            state.id=state.api.render(box,{
                sitekey:box.dataset.ytfTurnstile,action:'ytf_submit',cData:box.dataset.ytfCdata,
                theme:'auto',size:'flexible',appearance:'interaction-only','response-field':false,
                'refresh-expired':'auto',
                callback:token=>{state.token=token;state.failed=false;turnstileStatus(form,translate(form,'Verification complete.'));},
                'expired-callback':()=>{state.token='';turnstileStatus(form,translate(form,'Refreshing spam protection…'));},
                'timeout-callback':()=>{state.token='';state.failed=true;turnstileStatus(form,translate(form,'Verification timed out. Please try again.'));},
                'error-callback':()=>{state.token='';state.failed=true;turnstileStatus(form,translate(form,'Verification unavailable. Please try again.'));}
            });
        } catch (_) {
            turnstileStates.delete(form);
            turnstileStatus(form,translate(form,'Could not load Cloudflare Turnstile. Please try again.'));
            return null;
        }
        return state;
    }
    function resetTurnstile(form) {
        const state=turnstileStates.get(form);
        if (!state || state.id===null) return;
        state.token='';state.failed=false;
        turnstileStatus(form,translate(form,'Refreshing spam protection…'));
        try {state.api.reset(state.id);}
        catch (_) {
            try {state.api.remove(state.id);} catch (_) {}
            turnstileStates.delete(form);
            initTurnstile(form).catch(()=>{});
        }
    }
    function protectedForm(form) {
        return ['enhanced','question'].includes(form.dataset.ytfSpam);
    }
    function verificationState(form) {
        if (!verification.has(form)) verification.set(form,{ticket:'',expiresAt:0,readyAt:0,pending:null});
        return verification.get(form);
    }
    function resetVerification(form) {
        if (!protectedForm(form)) return;
        const state=verificationState(form);
        state.ticket=''; state.expiresAt=0; state.readyAt=0;
        const answer=form.querySelector('input[name="ytf_answer"]');
        const label=form.querySelector('[data-ytf-question]');
        if (answer) answer.value='';
        if (label) label.textContent=translate(form,'Security question — focus the form to load');
    }
    async function getVerification(form) {
        const state=verificationState(form);
        if (state.ticket && Date.now()<state.expiresAt) return state;
        if (state.pending) return state.pending;
        const label=form.querySelector('[data-ytf-question]');
        const answer=form.querySelector('input[name="ytf_answer"]');
        if (label) label.textContent=translate(form,'Loading security question…');
        if (answer) answer.value='';
        state.pending=(async()=>{
            const token=form.querySelector('input[name="token"]');
            const endpoint=form.getAttribute('action');
            if (!token || !endpoint) throw new Error('Missing verification endpoint');
            const response=await fetch(endpoint,{method:'POST',credentials:'same-origin',cache:'no-store',
                body:new URLSearchParams({action:form.dataset.ytfSubscription?'ytf_subscription_challenge':'ytf_challenge',token:token.value})});
            const result=await response.json();
            const data=result && result.data;
            if (!response.ok || !result.success || !data || !/^[a-f0-9]{48}$/.test(data.ticket) ||
                !Number.isInteger(data.expires_in) || data.expires_in<60 || !Number.isInteger(data.wait_ms) ||
                data.wait_ms<0 || data.wait_ms>5000 || (label && typeof data.question!=='string')) throw new Error('Verification unavailable');
            state.ticket=data.ticket;
            state.expiresAt=Date.now()+(data.expires_in-30)*1000;
            state.readyAt=Date.now()+data.wait_ms;
            if (label) {
                const operands=data.operands;
                label.textContent=Array.isArray(operands) && operands.length===2 && operands.every(n=>Number.isInteger(n) && n>=1 && n<=9)
                    ? translate(form,'What is {a} + {b}?').replace('{a}',operands[0]).replace('{b}',operands[1]) : data.question;
            }
            return state;
        })();
        try { return await state.pending; }
        catch (error) {
            state.ticket='';
            if (label) label.textContent=translate(form,'Security question unavailable — focus the form to retry');
            throw error;
        } finally { state.pending=null; }
    }
    document.addEventListener('focusin',function(event){
        const form=event.target.closest('form[data-ytf-contact="live"]');
        if (form && protectedForm(form) && form.dataset.busy!=='1') getVerification(form).catch(()=>{});
    });
    function syncConditions(form) {
        const answers = new Map();
        for (const field of form.querySelectorAll('[data-ytf-field]')) {
            const {ytfField:id, ytfType:type, ytfSource:source, ytfOperator:operator, ytfChoice:choice} = field.dataset;
            const sourceValues = answers.get(source) || [];
            const matches = sourceValues.includes(choice);
            const visible = !source || (sourceValues.length > 0 && (operator === 'matches' ? matches : !matches));
            field.hidden = !visible;
            field.classList.toggle('uk-hidden', !visible);
            const controls = Array.from(field.querySelectorAll('input, select, textarea'));
            for (const control of controls) control.disabled = !visible;
            if (!visible) continue;
            if (type === 'checkbox') answers.set(id, [controls[0] && controls[0].checked ? 'Yes' : 'No']);
            else if (type === 'radio' || type === 'checkbox_group') answers.set(id, controls.filter(c => c.checked).map(c => c.value));
            else if (type === 'select') answers.set(id, controls[0] && controls[0].value !== '' ? [controls[0].value] : []);
        }
    }
    function enableForms() {
        document.querySelectorAll('[data-ytf-contact="live"]').forEach(form => {
            syncConditions(form);
            if (form.dataset.ytfSpam==='turnstile') initTurnstile(form).catch(()=>{});
            const button = form.querySelector('button[type="submit"]');
            if (button) button.disabled = false;
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', enableForms, {once:true});
    else enableForms();
    document.addEventListener('change', function (event) {
        const form = event.target.closest('form[data-ytf-contact="live"]');
        if (form) {
            syncConditions(form);
            const group=event.target.closest('[data-ytf-required-group]');
            if (group && group.querySelector && group.querySelector('input[type="checkbox"]:checked') && group.removeAttribute) group.removeAttribute('aria-invalid');
        }
    });
    document.addEventListener('submit', async function (event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('[data-ytf-contact]')) return;
        event.preventDefault();
        if (form.dataset.ytfContact !== 'live' || form.dataset.busy === '1') return;
        syncConditions(form);
        const button = form.querySelector('button[type="submit"]');
        const status = form.querySelector('.ytf-status');
        if (!button || !status) return;
        // A checkbox group is required as a whole; requiring each checkbox
        // individually would force the visitor to select every choice.
        for (const group of form.querySelectorAll('[data-ytf-required-group]')) {
            if (group.closest('[data-ytf-field][hidden]')) continue;
            if (!group.querySelector('input[type="checkbox"]:checked')) {
                if (group.setAttribute) group.setAttribute('aria-invalid','true');
                status.className = 'uk-margin-small-top ytf-status uk-text-danger';
                const legend = group.querySelector('legend');
                status.textContent = translate(form,'Select at least one option: ') + (legend ? legend.textContent.trim() : translate(form,'required field'));
                const first = group.querySelector('input[type="checkbox"]');
                if (first) first.focus();
                return;
            }
            if (group.removeAttribute) group.removeAttribute('aria-invalid');
        }
        const multipart = form.dataset.ytfUploads === '1';
        if (multipart) {
            let bytes=0;
            for (const input of form.querySelectorAll('input[type="file"]:not(:disabled)')) {
                const file=input.files[0];
                if (!file) continue;
                bytes+=file.size;
                if (file.size < 1 || file.size > Number(input.dataset.ytfMaxBytes) || bytes > 5*1024*1024) {
                    status.className='uk-margin-small-top ytf-status uk-text-danger';
                    status.textContent=translate(form,'File is empty or too large. Check the per-file limit and 5 MB total limit.');
                    input.focus();
                    return;
                }
            }
        }
        form.dataset.busy = '1';
        // Retain keyboard focus while the busy guard prevents duplicate submissions.
        if (button.setAttribute) button.setAttribute('aria-disabled','true');
        status.textContent = translate(form,'Sending…');
        status.className = 'uk-margin-small-top ytf-status';
        try {
            // A hidden input named "action" shadows HTMLFormElement.action in browsers.
            // Read the actual HTML attribute; keep the WordPress routing input in the payload.
            const endpoint = form.getAttribute('action');
            if (!endpoint) throw new Error('Missing form endpoint');
            let ticket='';
            if (protectedForm(form)) {
                const previous=verificationState(form).ticket;
                let state;
                try { state=await getVerification(form); }
                catch (_) { status.classList.add('uk-text-danger'); status.textContent=translate(form,'Could not load spam protection. Please try again.'); return; }
                if (form.dataset.ytfSpam==='question' && previous!==state.ticket) {
                    status.textContent=translate(form,'Please answer the new security question and submit again.');
                    const answer=form.querySelector('input[name="ytf_answer"]');
                    if (answer) answer.focus();
                    return;
                }
                ticket=state.ticket;
                const delay=state.readyAt-Date.now();
                if (delay>0) {
                    status.textContent=translate(form,'Verifying…');
                    await new Promise(resolve=>setTimeout(resolve,delay));
                }
            }
            let turnstileToken='';
            if (form.dataset.ytfSpam==='turnstile') {
                const state=await initTurnstile(form);
                if (!state || !state.token) {
                    status.textContent=translate(form,'Please complete the spam verification, then try again.');
                    if (state && state.failed) resetTurnstile(form);
                    else if (state && state.id!==null) {
                        // Allow an in-progress check to finish; auto refresh handles expiration.
                        turnstileStatus(form,translate(form,'Complete the verification before sending.'));
                    }
                    return;
                }
                turnstileToken=state.token;
            }
            const formData=new FormData(form);
            if (turnstileToken) formData.set('ytf_turnstile',turnstileToken);
            if (ticket) formData.set('ytf_challenge',ticket);
            // Do not automatically replay a submission after any response or network error.
            // A consumed/expired ticket requires a fresh challenge.
            const response = await fetch(endpoint, {method: 'POST', credentials: 'same-origin', body: multipart ? formData : new URLSearchParams(formData), cache: 'no-store'});
            let result;
            try { result = await response.json(); } catch (_) { result = null; }
            if (ticket) resetVerification(form);
            if (turnstileToken) resetTurnstile(form);
            if (response.ok && result && result.success === true) {
                form.reset();
                syncConditions(form);
                const data = result.data || {};
                if (data.code === 'newsletter' && form.dataset.ytfSubscription) {
                    const contact = data.contact === 'sent' ? translate(form,'Your contact message was sent.')
                        : data.contact === 'partial' ? translate(form,'Your contact message was received, but a follow-up action failed. Please do not resend it.')
                        : data.contact === 'failed' ? translate(form,'Your contact message could not be sent.') : '';
                    const signup = data.subscription === 'received'
                        ? translate(form,'If your newsletter request is eligible, you will need to confirm it by email.')
                        : data.subscription === 'unavailable'
                            ? translate(form,'Newsletter signup is unavailable. Please reload the page or contact the site owner.')
                            : translate(form,'We could not verify your newsletter request. Please contact the site owner before trying again.');
                    status.classList.add(data.subscription === 'received' && ['none','sent'].includes(data.contact)
                        ? 'uk-text-success' : 'uk-text-warning');
                    status.textContent = [contact,signup].filter(Boolean).join(' ');
                } else if (data.code === 'partial') {
                    status.classList.add('uk-text-warning');
                    status.textContent = translate(form,'Your submission was received, but a follow-up action could not be completed. Please do not submit it again.');
                } else {
                    status.classList.add('uk-text-success');
                    status.textContent = form.dataset.success;
                    if (data.code === 'sent' && typeof data.redirect === 'string' && data.redirect) {
                        try {
                            const destination = new URL(data.redirect, window.location.href);
                            if (destination.origin === window.location.origin && ['http:', 'https:'].includes(destination.protocol)) {
                                window.location.assign(destination.href);
                            }
                        } catch (_) { /* Keep success message if destination is invalid. */ }
                    }
                }
            } else {
                status.classList.add('uk-text-danger');
                const code = result && result.data && ['invalid','rate','unavailable','origin','token','delivery','storage','upload','spam_answer','spam_expired','spam_wait','spam_unavailable','turnstile_invalid','turnstile_unavailable'].includes(result.data.code) ? result.data.code : 'http_' + response.status;
                console.warn('YT Forms submission failed:', code, response.status);
                status.textContent = form.dataset.ytfSubscription && code === 'token'
                    ? translate(form,'This form has changed or expired. Please reload the page.')
                    : form.dataset.ytfSubscription && code.startsWith('http_')
                        ? translate(form,'We could not verify the submission. Please contact the site owner before trying again.')
                        : code === 'turnstile_invalid' ? translate(form,'Spam verification failed or expired. Please complete a new verification.') : code === 'turnstile_unavailable' ? translate(form,'Spam verification is temporarily unavailable. Please try again later.') : code === 'spam_answer' ? translate(form,'Incorrect security answer. Please answer the new question and try again.') : code === 'spam_expired' || code === 'spam_wait' ? translate(form,'Verification expired or was too fast. Please try again.') : code === 'spam_unavailable' ? translate(form,'Verification is temporarily unavailable. Please try again later.') : code === 'upload' ? translate(form,'An attachment could not be accepted. Check its type, size and the server upload limit.') : code === 'invalid' ? translate(form,'Please check the required fields and try again.') : code === 'rate' ? translate(form,'Too many messages. Please wait before trying again.') : form.dataset.error + ' (YT Forms: ' + code + ')';
                if (form.dataset.ytfSpam==='question' && code!=='rate' && code!=='token') getVerification(form).catch(()=>{});
            }
        } catch (_) {
            resetVerification(form);
            resetTurnstile(form);
            status.classList.add('uk-text-danger');
            console.warn('YT Forms submission failed: network');
            status.textContent = form.dataset.ytfSubscription
                ? translate(form,'We could not verify the submission. Please contact the site owner before trying again.')
                : form.dataset.error + ' (YT Forms: network)';
        } finally {
            delete form.dataset.busy;
            if (button.removeAttribute) button.removeAttribute('aria-disabled');
            button.disabled = false;
        }
    });
})();
