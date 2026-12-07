/** Progressive profile previews: retain every saved entry without JavaScript. */
(() => {
    'use strict';
    const profile = document.querySelector('.faculty-detail');
    if (!profile) return;
    const covers = [...profile.querySelectorAll('.faculty-detail-covers img')];
    if (covers.length > 1) {
        const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
        let current = 0;
        window.setInterval(() => {
            if (document.hidden || reducedMotion.matches) return;
            for (let step = 1; step < covers.length; step++) {
                const next = (current + step) % covers.length;
                const incoming = covers[next];
                if (!incoming.complete || !incoming.naturalWidth) continue;
                const outgoing = covers[current];
                incoming.hidden = false;
                incoming.classList.add('is-entering');
                current = next;
                incoming.animate(
                    [{ transform: 'translateX(-100%)' }, { transform: 'translateX(0)' }],
                    { duration: 650, easing: 'ease-in-out' }
                ).onfinish = () => {
                    outgoing.hidden = true;
                    incoming.classList.remove('is-entering');
                };
                break;
            }
        }, 3000);
    }
    const header = document.querySelector('.site-header');
    const tabs = profile.querySelector('.faculty-dashboard-nav');
    const card = profile.querySelector('.faculty-detail-card');
    function layout() {
        const headerHeight = header?.getBoundingClientRect().height || 0;
        const tabsHeight = tabs?.getBoundingClientRect().height || 0;
        profile.style.setProperty('--detail-header-height', `${headerHeight}px`);
        profile.style.setProperty('--detail-tabs-height', `${tabsHeight}px`);
        card?.classList.toggle('is-tall', card.getBoundingClientRect().height > innerHeight - headerHeight - tabsHeight - 40);
    }
    const observer = new ResizeObserver(layout);
    [header, tabs, card].filter(Boolean).forEach(element => observer.observe(element));
    window.addEventListener('resize', layout, { passive: true });

    profile.querySelectorAll('[data-list-toggle]').forEach(button => {
        const list = document.getElementById(button.getAttribute('aria-controls'));
        const extras = [...list.children].slice(3);
        if (!extras.length) return;
        const more = `Show all ${list.children.length}`;
        function setExpanded(open) {
            extras.forEach(item => { item.hidden = !open; });
            button.setAttribute('aria-expanded', String(open));
            button.textContent = open ? 'Show less' : more;
        }
        button.addEventListener('click', () => setExpanded(button.getAttribute('aria-expanded') !== 'true'));
        setExpanded(false);
        button.hidden = false;
    });
    const statement = profile.querySelector('.faculty-detail-statement');
    const statementButton = profile.querySelector('[data-text-toggle]');
    let statementOpen = false;
    function measureStatement() {
        if (!statement || !statementButton) return;
        statement.classList.remove('is-collapsed');
        const long = statement.scrollHeight > parseFloat(getComputedStyle(statement).lineHeight) * 3 + 1;
        statement.classList.toggle('is-collapsed', long && !statementOpen);
        statementButton.hidden = !long;
        statementButton.setAttribute('aria-expanded', String(statementOpen && long));
    }
    statementButton?.addEventListener('click', () => {
        statementOpen = !statementOpen;
        statementButton.textContent = statementOpen ? 'Show less' : 'Show more';
        measureStatement();
    });
    if (statement) {
        // Observe available width rather than the clamped element's own height.
        const content = profile.querySelector('.faculty-dashboard-main');
        let lastWidth = 0;
        content && new ResizeObserver(entries => {
            const width = entries[0].contentRect.width;
            if (width !== lastWidth) { lastWidth = width; measureStatement(); }
        }).observe(content);
    }
    const links = [...profile.querySelectorAll('.faculty-detail-tabs a')];
    links.forEach(link => {
        link.addEventListener('click', event => {
            if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            const section = document.getElementById(link.hash.slice(1));
            if (!section) return;
            event.preventDefault();
            if (location.hash !== link.hash) history.replaceState(history.state, '', link.hash);
            section.setAttribute('tabindex', '-1');
            section.focus({ preventScroll: true });
            section.scrollIntoView({ block: 'start' });
            highlightSection();
        });
    });
    function highlightSection() {
        const threshold = (header?.getBoundingClientRect().height || 0) + (tabs?.getBoundingClientRect().height || 0) + 36;
        let current = links[0];
        links.forEach(link => {
            if (document.querySelector(link.hash)?.getBoundingClientRect().top <= threshold) current = link;
        });
        links.forEach(link => {
            if (link === current) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        });
    }
    let scrollFrame = 0;
    window.addEventListener('scroll', () => {
        if (scrollFrame) return;
        scrollFrame = requestAnimationFrame(() => { highlightSection(); scrollFrame = 0; });
    }, { passive: true });
    document.fonts?.ready.then(() => { layout(); measureStatement(); });

    profile.querySelectorAll('[data-collapsible-list]').forEach(list => {
        const items = [...list.querySelectorAll('[data-preview-item]')];
        const limit = Number(list.dataset.previewLimit) || 1;
        const button = list.parentElement.querySelector('[data-collapsible-toggle]');
        if (!button || items.length <= limit) return;
        let expanded = false;
        const update = () => {
            items.forEach((item, index) => { item.hidden = !expanded && index >= limit; });
            button.textContent = expanded ? 'Show less' : 'Show more';
            button.setAttribute('aria-expanded', String(expanded));
            button.hidden = false;
        };
        button.addEventListener('click', () => { expanded = !expanded; update(); });
        update();
    });

    const teachingList = profile.querySelector('[data-teaching-list]');
    if (teachingList) {
        const defaultOrder = [...teachingList.querySelectorAll('[data-teaching-item]')];
        let items = defaultOrder;
        const nameInput = profile.querySelector('[data-teaching-name]');
        const yearSelect = profile.querySelector('[data-teaching-year]');
        const sortControl = profile.querySelector('[data-teaching-sort-control]');
        const sortSelect = sortControl?.querySelector('[data-teaching-sort]');
        const byName = new Intl.Collator(undefined, { sensitivity: 'base', numeric: true });
        const oldestFirst = (left, right) => {
            const leftDate = Number(left.dataset.courseDate) || Infinity;
            const rightDate = Number(right.dataset.courseDate) || Infinity;
            return leftDate - rightDate || 0;
        };
        const pagination = profile.querySelector('[data-teaching-pagination]');
        const empty = profile.querySelector('[data-teaching-empty]');
        const pageSize = 30;
        let page = 1;
        function renderTeaching() {
            const term = (nameInput?.value || '').trim().toLocaleLowerCase();
            const year = yearSelect?.value || '';
            const matching = items.filter(item => item.dataset.courseName.includes(term) && (!year || item.dataset.courseYear === year));
            const pageCount = Math.max(1, Math.ceil(matching.length / pageSize));
            page = Math.min(page, pageCount);
            const start = (page - 1) * pageSize;
            const shown = new Set(matching.slice(start, start + pageSize));
            items.forEach(item => {
                const visible = shown.has(item);
                if (visible && item.hidden) {
                    item.hidden = false;
                    if (!matchMedia('(prefers-reduced-motion: reduce)').matches) item.animate([{ opacity: 0, transform: 'translateY(8px)' }, { opacity: 1, transform: 'translateY(0)' }], { duration: 220, easing: 'ease-out' });
                } else if (!visible) item.hidden = true;
            });
            if (empty) empty.hidden = matching.length > 0;
            if (!pagination) return;
            pagination.replaceChildren();
            if (pageCount <= 1) return;
            const makeButton = (label, target, current = false) => {
                const button = document.createElement('button');
                button.type = 'button'; button.textContent = label;
                if (current) { button.className = 'is-current'; button.setAttribute('aria-current', 'page'); }
                button.addEventListener('click', () => { page = target; renderTeaching(); teachingList.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' }); });
                pagination.append(button);
            };
            if (page > 1) makeButton('← Previous', page - 1);
            for (let number = 1; number <= pageCount; number++) makeButton(String(number), number, number === page);
            if (page < pageCount) makeButton('Next →', page + 1);
        }
        nameInput?.addEventListener('input', () => { page = 1; renderTeaching(); });
        yearSelect?.addEventListener('change', () => { page = 1; renderTeaching(); });
        if (sortSelect) {
            sortControl.hidden = false;
            sortSelect.addEventListener('change', sortTeaching);
            sortTeaching();
        } else {
            renderTeaching();
        }

        function sortTeaching() {
            // The original document order is the server-rendered newest-first list.
            items = [...defaultOrder];
            if (sortSelect.value === 'oldest') items.sort(oldestFirst);
            if (sortSelect.value === 'name') {
                items.sort((left, right) => byName.compare(left.dataset.courseName, right.dataset.courseName));
            }
            teachingList.append(...items);
            page = 1;
            renderTeaching();
        }
    }

    const profileSearch = profile.querySelector('[data-faculty-profile-search]');
    const profileSearchClear = profile.querySelector('[data-profile-search-clear]');
    let profileSearchTerm = '';
    const filterRows = [...profile.querySelectorAll('.faculty-filter-row')];
    function profileItemMatches(item) {
        return !profileSearchTerm || item.textContent.toLowerCase().includes(profileSearchTerm);
    }
    function applyProfileSearch() {
        profile.querySelectorAll('.faculty-dashboard-main [data-profile-search-item]').forEach(item => {
            item.hidden = !profileItemMatches(item);
        });
        filterRows.forEach(row => {
            const container = row.parentElement.querySelector('[class$="-grid"]');
            if (!container) return;
            const cards = [...container.querySelectorAll('[data-record-type]')];
            const selected = row.dataset.selectedFilter || 'all';
            const alumniOnly = row.dataset.selectedKind === 'alumni';
            cards.forEach(card => {
                const typeMatches = selected === 'all' || (alumniOnly ? card.dataset.recordAlumni === '1' : card.dataset.recordType === selected);
                card.hidden = !typeMatches || !profileItemMatches(card);
            });
        });
    }
    filterRows.forEach(row => {
        const buttons = [...row.querySelectorAll('[data-record-filter]')];
        buttons.forEach(button => button.addEventListener('click', () => {
            row.dataset.selectedFilter = button.dataset.recordFilter;
            row.dataset.selectedKind = button.dataset.filterKind || '';
            buttons.forEach(item => {
                const active = item === button;
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-pressed', String(active));
            });
            applyProfileSearch();
        }));
        buttons.forEach(button => button.setAttribute('aria-pressed', String(button.classList.contains('is-active'))));
    });
    profileSearch?.addEventListener('input', () => {
        profileSearchTerm = profileSearch.value.trim().toLowerCase();
        if (profileSearchClear) profileSearchClear.hidden = !profileSearchTerm;
        applyProfileSearch();
    });
    profileSearchClear?.addEventListener('click', () => {
        if (!profileSearch) return;
        profileSearch.value = '';
        profileSearch.dispatchEvent(new Event('input', { bubbles:true }));
        profileSearch.focus();
    });
    layout();
    measureStatement();
    highlightSection();
})();
