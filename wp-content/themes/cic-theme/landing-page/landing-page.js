// Expand the school introduction in place; leave it fully readable without JS.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.about-text-toggle').forEach(button => {
        const text = document.getElementById(button.getAttribute('aria-controls'));
        if (!text) return;

        const lines = Math.max(0, Number(text.dataset.previewLines) || 0);
        // Measure real text lines, including paragraph gaps, rather than multiplying
        // line-height (which can cut through the next paragraph).
        const measurePreview = () => {
            text.classList.remove('is-collapsed');
            if (lines > 0) {
                const walker = document.createTreeWalker(text, NodeFilter.SHOW_TEXT);
                const rects = [];
                const range = document.createRange();
                while (walker.nextNode()) {
                    if (!walker.currentNode.textContent.trim()) continue;
                    range.selectNodeContents(walker.currentNode);
                    rects.push(...Array.from(range.getClientRects()).filter(rect => rect.width > 0 && rect.height > 0));
                }
                rects.sort((a, b) => a.top - b.top || a.left - b.left);
                const rows = [];
                rects.forEach(rect => {
                    const row = rows[rows.length - 1];
                    if (row && rect.top < row.bottom - 1) {
                        row.bottom = Math.max(row.bottom, rect.bottom);
                    } else {
                        rows.push({ top: rect.top, bottom: rect.bottom });
                    }
                });
                const last = rows[Math.min(lines, rows.length) - 1];
                const height = last ? Math.ceil(last.bottom - text.getBoundingClientRect().top) : 0;
                text.style.setProperty('--about-preview-height', `${height}px`);
            }
            text.classList.toggle('is-collapsed', lines > 0 && button.getAttribute('aria-expanded') !== 'true');
        };
        measurePreview();
        window.addEventListener('resize', measurePreview);
        if (document.fonts) document.fonts.ready.then(measurePreview);
        button.hidden = false;

        button.addEventListener('click', () => {
            const expanded = button.getAttribute('aria-expanded') !== 'true';
            button.setAttribute('aria-expanded', String(expanded));
            button.querySelector('span').textContent = expanded ? button.dataset.lessLabel : button.dataset.moreLabel;
            button.querySelector('i').className = expanded ? 'fas fa-arrow-up' : 'fas fa-arrow-right';
            measurePreview();
            if (!expanded && button.getBoundingClientRect().top < 100) {
                button.scrollIntoView({ block: 'center', behavior: 'instant' });
            }
        });
    });
});

