(function () {
    'use strict';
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
            const button = form.querySelector('button[type="submit"]');
            if (button) button.disabled = false;
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', enableForms, {once:true});
    else enableForms();
    document.addEventListener('change', function (event) {
        const form = event.target.closest('form[data-ytf-contact="live"]');
        if (form) syncConditions(form);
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
                status.className = 'uk-margin-small-top ytf-status uk-text-danger';
                const legend = group.querySelector('legend');
                status.textContent = 'Select at least one option: ' + (legend ? legend.textContent.trim() : 'required field');
                const first = group.querySelector('input[type="checkbox"]');
                if (first) first.focus();
                return;
            }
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
                    status.textContent='File is empty or too large. Check the per-file limit and 5 MB total limit.';
                    input.focus();
                    return;
                }
            }
        }
        form.dataset.busy = '1';
        button.disabled = true;
        status.textContent = 'Sending…';
        status.className = 'uk-margin-small-top ytf-status';
        try {
            // A hidden input named "action" shadows HTMLFormElement.action in browsers.
            // Read the actual HTML attribute; keep the WordPress routing input in the payload.
            const endpoint = form.getAttribute('action');
            if (!endpoint) throw new Error('Missing form endpoint');
            const response = await fetch(endpoint, {method: 'POST', credentials: 'same-origin', body: multipart ? new FormData(form) : new URLSearchParams(new FormData(form)), cache: 'no-store'});
            let result;
            try { result = await response.json(); } catch (_) { result = null; }
            if (response.ok && result && result.success === true) {
                form.reset();
                syncConditions(form);
                const data = result.data || {};
                if (data.code === 'partial') {
                    status.classList.add('uk-text-warning');
                    status.textContent = 'Your submission was received, but a follow-up action could not be completed. Please do not submit it again.';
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
                const code = result && result.data && ['invalid','rate','unavailable','origin','token','delivery','storage','upload'].includes(result.data.code) ? result.data.code : 'http_' + response.status;
                console.warn('YT Forms submission failed:', code, response.status);
                status.textContent = code === 'upload' ? 'An attachment could not be accepted. Check its type, size and the server upload limit.' : code === 'invalid' ? 'Please check the required fields and try again.' : code === 'rate' ? 'Too many messages. Please wait before trying again.' : form.dataset.error + ' (YT Forms: ' + code + ')';
            }
        } catch (_) {
            status.classList.add('uk-text-danger');
            console.warn('YT Forms submission failed: network');
            status.textContent = form.dataset.error + ' (YT Forms: network)';
        } finally {
            delete form.dataset.busy;
            button.disabled = false;
        }
    });
})();
