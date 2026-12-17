(function () {
    'use strict';
    function enableForms() {
        document.querySelectorAll('[data-ytf-contact="live"] button[type="submit"]').forEach(button => {button.disabled = false;});
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', enableForms, {once:true});
    else enableForms();
    document.addEventListener('submit', async function (event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('[data-ytf-contact]')) return;
        event.preventDefault();
        if (form.dataset.ytfContact !== 'live' || form.dataset.busy === '1') return;
        const button = form.querySelector('button[type="submit"]');
        const status = form.querySelector('.ytf-status');
        if (!button || !status) return;
        form.dataset.busy = '1';
        button.disabled = true;
        status.textContent = 'Sending…';
        status.className = 'uk-margin-small-top ytf-status';
        try {
            const response = await fetch(form.action, {method: 'POST', credentials: 'same-origin', body: new FormData(form), cache: 'no-store'});
            const result = await response.json();
            if (response.ok && result.success === true) {
                status.classList.add('uk-text-success');
                status.textContent = form.dataset.success;
                form.reset();
            } else {
                status.classList.add('uk-text-danger');
                const code = result.data && result.data.code;
                status.textContent = code === 'invalid' ? 'Please check the required fields and try again.' : code === 'rate' ? 'Too many messages. Please wait before trying again.' : form.dataset.error;
            }
        } catch (_) {
            status.classList.add('uk-text-danger');
            status.textContent = form.dataset.error;
        } finally {
            delete form.dataset.busy;
            button.disabled = false;
        }
    });
})();
