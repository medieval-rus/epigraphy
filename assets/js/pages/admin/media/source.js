(function () {
    function update(select) {
        var type = select.value;
        select.form.querySelectorAll('[data-media-source-for]').forEach(function (field) {
            var active = field.getAttribute('data-media-source-for').split(' ').indexOf(type) !== -1;
            var row = field.closest('.form-group');
            if (row) { row.style.display = active ? '' : 'none'; }
            field.disabled = !active;
            field.required = active && (
                field.name.endsWith('[sourcePublication]') ||
                field.name.endsWith('[sourceInstitution]') ||
                (type === 'personal' && field.name.endsWith('[originalAuthor]'))
            );
        });
    }
    function init() {
        document.querySelectorAll('[data-media-source-type]').forEach(function (select) {
            update(select);
            select.addEventListener('change', function () { update(select); });
            if (window.jQuery) { window.jQuery(select).on('change.mediaSource', function () { update(select); }); }
        });
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); }
    else { init(); }
}());
