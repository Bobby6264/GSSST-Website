/**
 * Canvas faculty network hero — no video, external assets or faculty data.
 * Layout, drawing and lifecycle are kept separate. All coordinates are CSS
 * pixels; a capped backing-store scale keeps icons round and crisp on HiDPI.
 */
(() => {
    'use strict';
    const hero = document.querySelector('.faculty-directory-hero');
    const canvas = hero?.querySelector('.faculty-network-canvas');
    const ctx = canvas?.getContext('2d');
    if (!ctx) return;

    const DESIGN = { width: 1440, height: 360 };
    const NODES = [
        [60, 220], [300, 220], [550, 115], [810, 45],
        [870, 180], [640, 280], [970, 320], [1080, 115],
        [1150, 240], [1320, 50], [1350, 165], [1330, 290]
    ];
    // A true binary tree: one parent per node, at most two children per split.
    // Parents precede children so their arrival times can be derived once.
    const EDGES = [
        [0, 1, -4], [1, 2, -12], [1, 5, 14], [2, 3, -10],
        [2, 4, 10], [3, 9, -12], [4, 7, -6], [4, 8, 6],
        [5, 6, 8], [6, 11, -7], [8, 10, -4]
    ];
    const GROWTH_DELAY = .2;
    const BRANCH_DURATION = .65;
    const depth = Array(NODES.length).fill(0);
    EDGES.forEach(([source, target]) => { depth[target] = depth[source] + 1; });
    const growthEnd = GROWTH_DELAY + Math.max(...depth) * BRANCH_DURATION;
    const copyRevealAt = Math.max(3.6, growthEnd + .18);
    let copyVisible = false;
    const logoImage = document.querySelector('.site-header .dept-logo-img');
    let blueLogo = null;

    // Tint the actual header artwork through its alpha mask, without changing it.
    function prepareLogo() {
        if (!logoImage?.naturalWidth) return;
        blueLogo = document.createElement('canvas');
        blueLogo.width = 192;
        blueLogo.height = Math.round(192 * logoImage.naturalHeight / logoImage.naturalWidth);
        const logoContext = blueLogo.getContext('2d');
        logoContext.drawImage(logoImage, 0, 0, blueLogo.width, blueLogo.height);
        logoContext.globalCompositeOperation = 'source-in';
        logoContext.fillStyle = '#64ccff';
        logoContext.fillRect(0, 0, blueLogo.width, blueLogo.height);
        resize();
    }
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    const pointer = { x: -1000, y: -1000 };
    let width = 0;
    let height = 0;
    let scale = 1;
    let horizontalScale = 1;
    let offsetX = 0;
    let offsetY = 0;
    let particles = [];
    let visible = false;
    let frame = 0;
    let lastTime = null;
    let elapsed = 0;

    function resize() {
        const bounds = hero.getBoundingClientRect();
        width = bounds.width;
        height = bounds.height;
        const dpr = Math.min(devicePixelRatio || 1, 2);
        canvas.width = Math.round(width * dpr);
        canvas.height = Math.round(height * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        const copy = hero.querySelector('.faculty-poster-container').getBoundingClientRect();
        const top = width < 768 ? copy.bottom - bounds.top + 16 : 20;
        const networkWidth = width < 768 ? width - 28 : width * .8;
        horizontalScale = networkWidth / (width < 768 ? DESIGN.width : 1350 - NODES[0][0]);
        scale = Math.min(horizontalScale, (height - top - 20) / DESIGN.height);
        scale = Math.max(.1, scale);
        const headerLogo = logoImage?.getBoundingClientRect();
        const rootX = headerLogo?.width ? headerLogo.left + headerLogo.width / 2 - bounds.left : null;
        if (rootX !== null) {
            // Leave room for the final node after shifting the root on phones.
            horizontalScale = Math.min(horizontalScale, (width - 16 - rootX) / (1350 - NODES[0][0] + 28));
            scale = Math.min(scale, horizontalScale);
        }
        // Anchor the root's centre beneath the department mark in the header.
        // Both rectangles use viewport coordinates, including any page scaling.
        offsetX = rootX !== null
            ? rootX - NODES[0][0] * horizontalScale
            : (width < 768 ? (width - DESIGN.width * horizontalScale) / 2 : 26);
        offsetY = width < 768 ? height - DESIGN.height * scale - 36 : (height - DESIGN.height * scale) / 2;
        if (width < 768) {
            // Spread the branches behind the copy across the compact hero.
            const mobileRootX = rootX ?? width * .12;
            horizontalScale = (width - mobileRootX - 18) / (1350 - NODES[0][0]);
            scale = height * .82 / DESIGN.height;
            offsetX = mobileRootX - NODES[0][0] * horizontalScale;
            offsetY = (height - DESIGN.height * scale) / 2;
        }
        const count = width < 768 ? 32 : 72;
        if (particles.length !== count) {
            particles = Array.from({ length: count }, () => ({
                x: Math.random(), y: Math.random(), radius: .6 + Math.random() * 1.1,
                vx: (Math.random() - .5) * 7, vy: (Math.random() - .5) * 5,
                phase: Math.random() * Math.PI * 2
            }));
        }
        render(elapsed);
    }

    function circle(x, y, radius, fill, stroke = null) {
        ctx.beginPath();
        ctx.arc(x, y, radius, 0, Math.PI * 2);
        if (fill) { ctx.fillStyle = fill; ctx.fill(); }
        if (stroke) { ctx.strokeStyle = stroke; ctx.stroke(); }
    }

    function nodePositions(time) {
        return NODES.map(([x, y], index) => ({
            x: offsetX + x * horizontalScale,
            y: offsetY + (y + (index ? Math.sin(time * .65 + index * 1.7) * 3.5 : 0)) * scale
        }));
    }

    function curve(a, b, bend) {
        return { a, b, c: { x: a.x + (b.x - a.x) * .35, y: a.y + bend * scale },
            d: { x: a.x + (b.x - a.x) * .68, y: b.y + bend * scale } };
    }

    function pointOnCurve({ a, b, c, d }, t) {
        const u = 1 - t;
        return { x: u ** 3 * a.x + 3 * u * u * t * c.x + 3 * u * t * t * d.x + t ** 3 * b.x,
            y: u ** 3 * a.y + 3 * u * u * t * c.y + 3 * u * t * t * d.y + t ** 3 * b.y };
    }

    function trace(path, progress = 1) {
        const { a, b, c, d } = path;
        // de Casteljau subdivision: reveal the curve from its source exactly.
        const mix = (p, q) => ({ x: p.x + (q.x - p.x) * progress, y: p.y + (q.y - p.y) * progress });
        const c1 = mix(a, c);
        const c2 = mix(c1, mix(c, d));
        const end = pointOnCurve(path, progress);
        ctx.beginPath();
        ctx.moveTo(a.x, a.y);
        ctx.bezierCurveTo(c1.x, c1.y, c2.x, c2.y, end.x, end.y);
    }

    function branchGrowth(source, time) {
        if (motion.matches) return 1;
        const t = Math.max(0, Math.min(1, (time - GROWTH_DELAY - depth[source] * BRANCH_DURATION) / BRANCH_DURATION));
        return t * t * (3 - 2 * t);
    }

    function drawConstellation(time) {
        const points = particles.map(p => ({
            x: ((p.x * width + time * p.vx) % width + width) % width,
            y: ((p.y * height + time * p.vy) % height + height) % height,
            radius: p.radius, phase: p.phase
        }));
        points.forEach((p, index) => {
            const near = Math.max(0, 1 - Math.hypot(p.x - pointer.x, p.y - pointer.y) / 240);
            // Cursor glow belongs to the stars, independently of the dim tree.
            ctx.shadowColor = '#70d9ff';
            ctx.shadowBlur = near * 18;
            circle(p.x, p.y, p.radius + near * 1.8,
                `rgba(153,222,255,${Math.min(1, .19 + .1 * Math.sin(time * .4 + p.phase) + near * .85)})`);
            ctx.shadowBlur = 0;
            for (let j = index + 1; j < points.length; j++) {
                const q = points[j];
                const distance = Math.hypot(p.x - q.x, p.y - q.y);
                if (distance > 105) continue;
                ctx.beginPath();
                ctx.moveTo(p.x, p.y);
                ctx.lineTo(q.x, q.y);
                ctx.lineWidth = .6;
                ctx.strokeStyle = `rgba(78,163,220,${(1 - distance / 105) * (.065 + near * .6)})`;
                ctx.stroke();
            }
        });
    }

    function drawWaves(time) {
        ctx.lineWidth = 1;
        for (let row = 0; row < 3; row++) {
            ctx.beginPath();
            for (let x = 0; x <= width + 16; x += 16) {
                const y = height * (.48 + row * .13) + Math.sin(x / 170 - time * .25 + row) * (10 + row * 4);
                if (x === 0) ctx.moveTo(x, y); else ctx.lineTo(x, y);
            }
            ctx.strokeStyle = `rgba(62,132,203,${.035 + row * .008})`;
            ctx.stroke();
        }
    }

    function drawBranches(positions, time) {
        ctx.lineCap = 'round';
        EDGES.forEach(([source, target, bend], index) => {
            const growth = branchGrowth(source, time);
            if (growth <= 0) return;
            const path = curve(positions[source], positions[target], bend);
            // Broad transparent halo beneath a crisp blue/cyan core.
            trace(path, growth);
            ctx.lineWidth = Math.max(3, 6 * scale);
            ctx.strokeStyle = 'rgba(26,127,229,.13)';
            ctx.stroke();
            const gradient = ctx.createLinearGradient(path.a.x, path.a.y, path.b.x, path.b.y);
            gradient.addColorStop(0, 'rgba(46,114,226,.7)');
            gradient.addColorStop(.6, 'rgba(40,180,239,.9)');
            gradient.addColorStop(1, 'rgba(124,221,255,.85)');
            trace(path, growth);
            ctx.lineWidth = Math.max(1, (source === 0 ? 3 : 2) * scale);
            ctx.strokeStyle = gradient;
            ctx.stroke();
            if (motion.matches || time < growthEnd) return;
            const progress = ((time - growthEnd) * .19 + index * .173) % 1;
            const point = pointOnCurve(path, progress);
            ctx.shadowColor = '#57cfff';
            ctx.shadowBlur = 7;
            circle(point.x, point.y, Math.max(1.3, 2 * scale), '#e1f8ff');
            ctx.shadowBlur = 0;
        });
    }

    function drawPerson({ x, y }, index, time) {
        const radius = Math.max(5.5, 20 * scale);
        const near = Math.max(0, 1 - Math.hypot(x - pointer.x, y - pointer.y) / 110);
        const breathe = motion.matches ? 0 : Math.sin(time * 1.1 + index) * .08;
        ctx.shadowColor = '#27bafa';
        ctx.shadowBlur = 9 + near * 8;
        ctx.lineWidth = Math.max(1, 1.5 * scale);
        circle(x, y, radius, '#091a30', `rgba(93,211,255,${.75 + breathe + near * .15})`);
        ctx.shadowBlur = 0;
        ctx.lineWidth = 1;
        circle(x, y, radius + 4 * scale, null, 'rgba(56,169,228,.13)');
        circle(x, y - radius * .23, radius * .25, '#d2eaf7');
        ctx.beginPath();
        ctx.moveTo(x - radius * .43, y + radius * .35);
        ctx.bezierCurveTo(x - radius * .4, y - radius * .2, x + radius * .4, y - radius * .2, x + radius * .43, y + radius * .35);
        ctx.closePath();
        ctx.fillStyle = '#d2eaf7';
        ctx.fill();
    }

    function drawHub({ x, y }, time) {
        const radius = Math.max(13, 44 * scale);
        // Expanding signal arcs radiate toward the branches.
        for (let i = 0; i < 3; i++) {
            const phase = motion.matches ? i / 3 : (time * .22 + i / 3) % 1;
            ctx.beginPath();
            ctx.arc(x, y, radius + phase * radius * .8, -1.15, 1.15);
            ctx.lineWidth = 1;
            ctx.strokeStyle = `rgba(71,194,249,${(1 - phase) * .22})`;
            ctx.stroke();
        }
        ctx.shadowColor = '#218ed0';
        ctx.shadowBlur = 12;
        if (blueLogo) {
            const logoWidth = radius * 2.25;
            const logoHeight = logoWidth * blueLogo.height / blueLogo.width;
            ctx.drawImage(blueLogo, x - logoWidth / 2, y - logoHeight / 2, logoWidth, logoHeight);
        } else {
            ctx.font = `600 ${Math.max(8, 11 * scale)}px Inter, sans-serif`;
            ctx.fillStyle = '#64ccff';
            ctx.textAlign = 'center';
            ctx.fillText('G.S.S.S.T.', x, y);
        }
        ctx.shadowBlur = 0;
    }

    function drawStarTrail(time) {
        if (motion.matches) return;
        // An occasional quiet streak stays behind the illustration, away from copy.
        const phase = (time % 12) / 12;
        if (phase > .2) return;
        const travel = phase / .2;
        const x = width * (.62 + travel * .28);
        const y = height * (.12 + travel * .22);
        const alpha = Math.sin(travel * Math.PI) * .2;
        const gradient = ctx.createLinearGradient(x - 42, y - 14, x, y);
        gradient.addColorStop(0, 'rgba(112,198,255,0)');
        gradient.addColorStop(1, `rgba(149,221,255,${alpha})`);
        ctx.beginPath();
        ctx.moveTo(x - 42, y - 14);
        ctx.lineTo(x, y);
        ctx.lineWidth = 1;
        ctx.strokeStyle = gradient;
        ctx.stroke();
    }

    function render(time) {
        if (!width || !height) return;
        ctx.clearRect(0, 0, width, height);
        drawConstellation(time);
        drawWaves(time);
        drawStarTrail(time);
        if (!copyVisible && (motion.matches || time >= copyRevealAt)) {
            copyVisible = true;
            hero.classList.add('faculty-network-ready');
        }
        const positions = nodePositions(time);
        ctx.save();
        ctx.globalAlpha = .26;
        drawBranches(positions, time);
        positions.slice(1).forEach((point, index) => {
            const arrival = GROWTH_DELAY + depth[index + 1] * BRANCH_DURATION;
            const opacity = motion.matches ? 1 : Math.max(0, Math.min(1, (time - arrival) / .18));
            if (!opacity) return;
            ctx.save();
            ctx.globalAlpha *= opacity;
            drawPerson(point, index, time);
            ctx.restore();
        });
        drawHub(positions[0], time);
        ctx.restore();
    }

    function animate(timestamp) {
        if (lastTime !== null) elapsed += Math.max(0, (timestamp - lastTime) / 1000);
        lastTime = timestamp;
        render(elapsed);
        frame = requestAnimationFrame(animate);
    }

    function syncAnimation() {
        cancelAnimationFrame(frame);
        lastTime = null;
        if (visible && !document.hidden && !motion.matches) frame = requestAnimationFrame(animate);
        else if (motion.matches) render(0);
    }

    hero.addEventListener('pointermove', event => {
        if (event.pointerType === 'touch' || motion.matches) return;
        const rect = hero.getBoundingClientRect();
        pointer.x = event.clientX - rect.left;
        pointer.y = event.clientY - rect.top;
    }, { passive: true });
    hero.addEventListener('pointerleave', () => { pointer.x = pointer.y = -1000; });
    const layoutObserver = new ResizeObserver(resize);
    layoutObserver.observe(hero);
    const headerBrand = document.querySelector('.site-header .logo-link');
    if (headerBrand) layoutObserver.observe(headerBrand);
    window.addEventListener('load', resize, { once: true });
    new IntersectionObserver(entries => {
        visible = entries[0].isIntersecting;
        syncAnimation();
    }).observe(hero);
    document.addEventListener('visibilitychange', syncAnimation);
    motion.addEventListener('change', syncAnimation);
    document.fonts?.ready.then(resize);
    hero.classList.add('faculty-network-intro');
    resize();
    if (logoImage?.complete) prepareLogo();
    else logoImage?.addEventListener('load', prepareLogo, { once: true });
})();
