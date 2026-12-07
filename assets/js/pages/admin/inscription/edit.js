/*
 * This file is part of «Epigraphy of Medieval Rus» database.
 *
 * Copyright (c) National Research University Higher School of Economics
 *
 * «Epigraphy of Medieval Rus» database is free software:
 * you can redistribute it and/or modify it under the terms of the
 * GNU General Public License as published by the Free Software Foundation, version 3.
 *
 * «Epigraphy of Medieval Rus» database is distributed
 * in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even
 * the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 * See the GNU General Public License for more details.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code. If you have not received
 * a copy of the GNU General Public License along with
 * «Epigraphy of Medieval Rus» database,
 * see <http://www.gnu.org/licenses/>.
 */

import $ from 'jquery';
import './reading-preferences';

// Keep the original stored markup when an editor was not changed.
if (window.CKEDITOR) {
    window.CKEDITOR.on('instanceCreated', (event) => {
        const editor = event.editor;
        const field = editor.element && editor.element.$;
        const isEpigraphicText = field && field.hasAttribute('data-epigraphic-text');
        if (!field || (!isEpigraphicText && !$(field).closest('.inscription-edit-form').length)) {
            return;
        }

        editor.on('instanceReady', () => {
            if (isEpigraphicText) {
                // The public transcription renderer expects plain text and epigraphic notation.
                ['bold', 'italic', 'strike', 'subscript', 'superscript', 'link', 'unlink', 'quoteplugin'].forEach(name => {
                    const command = editor.getCommand(name);
                    command.on('state', () => command.disable());
                    command.disable();
                });
            } else {
                const editable = editor.editable();
                if (editable) {
                    editable.$.addEventListener('input', (inputEvent) => {
                        if (!inputEvent.isComposing) {
                            formatEditorQuotes(editor, inputEvent.data === "'");
                        }
                    });
                    editable.$.addEventListener('compositionend', () => formatEditorQuotes(editor));
                }
                editor.on('blur', () => {
                    if (editor.checkDirty() || editor.eomrProgrammaticChange) {
                        formatEditorQuotes(editor);
                    }
                });
            }
            const updateElement = editor.updateElement;
            editor.updateElement = function () {
                if (editor.checkDirty() || editor.eomrProgrammaticChange) {
                    if (!isEpigraphicText) {
                        formatEditorQuotes(editor);
                    }
                    return updateElement.apply(editor, arguments);
                }
            };
        });
    });
}

