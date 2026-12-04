(() => {
    'use strict';
    const canvas = document.querySelector('.research-globe-canvas');
    const ctx = canvas?.getContext('2d');
    if (!ctx) return;

    const hero = canvas.parentElement;
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    const tau = 2 * Math.PI;
    const count = 110;
    const goldenAngle = Math.PI * (3 - Math.sqrt(5));
    const nodes = Array.from({ length: count }, (_, i) => {
        const y = 1 - 2 * (i + .5) / count;
        const ring = Math.sqrt(1 - y * y);
        return [ring * Math.cos(i * goldenAngle), y, ring * Math.sin(i * goldenAngle)];
    });
    const edges = [];
    nodes.forEach((a, i) => {
        for (let j = i + 1; j < count; j++) {
            const b = nodes[j];
            if (Math.hypot(a[0] - b[0], a[1] - b[1], a[2] - b[2]) < .39) edges.push([i, j]);
        }
    });

    let width, height, radius, cx, cy;
    let pitch = -.18;
    let cursor;
    let visible = false;
    let frame;
    let previous;
    let time = 0;
    let pulses = [];

    function project([x,y,z], yaw, tilt) {
        const side = x * Math.cos(yaw) - z * Math.sin(yaw);
        const depth = x * Math.sin(yaw) + z * Math.cos(yaw);
        const up = y * Math.cos(tilt) - depth * Math.sin(tilt);
        const front = y * Math.sin(tilt) + depth * Math.cos(tilt);
        const scale = 3.5 / (3.5 - front);
        return { x:cx + side * radius * scale, y:cy + up * radius * scale, depth:front, scale };
    }

    function line(a,b,color) {
        ctx.beginPath();
        ctx.moveTo(a.x,a.y);
        ctx.lineTo(b.x,b.y);
        ctx.strokeStyle = color;
        ctx.stroke();
    }

    function circle(point, size, color, fill = false, start = 0, end = tau) {
        ctx.beginPath();
        ctx.arc(point.x, point.y, size, start, end);
        if (fill) { ctx.fillStyle = color; ctx.fill(); }
        else { ctx.strokeStyle = color; ctx.stroke(); }
    }

    function draw() {
        if (!radius) return;
        ctx.clearRect(0,0,width,height);
        const centre = {x:cx,y:cy};
        for (let i = 0; i < 4; i++) {
            const phase = (time * .32 + i / 4) % 1;
            circle(centre, radius * (1.13 + phase * .92), `rgba(75,208,247,${.12 * (1 - phase)})`, false, Math.PI * .78, Math.PI * 1.22);
        }

        const points = nodes.map(node => project(node, time * .26, pitch));
        edges.forEach(([i,j]) => {
            const depth = (points[i].depth + points[j].depth) / 2;
            line(points[i], points[j], `rgba(74,196,231,${depth > 0 ? .10 + depth * .24 : .05})`);
        });

        let lock;
        let closest = 130;
        points.map((point, index) => ({point,index})).sort((a,b) => a.point.depth - b.point.depth).forEach(({point,index}) => {
            const alpha = point.depth > 0 ? .45 + point.depth * .45 : .18;
            const relay = index % 13 === 0;
            circle(point, (relay ? 2.7 : 1.7) * point.scale, `rgba(${relay ? '245,182,67' : '96,221,248'},${alpha})`, true);
            if (!cursor || point.depth <= 0) return;
            const distance = Math.hypot(point.x - cursor.x, point.y - cursor.y);
            if (distance < closest) { closest = distance; lock = point; }
        });

        ctx.setLineDash([4,5]);
        for (let i = 0; i < 3; i++) {
            const angle = time * (.54 + i * .08) + i * tau / 3;
            const satellite = project([1.48 * Math.cos(angle), .82 * Math.sin(angle), 1.15 * Math.sin(angle)], i * 1.07, pitch + i * .3);
            line(satellite, centre, satellite.depth > 0 ? '#efb54d70' : '#efb54d30');
            circle(satellite, 3.1 * satellite.scale, '#efb54d', true);
        }
        if (lock) line(lock, cursor, '#ffbe58bd');
        ctx.setLineDash([]);
        if (lock) circle(lock, 7, '#ffbe58bd');

        pulses = pulses.filter(pulse => time - pulse.start < 1);
        pulses.forEach(pulse => {
            const age = time - pulse.start;
            circle(pulse, 6 + age * 115, `rgba(98,220,255,${.7 * (1 - age)})`);
        });
    }

    function tick(now) {
        const dt = previous === undefined ? 0 : Math.min((now - previous) / 1000, .05);
        previous = now;
        time += dt;
        const target = cursor ? (cursor.y / height - .5) * 1.25 : -.18;
        pitch += (target - pitch) * (1 - Math.exp(-dt * 7));
        draw();
        frame = requestAnimationFrame(tick);
    }

    function sync() {
        cancelAnimationFrame(frame);
        previous = undefined;
        if (visible && !document.hidden && !motion.matches) frame = requestAnimationFrame(tick);
        else if (motion.matches) { cursor = undefined; pulses = []; draw(); }
    }

    function resize() {
        ({width,height} = canvas.getBoundingClientRect());
        const dpr = Math.min(devicePixelRatio || 1, 2);
        canvas.width = Math.round(width * dpr);
        canvas.height = Math.round(height * dpr);
        ctx.setTransform(dpr,0,0,dpr,0,0);
        cx = width * .78;
        cy = height * .5;
        radius = Math.min(height * .32, width * .15);
        draw();
    }

    function position(event) {
        const bounds = canvas.getBoundingClientRect();
        return {x:event.clientX - bounds.left,y:event.clientY - bounds.top};
    }
    hero.addEventListener('pointermove', event => {
        if (!motion.matches && event.pointerType !== 'touch') cursor = position(event);
    });
    hero.addEventListener('pointerleave', () => { cursor = undefined; });
    hero.addEventListener('click', event => {
        if (!motion.matches && event.detail && !event.target.closest('a,button,input')) {
            pulses.push({...position(event),start:time});
            if (pulses.length > 12) pulses.shift();
        }
    });
    new ResizeObserver(resize).observe(canvas);
    new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; sync(); }).observe(hero);
    motion.addEventListener('change', sync);
    document.addEventListener('visibilitychange', sync);
    resize();
})();
