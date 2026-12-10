import * as bootstrap from 'bootstrap';
import './stimulus_bootstrap.js';

function initTooltips() {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
        bootstrap.Tooltip.getOrCreateInstance(el);
    });
}

document.addEventListener('DOMContentLoaded', initTooltips);
document.addEventListener('turbo:load', initTooltips);

// <select data-navigate-on-change>: each option value is an internal path to visit.
document.addEventListener('change', function (event) {
    const select = event.target;
    if (select instanceof HTMLSelectElement && select.hasAttribute('data-navigate-on-change') && select.value.startsWith('/') && !select.value.startsWith('//')) {
        window.location.href = select.value;
    }
});
