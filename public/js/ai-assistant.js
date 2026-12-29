(function () {
    'use strict';

    const root = document.getElementById('aiAssistantRoot');
    if (!root) return;

    const csrfToken = root.dataset.csrf || '';
    const chatUrl = root.dataset.chatUrl || '';
    const statusUrl = root.dataset.statusUrl || '';
    const indexUrl = root.dataset.indexUrl || '#';
    const modelName = root.dataset.modelName || 'llama3.2:3b';

    let activeSessionId = root.dataset.sessionId || '';
    let isSending = false;
    let timerInterval = null;

    const feed = document.getElementById('aiMessageFeed');
    const welcomeState = document.getElementById('aiWelcomeState');
    const form = document.getElementById('aiChatForm');
    const input = document.getElementById('aiMessageInput');
    const sendBtn = document.getElementById('aiSendBtn');
    const sendIcon = sendBtn?.querySelector('.ai-send-icon');
    const sendSpinner = sendBtn?.querySelector('.ai-send-spinner');
    const charCount = document.getElementById('aiCharCount');
    const activeTitleEl = document.getElementById('aiActiveTitle');
    const sessionList = document.getElementById('aiSessionList');
    const sessionCountEl = document.getElementById('aiSessionCount');
    const inlineAlert = document.getElementById('aiInlineAlert');
    const inlineAlertText = document.getElementById('aiInlineAlertText');
    const inlineAlertClose = document.getElementById('aiInlineAlertClose');
    const statusPill = document.getElementById('aiStatusPill');
    const statusText = document.getElementById('aiStatusText');
    const checkStatusBtn = document.getElementById('aiCheckStatusBtn');
    const sessionPanel = document.getElementById('aiSessionPanel');
    const sessionBackdrop = document.getElementById('aiSessionBackdrop');
    const historyToggleBtn = document.getElementById('aiHistoryToggleBtn');
    const historyCloseBtn = document.getElementById('aiHistoryCloseBtn');

    function escapeHtml(text) {
        return String(text ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatInlineMarkdown(escapedLine) {
        const codeTokens = [];
        let out = escapedLine.replace(/`([^`]+)`/g, (_, code) => {
            const idx = codeTokens.length;
            codeTokens.push(`<code>${code}</code>`);
            return `%%AICODE${idx}%%`;
        });

        out = out.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');

        codeTokens.forEach((html, idx) => {
            out = out.replace(`%%AICODE${idx}%%`, html);
        });

        return out;
    }

    function renderSafeMarkdown(rawText) {
        const escaped = escapeHtml(String(rawText ?? '').replace(/\r\n/g, '\n'));
        const lines = escaped.split('\n');
        const blocks = [];
        let listType = null;
        let listItems = [];
        let paragraphLines = [];

        function flushList() {
            if (!listType || !listItems.length) return;
            blocks.push(`<${listType}>${listItems.map((item) => `<li>${item}</li>`).join('')}</${listType}>`);
            listType = null;
            listItems = [];
        }

        function flushParagraph() {
            if (!paragraphLines.length) return;
            blocks.push(`<p>${paragraphLines.join('<br>')}</p>`);
            paragraphLines = [];
        }

        lines.forEach((line) => {
            const trimmed = line.trim();
            if (trimmed === '') {
                flushParagraph();
                flushList();
                return;
            }

            const ulMatch = trimmed.match(/^[-*]\s+(.+)$/);
            const olMatch = trimmed.match(/^\d+\.\s+(.+)$/);

            if (ulMatch) {
                flushParagraph();
                if (listType !== 'ul') {
                    flushList();
                    listType = 'ul';
                }
                listItems.push(formatInlineMarkdown(ulMatch[1]));
                return;
            }

            if (olMatch) {
                flushParagraph();
                if (listType !== 'ol') {
                    flushList();
                    listType = 'ol';
                }
                listItems.push(formatInlineMarkdown(olMatch[1]));
                return;
            }

            flushList();
            paragraphLines.push(formatInlineMarkdown(line));
        });

        flushParagraph();
        flushList();

        return blocks.join('') || '<p></p>';
    }

    function sparkIconSvg() {
        return '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24">'
            + '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" '
            + 'd="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />'
            + '</svg>';
    }

    function scrollToBottom() {
        if (!feed) return;
        feed.scrollTop = feed.scrollHeight;
    }

    function autoResizeInput() {
        if (!input) return;
        input.style.height = 'auto';
        input.style.height = `${Math.min(input.scrollHeight, 140)}px`;
        if (charCount) {
            charCount.textContent = `${input.value.length} / 1500`;
        }
    }

    function showAlert(msg) {
        if (!inlineAlert || !inlineAlertText) return;
        inlineAlertText.textContent = msg;
        inlineAlert.classList.remove('is-hidden');
    }

    function hideAlert() {
        if (!inlineAlert) return;
        inlineAlert.classList.add('is-hidden');
    }

    function setLoadingState(loading) {
        isSending = loading;
        if (sendBtn) sendBtn.disabled = loading;
        if (input) input.disabled = loading;
        if (sendIcon) sendIcon.classList.toggle('is-hidden', loading);
        if (sendSpinner) sendSpinner.classList.toggle('is-hidden', !loading);
    }

    function appendMessage(payload) {
        if (!feed) return null;
        if (welcomeState) welcomeState.classList.add('is-hidden');

        const isAssistant = payload.role === 'assistant';
        const isFailed = payload.status === 'failed';
        const article = document.createElement('article');
        article.className = `ai-msg ${isAssistant ? 'ai-msg--assistant' : 'ai-msg--user'}${isFailed ? ' is-failed' : ''}`;

        if (isAssistant) {
            const avatar = document.createElement('div');
            avatar.className = 'ai-assistant-avatar';
            avatar.setAttribute('aria-hidden', 'true');
            avatar.innerHTML = sparkIconSvg();
            article.appendChild(avatar);
        }

        const body = document.createElement('div');
        body.className = 'ai-msg-body';

        const bubble = document.createElement('div');
        bubble.className = 'ai-msg-bubble';

        const textEl = document.createElement('div');
        textEl.className = 'ai-msg-text';
        if (isAssistant) {
            textEl.innerHTML = renderSafeMarkdown(payload.content || '');
        } else {
            textEl.textContent = payload.content || '';
        }
        bubble.appendChild(textEl);
        body.appendChild(bubble);

        if (isAssistant && Array.isArray(payload.context_sources) && payload.context_sources.length > 0) {
            const sourceRow = document.createElement('div');
            sourceRow.className = 'ai-source-row';
            const label = document.createElement('span');
            label.className = 'ai-source-label';
            label.textContent = 'Sumber Data:';
            sourceRow.appendChild(label);

            payload.context_sources.forEach((src) => {
                const chip = document.createElement('span');
                chip.className = 'ai-source-chip';
                chip.textContent = String(src);
                sourceRow.appendChild(chip);
            });
            body.appendChild(sourceRow);
        }

        const meta = document.createElement('div');
        meta.className = 'ai-msg-meta';
        const parts = [];
        if (payload.created_at_label) parts.push(payload.created_at_label);
        if (isAssistant && payload.model_name) parts.push(payload.model_name);
        if (isAssistant && typeof payload.response_time_ms === 'number') {
            parts.push(`${(payload.response_time_ms / 1000).toFixed(1).replace('.', ',')} dtk`);
        }
        meta.textContent = parts.join(' • ');

        if (isAssistant && !isFailed) {
            const copyBtn = document.createElement('button');
            copyBtn.type = 'button';
            copyBtn.className = 'ai-copy-btn';
            copyBtn.textContent = 'Salin';
            copyBtn.addEventListener('click', () => copyText(payload.content || '', copyBtn));
            meta.appendChild(copyBtn);
        }

        body.appendChild(meta);
        article.appendChild(body);
        feed.appendChild(article);
        scrollToBottom();
        return article;
    }

    function showTypingIndicator() {
        if (!feed) return null;
        if (welcomeState) welcomeState.classList.add('is-hidden');

        const article = document.createElement('article');
        article.className = 'ai-msg ai-msg--assistant';
        article.id = 'aiTypingIndicator';

        const avatar = document.createElement('div');
        avatar.className = 'ai-assistant-avatar';
        avatar.setAttribute('aria-hidden', 'true');
        avatar.innerHTML = sparkIconSvg();

        const body = document.createElement('div');
        body.className = 'ai-msg-body';

        const bubble = document.createElement('div');
        bubble.className = 'ai-msg-bubble ai-typing-bubble';

        const dots = document.createElement('span');
        dots.className = 'ai-typing-dots';
        dots.innerHTML = '<span></span><span></span><span></span>';

        const label = document.createElement('span');
        label.id = 'aiTypingLabel';
        label.textContent = 'Mengambil data & menyusun jawaban... 0,0 dtk';

        bubble.appendChild(dots);
        bubble.appendChild(label);
        body.appendChild(bubble);
        article.appendChild(avatar);
        article.appendChild(body);
        feed.appendChild(article);
        scrollToBottom();

        const startedAt = Date.now();
        clearInterval(timerInterval);
        timerInterval = setInterval(() => {
            const elapsed = ((Date.now() - startedAt) / 1000).toFixed(1).replace('.', ',');
            label.textContent = `Mengambil data & menyusun jawaban... ${elapsed} dtk`;
        }, 200);

        return article;
    }

    function removeTypingIndicator() {
        clearInterval(timerInterval);
        timerInterval = null;
        const el = document.getElementById('aiTypingIndicator');
        if (el) el.remove();
    }

    function copyText(text, btn) {
        if (!navigator.clipboard) return;
        navigator.clipboard.writeText(text).then(() => {
            const prev = btn.textContent;
            btn.textContent = 'Tersalin';
            setTimeout(() => { btn.textContent = prev; }, 1400);
        }).catch(() => {});
    }

    function updateSessionCount() {
        if (!sessionList || !sessionCountEl) return;
        const count = sessionList.querySelectorAll('[data-session-item]').length;
        sessionCountEl.textContent = `${count} percakapan tersimpan`;

        const emptyEl = document.getElementById('aiSessionEmpty');
        if (count === 0 && !emptyEl) {
            const div = document.createElement('div');
            div.className = 'ai-session-empty';
            div.id = 'aiSessionEmpty';
            div.innerHTML = '<p>Belum ada riwayat percakapan. Kirim pertanyaan pertama Anda untuk mulai menyimpan sesi.</p>';
            sessionList.appendChild(div);
        } else if (count > 0 && emptyEl) {
            emptyEl.remove();
        }
    }

    function upsertSessionSidebarItem(sessionData) {
        if (!sessionList || !sessionData || !sessionData.id) return;

        sessionList.querySelectorAll('.ai-session-item.is-active').forEach((el) => {
            el.classList.remove('is-active');
        });

        let item = sessionList.querySelector(`[data-session-item="${sessionData.id}"]`);
        if (item) {
            item.classList.add('is-active');
            const nameEl = item.querySelector('.ai-session-name');
            const metaEl = item.querySelector('.ai-session-meta');
            if (nameEl) nameEl.textContent = sessionData.title || 'Percakapan Baru';
            if (metaEl) metaEl.textContent = sessionData.last_message_human || 'Baru saja';
            sessionList.prepend(item);
            updateSessionCount();
            return;
        }

        item = document.createElement('div');
        item.className = 'ai-session-item is-active';
        item.dataset.sessionItem = String(sessionData.id);

        const link = document.createElement('a');
        link.className = 'ai-session-link';
        link.href = sessionData.url || indexUrl;

        const nameSpan = document.createElement('span');
        nameSpan.className = 'ai-session-name';
        nameSpan.textContent = sessionData.title || 'Percakapan Baru';

        const metaSpan = document.createElement('span');
        metaSpan.className = 'ai-session-meta';
        metaSpan.textContent = sessionData.last_message_human || 'Baru saja';

        link.appendChild(nameSpan);
        link.appendChild(metaSpan);

        const delForm = document.createElement('form');
        delForm.className = 'ai-session-delete-form';
        delForm.method = 'POST';
        delForm.action = sessionData.delete_url || '#';
        delForm.dataset.sessionDelete = String(sessionData.id);

        const delBtn = document.createElement('button');
        delBtn.type = 'submit';
        delBtn.className = 'ai-session-del-btn';
        delBtn.title = 'Hapus percakapan';
        delBtn.setAttribute('aria-label', `Hapus percakapan ${sessionData.title || ''}`);
        delBtn.innerHTML = '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24">'
            + '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" '
            + 'd="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />'
            + '</svg>';

        delForm.appendChild(delBtn);
        bindDeleteForm(delForm);

        item.appendChild(link);
        item.appendChild(delForm);
        sessionList.prepend(item);
        updateSessionCount();
    }

    function bindDeleteForm(delForm) {
        delForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const actionUrl = delForm.getAttribute('action') || '';
            if (!actionUrl || actionUrl === '#') return;
            if (!window.confirm('Hapus seluruh riwayat percakapan ini?')) return;

            const targetId = delForm.dataset.sessionDelete || '';

            try {
                const res = await fetch(actionUrl, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    showAlert(data.message || 'Gagal menghapus percakapan.');
                    return;
                }

                const item = sessionList?.querySelector(`[data-session-item="${targetId}"]`);
                if (item) item.remove();
                updateSessionCount();

                if (String(activeSessionId) === String(targetId)) {
                    window.location.href = indexUrl;
                }
            } catch {
                showAlert('Tidak dapat terhubung ke server untuk menghapus percakapan.');
            }
        });
    }

    async function checkOllamaStatus() {
        if (!statusUrl || !statusPill || !statusText) return;
        if (checkStatusBtn) checkStatusBtn.disabled = true;

        try {
            const res = await fetch(statusUrl, {
                headers: { 'Accept': 'application/json' },
            });
            const data = await res.json();
            statusPill.classList.remove('is-online', 'is-warning', 'is-offline');

            const labelModel = data.model || modelName;
            if (data.online && data.model_available) {
                statusPill.classList.add('is-online');
                statusText.textContent = `Ollama Aktif • ${labelModel}`;
            } else if (data.online) {
                statusPill.classList.add('is-warning');
                statusText.textContent = `Model ${labelModel} belum tersedia`;
            } else {
                statusPill.classList.add('is-offline');
                statusText.textContent = `Ollama Offline • ${labelModel}`;
            }
        } catch {
            statusPill.classList.remove('is-online', 'is-warning');
            statusPill.classList.add('is-offline');
            statusText.textContent = `Ollama Offline • ${modelName}`;
        } finally {
            if (checkStatusBtn) checkStatusBtn.disabled = false;
        }
    }

    async function handleSubmit(e) {
        e.preventDefault();
        if (isSending || !input) return;

        const message = input.value.trim();
        if (!message) return;

        if (!chatUrl) {
            showAlert('Endpoint backend AI Assistant belum terhubung (dikerjakan pada Sprint 10.3).');
            return;
        }

        hideAlert();
        const timeNow = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';
        appendMessage({ role: 'user', content: message, created_at_label: timeNow });

        input.value = '';
        autoResizeInput();
        setLoadingState(true);
        showTypingIndicator();

        try {
            const res = await fetch(chatUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    session_id: activeSessionId ? Number(activeSessionId) : null,
                    message,
                }),
            });

            const data = await res.json().catch(() => ({}));
            removeTypingIndicator();

            if (data.session && data.session.id) {
                activeSessionId = String(data.session.id);
                root.dataset.sessionId = activeSessionId;
                if (activeTitleEl) {
                    activeTitleEl.textContent = data.session.title || 'Percakapan Baru';
                }
                upsertSessionSidebarItem(data.session);
                if (data.session.url && window.history && window.history.replaceState) {
                    window.history.replaceState({}, '', data.session.url);
                }
            }

            if (!res.ok || data.ok === false) {
                if (data.assistant_message) {
                    appendMessage(data.assistant_message);
                }
                showAlert(data.message || 'Gagal memperoleh jawaban dari Ollama lokal. Pastikan aplikasi Ollama aktif.');
                return;
            }

            if (data.assistant_message) {
                appendMessage(data.assistant_message);
            }
        } catch {
            removeTypingIndicator();
            showAlert('Koneksi ke server terputus atau melebihi batas waktu. Periksa apakah Laragon & Ollama berjalan.');
        } finally {
            setLoadingState(false);
            input.focus();
        }
    }

    function openHistoryDrawer() {
        sessionPanel?.classList.add('is-open');
        sessionBackdrop?.classList.add('is-open');
        historyToggleBtn?.setAttribute('aria-expanded', 'true');
    }

    function closeHistoryDrawer() {
        sessionPanel?.classList.remove('is-open');
        sessionBackdrop?.classList.remove('is-open');
        historyToggleBtn?.setAttribute('aria-expanded', 'false');
    }

    // Format pesan assistant yang sudah dirender dari database (XSS-safe: baca textContent lalu escape)
    document.querySelectorAll('[data-format-md="1"]').forEach((el) => {
        el.innerHTML = renderSafeMarkdown(el.textContent || '');
    });

    // Tombol salin pada pesan hasil SSR
    document.querySelectorAll('[data-copy-msg]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const textEl = btn.closest('.ai-msg-body')?.querySelector('.ai-msg-text');
            copyText(textEl?.innerText || '', btn);
        });
    });

    // Quick prompt chips
    document.querySelectorAll('[data-quick-prompt]').forEach((chip) => {
        chip.addEventListener('click', () => {
            if (!input || isSending) return;
            input.value = chip.dataset.quickPrompt || '';
            autoResizeInput();
            input.focus();
        });
    });

    document.querySelectorAll('[data-session-delete]').forEach(bindDeleteForm);

    if (input) {
        input.addEventListener('input', autoResizeInput);
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                form?.requestSubmit();
            }
        });
    }

    form?.addEventListener('submit', handleSubmit);
    checkStatusBtn?.addEventListener('click', checkOllamaStatus);
    inlineAlertClose?.addEventListener('click', hideAlert);
    historyToggleBtn?.addEventListener('click', openHistoryDrawer);
    historyCloseBtn?.addEventListener('click', closeHistoryDrawer);
    sessionBackdrop?.addEventListener('click', closeHistoryDrawer);

    scrollToBottom();
})();