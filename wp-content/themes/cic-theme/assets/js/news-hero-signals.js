(() => {
    const graph = document.querySelector('[data-news-graph]');
    if (!graph) return;

    const art = graph.ownerSVGElement;
    const hero = graph.closest('.announcement-archive-hero');
    const field = hero.querySelector('.announcement-hero-field');
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    const graphLength = graph.getTotalLength();
    const incomingDuration = 7.5;
    let geometry;
    let signals = [];
    let ripples = [];
    let frame = 0;
    let start;
    let previous;
    let visible = false;

    function circle(svg, style, radius) {
        const node = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
        node.setAttribute('class', style);
        node.setAttribute('r', radius);
        node.style.opacity = '0';
        svg.append(node);
        return node;
    }

    function position(node, point, opacity = 1) {
        node.setAttribute('cx', point.x);
        node.setAttribute('cy', point.y);
        node.style.opacity = opacity;
    }

    const tracks = [...field.querySelectorAll('path')].flatMap((path, index) => [-1, 1].map(direction => ({
        path,
        length: path.getTotalLength(),
        direction,
        delay: index * .62 + (direction === 1 ? .3 : 0),
        speed: index === 2 ? 130 : 105,
        dot: circle(field, 'event-wave-dot', 3)
    })));
    const incomingEnd = Math.max(...tracks.map(track => track.delay + incomingDuration));
    const markers = [...art.querySelectorAll('[data-news-marker]')].map(node => {
        const point = {x: node.cx.baseVal.value, y: node.cy.baseVal.value};
        let low = 0;
        let high = graphLength;
        for (let step = 0; step < 20; step++) {
            const middle = (low + high) / 2;
            if (graph.getPointAtLength(middle).x < point.x) low = middle;
            else high = middle;
        }
        return {point, along: (low + high) / 2, ring: circle(art, 'event-wave-ring', 4), struck: -Infinity};
    });

    function measure() {
        const fieldMatrix = field.getScreenCTM();
        const artMatrix = art.getScreenCTM();
        if (!fieldMatrix || !artMatrix) return;
        const toField = fieldMatrix.inverse().multiply(artMatrix);
        const launches = [];
        for (const track of tracks) {
            let previousSample;
            for (let step = 0; step <= 480; step++) {
                const along = graphLength * step / 480;
                const graphPoint = graph.getPointAtLength(along).matrixTransform(toField);
                if (graphPoint.x < 0 || graphPoint.x > 1200) {
                    previousSample = undefined;
                    continue;
                }
                let low = 0;
                let high = track.length;
                for (let search = 0; search < 15; search++) {
                    const middle = (low + high) / 2;
                    if (track.path.getPointAtLength(middle).x < graphPoint.x) low = middle;
                    else high = middle;
                }
                const contact = (low + high) / 2;
                const difference = graphPoint.y - track.path.getPointAtLength(contact).y;
                if (previousSample && (
                    (previousSample.difference > 0 && difference <= 0) ||
                    (previousSample.difference < 0 && difference >= 0)
                )) {
                    const fraction = previousSample.difference / (previousSample.difference - difference);
                    const crossing = previousSample.along + (along - previousSample.along) * fraction;
                    const incoming = previousSample.contact + (contact - previousSample.contact) * fraction;
                    const before = graph.getPointAtLength(Math.max(0, crossing - .5));
                    const after = graph.getPointAtLength(Math.min(graphLength, crossing + .5));
                    const rise = before.y - after.y;
                    const directions = Math.abs(rise) < .001 ? [-1, 1] : [rise > 0 ? -1 : 1];
                    for (const direction of directions) {
                        launches.push({
                            time: track.delay + incomingDuration * (track.direction === -1
                                ? 1 - incoming / track.length
                                : incoming / track.length),
                            along: crossing,
                            velocity: direction * track.speed
                        });
                    }
                }
                previousSample = {difference, along, contact};
            }
        }
        geometry = launches.sort((a, b) => a.time - b.time);
    }

    function discard(index) {
        signals[index].dot.remove();
        signals.splice(index, 1);
    }

    function updateSignals(time, elapsed) {
        for (const signal of signals) {
            signal.from = signal.along;
            signal.along += signal.velocity * elapsed;
        }

        for (let i = 0; i < signals.length; i++) {
            const first = signals[i];
            for (let j = i - 1; j >= 0; j--) {
                const second = signals[j];
                const oldGap = first.from - second.from;
                const gap = first.along - second.along;
                if (oldGap === 0 || oldGap * gap > 0) continue;

                const fraction = oldGap / (oldGap - gap);
                const contact = first.from + (first.along - first.from) * fraction;
                if (contact < 0 || contact > graphLength) continue;
                ripples.push({
                    point: graph.getPointAtLength(contact),
                    struck: time,
                    ring: circle(art, 'event-wave-ring', 4)
                });
            }
        }

        for (let index = signals.length - 1; index >= 0; index--) {
            const signal = signals[index];
            for (const marker of markers) {
                if (signal.from !== signal.along && (signal.from - marker.along) * (signal.along - marker.along) <= 0) {
                    marker.struck = time;
                }
            }
            if (signal.along < 0 || signal.along > graphLength) discard(index);
            else position(signal.dot, graph.getPointAtLength(signal.along));
        }
    }

    function reset() {
        while (signals.length) discard(signals.length - 1);
        for (const ripple of ripples) ripple.ring.remove();
        ripples = [];
        for (const track of tracks) track.dot.style.opacity = '0';
        for (const marker of markers) {
            marker.struck = -Infinity;
            marker.ring.style.opacity = '0';
        }
        previous = -0.001;
    }

    function draw(now) {
        start ??= now;
        const time = (now - start) / 1000;
        updateSignals(time, Math.min(time - previous, .05));
        for (const launch of geometry) {
            if (launch.time > previous && launch.time <= time) {
                const dot = circle(art, 'event-wave-dot event-wave-input', 3.5);
                position(dot, graph.getPointAtLength(launch.along));
                signals.push({along: launch.along, velocity: launch.velocity, dot});
            }
        }
        for (const track of tracks) {
            const progress = (time - track.delay) / incomingDuration;
            if (progress < 0 || progress > 1) track.dot.style.opacity = '0';
            else {
                const along = track.length * (track.direction === -1 ? 1 - progress : progress);
                position(track.dot, track.path.getPointAtLength(along));
            }
        }
        for (const marker of markers) {
            const age = time - marker.struck;
            if (age >= .8) marker.ring.style.opacity = '0';
            else {
                marker.ring.setAttribute('r', 5 + age * 60);
                position(marker.ring, marker.point, .9 * (1 - age / .8));
            }
        }
        ripples = ripples.filter(ripple => {
            const age = time - ripple.struck;
            if (age >= .65) {
                ripple.ring.remove();
                return false;
            }
            ripple.ring.setAttribute('r', 4 + age * 48);
            position(ripple.ring, ripple.point, .8 * (1 - age / .65));
            return true;
        });
        const markerRippling = markers.some(marker => time - marker.struck < .8);
        if (time > incomingEnd && !signals.length && !ripples.length && !markerRippling) {
            reset();
            start = undefined;
        } else {
            previous = time;
        }
        frame = requestAnimationFrame(draw);
    }

    function sync() {
        cancelAnimationFrame(frame);
        reset();
        start = undefined;
        if (visible && !document.hidden && !motion.matches && geometry) frame = requestAnimationFrame(draw);
    }

    new ResizeObserver(() => { measure(); sync(); }).observe(hero);
    new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; sync(); }).observe(hero);
    motion.addEventListener('change', sync);
    document.addEventListener('visibilitychange', sync);
})();
