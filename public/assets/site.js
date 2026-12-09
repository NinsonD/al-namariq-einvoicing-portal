'use strict';

const announcement = document.querySelector('[data-portal-news]');
if (announcement) {
    const toggle = announcement.querySelector('.portal-news-toggle');
    const pauseLabel = toggle.querySelector('[data-news-pause]');
    const playLabel = toggle.querySelector('[data-news-play]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let paused = false;

    function updateAnnouncement() {
        announcement.classList.toggle('is-scrolling', !paused && !reducedMotion.matches);
        toggle.hidden = reducedMotion.matches;
        pauseLabel.hidden = paused;
        playLabel.hidden = !paused;
    }

    toggle.addEventListener('click', () => {
        paused = !paused;
        updateAnnouncement();
    });
    reducedMotion.addEventListener('change', updateAnnouncement);
    updateAnnouncement();
}

const form = document.querySelector('[data-partner-form]');
if (form) {
    const conditionalFields = [...form.querySelectorAll('[data-condition-field]')];
    const parents = new Set(conditionalFields.map(field => field.dataset.conditionField));

    function updateFields() {
        for (const field of conditionalFields) {
            const parent = form.elements.namedItem(field.dataset.conditionField);
            const visible = parent.value === field.dataset.conditionValue;
            const control = field.querySelector('input, select');
            field.hidden = !visible;
            control.disabled = !visible;
            control.required = visible && control.hasAttribute('data-condition-required');
        }
    }

    for (const name of parents) {
        form.elements.namedItem(name).addEventListener('change', updateFields);
    }
    updateFields();
    window.addEventListener('pageshow', updateFields);

    const summary = form.querySelector('[data-error-summary]');
    if (summary) summary.focus();
}
