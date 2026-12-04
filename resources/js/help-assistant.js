export function initializeHelpAssistant() {
    const root = document.querySelector('[data-help-assistant]');
    if (! root) {
        return;
    }

    const toggle = root.querySelector('[data-help-toggle]');
    const closeBtn = root.querySelector('[data-help-close]');
    const panel = root.querySelector('[data-help-panel]');
    const form = root.querySelector('[data-help-form]');
    const input = root.querySelector('[data-help-input]');
    const suggestions = root.querySelector('[data-help-suggestions]');
    const resultsBox = root.querySelector('[data-help-results]');
    const searchUrl = root.dataset.searchUrl;

    if (! toggle || ! panel || ! form || ! input || ! resultsBox || ! searchUrl) {
        return;
    }

    let debounceTimer = null;
    let activeRequest = 0;

    const setOpen = (open) => {
        panel.hidden = ! open;
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
            input.focus();
        }
    };

    const renderMessage = (text, isMuted = true) => {
        resultsBox.innerHTML = '';
        const p = document.createElement('p');
        p.className = isMuted ? 'small text-muted mb-0' : 'small text-danger mb-0';
        p.textContent = text;
        resultsBox.append(p);
    };

    const renderResults = (items, query) => {
        resultsBox.innerHTML = '';
        resultsBox.hidden = false;
        if (suggestions) {
            suggestions.hidden = true;
        }

        if (! Array.isArray(items) || items.length === 0) {
            renderMessage(`"${query}" ke liye exact guide nahi mili. Short keyword try karein (maslan: bill, journal, payroll, cash flow, audit).`);
            return;
        }

        items.forEach((item) => {
            const card = document.createElement('div');
            card.className = 'help-result-card';

            const cat = document.createElement('div');
            cat.className = 'help-result-category';
            cat.textContent = item.category || 'Guide';
            card.append(cat);

            const title = document.createElement('div');
            title.className = 'help-result-title';
            title.textContent = item.title || '';
            card.append(title);

            if (item.matched_question) {
                const qEl = document.createElement('div');
                qEl.className = 'help-result-question';
                qEl.textContent = `Q: ${item.matched_question}`;
                card.append(qEl);
            }

            const answer = document.createElement('p');
            answer.className = 'help-result-answer';
            answer.textContent = item.answer || item.summary || '';
            card.append(answer);

            const actions = document.createElement('div');
            actions.className = 'help-result-actions';

            if (item.help_url) {
                const guideLink = document.createElement('a');
                guideLink.href = item.help_url;
                guideLink.className = 'btn btn-sm btn-outline-primary';
                guideLink.textContent = 'Read Guide';
                actions.append(guideLink);
            }

            if (item.open_url) {
                const openLink = document.createElement('a');
                openLink.href = item.open_url;
                openLink.className = 'btn btn-sm btn-primary';
                openLink.textContent = 'Open Screen';
                actions.append(openLink);
            }

            card.append(actions);
            resultsBox.append(card);
        });
    };

    const runSearch = async (rawQuery) => {
        const query = rawQuery.trim();
        if (query === '') {
            resultsBox.hidden = true;
            resultsBox.innerHTML = '';
            if (suggestions) {
                suggestions.hidden = false;
            }
            return;
        }

        const requestId = ++activeRequest;
        resultsBox.hidden = false;
        if (suggestions) {
            suggestions.hidden = true;
        }
        renderMessage('Searching verified guides...');

        try {
            const url = new URL(searchUrl, window.location.origin);
            url.searchParams.set('q', query);
            const response = await fetch(url.toString(), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });

            if (requestId !== activeRequest) {
                return;
            }
            if (! response.ok) {
                renderMessage('Search load nahi ho saki. Dobara try karein.', false);
                return;
            }

            const payload = await response.json();
            renderResults(payload.results ?? [], query);
        } catch {
            if (requestId === activeRequest) {
                renderMessage('Search load nahi ho saki. Dobara try karein.', false);
            }
        }
    };

    toggle.addEventListener('click', () => setOpen(panel.hidden));
    closeBtn?.addEventListener('click', () => setOpen(false));

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        runSearch(input.value);
    });

    input.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => runSearch(input.value), 220);
    });

    root.querySelectorAll('[data-help-chip]').forEach((chip) => {
        chip.addEventListener('click', () => {
            const q = chip.dataset.helpChip || '';
            input.value = q;
            runSearch(q);
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && ! panel.hidden) {
            setOpen(false);
        }
    });
}
