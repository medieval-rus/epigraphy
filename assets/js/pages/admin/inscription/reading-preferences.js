// Delegate events so that newly added interpretations use the same selection rules.
function selectFirstReading(event) {
    const selected = event.target;
    if (!selected.checked || !selected.form || !selected.matches('[data-reading-preference]')) {
        return;
    }

    const jquery = window.jQuery;
    for (const choice of selected.form.querySelectorAll('[data-reading-preference]')) {
        if (choice === selected || choice.dataset.readingPreference !== selected.dataset.readingPreference || !choice.checked) {
            continue;
        }
        if (jquery && jquery.fn.iCheck && jquery(choice).data('iCheck')) {
            jquery(choice).iCheck('uncheck');
        } else {
            choice.checked = false;
        }
    }
}

document.addEventListener('change', selectFirstReading);
const bindStyledCheckboxes = () => {
    if (window.jQuery) {
        window.jQuery(document).on('ifChecked', '[data-reading-preference]', selectFirstReading);
    }
};
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindStyledCheckboxes, {once: true});
} else {
    bindStyledCheckboxes();
}
