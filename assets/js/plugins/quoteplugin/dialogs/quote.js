CKEDITOR.dialog.add('quoteDialog', function (editor) {
    function normalizePages(value) {
        return value.trim().replace(/(\s*)[-–—−](\s*)/g, function (match, before, after) {
            return before + (before || after ? '—' : '–') + after;
        }).replace(/\s*[,;]\s*/g, ', ');
    }

    function insertCitation(shortName, pages) {
        editor.fire('saveSnapshot');
        var range = editor.getSelection().getRanges()[0];
        range.deleteContents();
        range.collapse(true);
        var marker = editor.document.createElement('span');
        marker.setAttribute('data-cke-bookmark', '1');
        range.insertNode(marker);
        var block = marker.getAscendant(function (element) {
            return element.type === CKEDITOR.NODE_ELEMENT && CKEDITOR.dtd.$block[element.getName()];
        }) || editor.editable();
        var document = editor.document.$;
        var before = document.createRange();
        before.selectNodeContents(block.$);
        before.setEndBefore(marker.$);
        var prefix = before.toString();
        var after = document.createRange();
        after.selectNodeContents(block.$);
        after.setStartAfter(marker.$);
        var suffix = after.toString();
        var ending = /\.([»”’"')\]]*)\s*$/.exec(prefix);
        var movedDot = false;
        if (ending) {
            var word = prefix.slice(0, ending.index);
            var abbreviation = /(?:^|[^а-яa-z])(?:гг?|вв?|см|ср|ст|т|д|п|н|э|е|с|л|др|ок|рис|ил|табл)$/i.test(word)
                || /(?:^|[^А-ЯA-Z])[А-ЯA-Z]$/.test(word);
            if (!abbreviation && !/\.$/.test(word)) {
                var walker = document.createTreeWalker(block.$, 4);
                var node;
                var offset = 0;
                while ((node = walker.nextNode())) {
                    if (offset + node.length > ending.index) {
                        var dot = document.createRange();
                        dot.setStart(node, ending.index - offset);
                        dot.setEnd(node, ending.index - offset + 1);
                        dot.deleteContents();
                        movedDot = true;
                        break;
                    }
                    offset += node.length;
                }
                prefix = prefix.slice(0, ending.index) + prefix.slice(ending.index + 1);
            }
        }
        var link = editor.document.createElement('a');
        var record = bibliography.filter(function (item) { return item.shortName === shortName; })[0];
        link.setAttribute('href', '/epigraphy/bibliography/record/list#' + encodeURIComponent(shortName));
        if (record && record.id) link.setAttribute('data-bibliography-id', record.id);
        link.setText(shortName + (pages ? ': ' + pages : ''));
        var opening = editor.document.createText((prefix && !/\s$/.test(prefix) ? ' ' : '') + '(');
        opening.insertBefore(marker);
        link.insertBefore(marker);
        var terminal = (movedDot || (prefix.trim() && !suffix.trim())) && !/^\s*[.!?…]/.test(suffix);
        var closing = editor.document.createText(')' + (terminal ? '.' : '') + (suffix && !/^\s|^[.,;:!?)}\]]/.test(suffix) ? ' ' : ''));
        closing.insertBefore(marker);
        range.setStartAfter(closing);
        range.collapse(true);
        marker.remove();
        editor.getSelection().selectRanges([range]);
        editor.fire('saveSnapshot');
        editor.fire('change');
    }

    return {
        title: 'Цитировать исследование',
        minWidth: 400,
        minHeight: 200,
        contents: [{
            id: 'tab-basic',
            label: 'Исследование',
            elements: [{
                type: 'select',
                id: 'shortname',
                label: 'Выбрать публикацию',
                items: bibliography.map(function (item) { return [item.shortName]; }),
                validate: CKEDITOR.dialog.validate.notEmpty('Обязательное поле')
            }, {
                type: 'text',
                id: 'pages',
                label: 'Страницы',
                validate: function () {
                    var value = normalizePages(this.getValue());
                    if (!value || /^\d+[а-яa-z]?(?:\s*[–—]\s*\d+[а-яa-z]?)?(?:, \d+[а-яa-z]?(?:\s*[–—]\s*\d+[а-яa-z]?)?)*$/i.test(value)) return true;
                    alert('Укажите страницу или диапазон, например 169–171. Несколько страниц можно разделить запятыми.');
                    return false;
                }
            }]
        }],
        onOk: function () {
            insertCitation(this.getValueOf('tab-basic', 'shortname'), normalizePages(this.getValueOf('tab-basic', 'pages')));
        }
    };
});
