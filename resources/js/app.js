import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// CSP-safe replacements for inline on* handlers (the CSP blocks inline event attributes).

// <form data-confirm="Are you sure?"> asks before submitting.
document.addEventListener('submit', (e) => {
    const message = e.target.dataset?.confirm;
    if (message && !window.confirm(message)) {
        e.preventDefault();
    }
});

// <a data-submit-form> submits its enclosing form instead of following the link.
document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-submit-form]');
    if (trigger) {
        e.preventDefault();
        trigger.closest('form')?.submit();
    }
});

// Clicks inside [data-stop-propagation] don't reach listeners on ancestor elements.
// Bound per element: a document-level listener would run too late to stop them.
document.querySelectorAll('[data-stop-propagation]').forEach((el) => {
    el.addEventListener('click', (e) => e.stopPropagation());
});
