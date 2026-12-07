CKEDITOR.plugins.add('epigraphysymbols', {
    init: function (editor) {
        editor.addCommand('epigraphysymbols', new CKEDITOR.dialogCommand('epigraphySymbolsDialog'));
        editor.ui.addButton('EpigraphySymbols', {
            label: 'Специальные знаки',
            command: 'epigraphysymbols',
            icon: this.path + 'icons/keyboard.svg'
        });

        CKEDITOR.dialog.add('epigraphySymbolsDialog', function (dialogEditor) {
            return {
                title: 'Специальные знаки',
                minWidth: Math.min(480, Math.max(240, window.innerWidth - 40)),
                minHeight: 0,
                resizable: CKEDITOR.DIALOG_RESIZE_NONE,
                buttons: [CKEDITOR.dialog.cancelButton],
                contents: [{
                    id: 'symbols',
                    label: 'Специальные знаки',
                    elements: [{type: 'html', id: 'keyboard', html: '<div></div>'}]
                }],
                onShow: function () {
                    var firstKey = this.getContentElement('symbols', 'keyboard').getElement().findOne('.epigraphy-symbol-key');
                    if (firstKey) {
                        setTimeout(function () { firstKey.focus(); }, 0);
                    }
                },
                onLoad: function () {
                    var dialog = this;
                    var capitalLetters = 'Ѡ Ѿ Ѻ Ꙩ Ѧ Ѩ Ѫ Ѭ Ѣ Ѯ Ꙗ Ꙋ Ѳ І Є Ѥ Ѕ Ѵ Ѱ Ꙑ'.split(' ');
                    var smallLetters = 'ѡ ѿ ѻ ꙩ ѧ ѩ ѫ ѭ ѣ ѯ ꙗ ꙋ ѳ і є ѥ ѕ ѵ ѱ ꙑ ї'.split(' ');
                    var symbols = dialogEditor.config.specialChars.filter(function (symbol) {
                        return typeof symbol === 'string' && symbol !== '';
                    });
                    var pairedLetters = capitalLetters.reduce(function (letters, capital, index) {
                        [capital, smallLetters[index]].forEach(function (letter) {
                            if (symbols.indexOf(letter) !== -1) {
                                letters.push(letter);
                            }
                        });
                        return letters;
                    }, []);
                    smallLetters.slice(capitalLetters.length).forEach(function (letter) {
                        if (symbols.indexOf(letter) !== -1) {
                            pairedLetters.push(letter);
                        }
                    });
                    var groups = [
                        {title: 'Буквы', symbols: pairedLetters},
                        {title: 'Прочие символы', symbols: symbols.filter(function (symbol) {
                            return capitalLetters.indexOf(symbol) === -1 && smallLetters.indexOf(symbol) === -1;
                        })}
                    ];
                    var keyboard = groups.map(function (group) {
                        if (!group.symbols.length) {
                            return '';
                        }
                        var buttons = group.symbols.map(function (symbol) {
                            var safeSymbol = CKEDITOR.tools.htmlEncode(symbol);
                            var markNames = {'҃': 'титло', '҇': 'покрытие', '⃝': 'круг'};
                            var visibleSymbol = markNames[symbol] || symbol;
                            var label = CKEDITOR.tools.htmlEncode(visibleSymbol);
                            var wideClass = visibleSymbol.length > 2 ? ' epigraphy-symbol-key--wide' : '';
                            return '<button type="button" class="epigraphy-symbol-key' + wideClass + '" data-symbol="' + safeSymbol + '" aria-label="' + label + '">' + label + '</button>';
                        }).join('');
                        return '<section class="epigraphy-symbol-group" aria-label="' + group.title + '"><div class="epigraphy-symbol-heading">' + group.title + '</div><div class="epigraphy-symbol-grid">' + buttons + '</div></section>';
                    }).join('');

                    this.getContentElement('symbols', 'keyboard').getElement().setHtml(
                        '<div class="epigraphy-symbol-keyboard">' + keyboard + '</div>'
                    );
                    this.getElement().on('click', function (event) {
                        var target = event.data.getTarget();
                        if (!target.hasClass('epigraphy-symbol-key')) {
                            return;
                        }
                        var symbol = target.getAttribute('data-symbol');
                        event.data.preventDefault();
                        dialog.hide();
                        dialogEditor.insertText(symbol);
                    });
                }
            };
        });
    }
});