// Project antenna tips from the artwork's own coordinates using the image's cover sizing.
document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.getElementById('telecomCanvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    const hero = canvas.closest('.hero-section');
    const artworkImage = hero.querySelector('.hero-building');
    if (!artworkImage) return;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const artwork = {
        width: Number(artworkImage.getAttribute('width')),
        height: Number(artworkImage.getAttribute('height'))
    };
    const towerRingInterval = 5.5 / 3;
    const antennaPoints = JSON.parse(artworkImage.dataset.signalPoints);
    const pointer = { x: 0, y: 0, active: false, lastEmission: -1 };
    const pointerWaves = [];
    let stars = [];
    let width = 0;
    let height = 0;
    let sources = [];
    let animationFrame;
    let lastTime = null;
    let elapsed = 0;
    let imageScale = 1;
    let imageOffsetX = 0;
    let imageOffsetY = 0;

    function project(x, y) {
        return { x: imageOffsetX + x * imageScale, y: imageOffsetY + y * imageScale };
    }

    function skylineHeight(x) {
        // Keep stars above the side trees/towers and the triangular building roof.
        if (x < 650 || x > 1490) return 195;
        if (x < 1050) return 470 + (118 - 470) * (x - 650) / 400;
        if (x <= 1123) return 118;
        return 118 + (465 - 118) * (x - 1123) / 367;
    }

    function sketchRing(x, y, radius, phase, alpha) {
        for (let stroke = 0; stroke < 2; stroke++) {
            ctx.beginPath();
            for (let step = 0; step <= 96; step++) {
                const angle = step / 96 * Math.PI * 2;
                const roughness = Math.sin(angle * 17 + phase) * 1.15
                    + Math.sin(angle * 31 - phase * 1.7) * 0.55;
                const distance = radius + roughness + stroke * 1.4;
                const px = x + Math.cos(angle) * distance;
                const py = y + Math.sin(angle) * distance;
                if (step === 0) ctx.moveTo(px, py);
                else ctx.lineTo(px, py);
            }
            ctx.strokeStyle = `rgba(224, 229, 229, ${alpha * (stroke ? 0.23 : 0.65)})`;
            ctx.lineWidth = stroke ? 0.55 : 0.85;
            ctx.stroke();
        }
    }

    function drawStars() {
        if (!width || !height) return;
        stars.forEach(star => {
            const x = (star.x * width + elapsed * star.speed) % width;
            const y = (star.y * height * 0.72 - elapsed * star.speed * 0.35 % height + height) % height;
            const sceneX = (x - imageOffsetX) / imageScale;
            const skyBottom = project(sceneX, skylineHeight(sceneX) - 20).y;
            const clearance = skyBottom - y - star.radius;
            if (clearance <= 0) return;
            const fade = Math.min(1, clearance / 10, y / 8);
            const twinkle = 0.75 + 0.25 * Math.sin(elapsed * 0.8 + star.phase);
            ctx.beginPath();
            ctx.arc(x, y, star.radius, 0, Math.PI * 2);
            ctx.fillStyle = `rgba(228, 230, 228, ${star.alpha * fade * twinkle})`;
            ctx.fill();
        });
    }

    function drawScene() {
        ctx.clearRect(0, 0, width, height);
        drawStars();
        sources.forEach((source, index) => {
            // Three lightly roughened rings emitted from each tower's antenna tip.
            for (let ring = 0; ring < 3; ring++) {
                const progress = (elapsed / 5.5 + ring / 3 + index * 0.08 + 0.05) % 1;
                const radius = 6 + progress * Math.max(width * 0.2, 135);
                sketchRing(source.x, source.y, radius, index * 2 + ring, 0.72 * (1 - progress) ** 1.5);
            }
            ctx.beginPath();
            ctx.arc(source.x, source.y, 2, 0, Math.PI * 2);
            ctx.fillStyle = '#e4e5e1';
            ctx.fill();
        });
        for (let i = pointerWaves.length - 1; i >= 0; i--) {
            const wave = pointerWaves[i];
            const age = elapsed - wave.started;
            if (age >= 5.5) {
                pointerWaves.splice(i, 1);
                continue;
            }
            const progress = age / 5.5;
            const radius = 6 + progress * Math.max(width * 0.2, 135);
            sketchRing(wave.x, wave.y, radius, 3, 0.72 * (1 - progress) ** 1.5);
        }
    }

    function emitPointerWave() {
        if (reducedMotion.matches || document.hidden) return;
        pointerWaves.push({ x: pointer.x, y: pointer.y, started: elapsed });
        // Bound the queue even when many pointer events arrive between frames.
        if (pointerWaves.length > 24) pointerWaves.shift();
        pointer.lastEmission = elapsed;
    }

    function trackPointer(event) {
        const rect = hero.getBoundingClientRect();
        pointer.x = event.clientX - rect.left;
        pointer.y = event.clientY - rect.top;
        pointer.active = event.pointerType !== 'touch';
    }

    hero.addEventListener('pointermove', event => {
        trackPointer(event);
    });
    hero.addEventListener('pointerdown', event => {
        trackPointer(event);
        emitPointerWave();
    });
    hero.addEventListener('pointerleave', () => { pointer.active = false; });
    hero.addEventListener('pointercancel', () => { pointer.active = false; });

    function resizeCanvas() {
        width = hero.clientWidth;
        height = hero.clientHeight;
        const ratio = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.round(width * ratio);
        canvas.height = Math.round(height * ratio);
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        // Match object-fit: cover and centered placement in landing-page.css.
        imageScale = Math.max(width / artwork.width, height / artwork.height);
        imageOffsetX = (width - artwork.width * imageScale) / 2;
        imageOffsetY = (height - artwork.height * imageScale) / 2;
        sources = antennaPoints.map(([x, y]) => project(x, y));
        stars = Array.from({ length: Math.max(28, Math.min(140, Math.round(width / 14))) }, () => ({
            x: Math.random(),
            y: Math.random(),
            radius: 0.5 + Math.random() * 0.9,
            speed: 2 + Math.random() * 3,
            alpha: 0.35 + Math.random() * 0.45,
            phase: Math.random() * Math.PI * 2
        }));
        pointerWaves.length = 0;
        pointer.active = false;
        drawScene();
    }

    function animate(timestamp) {
        if (lastTime !== null) elapsed += Math.min((timestamp - lastTime) / 1000, 0.05);
        lastTime = timestamp;
        if (pointer.active && elapsed - pointer.lastEmission >= towerRingInterval) emitPointerWave();
        drawScene();
        animationFrame = requestAnimationFrame(animate);
    }

    function syncAnimation() {
        cancelAnimationFrame(animationFrame);
        lastTime = null;
        if (!reducedMotion.matches && !document.hidden) {
            animationFrame = requestAnimationFrame(animate);
        } else {
            pointer.active = false;
            pointerWaves.length = 0;
            drawScene();
        }
    }

    new ResizeObserver(resizeCanvas).observe(hero);
    reducedMotion.addEventListener('change', syncAnimation);
    document.addEventListener('visibilitychange', syncAnimation);
    resizeCanvas();
    syncAnimation();
});

