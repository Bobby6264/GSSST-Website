(() => {
    const center = document.querySelector('[data-event-center]');
    if (!center) return;
    const hero = center.closest('.announcement-archive-hero');
    const field = hero.querySelector('.announcement-hero-field');
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    const waveSpeed = 135;
    const signalSpeed = 300;
    const release = 1.25;
    let frame = 0;
    let started = null;
    let visible = false;
    let geometry;

    function shape(svg, tag, className, attributes = {}) {
        const node = document.createElementNS('http://www.w3.org/2000/svg', tag);
        node.setAttribute('class', className);
        for (const [name, value] of Object.entries(attributes)) node.setAttribute(name, value);
        node.style.opacity = '0';
        svg.append(node);
        return node;
    }

    const ring = shape(field, 'ellipse', 'event-wave-ring');
    const legs = [...hero.querySelectorAll('[data-event-leg]')].map((path, index) => ({
        path,
        length: path.getTotalLength(),
        start: index * .11,
        dot: shape(path.ownerSVGElement, 'circle', 'event-wave-dot event-wave-input', {r: 3.7})
    }));
    const tracks = [...field.querySelectorAll('path')].map(path => ({
        path,
        length: path.getTotalLength(),
        dots: [-1, 1].map(() => shape(field, 'circle', 'event-wave-dot', {r: 3.1}))
    }));

    function measure() {
        const matrix = field.getScreenCTM();
        const sourceMatrix = center.getScreenCTM();
        if (!matrix || !sourceMatrix) return;
        const source = new DOMPoint(center.cx.baseVal.value, center.cy.baseVal.value).matrixTransform(sourceMatrix);
        const origin = source.matrixTransform(matrix.inverse());
        const xScale = Math.hypot(matrix.a, matrix.b);
        const yScale = Math.hypot(matrix.c, matrix.d);
        let lastArrival = 0;

        for (const track of tracks) {
            let nearestDistance = Infinity;
            for (let index = 0; index <= 600; index++) {
                const along = track.length * index / 600;
                const point = track.path.getPointAtLength(along).matrixTransform(matrix);
                const distance = Math.hypot(point.x - source.x, point.y - source.y);
                if (distance < nearestDistance) {
                    nearestDistance = distance;
                    track.contact = along;
                }
            }
            track.trigger = release + nearestDistance / waveSpeed;
            lastArrival = Math.max(lastArrival, track.trigger);
        }

        ring.setAttribute('cx', origin.x);
        ring.setAttribute('cy', origin.y);
        geometry = {xScale, yScale, waveEnd: lastArrival + .55, cycle: lastArrival + hero.clientWidth / signalSpeed + .65};
    }

    function place(dot, point, opacity) {
        dot.style.opacity = opacity;
        if (!point) return;
        dot.setAttribute('cx', point.x);
        dot.setAttribute('cy', point.y);
    }

    function draw(now) {
        started ??= now;
        const time = ((now - started) / 1000) % geometry.cycle;
        for (const leg of legs) {
            const progress = (time - leg.start) / (release - leg.start);
            const active = progress >= 0 && progress <= 1;
            place(leg.dot, active ? leg.path.getPointAtLength(leg.length * progress) : null, active ? 1 : 0);
        }

        const radius = (time - release) * waveSpeed;
        const waveActive = time >= release && time < geometry.waveEnd;
        ring.style.opacity = waveActive ? .85 * (1 - (time - release) / (geometry.waveEnd - release)) : '0';
        if (waveActive) {
            ring.setAttribute('rx', radius / geometry.xScale);
            ring.setAttribute('ry', radius / geometry.yScale);
        }

        for (const track of tracks) {
            const elapsed = time - track.trigger;
            track.dots.forEach((dot, index) => {
                const direction = index === 0 ? -1 : 1;
                const along = track.contact + direction * elapsed * signalSpeed / geometry.xScale;
                const active = elapsed >= 0 && along >= 0 && along <= track.length;
                place(dot, active ? track.path.getPointAtLength(along) : null, active ? 1 : 0);
            });
        }

        frame = requestAnimationFrame(draw);
    }

    function sync() {
        cancelAnimationFrame(frame);
        if (visible && !document.hidden && !motion.matches && geometry) {
            started = null;
            frame = requestAnimationFrame(draw);
        } else {
            ring.style.opacity = '0';
            for (const leg of legs) place(leg.dot, null, 0);
            for (const track of tracks) track.dots.forEach(dot => place(dot, null, 0));
        }
    }

    new ResizeObserver(() => { measure(); sync(); }).observe(hero);
    new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; sync(); }).observe(hero);
    motion.addEventListener('change', sync);
    document.addEventListener('visibilitychange', sync);
})();
