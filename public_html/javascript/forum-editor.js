(function () {
    'use strict';

    function closestButton(target) {
        while (target && target !== document) {
            if (target.getAttribute && target.getAttribute('data-forum-command')) {
                return target;
            }
            target = target.parentNode;
        }
        return null;
    }

    function initEditor(editor) {
        var source = document.getElementById('forum-editor-source');
        var htmlField = document.getElementById('forum-editor-html');
        var dirtyField = document.getElementById('forum-editor-dirty');
        var transport = document.getElementById('forum-media-transport');
        var toolbar = document.querySelector('.forum-visual-toolbar');
        var form = editor.closest ? editor.closest('form') : null;
        if (!form && document.forms) {
            form = document.forms['forumpost'];
        }
        var renderUrl = editor.getAttribute('data-render-url');
        var savedRange = null;
        var mediaPickerWindow = null;
        var quoteButton = toolbar ? toolbar.querySelector('[data-forum-command="quote"]') : null;
        if (quoteButton) {
            quoteButton.setAttribute('aria-pressed', 'false');
        }


        // Use semantic paragraphs for Enter. Shift+Enter remains a line break.
        // This also makes the editor's live view match the stored/rendered post.
        try {
            document.execCommand('defaultParagraphSeparator', false, 'p');
        } catch (ignore) {}

        function quoteAtRange(range) {
            var node = range && range.startContainer;
            var quote = null;
            while (node && node !== editor) {
                if (node.nodeType === 1 && node.tagName.toLowerCase() === 'blockquote') {
                    quote = node;
                }
                node = node.parentNode;
            }
            return node === editor ? quote : null;
        }

        function updateQuoteButton(range) {
            if (quoteButton) {
                quoteButton.setAttribute('aria-pressed', quoteAtRange(range) ? 'true' : 'false');
            }
        }

        // Keep the existing quote intact and put a normal paragraph after it.
        function exitQuote(quote) {
            var paragraph = document.createElement('p');
            paragraph.appendChild(document.createElement('br'));
            quote.parentNode.insertBefore(paragraph, quote.nextSibling);
            editor.focus();
            var selection = window.getSelection();
            var range = document.createRange();
            range.setStart(paragraph, 0);
            range.collapse(true);
            selection.removeAllRanges();
            selection.addRange(range);
            savedRange = range.cloneRange();
            markDirty();
        }

        function isAtQuoteEnd(quote, range) {
            if (!range || !range.collapsed) {
                return false;
            }
            var tail = document.createRange();
            tail.setStart(range.endContainer, range.endOffset);
            tail.setEnd(quote, quote.childNodes.length);
            var contents = tail.cloneContents();
            return !contents.textContent.trim() &&
                !contents.querySelector('img,video,audio,iframe,object,embed,hr,[data-forum-autotag]');
        }

        function rememberSelection() {
            var selection = window.getSelection ? window.getSelection() : null;
            if (!selection || selection.rangeCount === 0) {
                return;
            }

            var range = selection.getRangeAt(0);
            if (editor.contains(range.commonAncestorContainer)) {
                savedRange = range.cloneRange();
                updateQuoteButton(range);
            }
        }

        function restoreSelection() {
            var selection;
            if (!savedRange || !window.getSelection) {
                editor.focus();
                return;
            }

            selection = window.getSelection();
            selection.removeAllRanges();
            selection.addRange(savedRange);
        }

        function markDirty() {
            dirtyField.value = '1';
            htmlField.value = editor.innerHTML;
            if (source) {
                source.value = editor.innerText || editor.textContent || '';
            }
            rememberSelection();
        }

        function insertTextAtSelection(text) {
            var selection;
            var range;
            var node;

            restoreSelection();
            selection = window.getSelection ? window.getSelection() : null;

            if (selection && selection.rangeCount) {
                range = selection.getRangeAt(0);
                range.deleteContents();
                node = document.createTextNode(text);
                range.insertNode(node);
                range.setStartAfter(node);
                range.collapse(true);
                selection.removeAllRanges();
                selection.addRange(range);
                savedRange = range.cloneRange();
            } else {
                editor.appendChild(document.createTextNode(text));
            }

            markDirty();
            editor.focus();
        }

        window.forumVisualEditorInsertText = insertTextAtSelection;

        function runCommand(command) {
            restoreSelection();

            if (command === 'link') {
                var url = window.prompt('URL');
                if (!url) {
                    return;
                }
                document.execCommand('createLink', false, url);
            } else if (command === 'quote') {
                var quote = quoteAtRange(savedRange);
                if (quote) {
                    exitQuote(quote);
                    return;
                }
                document.execCommand('formatBlock', false, 'blockquote');
            } else if (command === 'code') {
                document.execCommand('formatBlock', false, 'pre');
            } else {
                document.execCommand(command, false, null);
            }

            markDirty();
            editor.focus();
        }

        function insertEmbed(token, html) {
            var span = document.createElement('span');
            var selection;
            var range;

            span.className = 'forum-editor-embed';
            span.setAttribute('contenteditable', 'false');
            span.setAttribute('data-forum-autotag', token);
            span.innerHTML = html;

            restoreSelection();
            selection = window.getSelection ? window.getSelection() : null;

            if (selection && selection.rangeCount) {
                range = selection.getRangeAt(0);
                range.deleteContents();
                range.insertNode(span);
                range.setStartAfter(span);
                range.collapse(true);
                selection.removeAllRanges();
                selection.addRange(range);
                savedRange = range.cloneRange();
            } else {
                editor.appendChild(span);
            }

            editor.appendChild(document.createTextNode(' '));
            markDirty();
        }

        function renderAutotag(token) {
            if (!renderUrl || !window.fetch) {
                insertEmbed(token, '<span class="forum-editor-embed-label">Media</span>');
                return;
            }

            fetch(renderUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'},
                body: 'token=' + encodeURIComponent(token)
            })
                .then(function (response) { return response.json(); })
                .then(function (data) {
                    insertEmbed(token, data && data.html ? data.html : '<span class="forum-editor-embed-label">Media</span>');
                })
                .catch(function () {
                    insertEmbed(token, '<span class="forum-editor-embed-label">Media</span>');
                });
        }

        editor.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter') {
                return;
            }

            rememberSelection();

            if (event.shiftKey) {
                event.preventDefault();
                restoreSelection();

                var selection = window.getSelection ? window.getSelection() : null;
                var range = selection && selection.rangeCount ? selection.getRangeAt(0) : null;
                if (!range) {
                    return;
                }

                var br = document.createElement('br');
                br.setAttribute('data-forum-soft-break', '1');
                range.deleteContents();
                range.insertNode(br);
                range.setStartAfter(br);
                range.collapse(true);
                selection.removeAllRanges();
                selection.addRange(range);
                savedRange = range.cloneRange();
                markDirty();
                return;
            }

            var quote = quoteAtRange(savedRange);
            if (quote && isAtQuoteEnd(quote, savedRange)) {
                event.preventDefault();
                exitQuote(quote);
                return;
            }

            // A normal Enter is a paragraph boundary. Browsers do not behave
            // consistently for contenteditable, so force insertParagraph.
            event.preventDefault();
            restoreSelection();
            document.execCommand('insertParagraph', false, null);
            markDirty();
        });

        editor.addEventListener('input', markDirty);
        editor.addEventListener('keyup', rememberSelection);
        editor.addEventListener('mouseup', rememberSelection);
        editor.addEventListener('focus', rememberSelection);

        document.addEventListener('selectionchange', function () {
            if (document.activeElement === editor || editor.contains(document.activeElement)) {
                rememberSelection();
            }
        });

        if (toolbar) {
            toolbar.addEventListener('mousedown', function (event) {
                var button = closestButton(event.target);
                if (button) {
                    event.preventDefault();
                }
            });

            toolbar.addEventListener('click', function (event) {
                var launcher = event.target.closest ? event.target.closest('[data-mg-picker-url]') : null;
                if (launcher && transport && toolbar.contains(launcher)) {
                    event.preventDefault();
                    event.stopPropagation();
                    rememberSelection();
                    mediaPickerWindow = window.open(launcher.getAttribute('data-mg-picker-url'),
                        'mediagallery-picker', 'width=920,height=720,resizable=yes,scrollbars=yes');
                    if (mediaPickerWindow) {
                        mediaPickerWindow.focus();
                    } else {
                        window.alert(/^(fr)/i.test(document.documentElement.lang || '') ?
                            'Autorisez les fenêtres contextuelles pour ajouter un média.' :
                            'Allow pop-ups to add media.');
                    }
                    return;
                }
                var button = closestButton(event.target);
                if (!button) {
                    return;
                }
                event.preventDefault();
                runCommand(button.getAttribute('data-forum-command'));
            });
        }

        if (transport) {
            // Handle the native picker reply even if MediaGallery's parent-page
            // asset has not loaded. Stop its generic listener from inserting twice.
            window.addEventListener('message', function (event) {
                var data = event.data;
                if (!mediaPickerWindow || event.source !== mediaPickerWindow ||
                    event.origin !== window.location.origin || !data ||
                    data.source !== 'mediagallery' || data.action !== 'insert' ||
                    (data.target !== '#forum-media-transport' && data.target !== 'textarea[name="forum_media_transport"]') ||
                    typeof data.value !== 'string') {
                    return;
                }
                event.stopImmediatePropagation();
                renderAutotag(data.value);
            }, true);
            transport.addEventListener('input', function () {
                var token = transport.value;
                if (!token) {
                    return;
                }
                transport.value = '';
                renderAutotag(token);
            });
        }

        if (form) {
            form.addEventListener('submit', function () {
                if (dirtyField.value === '1') {
                    htmlField.value = editor.innerHTML;
                }
            });
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        var editor = document.getElementById('forum-visual-editor');
        if (editor) {
            initEditor(editor);
        }
    });
}());