// Editable headlines share one grid cell, reserving space for the longest title.
document.addEventListener('DOMContentLoaded', () => {
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');

    const title = document.querySelector('.hero-main-title[data-headings]');
    if (!title) return;
    const headings = JSON.parse(title.dataset.headings);
    if (headings.length < 2) return;
    title.textContent = '';
    const slides = headings.map((heading, index) => {
        const span = document.createElement('span');
        span.className = `hero-heading-slide${index === 0 ? ' is-active' : ''}`;
        span.textContent = heading;
        span.setAttribute('aria-hidden', String(index !== 0));
        title.append(span);
        return span;
    });
    let index = 0;
    let timer;
    function sync() {
        clearInterval(timer);
        if (motion.matches || document.hidden) return;
        timer = setInterval(() => {
            slides.forEach(slide => slide.classList.remove('is-leaving'));
            slides[index].classList.add('is-leaving');
            slides[index].classList.remove('is-active');
            slides[index].setAttribute('aria-hidden', 'true');
            index = (index + 1) % slides.length;
            slides[index].classList.add('is-active');
            slides[index].setAttribute('aria-hidden', 'false');
        }, 3000);
    }
    motion.addEventListener('change', sync);
    document.addEventListener('visibilitychange', sync);
    sync();
});

// Pause while reading; leaving the card starts a fresh countdown.
document.addEventListener('DOMContentLoaded', () => {
    const card = document.querySelector('[data-announcements]');
    if (!card) return;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const tabs = [...card.querySelectorAll('.announcement-tab')];
    const panels = [...card.querySelectorAll('.announcement-panel')];
    const explore = card.querySelector('[data-announcement-explore]');
    const positions = panels.map(() => 0);
    const duration = 5000;
    const transitionDuration = 900;
    card.style.setProperty('--announcement-transition-duration', `${transitionDuration}ms`);
    let category = 0;
    let listVisible = false;
    let hovered = card.matches(':hover');
    let frame = 0;
    let transitionTimer;
    let transitioning = false;
    function stop() {
        cancelAnimationFrame(frame);
        frame = 0;
    }
    function settleTransition() {
        clearTimeout(transitionTimer);
        transitioning = false;
        card.classList.remove('is-changing');
        card.querySelectorAll('.is-outgoing').forEach(slide => slide.classList.remove('is-outgoing'));
    }
    function blockingReason() {
        if (listVisible) return 'list';
        if (reducedMotion.matches) return 'reduced-motion';
        if (document.hidden) return 'hidden';
        if (hovered) return 'hover';
        if (card.querySelector(':focus-visible')) return 'keyboard-focus';
        if (panels[category].querySelectorAll('.announcement-slide').length < 2) return 'single-item';
        return '';
    }
    function sync() {
        stop();
        const reason = blockingReason();
        card.dataset.rotationState = reason || (transitioning ? 'transition' : 'running');
        card.dataset.rotationEnabled = panels[category].querySelectorAll('.announcement-slide').length > 1 ? 'true' : 'false';
        if (reason || transitioning) return;
        card.style.setProperty('--announcement-progress', '0');
        const started = performance.now();
        function tick(now) {
            if (blockingReason()) { sync(); return; }
            const progress = Math.min(1, (now - started) / duration);
            card.style.setProperty('--announcement-progress', String(progress));
            if (progress >= 1) {
                frame = 0;
                select(positions[category] + 1);
            } else frame = requestAnimationFrame(tick);
        }
        frame = requestAnimationFrame(tick);
    }
    function select(index) {
        stop();
        settleTransition();
        const panel = panels[category];
        const slides = [...panel.querySelectorAll('.announcement-slide')];
        if (!slides.length) { sync(); return; }
        const previous = positions[category];
        const next = (index + slides.length) % slides.length;
        slides.forEach((slide, i) => {
            const visible = i === next || i === (next + 1) % slides.length;
            const wasVisible = i === previous || i === (previous + 1) % slides.length;
            slide.classList.toggle('is-active', visible);
            slide.dataset.pairPosition = i === next ? 'first' : 'second';
            if (wasVisible && !visible) slide.classList.add('is-outgoing');
            slide.setAttribute('aria-hidden', String(!visible));
            slide.inert = !visible;
        });
        positions[category] = next;
        panel.querySelectorAll('.announcement-dot').forEach((dot, i) => {
            dot.classList.toggle('is-active', i === next);
            dot.setAttribute('aria-pressed', String(i === next));
        });
        card.style.setProperty('--announcement-progress', '0');
        if (previous !== next && !blockingReason()) {
            void card.offsetWidth;
            card.classList.add('is-changing');
            transitioning = true;
            transitionTimer = setTimeout(() => { settleTransition(); sync(); }, transitionDuration);
        } else settleTransition();
        sync();
    }
    function activateTab(index) {
        settleTransition();
        category = index;
        tabs.forEach((tab, i) => {
            tab.classList.toggle('is-active', i === index);
            tab.setAttribute('aria-selected', String(i === index));
            tab.tabIndex = i === index ? 0 : -1;
            panels[i].hidden = i !== index;
        });
        explore.href = panels[index].dataset.archive;
        renderListState();
    }
    function renderListState() {
        panels.forEach(panel => {
            panel.querySelector('.announcement-feature').hidden = listVisible;
            panel.querySelector('.announcement-list').hidden = !listVisible;
        });
        const panel = panels[category];
        explore.setAttribute('aria-expanded', String(listVisible));
        explore.setAttribute('aria-controls', panel.querySelector('.announcement-list').id);
        explore.textContent = listVisible ? '← Back to highlights' : `Explore ${panel.dataset.categoryLabel} `;
        if (!listVisible) {
            const arrow = document.createElement('span');
            arrow.textContent = '↗';
            arrow.setAttribute('aria-hidden', 'true');
            explore.append(arrow);
        }
        settleTransition();
        sync();
    }
    explore.addEventListener('click', event => {
        event.preventDefault();
        listVisible = !listVisible;
        renderListState();
        if (listVisible) panels[category].querySelector('.announcement-list').focus({preventScroll: true});
    });
    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => activateTab(index));
        tab.addEventListener('keydown', event => {
            let next;
            if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
            if (event.key === 'ArrowLeft') next = (index + tabs.length - 1) % tabs.length;
            if (event.key === 'Home') next = 0;
            if (event.key === 'End') next = tabs.length - 1;
            if (next === undefined) return;
            event.preventDefault();
            activateTab(next);
            tabs[next].focus();
            sync();
        });
    });
    panels.forEach(panel => panel.querySelectorAll('.announcement-dot').forEach(dot => {
        dot.addEventListener('click', () => select(Number(dot.dataset.index)));
    }));
    card.addEventListener('pointerenter', event => {
        if (event.pointerType === 'touch') return;
        hovered = true;
        settleTransition();
        sync();
    });
    card.addEventListener('pointerleave', () => { hovered = false; sync(); });
    card.addEventListener('pointercancel', () => { hovered = false; sync(); });
    card.addEventListener('focusin', () => { settleTransition(); sync(); });
    card.addEventListener('focusout', () => requestAnimationFrame(sync));
    card.addEventListener('keydown', () => requestAnimationFrame(sync));
    reducedMotion.addEventListener('change', () => { settleTransition(); sync(); });
    document.addEventListener('visibilitychange', () => { settleTransition(); sync(); });
    sync();
});
