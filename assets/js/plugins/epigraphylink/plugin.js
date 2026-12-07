CKEDITOR.plugins.add('epigraphylink', {
    requires: 'link',
    init: function () {
        CKEDITOR.dialog.add('link', function (editor) {
            function normalizeAddress(value) {
                var address = value.trim();
                if (!address || /[\s\u0000-\u001f]/.test(address)) return null;
                if (/^(?:https?:\/\/|mailto:|tel:)/i.test(address)) {
                    return /^(?:https?:\/\/[^/]+(?:\/.*)?|mailto:[^@]+@[^@]+|tel:.+)$/i.test(address.split(/[?#]/)[0]) ? address : null;
                }
                if (/^(?:\/|#|\?|\.\/|\.\.\/)/.test(address) && !/^\/\//.test(address)) return address;
                if (/^[^/:?#]+\.[^/:?#]+(?:[/:?#]|$)/.test(address)) return 'https://' + address;
                return null;
            }

            return {
                title: 'Ссылка в тексте',
                minWidth: Math.min(420, Math.max(240, window.innerWidth - 40)),
                minHeight: 0,
                resizable: CKEDITOR.DIALOG_RESIZE_NONE,
                contents: [{
                    id: 'info',
                    label: 'Ссылка',
                    elements: [
                        {type: 'text', id: 'text', label: 'Текст ссылки', validate: CKEDITOR.dialog.validate.notEmpty('Введите текст ссылки.')},
                        {type: 'text', id: 'address', label: 'Адрес ссылки', validate: function () {
                            if (normalizeAddress(this.getValue())) return true;
                            alert('Введите адрес сайта, например https://example.org, или относительный адрес.');
                            return false;
                        }}
                    ]
                }],
                onShow: function () {
                    this.existingLink = CKEDITOR.plugins.link.getSelectedLink(editor);
                    this.savedRanges = editor.getSelection().getRanges();
                    this.originalText = this.existingLink ? this.existingLink.getText() : editor.getSelection().getSelectedText();
                    this.setValueOf('info', 'text', this.originalText || '');
                    this.setValueOf('info', 'address', this.existingLink
                        ? (this.existingLink.data('cke-saved-href') || this.existingLink.getAttribute('href') || '')
                        : '');
                    if (this.originalText) {
                        var addressField = this.getContentElement('info', 'address');
                        setTimeout(function () { addressField.focus(); }, 0);
                    }
                },
                onOk: function () {
                    var label = this.getValueOf('info', 'text');
                    var address = normalizeAddress(this.getValueOf('info', 'address'));
                    if (this.existingLink) {
                        this.existingLink.setAttributes({href: address, 'data-cke-saved-href': address});
                        if (label !== this.originalText) this.existingLink.setText(label);
                    } else if (this.originalText && label === this.originalText) {
                        var style = new CKEDITOR.style({element: 'a', attributes: {href: address, 'data-cke-saved-href': address}});
                        style.type = CKEDITOR.STYLE_INLINE;
                        this.savedRanges.forEach(function (range) { style.applyToRange(range, editor); });
                        editor.getSelection().selectRanges(this.savedRanges);
                    } else {
                        editor.getSelection().selectRanges(this.savedRanges);
                        var link = editor.document.createElement('a');
                        link.setAttributes({href: address, 'data-cke-saved-href': address});
                        link.setText(label);
                        editor.insertElement(link);
                    }
                    editor.fire('change');
                }
            };
        });
    }
});
