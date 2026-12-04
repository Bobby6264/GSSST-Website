(() => {
    'use strict';

    const canvas = document.querySelector('.academics-hero-canvas');
    const ctx = canvas?.getContext('2d');
    if (!ctx) return;

    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    let width = 0;
    let height = 0;
    let visible = false;
    let frame = 0;
    let columns = 10;
    const rows = 4;

    function point(column, row, time) {
        const phase = column * 1.37 + row * .68;
        return {
            x: width * (.45 + .52 * column / (columns - 1)) + Math.sin(time * .8 + phase) * 7,
            y: height * (.15 + .72 * row / (rows - 1)) + Math.cos(time * .9 + phase) * 6,
        };
    }

    function dot(x, y, radius, color) {
        ctx.beginPath();
        ctx.arc(x, y, radius, 0, Math.PI * 2);
        ctx.fillStyle = color;
        ctx.fill();
    }

    function draw(time) {
        if (!width || !height) return;
        ctx.clearRect(0, 0, width, height);

        // Shallow, translucent waves run across the signal field.
        for (let wave = 0; wave < 3; wave++) {
            ctx.beginPath();
            for (let x = 0; x < width + 12; x += 12) {
                const phase = x / Math.max(140, width * .082) - time * .8 + wave * .64;
                const y = height * .67 + Math.sin(phase) * (10 + wave * 5) + wave * 4;
                if (x === 0) ctx.moveTo(x, y);
                else ctx.lineTo(x, y);
            }
            ctx.strokeStyle = 'rgba(112,190,251,.07)';
            ctx.stroke();
        }

        // Blue nodes sway in columns with occasional soft rings.
        for (let column = 0; column < columns; column++) {
            ctx.beginPath();
            for (let row = 0; row < rows; row++) {
                const { x, y } = point(column, row, time);
                if (row === 0) ctx.moveTo(x, y);
                else ctx.lineTo(x, y);
            }
            ctx.strokeStyle = 'rgba(112,190,251,.13)';
            ctx.stroke();

            for (let row = 0; row < rows; row++) {
                const { x, y } = point(column, row, time);
                const glow = .5 + .5 * Math.sin(time * 1.9 + column * 1.4 + row * 2);
                dot(x, y, 1.6 + glow * 1.3, `rgba(137,204,249,${.14 + glow * .36})`);
                if (glow > .86) {
                    ctx.beginPath();
                    ctx.arc(x, y, 5 + glow * 2, 0, Math.PI * 2);
                    ctx.strokeStyle = `rgba(137,204,249,${(glow - .86) * .64})`;
                    ctx.stroke();
                }
            }
        }

        // Small gold signals drift and fade in and out at staggered phases.
        for (let i = 0; i < columns; i++) {
            const progress = (time * .16 + i * .283) % 1;
            const x = width * (.45 + .5 * i / (columns - 1)) + Math.sin(time + i * 2) * 21;
            const y = height * (.18 + progress * .64);
            dot(x, y, 2.1, `rgba(245,194,82,${Math.sin(progress * Math.PI) * .75})`);
        }
    }

    function tick(timestamp) {
        draw(timestamp / 1000);
        frame = requestAnimationFrame(tick);
    }

    function sync() {
        cancelAnimationFrame(frame);
        if (visible && !document.hidden && !motion.matches) frame = requestAnimationFrame(tick);
        else if (motion.matches) draw(0);
    }

    function resize() {
        const bounds = canvas.getBoundingClientRect();
        width = bounds.width;
        height = bounds.height;
        columns = width < 650 ? 6 : 10;
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.round(width * dpr);
        canvas.height = Math.round(height * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        draw(0);
    }

    new ResizeObserver(resize).observe(canvas);
    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        sync();
    }).observe(canvas);
    document.addEventListener('visibilitychange', sync);
    motion.addEventListener('change', sync);
    resize();
})();