function formatEditorQuotes(editor, skipSingleQuotes = false)
{
    const editable = editor.editable();
    if (!editable || editor.mode !== 'wysiwyg') {
        return;
    }

    let text = '';
    const positions = [];
    const nodes = [];
    const blockElements = new Set(['P', 'DIV', 'BR', 'LI', 'BLOCKQUOTE', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6']);
    const addBoundary = () => {
        text += '\n';
        positions.push(null);
    };
    const visit = (node) => {
        if (node.nodeType === 3) {
            const characters = node.nodeValue.split('');
            nodes.push({node, characters});
            characters.forEach((character, index) => {
                text += character;
                positions.push({characters, index});
            });
        } else if (node.nodeType === 1) {
            if (['CODE', 'PRE', 'SCRIPT', 'STYLE'].includes(node.tagName) || node.getAttribute('contenteditable') === 'false') {
                addBoundary();
                return;
            }
            const isBlock = blockElements.has(node.tagName);
            if (isBlock) addBoundary();
            Array.from(node.childNodes).forEach(visit);
            if (isBlock) addBoundary();
        }
    };
    visit(editable.$);

    const replacements = [];
    const quotePairs = /(^|[\s([{—–])(["'])([^\n]+?)\2(?=$|[\s.,;:!?…\)\]}])/g;
    let match;
    while ((match = quotePairs.exec(text)) !== null) {
        if (skipSingleQuotes && match[2] === "'") {
            continue;
        }
        const opening = match.index + match[1].length;
        const closing = match.index + match[0].length - 1;
        if (positions[opening] && positions[closing]) {
            replacements.push([positions[opening], match[2] === '"' ? '«' : '‘']);
            replacements.push([positions[closing], match[2] === '"' ? '»' : '’']);
        }
    }
    if (!replacements.length) {
        return;
    }

    const selection = editable.$.ownerDocument.getSelection();
    const savedSelection = selection && selection.rangeCount && editable.$.contains(selection.anchorNode)
        && editable.$.contains(selection.focusNode)
        ? {anchorNode: selection.anchorNode, anchorOffset: selection.anchorOffset, focusNode: selection.focusNode, focusOffset: selection.focusOffset}
        : null;
    editor.fire('saveSnapshot');
    replacements.forEach(([position, replacement]) => { position.characters[position.index] = replacement; });
    nodes.forEach(({node, characters}) => {
        const value = characters.join('');
        if (node.nodeValue !== value) node.nodeValue = value;
    });
    if (savedSelection) {
        selection.setBaseAndExtent(savedSelection.anchorNode, savedSelection.anchorOffset, savedSelection.focusNode, savedSelection.focusOffset);
    }
    editor.fire('saveSnapshot');
    editor.fire('change');
}

$(() => {
    initializeEnglishFieldsToggle();
    initializeInterpretationIdentificationLock();

    initializeAutoTranslateButtons();
    initializeTranslateAllAction();
    initializeEpidocDraftEditor();
});

function initializeInterpretationIdentificationLock()
{
    const update = (authorship) => {
        const prefix = authorship.name.replace(/\[authorship\]$/, '');
        const locked = authorship.value === 'collective';
        $(authorship.form).find('[data-interpretation-identification]').each((index, field) => {
            if (field.name !== prefix + '[' + field.getAttribute('data-interpretation-identification') + ']') return;
            if (field.disabled !== locked) {
                field.disabled = locked;
                // Refresh the existing Select2 control without changing the selected value.
                if (field.tagName === 'SELECT') $(field).trigger('change.select2');
            }
        });
    };
    const updateAll = () => $('[data-interpretation-authorship]').each((index, field) => update(field));
    $('body').on('change', '[data-interpretation-authorship]', (event) => update(event.target));
    updateAll();
    // Sonata can add a new interpretation or replace its collection through AJAX.
    new MutationObserver(updateAll).observe(document.body, {childList: true, subtree: true});
}

function initializeEnglishFieldsToggle()
{
    const englishSelector = '[data-english-description-archive], [data-auto-translate-target-locale="en"], [name*="[localizedEn"]';
    const localeSelector = 'select[name*="[translations]"][name$="[locale]"]';
    const updateForms = () => {
        $('form[role="form"]').each((index, element) => {
            const form = $(element);
            const ownField = (index, field) => field.closest('form') === element;
            const englishFields = form.find(englishSelector).filter(ownField);
            const locales = form.find(localeSelector).filter(ownField);
            if (englishFields.length === 0 && locales.length === 0) {
                return;
            }

            let toggle = form.children('.admin-english-toggle').find('[data-show-english-fields]');
            if (toggle.length === 0) {
                toggle = $('<input>', {type: 'checkbox', 'data-show-english-fields': ''});
                form.prepend($('<label>', {class: 'admin-english-toggle'})
                    .append(toggle, document.createTextNode(' Показать английские поля')));
            }

            const hidden = !toggle.prop('checked');
            englishFields.closest('.form-group').toggleClass('english-field-hidden', hidden);
            locales.each((index, locale) => {
                const row = locale.closest('.sonata-collection-row');
                $(row).toggleClass('english-field-hidden', hidden && locale.value === 'en');
            });
        });
    };

    $('body').on('change', '[data-show-english-fields], ' + localeSelector, updateForms);
    updateForms();
    new MutationObserver(updateForms).observe(document.body, {childList: true, subtree: true});
}

function initializeEpidocDraftEditor()
{
    const draftTextarea = $('textarea[data-epidoc-draft-editor="true"]').first();
    if (draftTextarea.length === 0) {
        return;
    }

    const dom = draftTextarea.get(0);
    if (!dom) {
        return;
    }

    const editor = createTextareaDraftEditor(dom);

    const i18n = getEpidocDraftEditorI18n();
    const editorContainer = $('<div class="epidoc-draft-editor-toolbar"></div>');
    const insertTemplateButton = $('<button type="button" class="btn btn-default btn-sm"></button>').text(i18n.insertTemplateButtonLabel);
    const clearButton = $('<button type="button" class="btn btn-link btn-sm"></button>').text(i18n.clearButtonLabel);

    insertTemplateButton.on('click', () => {
        if (editor.getValue().trim() !== '' && !window.confirm(i18n.confirmReplaceWithTemplateMessage)) {
            return;
        }

        editor.setValue(getEpidocDraftTemplate());
        editor.focus();
    });

    clearButton.on('click', () => {
        if (!window.confirm(i18n.confirmClearMessage)) {
            return;
        }

        editor.setValue('');
        editor.focus();
    });

    editorContainer.append(insertTemplateButton, clearButton);
    draftTextarea.parent().prepend(editorContainer);
    draftTextarea.closest('.form-group').addClass('epidoc-draft-editor-group');

}

function getEpidocDraftEditorI18n()
{
    const defaults = {
        insertTemplateButtonLabel: 'Insert template',
        clearButtonLabel: 'Clear',
        confirmReplaceWithTemplateMessage: 'Replace current content with the template?',
        confirmClearMessage: 'Clear EpiDoc XML?',
    };

    const fromWindow = window.EOMR_EPIDOC_DRAFT_EDITOR_I18N;
    if (!fromWindow || typeof fromWindow !== 'object') {
        return defaults;
    }

    return {
        insertTemplateButtonLabel: typeof fromWindow.insertTemplateButtonLabel === 'string'
            ? fromWindow.insertTemplateButtonLabel
            : defaults.insertTemplateButtonLabel,
        clearButtonLabel: typeof fromWindow.clearButtonLabel === 'string'
            ? fromWindow.clearButtonLabel
            : defaults.clearButtonLabel,
        confirmReplaceWithTemplateMessage: typeof fromWindow.confirmReplaceWithTemplateMessage === 'string'
            ? fromWindow.confirmReplaceWithTemplateMessage
            : defaults.confirmReplaceWithTemplateMessage,
        confirmClearMessage: typeof fromWindow.confirmClearMessage === 'string'
            ? fromWindow.confirmClearMessage
            : defaults.confirmClearMessage,
    };
}

function createTextareaDraftEditor(dom)
{
    const textarea = $(dom);

    textarea.addClass('epidoc-draft-editor-textarea');
    textarea.css('height', '520px');

    return {
        getValue() {
            return textarea.val() || '';
        },
        setValue(value) {
            textarea.val(value);
        },
        focus() {
            textarea.trigger('focus');
        },
    };
}

function getEpidocDraftTemplate()
{
    return `<TEI xml:space="preserve" xml:lang="orv" xmlns="http://www.tei-c.org/ns/1.0">
  <teiHeader>
    <fileDesc>
        <titleStmt>
        <title>EpiDoc</title>
      </titleStmt>
      <publicationStmt/>
      <sourceDesc>
        <p>Укажите источник</p>
      </sourceDesc>
    </fileDesc>
  </teiHeader>
  <text>
    <body>
      <div type="edition" xml:lang="orv-Cyrl">
        <ab>Текст надписи</ab>
      </div>
      <div type="translation" xml:lang="ru">
        <p>Перевод</p>
      </div>
    </body>
  </text>
</TEI>`;
}

function initializeAutoTranslateButtons()
{
    $('[data-auto-translate-source-suffix]').each((index, dom) => {
        const targetElement = $(dom);

        if (targetElement.data('auto-translate-bound') === true) {
            return;
        }

        targetElement.data('auto-translate-bound', true);

        const targetLang = targetElement.attr('data-auto-translate-target-lang') || 'en';
        const sourceLang = targetElement.attr('data-auto-translate-source-lang') || 'ru';

        const button = $('<button type="button" class="btn btn-default btn-sm"/>')
            .text('Автоперевод в ' + targetLang.toUpperCase())
            .attr('data-auto-translate-button', 'true');

        const aiCheckboxFieldName = buildAiFlagFieldName(targetElement.attr('name') || '');
        const aiCheckboxLabelText = targetElement.attr('data-auto-translate-ai-label') || 'Переведено ИИ (черновик)';
        const aiHiddenValue = $('<input type="hidden" value="0" />')
            .attr('name', aiCheckboxFieldName);
        const aiCheckbox = $('<input type="checkbox" value="1" />')
            .prop('checked', targetElement.attr('data-auto-translate-ai-generated') === '1');
        aiHiddenValue.val(aiCheckbox.prop('checked') ? '1' : '0');
        aiCheckbox.on('change', () => {
            aiHiddenValue.val(aiCheckbox.prop('checked') ? '1' : '0');
        });
        const aiCheckboxLabel = $('<label style="font-weight: normal; margin-bottom: 6px; display: block;"></label>')
            .append(aiCheckbox, ' ' + aiCheckboxLabelText);

        const status = $('<span class="help-block" style="margin-top: 6px;"></span>');

        const fieldContainer = targetElement.closest('.form-group');
        fieldContainer.append(aiHiddenValue);
        fieldContainer.append(aiCheckboxLabel);
        fieldContainer.append(button);
        fieldContainer.append(status);
        targetElement.data('auto-translate-ai-checkbox', aiCheckbox);

        bindManualEditReset(targetElement, aiCheckbox);

        button.on('click', () => {
            const targetMeta = getTranslationTargetMeta(targetElement);
            if (null === targetMeta) {
                status.text('Не удалось определить целевое поле для перевода.');
                return;
            }

            button.prop('disabled', true);
            status.text('Переводим...');

            requestTranslatedText(targetMeta, sourceLang, targetLang)
                .then((translatedText) => {
                    return writeTranslatedValue(targetElement, translatedText, aiCheckbox)
                        .then(() => persistTranslatedField(targetElement, translatedText, true))
                        .then(() => {
                            status.text('Перевод сохранен как AI-черновик.');
                        });
                })
                .catch((error) => {
                    status.text((error && error.message) ? error.message : 'Ошибка перевода.');
                })
                .finally(() => {
                    button.prop('disabled', false);
                });
        });
    });
}

function initializeTranslateAllAction()
{
    const actionLink = $('[data-auto-translate-all-inscription]');
    if (actionLink.length === 0 || actionLink.data('auto-translate-all-bound') === true) {
        return;
    }

    actionLink.data('auto-translate-all-bound', true);

    actionLink.on('click', async (event) => {
        event.preventDefault();

        if (actionLink.data('auto-translate-all-running') === true) {
            return;
        }

        actionLink.data('auto-translate-all-running', true);
        actionLink.parent().addClass('disabled');

        const summary = {
            translated: 0,
            skipped: 0,
            errors: 0,
        };
        const excludedFields = new Set(['text', 'reconstruction', 'transliteration', 'normalization']);

        const targets = $('[data-auto-translate-source-suffix]');

        for (let index = 0; index < targets.length; index++) {
            const targetElement = $(targets[index]);
            const targetField = targetElement.attr('data-auto-translate-target-field');
            if (targetField && excludedFields.has(targetField)) {
                summary.skipped++;
                continue;
            }

            const targetMeta = getTranslationTargetMeta(targetElement);
            if (null === targetMeta) {
                summary.skipped++;
                continue;
            }

            const targetLang = targetElement.attr('data-auto-translate-target-lang') || 'en';
            const sourceLang = targetElement.attr('data-auto-translate-source-lang') || 'ru';
            const aiCheckbox = targetElement.data('auto-translate-ai-checkbox');

            try {
                const translatedText = await requestTranslatedText(targetMeta, sourceLang, targetLang);
                await writeTranslatedValue(targetElement, translatedText, aiCheckbox);
                await persistTranslatedField(targetElement, translatedText, true);
                summary.translated++;
            } catch (error) {
                summary.errors++;
            }
        }

        actionLink.parent().removeClass('disabled');
        actionLink.data('auto-translate-all-running', false);

        const message = [
            'Автоперевод завершен.',
            'Переведено: ' + summary.translated + '.',
            'Пропущено: ' + summary.skipped + '.',
            'Ошибок: ' + summary.errors + '.',
            'Нажмите "Сохранить", чтобы записать изменения.',
        ].join('\n');

        window.alert(message);
    });
}

function getTranslationTargetMeta(targetElement)
{
    const targetType = targetElement.attr('data-auto-translate-target-type') || '';
    const targetField = targetElement.attr('data-auto-translate-target-field') || '';
    const targetId = parseInt(targetElement.attr('data-auto-translate-target-id') || '', 10);

    if (!targetType || !targetField || Number.isNaN(targetId) || targetId <= 0) {
        return null;
    }

    return {
        targetType: targetType,
        targetId: targetId,
        targetField: targetField,
    };
}

function writeFieldValue(element, value)
{
    const dom = element.get(0);
    if (!dom) {
        return Promise.resolve();
    }

    if (window.CKEDITOR && dom.id && window.CKEDITOR.instances[dom.id]) {
        const editor = window.CKEDITOR.instances[dom.id];
        editor.eomrProgrammaticChange = true;
        if (editor.status === 'ready') {
            return new Promise((resolve) => {
                let resolved = false;
                const done = () => {
                    if (resolved) {
                        return;
                    }

                    resolved = true;
                    resolve();
                };

                editor.setData(value, {callback: done});
                window.setTimeout(done, 500);
            });
        }

        element.val(value);
        if (typeof editor.once === 'function') {
            return new Promise((resolve) => {
                editor.once('instanceReady', () => {
                    let resolved = false;
                    const done = () => {
                        if (resolved) {
                            return;
                        }

                        resolved = true;
                        resolve();
                    };

                    editor.setData(value, {callback: done});
                    window.setTimeout(done, 500);
                });
            });
        }
    }

    element.val(value);
    return Promise.resolve();
}

function writeTranslatedValue(targetElement, translatedText, aiCheckbox)
{
    targetElement.data('auto-translate-programmatic-write', true);

    return writeFieldValue(targetElement, translatedText)
        .finally(() => {
            if (aiCheckbox && aiCheckbox.length > 0) {
                aiCheckbox.prop('checked', true);
                aiCheckbox.trigger('change');
            }

            // Delay unlock to the next task tick to absorb trailing synthetic events.
            window.setTimeout(() => {
                targetElement.data('auto-translate-programmatic-write', false);
            }, 0);
        });
}

function bindManualEditReset(targetElement, aiCheckbox)
{
    const resetAiCheckbox = () => {
        if (targetElement.data('auto-translate-programmatic-write') === true) {
            return;
        }

        aiCheckbox.prop('checked', false);
        aiCheckbox.trigger('change');
    };

    targetElement.on('input change', resetAiCheckbox);
    bindCkEditorChangeListener(targetElement, resetAiCheckbox);
}

function bindCkEditorChangeListener(targetElement, onChange)
{
    const dom = targetElement.get(0);
    if (!dom || !dom.id) {
        return;
    }

    let attempts = 0;
    const maxAttempts = 20;

    const tryBind = () => {
        if (window.CKEDITOR && window.CKEDITOR.instances[dom.id]) {
            const editor = window.CKEDITOR.instances[dom.id];
            if (editor.status === 'ready') {
                editor.on('change', onChange);
            } else if (typeof editor.once === 'function') {
                editor.once('instanceReady', () => {
                    editor.on('change', onChange);
                });
            }
            return;
        }

        attempts += 1;
        if (attempts < maxAttempts) {
            window.setTimeout(tryBind, 200);
        }
    };

    tryBind();
}

function buildAiFlagFieldName(targetFieldName)
{
    if (!targetFieldName) {
        return 'localized_ai_flags';
    }

    const firstBracket = targetFieldName.indexOf('[');
    if (firstBracket < 0) {
        return 'localized_ai_flags[' + targetFieldName + ']';
    }

    return 'localized_ai_flags' + targetFieldName.substring(firstBracket);
}

function requestTranslatedText(targetMeta, sourceLang, targetLang)
{
    return fetch('/admin/translation/preview', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify({
            targetType: targetMeta.targetType,
            targetId: targetMeta.targetId,
            field: targetMeta.targetField,
            sourceLang: sourceLang,
            targetLang: targetLang,
        }),
    })
        .then((response) => response.json().then((body) => ({ok: response.ok, body: body})))
        .then(({ok, body}) => {
            if (!ok || !body.translatedText) {
                const message = body && body.error ? body.error : 'Ошибка перевода.';
                throw new Error(message);
            }

            return body.translatedText;
        });
}

function persistTranslatedField(targetElement, translatedText, isAiGenerated)
{
    const targetType = targetElement.attr('data-auto-translate-target-type') || '';
    const targetId = parseInt(targetElement.attr('data-auto-translate-target-id') || '', 10);
    const targetField = targetElement.attr('data-auto-translate-target-field') || '';
    const targetLocale = targetElement.attr('data-auto-translate-target-locale') || 'en';
    const csrfToken = getTranslationStoreCsrfToken();

    if (!targetType || !targetField || Number.isNaN(targetId) || targetId <= 0) {
        return Promise.resolve();
    }
    if (!csrfToken) {
        return Promise.reject(new Error('Ошибка безопасности: отсутствует CSRF token.'));
    }

    return fetch('/admin/translation/store', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': csrfToken,
        },
        body: JSON.stringify({
            targetType: targetType,
            targetId: targetId,
            field: targetField,
            locale: targetLocale,
            value: translatedText,
            isAiGenerated: isAiGenerated === true ? '1' : '0',
            _token: csrfToken,
        }),
    })
        .then((response) => response.json().then((body) => ({ok: response.ok, body: body})))
        .then(({ok, body}) => {
            if (!ok) {
                const message = body && body.error ? body.error : 'Ошибка сохранения перевода.';
                throw new Error(message);
            }
        });
}

function getTranslationStoreCsrfToken()
{
    const tokenFromWindow = window.EOMR_TRANSLATION_STORE_CSRF_TOKEN;
    if (typeof tokenFromWindow === 'string' && tokenFromWindow.trim() !== '') {
        return tokenFromWindow;
    }

    return '';
}
