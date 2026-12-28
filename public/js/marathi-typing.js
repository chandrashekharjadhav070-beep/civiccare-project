/**
 * CivicCare Built-in Marathi Typing & On-Screen Keyboard
 * - Phonetic Marathi Transliteration (type in English -> converts to मराठी on Space/Enter or click)
 * - Live suggestions via Laravel proxy (/marathi-transliterate) + offline phonetic fallback
 * - Built-in On-Screen Marathi Devanagari Keyboard (स्वर, मात्रा, व्यंजने, अंक)
 * - Auto-injects a clean typing toggle bar inside forms + floating bottom-right control
 * - Shortcut: Ctrl + G toggles Marathi Typing ON/OFF
 */
(function () {
    'use strict';

    const STORAGE_KEY = 'civiccare_marathi_typing';
    const TRANSLIT_URL = document.body?.dataset?.transliterateUrl || '/marathi-transliterate';

    let marathiEnabled = localStorage.getItem(STORAGE_KEY) === 'on';
    let activeInput = null;
    let currentSuggestions = [];
    let selectedIndex = 0;
    let debounceTimer = null;
    let fetchSeq = 0;

    const EXCLUDED_TYPES = new Set([
        'email', 'password', 'number', 'tel', 'file', 'hidden', 'date',
        'datetime-local', 'time', 'url', 'checkbox', 'radio', 'submit', 'button', 'color', 'range'
    ]);

    const EXCLUDED_NAMES = /email|password|phone|mobile|invite_code|tracking_id|csrf|_token/i;

    function isEligibleInput(el) {
        if (!el) return false;
        const tag = el.tagName;
        if (tag !== 'INPUT' && tag !== 'TEXTAREA') return false;
        if (el.readOnly || el.disabled) return false;
        if (tag === 'INPUT') {
            const type = (el.type || 'text').toLowerCase();
            if (EXCLUDED_TYPES.has(type)) return false;
        }
        const nameId = `${el.name || ''} ${el.id || ''}`;
        if (EXCLUDED_NAMES.test(nameId)) return false;
        return true;
    }

    // ---------- Offline Phonetic Fallback (English -> Devanagari) ----------
    const VOWELS = [
        ['aa', 'आ', 'ा'], ['ai', 'ऐ', 'ै'], ['au', 'औ', 'ौ'], ['ee', 'ई', 'ी'],
        ['ii', 'ई', 'ी'], ['oo', 'ऊ', 'ू'], ['uu', 'ऊ', 'ू'], ['ri', 'ऋ', 'ृ'],
        ['a', 'अ', ''], ['i', 'इ', 'ि'], ['u', 'उ', 'ु'], ['e', 'ए', 'े'], ['o', 'ओ', 'ो']
    ];

    const CONSONANTS = [
        ['ksh', 'क्ष'], ['dny', 'ज्ञ'], ['gny', 'ज्ञ'], ['shr', 'श्र'],
        ['chh', 'छ'], ['kh', 'ख'], ['gh', 'घ'], ['ch', 'च'], ['jh', 'झ'],
        ['th', 'थ'], ['dh', 'ध'], ['ph', 'फ'], ['bh', 'भ'], ['sh', 'श'],
        ['ng', 'ङ'], ['nj', 'ञ'],
        ['k', 'क'], ['g', 'ग'], ['j', 'ज'], ['t', 'त'], ['d', 'द'],
        ['n', 'न'], ['p', 'प'], ['f', 'फ'], ['b', 'ब'], ['m', 'म'],
        ['y', 'य'], ['r', 'र'], ['l', 'ल'], ['v', 'व'], ['w', 'व'],
        ['s', 'स'], ['h', 'ह'], ['z', 'झ'], ['c', 'क'], ['q', 'क'], ['x', 'क्स']
    ];

    function offlinePhonetic(word) {
        const w = word.toLowerCase();
        let i = 0;
        let out = '';
        while (i < w.length) {
            let matchedCons = null;
            for (const [lat, dev] of CONSONANTS) {
                if (w.startsWith(lat, i)) {
                    matchedCons = [lat, dev];
                    break;
                }
            }
            if (matchedCons) {
                i += matchedCons[0].length;
                let matchedVowel = null;
                for (const [vLat, , matra] of VOWELS) {
                    if (w.startsWith(vLat, i)) {
                        matchedVowel = [vLat, matra];
                        break;
                    }
                }
                if (matchedVowel) {
                    out += matchedCons[1] + matchedVowel[1];
                    i += matchedVowel[0].length;
                } else {
                    const nextChar = w[i];
                    if (nextChar && /[a-z]/.test(nextChar)) {
                        out += matchedCons[1] + '्';
                    } else {
                        out += matchedCons[1];
                    }
                }
                continue;
            }

            let matchedVowel = null;
            for (const [vLat, indep] of VOWELS) {
                if (w.startsWith(vLat, i)) {
                    matchedVowel = [vLat, indep];
                    break;
                }
            }
            if (matchedVowel) {
                out += matchedVowel[1];
                i += matchedVowel[0].length;
                continue;
            }

            out += w[i];
            i += 1;
        }
        return out;
    }

    // ---------- Styles ----------
    const style = document.createElement('style');
    style.textContent = `
        .mr-form-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            padding: 0.6rem 0.85rem;
            margin-bottom: 1rem;
            border-radius: 10px;
            background: var(--bg, #f8fafc);
            border: 1px solid var(--border, #cbd5e1);
            font-size: 0.88rem;
        }
        .mr-form-bar-title {
            font-weight: 600;
            color: var(--text, #1e293b);
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }
        .mr-form-bar-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem;
            align-items: center;
        }
        .mr-pill-btn {
            cursor: pointer;
            border: 1px solid var(--border, #cbd5e1);
            background: var(--card, #ffffff);
            color: var(--text, #1e293b);
            padding: 0.3rem 0.7rem;
            border-radius: 999px;
            font-size: 0.82rem;
            font-weight: 600;
            transition: all 0.15s ease;
        }
        .mr-pill-btn:hover {
            border-color: var(--primary, #2563eb);
        }
        .mr-pill-btn.active {
            background: var(--primary, #2563eb);
            color: #ffffff;
            border-color: var(--primary, #2563eb);
        }
        .mr-hint-text {
            width: 100%;
            font-size: 0.78rem;
            color: var(--muted, #64748b);
            margin-top: 0.15rem;
        }
        .mr-floating-widget {
            position: fixed;
            right: 16px;
            bottom: 16px;
            z-index: 9990;
            display: flex;
            gap: 6px;
            align-items: center;
        }
        .mr-float-btn {
            cursor: pointer;
            border: 1px solid var(--border, #cbd5e1);
            background: var(--card, #ffffff);
            color: var(--text, #1e293b);
            padding: 0.5rem 0.9rem;
            border-radius: 999px;
            font-size: 0.84rem;
            font-weight: 700;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.14);
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }
        .mr-float-btn.active {
            background: var(--primary, #2563eb);
            color: #ffffff;
            border-color: var(--primary, #2563eb);
        }
        .mr-suggest-box {
            position: fixed;
            z-index: 9999;
            background: var(--card, #ffffff);
            color: var(--text, #1e293b);
            border: 1px solid var(--primary, #2563eb);
            border-radius: 10px;
            box-shadow: 0 10px 28px rgba(0, 0, 0, 0.18);
            padding: 0.35rem;
            display: none;
            flex-wrap: wrap;
            gap: 0.25rem;
            max-width: 440px;
        }
        .mr-suggest-item {
            cursor: pointer;
            padding: 0.3rem 0.6rem;
            border-radius: 6px;
            font-size: 0.95rem;
            border: 1px solid transparent;
            background: transparent;
            color: var(--text, #1e293b);
        }
        .mr-suggest-item:hover,
        .mr-suggest-item.selected {
            background: var(--primary, #2563eb);
            color: #ffffff;
        }
        .mr-suggest-num {
            opacity: 0.65;
            font-size: 0.72rem;
            margin-right: 3px;
        }
        .mr-osk-panel {
            position: fixed;
            left: 50%;
            bottom: 64px;
            transform: translateX(-50%);
            width: min(680px, 96vw);
            z-index: 9995;
            background: var(--card, #ffffff);
            color: var(--text, #1e293b);
            border: 1px solid var(--border, #cbd5e1);
            border-radius: 14px;
            box-shadow: 0 14px 38px rgba(0, 0, 0, 0.24);
            padding: 0.75rem;
            display: none;
        }
        .mr-osk-panel.open {
            display: block;
        }
        .mr-osk-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
            font-size: 0.85rem;
            font-weight: 700;
        }
        .mr-osk-row {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            margin-bottom: 5px;
        }
        .mr-osk-key {
            cursor: pointer;
            min-width: 34px;
            height: 34px;
            padding: 0 6px;
            border-radius: 6px;
            border: 1px solid var(--border, #cbd5e1);
            background: var(--bg, #f8fafc);
            color: var(--text, #1e293b);
            font-size: 0.98rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .mr-osk-key:hover {
            background: var(--primary, #2563eb);
            color: #ffffff;
            border-color: var(--primary, #2563eb);
        }
        .mr-osk-key.wide {
            padding: 0 12px;
            font-size: 0.82rem;
        }
        .mr-input-active {
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.28) !important;
        }
    `;
    document.head.appendChild(style);

    // ---------- Suggestion Popup ----------
    const suggestBox = document.createElement('div');
    suggestBox.className = 'mr-suggest-box';
    suggestBox.setAttribute('role', 'listbox');
    document.body.appendChild(suggestBox);

    function hideSuggestions() {
        suggestBox.style.display = 'none';
        currentSuggestions = [];
        selectedIndex = 0;
    }

    function positionSuggestBox(el) {
        if (!el) return;
        const rect = el.getBoundingClientRect();
        const top = Math.min(window.innerHeight - 60, rect.bottom + 4);
        const left = Math.max(8, Math.min(window.innerWidth - 360, rect.left));
        suggestBox.style.top = `${top}px`;
        suggestBox.style.left = `${left}px`;
    }

    function renderSuggestions() {
        if (!currentSuggestions.length || !activeInput) {
            hideSuggestions();
            return;
        }
        suggestBox.innerHTML = '';
        currentSuggestions.forEach((word, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'mr-suggest-item' + (idx === selectedIndex ? ' selected' : '');
            btn.innerHTML = `<span class="mr-suggest-num">${idx + 1}.</span>${word}`;
            btn.addEventListener('mousedown', (e) => {
                e.preventDefault();
                applySuggestion(word, true);
            });
            suggestBox.appendChild(btn);
        });
        positionSuggestBox(activeInput);
        suggestBox.style.display = 'flex';
    }

    function getCurrentEnglishWord(el) {
        const pos = el.selectionStart ?? el.value.length;
        const before = el.value.slice(0, pos);
        const match = before.match(/([a-zA-Z]+)$/);
        if (!match) return null;
        return {
            word: match[1],
            start: pos - match[1].length,
            end: pos
        };
    }

    function applySuggestion(replacement, addSpace) {
        if (!activeInput) return;
        const info = getCurrentEnglishWord(activeInput);
        if (!info) {
            hideSuggestions();
            return;
        }
        const before = activeInput.value.slice(0, info.start);
        const after = activeInput.value.slice(info.end);
        const suffix = addSpace ? ' ' : '';
        activeInput.value = before + replacement + suffix + after;
        const newPos = info.start + replacement.length + suffix.length;
        activeInput.setSelectionRange(newPos, newPos);
        activeInput.dispatchEvent(new Event('input', { bubbles: true }));
        hideSuggestions();
    }

    async function fetchSuggestions(word) {
        const seq = ++fetchSeq;
        const fallback = offlinePhonetic(word);
        let list = [];

        try {
            const resp = await fetch(`${TRANSLIT_URL}?text=${encodeURIComponent(word)}`, {
                headers: { 'Accept': 'application/json' }
            });
            if (resp.ok) {
                const data = await resp.json();
                if (Array.isArray(data.suggestions) && data.suggestions.length) {
                    list = data.suggestions;
                }
            }
        } catch (_) {
            // Offline fallback handles it below
        }

        if (seq !== fetchSeq || !marathiEnabled || !activeInput) return;

        if (!list.length && fallback && fallback !== word) {
            list = [fallback];
        }
        if (list.length && !list.includes(word)) {
            list.push(word);
        }
        currentSuggestions = list.slice(0, 6);
        selectedIndex = 0;
        renderSuggestions();
    }

    // ---------- On-Screen Marathi Keyboard ----------
    const oskPanel = document.createElement('div');
    oskPanel.className = 'mr-osk-panel';
    oskPanel.innerHTML = `
        <div class="mr-osk-header">
            <span>&#9000; मराठी कीबोर्ड (Marathi On-Screen Keyboard)</span>
            <button type="button" class="mr-pill-btn" id="mrOskCloseBtn">&#10005; Close</button>
        </div>
        <div id="mrOskKeys"></div>
    `;
    document.body.appendChild(oskPanel);

    const OSK_ROWS = [
        ['अ', 'आ', 'इ', 'ई', 'उ', 'ऊ', 'ऋ', 'ए', 'ऐ', 'ओ', 'औ', 'अं', 'अः'],
        ['ा', 'ि', 'ी', 'ु', 'ू', 'ृ', 'े', 'ै', 'ो', 'ौ', 'ं', 'ः', 'ँ', '्', 'ॅ', 'ॉ'],
        ['क', 'ख', 'ग', 'घ', 'च', 'छ', 'ज', 'झ', 'ट', 'ठ', 'ड', 'ढ', 'ण'],
        ['त', 'थ', 'द', 'ध', 'न', 'प', 'फ', 'ब', 'भ', 'म', 'य', 'र', 'ल'],
        ['व', 'श', 'ष', 'स', 'ह', 'ळ', 'क्ष', 'ज्ञ', '०', '१', '२', '३', '४', '५', '६', '७', '८', '९']
    ];

    const oskContainer = oskPanel.querySelector('#mrOskKeys');
    OSK_ROWS.forEach((row) => {
        const rowDiv = document.createElement('div');
        rowDiv.className = 'mr-osk-row';
        row.forEach((ch) => {
            const key = document.createElement('button');
            key.type = 'button';
            key.className = 'mr-osk-key';
            key.textContent = ch;
            key.addEventListener('mousedown', (e) => {
                e.preventDefault();
                insertAtCursor(ch);
            });
            rowDiv.appendChild(key);
        });
        oskContainer.appendChild(rowDiv);
    });

    const ctrlRow = document.createElement('div');
    ctrlRow.className = 'mr-osk-row';
    [
        { label: 'Space (जागा)', action: () => insertAtCursor(' ') },
        { label: '। (पूर्णविराम)', action: () => insertAtCursor('।') },
        { label: '⌫ Backspace', action: () => backspaceAtCursor() }
    ].forEach((item) => {
        const key = document.createElement('button');
        key.type = 'button';
        key.className = 'mr-osk-key wide';
        key.textContent = item.label;
        key.addEventListener('mousedown', (e) => {
            e.preventDefault();
            item.action();
        });
        ctrlRow.appendChild(key);
    });
    oskContainer.appendChild(ctrlRow);

    function insertAtCursor(text) {
        if (!activeInput) {
            const first = Array.from(document.querySelectorAll('input, textarea')).find(isEligibleInput);
            if (first) {
                first.focus();
                activeInput = first;
            } else {
                return;
            }
        }
        const start = activeInput.selectionStart ?? activeInput.value.length;
        const end = activeInput.selectionEnd ?? activeInput.value.length;
        activeInput.value = activeInput.value.slice(0, start) + text + activeInput.value.slice(end);
        const pos = start + text.length;
        activeInput.setSelectionRange(pos, pos);
        activeInput.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function backspaceAtCursor() {
        if (!activeInput) return;
        const start = activeInput.selectionStart ?? activeInput.value.length;
        const end = activeInput.selectionEnd ?? activeInput.value.length;
        if (start !== end) {
            activeInput.value = activeInput.value.slice(0, start) + activeInput.value.slice(end);
            activeInput.setSelectionRange(start, start);
        } else if (start > 0) {
            activeInput.value = activeInput.value.slice(0, start - 1) + activeInput.value.slice(end);
            activeInput.setSelectionRange(start - 1, start - 1);
        }
        activeInput.dispatchEvent(new Event('input', { bubbles: true }));
    }

    oskPanel.querySelector('#mrOskCloseBtn').addEventListener('click', () => {
        oskPanel.classList.remove('open');
    });

    function toggleKeyboard() {
        oskPanel.classList.toggle('open');
    }

    // ---------- Floating Widget & Per-Form Bars ----------
    const floatingWidget = document.createElement('div');
    floatingWidget.className = 'mr-floating-widget';
    floatingWidget.innerHTML = `
        <button type="button" class="mr-float-btn" id="mrFloatToggle" title="Toggle Marathi Phonetic Typing (Ctrl+G)">
            <span id="mrFloatLabel"></span>
        </button>
        <button type="button" class="mr-float-btn" id="mrFloatOsk" title="Open On-Screen Marathi Keyboard">
            &#9000; कीबोर्ड
        </button>
    `;
    document.body.appendChild(floatingWidget);

    const floatToggleBtn = floatingWidget.querySelector('#mrFloatToggle');
    const floatLabel = floatingWidget.querySelector('#mrFloatLabel');
    floatingWidget.querySelector('#mrFloatOsk').addEventListener('click', toggleKeyboard);

    function syncAllControls() {
        localStorage.setItem(STORAGE_KEY, marathiEnabled ? 'on' : 'off');
        floatToggleBtn.classList.toggle('active', marathiEnabled);
        floatLabel.textContent = marathiEnabled ? 'मराठी टायपिंग: ON' : 'मराठी टायपिंग: OFF';

        document.querySelectorAll('.mr-bar-en').forEach((b) => b.classList.toggle('active', !marathiEnabled));
        document.querySelectorAll('.mr-bar-mr').forEach((b) => b.classList.toggle('active', marathiEnabled));
        document.querySelectorAll('.mr-hint-text').forEach((h) => {
            h.textContent = marathiEnabled
                ? 'मराठी टायपिंग सुरू आहे: इंग्रजीत टाईप करा आणि Space दाबा (उदा. paani → पाणी, ashta → आष्टा) • Ctrl+G'
                : 'Select "मराठी टायपिंग" to type your details in Marathi (e.g., paani + Space → पाणी) or open the Marathi keyboard.';
        });

        if (!marathiEnabled) hideSuggestions();
    }

    floatToggleBtn.addEventListener('click', () => {
        marathiEnabled = !marathiEnabled;
        syncAllControls();
    });

    function injectFormBars() {
        const forms = document.querySelectorAll('form');
        forms.forEach((form) => {
            if (form.classList.contains('inline-form')) return;
            const eligible = Array.from(form.querySelectorAll('input, textarea')).filter(isEligibleInput);
            if (!eligible.length) return;
            if (form.querySelector('.mr-form-bar')) return;

            const bar = document.createElement('div');
            bar.className = 'mr-form-bar';
            bar.innerHTML = `
                <div class="mr-form-bar-title">&#9997;&#65039; Typing Language / टायपिंग भाषा:</div>
                <div class="mr-form-bar-actions">
                    <button type="button" class="mr-pill-btn mr-bar-en">English</button>
                    <button type="button" class="mr-pill-btn mr-bar-mr">मराठी टायपिंग</button>
                    <button type="button" class="mr-pill-btn mr-bar-osk">&#9000; कीबोर्ड</button>
                </div>
                <div class="mr-hint-text"></div>
            `;
            bar.querySelector('.mr-bar-en').addEventListener('click', () => {
                marathiEnabled = false;
                syncAllControls();
            });
            bar.querySelector('.mr-bar-mr').addEventListener('click', () => {
                marathiEnabled = true;
                syncAllControls();
            });
            bar.querySelector('.mr-bar-osk').addEventListener('click', toggleKeyboard);

            form.insertBefore(bar, form.firstChild);
        });
        syncAllControls();
    }

    // ---------- Input Event Listeners ----------
    document.addEventListener('focusin', (e) => {
        if (isEligibleInput(e.target)) {
            if (activeInput && activeInput !== e.target) {
                activeInput.classList.remove('mr-input-active');
            }
            activeInput = e.target;
            if (marathiEnabled) activeInput.classList.add('mr-input-active');
        } else if (!e.target.closest('.mr-osk-panel') && !e.target.closest('.mr-suggest-box')) {
            hideSuggestions();
        }
    });

    document.addEventListener('input', (e) => {
        if (!marathiEnabled || !isEligibleInput(e.target)) return;
        activeInput = e.target;
        const info = getCurrentEnglishWord(activeInput);
        if (!info || !info.word) {
            hideSuggestions();
            return;
        }
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => fetchSuggestions(info.word), 120);
    });

    document.addEventListener('keydown', (e) => {
        // Ctrl + G toggles Marathi typing globally
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'g') {
            e.preventDefault();
            marathiEnabled = !marathiEnabled;
            syncAllControls();
            return;
        }

        if (!marathiEnabled || !activeInput || document.activeElement !== activeInput) return;

        if (currentSuggestions.length) {
            if (e.key === ' ' || e.key === 'Enter') {
                e.preventDefault();
                applySuggestion(currentSuggestions[selectedIndex] || currentSuggestions[0], e.key === ' ');
                return;
            }
            if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
                e.preventDefault();
                selectedIndex = (selectedIndex + 1) % currentSuggestions.length;
                renderSuggestions();
                return;
            }
            if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
                e.preventDefault();
                selectedIndex = (selectedIndex - 1 + currentSuggestions.length) % currentSuggestions.length;
                renderSuggestions();
                return;
            }
            if (e.key === 'Escape') {
                e.preventDefault();
                hideSuggestions();
                return;
            }
            if (/^[1-6]$/.test(e.key)) {
                const idx = parseInt(e.key, 10) - 1;
                if (currentSuggestions[idx]) {
                    e.preventDefault();
                    applySuggestion(currentSuggestions[idx], true);
                    return;
                }
            }
        } else if (e.key === ' ') {
            // Instant conversion if user typed fast before debounce finished
            const info = getCurrentEnglishWord(activeInput);
            if (info && info.word) {
                e.preventDefault();
                const fallback = offlinePhonetic(info.word);
                applySuggestion(fallback || info.word, true);
            }
        }
    });

    window.addEventListener('scroll', () => {
        if (suggestBox.style.display === 'flex' && activeInput) {
            positionSuggestBox(activeInput);
        }
    }, true);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', injectFormBars);
    } else {
        injectFormBars();
    }
})();
