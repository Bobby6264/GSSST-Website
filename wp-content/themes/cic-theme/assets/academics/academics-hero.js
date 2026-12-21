(() => {
  "use strict";

  const canvas = document.querySelector(".academics-hero-canvas");
  const ctx = canvas?.getContext("2d");
  if (!ctx) return;

  const motion = matchMedia("(prefers-reduced-motion: reduce)");
  const vary = (value) => {
    const sample = Math.sin(value * 12.9898) * 43758.5453;
    return sample - Math.floor(sample);
  };
  const ease = (progress) => progress * progress * (3 - 2 * progress);
  const slideDuration = 2.8;
  const cycleSeconds = 6;
  let width = 0;
  let height = 0;
  let bayWidth = 0;
  let shelves = [];
  let books = [];
  let scheduledRound = -1;
  let visible = false;
  let frame = 0;
  let elapsed = 0;
  let previousTime;
  let lastDraw = -Infinity;

  function layout() {
    const bayCount = Math.max(1, Math.round(width / 290));
    bayWidth = width / bayCount;
    const rowHeight = (height - 12) / 3;
    shelves = [];
    books = [];
    scheduledRound = -1;

    for (let row = 0; row < 3; row++) {
      const bottom = (row + 1) * rowHeight + 3;
      shelves.push(bottom);
      for (let bay = 0; bay < bayCount; bay++) {
        const inset = Math.min(12, bayWidth * 0.07);
        const usableWidth = bayWidth - inset * 2;
        const count = Math.max(1, Math.round(usableWidth / 24));
        const seed = row * 1000 + bay * 100;
        const weights = Array.from({ length: count }, (_, index) => 0.6 + vary(seed + index + 1));
        const unit = usableWidth / weights.reduce((total, weight) => total + weight, 0);
        let x = bay * bayWidth + inset;
        weights.forEach((weight, index) => {
          const id = seed + index + 1;
          const slot = unit * weight;
          const book = {
            x,
            bottom,
            width: slot * (index % 7 === 5 ? 0.76 : 0.94),
            height: rowHeight * (0.61 + 0.28 * vary(id + 12)),
            id,
            movable: index % 7 === 2 || index % 7 === 4,
            occupied: index % 9 !== (row + bay + 1) % 9 && index % 7 !== 4,
            delay: 0.18 + 0.85 * vary(seed + 37),
            band: vary(id + 61),
          };
          books.push(book);
          x += slot;
        });
      }
    }
  }

  function schedule(round) {
    while (scheduledRound < round) {
      scheduledRound++;
      const mode = vary(scheduledRound + 91);
      for (const book of books) {
        book.wasOccupied = book.occupied;
        const eligible = book.occupied ? mode < 0.72 : mode > 0.28;
        if (book.movable && eligible && vary(book.id * 17 + scheduledRound * 137) < 0.46) {
          book.occupied = !book.occupied;
        }
      }
    }
  }

  function drawBook(book, lift = 0, opacity = 1) {
    const { x, width: spine, height: tall, bottom, band } = book;
    const y = bottom - tall;
    const edge = Math.min(3, spine * 0.2);
    ctx.save();
    if (lift) {
      ctx.translate(x + spine / 2, bottom);
      ctx.rotate(lift * 0.26);
      ctx.translate(-x - spine / 2 + lift * spine * 1.15, -bottom - lift * tall * 0.75);
    }
    ctx.globalAlpha = opacity;
    ctx.fillStyle = band > 0.82 ? "rgba(205,170,113,.13)" : "rgba(114,170,208,.11)";
    ctx.fillRect(x, y, spine, tall);
    ctx.strokeStyle = band > 0.82 ? "rgba(205,170,113,.58)" : "rgba(130,185,221,.49)";
    ctx.lineWidth = 1;
    ctx.strokeRect(x + 0.5, y + 0.5, Math.max(0, spine - 1), tall - 1);
    ctx.fillStyle = ctx.strokeStyle;
    for (const level of [0.16, 0.21, 0.83]) {
      ctx.fillRect(x + edge, y + tall * level, Math.max(0, spine - edge * 2), 1);
    }
    ctx.restore();
  }

  function draw(time) {
    if (!width || !height) return;
    ctx.clearRect(0, 0, width, height);
    const phase = time % cycleSeconds;
    if (!motion.matches) schedule(Math.floor(time / cycleSeconds));
    const inMotion = [];

    for (let x = bayWidth; x < width - 1; x += bayWidth) {
      ctx.fillStyle = "rgba(4,16,33,.78)";
      ctx.fillRect(x - 4, 0, 8, height);
      ctx.fillStyle = "rgba(126,158,181,.22)";
      ctx.fillRect(x - 4, 0, 1, height);
    }
    books.forEach((book) => {
      if (motion.matches || book.wasOccupied === book.occupied) {
        if (book.occupied) drawBook(book);
        return;
      }
      const progress = Math.max(0, Math.min(1, (phase - book.delay) / slideDuration));
      const lift = ease(book.occupied ? 1 - progress : progress);
      if (lift === 0) drawBook(book);
      else if (lift < 1) inMotion.push({ book, lift });
    });
    for (const bottom of shelves) {
      ctx.fillStyle = "rgba(4,15,29,.60)";
      ctx.fillRect(0, bottom + 4, width, 8);
      ctx.fillStyle = "#243d53";
      ctx.fillRect(0, bottom, width, 6);
      ctx.fillStyle = "rgba(144,175,197,.38)";
      ctx.fillRect(0, bottom, width, 1);
    }

    for (const { book, lift } of inMotion) {
      drawBook(book, lift, Math.min(1, (1 - lift) / 0.28));
    }

    // Darken the title area while leaving the upper shelves visible across the banner.
    const shade = ctx.createLinearGradient(0, height * 0.48, 0, height);
    shade.addColorStop(0, "rgba(5,17,32,.04)");
    shade.addColorStop(1, "rgba(5,17,32,.86)");
    ctx.fillStyle = shade;
    ctx.fillRect(0, 0, width, height);
  }

  function tick(timestamp) {
    if (previousTime !== undefined) elapsed += Math.min((timestamp - previousTime) / 1000, 0.1);
    previousTime = timestamp;
    const phase = elapsed % cycleSeconds;
    const previousPhase = lastDraw % cycleSeconds;
    if (elapsed - lastDraw >= 1 / 30 &&
        (phase < slideDuration + 1.03 || previousPhase < slideDuration + 1.03)) {
      draw(elapsed);
      lastDraw = elapsed;
    }
    frame = requestAnimationFrame(tick);
  }

  function sync() {
    cancelAnimationFrame(frame);
    previousTime = undefined;
    if (visible && !document.hidden && !motion.matches) frame = requestAnimationFrame(tick);
    if (motion.matches) draw(0);
  }

  function resize() {
    const bounds = canvas.getBoundingClientRect();
    width = bounds.width;
    height = bounds.height;
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    canvas.width = Math.round(width * dpr);
    canvas.height = Math.round(height * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    if (width && height) layout();
    draw(motion.matches ? 0 : elapsed);
  }

  new ResizeObserver(resize).observe(canvas);
  new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    sync();
  }).observe(canvas);
  document.addEventListener("visibilitychange", sync);
  motion.addEventListener("change", sync);
  resize();
})();
