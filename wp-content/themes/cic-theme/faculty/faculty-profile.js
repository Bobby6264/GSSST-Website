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
    const tabs = profile.querySelector('.faculty-detail-tabs');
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
    const statementButton = profile.querySelector('[data-statement-toggle]');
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
        statementButton.textContent = statementOpen ? 'Show less' : 'Read more';
        measureStatement();
    });
    if (statement) {
        // Observe available width rather than the clamped element's own height.
        const content = profile.querySelector('.faculty-detail-content');
        let lastWidth = 0;
        new ResizeObserver(entries => {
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
    layout();
    measureStatement();
    highlightSection();
})();
