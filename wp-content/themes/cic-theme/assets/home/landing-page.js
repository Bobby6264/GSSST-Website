// Expand the school introduction in place; leave it fully readable without JS.
document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll(".about-text-toggle").forEach((button) => {
    const text = document.getElementById(button.getAttribute("aria-controls"));
    if (!text) return;

    const lines = Math.max(0, Number(text.dataset.previewLines) || 0);
    // Count authored breaks and paragraphs, regardless of how the browser wraps them.
    const measurePreview = () => {
      text.classList.remove("is-collapsed");
      const bottoms = [];
      let line = -1;
      let block = null;
      let newLine = true;
      const walker = document.createTreeWalker(
        text,
        NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT,
      );
      const range = document.createRange();

      while (lines > 0 && walker.nextNode()) {
        const node = walker.currentNode;
        if (node.nodeName === "BR") {
          newLine = true;
          continue;
        }
        if (node.nodeType !== Node.TEXT_NODE || !node.textContent.trim()) continue;

        const currentBlock = node.parentElement.closest(
          "p, li, div, blockquote, pre, h2, h3, h4, h5, h6",
        );
        if (newLine || currentBlock !== block) {
          line++;
          block = currentBlock;
          newLine = false;
        }

        range.selectNodeContents(node);
        for (const rect of range.getClientRects()) {
          if (rect.width > 0 && rect.height > 0) {
            bottoms[line] = Math.max(bottoms[line] ?? -Infinity, rect.bottom);
          }
        }
      }

      const hasMore = bottoms.length > lines && Number.isFinite(bottoms[lines - 1]);
      button.hidden = !hasMore;
      if (hasMore) {
        const height = Math.ceil(bottoms[lines - 1] - text.getBoundingClientRect().top);
        text.style.setProperty("--about-preview-height", `${height}px`);
        text.classList.toggle("is-collapsed", button.getAttribute("aria-expanded") !== "true");
      }
    };
    measurePreview();
    window.addEventListener("resize", measurePreview);
    if (document.fonts) document.fonts.ready.then(measurePreview);

    button.addEventListener("click", () => {
      const expanded = button.getAttribute("aria-expanded") !== "true";
      button.setAttribute("aria-expanded", String(expanded));
      button.querySelector("span").textContent = expanded
        ? button.dataset.lessLabel
        : button.dataset.moreLabel;
      button.querySelector("i").className = expanded ? "fas fa-arrow-up" : "fas fa-arrow-right";
      measurePreview();
      if (!expanded && button.getBoundingClientRect().top < 100) {
        button.scrollIntoView({ block: "center", behavior: "instant" });
      }
    });
  });
});

function pauseLandingWavesOnHover(panel, setPaused) {
  if (window.matchMedia("(any-hover: hover)").matches && panel.matches(":hover")) {
    setPaused(true);
  }
  panel.addEventListener("pointerenter", (event) => {
    if (event.pointerType !== "touch") setPaused(true);
  });
  panel.addEventListener("pointerleave", () => setPaused(false));
}

const landingGridRows = [0.19, 0.33, 0.47, 0.6, 0.65, 0.73, 0.84, 0.98];

function drawLandingPerspectiveGrid(ctx, width, height, dark) {
  const horizon = height * 0.6;
  const center = width * 0.53;
  const gradient = ctx.createLinearGradient(0, 0, 0, height);
  gradient.addColorStop(0, "rgba(63, 132, 197, 0)");
  gradient.addColorStop(0.55, dark ? "rgba(63, 132, 197, 0.19)" : "rgba(42, 106, 178, 0.12)");
  gradient.addColorStop(1, dark ? "rgba(63, 132, 197, 0.32)" : "rgba(42, 106, 178, 0.26)");
  ctx.strokeStyle = gradient;
  ctx.lineWidth = 0.8;
  ctx.beginPath();
  for (let column = -7; column <= 7; column++) {
    const uprightX = center + column * width * 0.052;
    ctx.moveTo(uprightX, 0);
    ctx.lineTo(uprightX, horizon);
    ctx.lineTo(center + column * width * 0.18, height);
  }
  for (const row of landingGridRows) {
    ctx.moveTo(0, height * row);
    ctx.lineTo(width, height * row);
  }
  ctx.stroke();
}

function strokeLandingCardWave(ctx, dark, index, layerOpacity) {
  const color = dark ? "85, 168, 242" : "116, 128, 143";
  const contrast = dark ? [0.29, 0.16, 0.12] : [0.23, 0.13, 0.09];
  ctx.strokeStyle = `rgba(${color}, ${contrast[index] / layerOpacity})`;
  ctx.lineWidth = (dark ? [3.4, 2, 1.65] : [2.5, 1.6, 1.3])[index];
  ctx.stroke();
}

// Draw the perspective grid and signal curves behind the About card.
document.addEventListener("DOMContentLoaded", () => {
  const canvas = document.querySelector(".about-school-backdrop");
  const ctx = canvas?.getContext("2d");
  if (!ctx) return;

  const motion = window.matchMedia("(prefers-reduced-motion: reduce)");
  const waves = [
    {
      level: 0.49, amplitude: 0.19, cycles: 1.1, phase: 2.8,
    },
    {
      level: 0.62, amplitude: 0.18, cycles: 1, phase: 2.15,
    },
    {
      level: 0.75, amplitude: 0.12, cycles: 1.15, phase: 0.9,
    },
  ];
  let width = 0;
  let height = 0;
  let elapsed = 0;
  let previousTime;
  let frame;
  let visible = false;
  let hovered = false;
  let layerOpacity = 1;

  const draw = () => {
    if (!width || !height) return;
    ctx.clearRect(0, 0, width, height);

    const dark = document.body.classList.contains("dark-mode");
    drawLandingPerspectiveGrid(ctx, width, height, dark);

    for (const [index, wave] of waves.entries()) {
      ctx.beginPath();
      for (let step = 0; step <= 64; step++) {
        const position = step / 64;
        const phase = position * Math.PI * 2 * wave.cycles + wave.phase - elapsed * 0.36;
        const wobble = Math.sin(position * Math.PI * 2 + elapsed * 0.51 + wave.phase);
        const y = height * (wave.level + wave.amplitude * Math.sin(phase) + 0.025 * wobble);
        if (step === 0) ctx.moveTo(0, y);
        else ctx.lineTo(position * width, y);
      }
      strokeLandingCardWave(ctx, dark, index, layerOpacity);
    }
  };

  const resize = () => {
    width = canvas.clientWidth;
    height = canvas.clientHeight;
    layerOpacity = Number(getComputedStyle(canvas).opacity);
    const ratio = Math.min(window.devicePixelRatio || 1, 2);
    canvas.width = Math.round(width * ratio);
    canvas.height = Math.round(height * ratio);
    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    draw();
  };

  const animate = (time) => {
    if (previousTime !== undefined) elapsed += Math.min((time - previousTime) / 1000, 0.05);
    previousTime = time;
    draw();
    frame = requestAnimationFrame(animate);
  };

  const syncAnimation = () => {
    cancelAnimationFrame(frame);
    previousTime = undefined;
    if (visible && !hovered && !document.hidden && !motion.matches) {
      frame = requestAnimationFrame(animate);
    }
  };

  pauseLandingWavesOnHover(canvas.parentElement, (paused) => {
    hovered = paused;
    syncAnimation();
  });
  new ResizeObserver(resize).observe(canvas);
  new MutationObserver(() => {
    layerOpacity = Number(getComputedStyle(canvas).opacity);
    draw();
  }).observe(document.body, { attributeFilter: ["class"] });
  new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    syncAnimation();
  }).observe(canvas);
  motion.addEventListener("change", syncAnimation);
  document.addEventListener("visibilitychange", syncAnimation);
  resize();
});

// Give the remaining landing sections distinct telecom signal backdrops.
document.addEventListener("DOMContentLoaded", () => {
  const canvases = [...document.querySelectorAll(".landing-signal-backdrop")];
  if (!canvases.length) return;

  const motion = window.matchMedia("(prefers-reduced-motion: reduce)");
  // Sample each cycle consistently so the shapes keep their corners as they travel.
  const vary = (cycle, seed) => 0.5 + 0.5 * Math.sin(cycle * 2.39 + seed);
  const waveforms = {
    triangle: (start, end, peak, high, low, nextLow) => [
      [start, low], [peak, high], [end, nextLow],
    ],
    pulses: (start, end, edge, high, low) => [
      [start, high], [edge, high], [edge, low], [end, low],
    ],
    staircase: (start, end, peak, high, low, nextLow) => {
      const rise = start + (peak - start) * 0.5;
      const fall = peak + (end - peak) * 0.5;
      const middle = (high + low) * 0.5;
      return [
        [start, low], [rise, low], [rise, middle], [peak, middle],
        [peak, high], [fall, high], [fall, middle], [end, middle], [end, nextLow],
      ];
    },
  };
  const scenes = new Map();
  const groups = new Map();
  const visible = new Set();
  let frame;

  function draw(scene) {
    const { ctx, width, height, waveform, layerOpacity, group, waveStart = 0, gridX = 0, gridY = 0 } = scene;
    const { elapsed, seed } = group;
    if (!width || !height) return;
    const dark = document.body.classList.contains("dark-mode");
    const ink = dark ? "85, 168, 242" : "27, 103, 178";
    ctx.clearRect(0, 0, width, height);

    const gridWidth = group.gridWidth || width;
    const gridHeight = group.gridHeight || height;
    ctx.save();
    ctx.translate(-gridX, -gridY);
    drawLandingPerspectiveGrid(ctx, gridWidth, gridHeight, dark);

    // Highlight intersections along the receding floor grid.
    ctx.fillStyle = `rgba(${ink}, 0.26)`;
    const sweep = 0.5 + 0.38 * Math.sin(elapsed * 0.32);
    for (const row of landingGridRows) {
      const spread = 0.052 + Math.max(0, (row - 0.6) / 0.4) * (0.18 - 0.052);
      for (let column = -7; column <= 7; column++) {
        const x = 0.53 + column * spread;
        if (Math.abs(x - sweep) < 0.065) {
          ctx.fillRect(x * gridWidth - 1, row * gridHeight - 1, 2, 2);
        }
      }
    }

    ctx.restore();

    const period = (group.waveWidth || width) / 2.35;
    for (let line = 0; line < 2; line++) {
      ctx.beginPath();
      const offset = seed + line * 2.4;
      const travel = elapsed * (0.09 + line * 0.015) + line * 0.29 + seed * 0.08;
      const firstCycle = Math.floor(waveStart / period - travel) - 1;
      const lastCycle = Math.ceil((waveStart + width) / period - travel);
      const lowPoint = (cycle) => height * (0.65 + line * 0.14 + 0.13 * vary(cycle, offset + 4.7));
      for (let cycle = firstCycle; cycle < lastCycle; cycle++) {
        const start = period * (cycle + travel + 0.29 * vary(cycle, offset));
        const end = period * (cycle + 1 + travel + 0.29 * vary(cycle + 1, offset));
        const edge = start + (end - start) * (0.31 + 0.36 * vary(cycle, offset + 1.8));
        const high = height * (0.15 + line * 0.16 + 0.16 * vary(cycle, offset + 3.2));
        for (const [x, y] of waveform(start, end, edge, high, lowPoint(cycle), lowPoint(cycle + 1))) {
          ctx.lineTo(x - waveStart, y);
        }
      }
      strokeLandingCardWave(ctx, dark, line, layerOpacity);
    }
  }

  function resize(scene) {
    const { canvas, ctx } = scene;
    scene.width = canvas.clientWidth;
    scene.height = canvas.clientHeight;
    scene.layerOpacity = Number(getComputedStyle(canvas).opacity);
    if (!scene.width || !scene.height) return;
    const ratio = Math.min(window.devicePixelRatio || 1, 1.5, Math.sqrt(1600000 / (scene.width * scene.height)));
    canvas.width = Math.round(scene.width * ratio);
    canvas.height = Math.round(scene.height * ratio);
    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
  }

  function animate(time) {
    visible.forEach((group) => {
      if (group.paused) return;
      if (group.previousTime !== undefined) {
        group.elapsed += Math.min((time - group.previousTime) / 1000, 0.08);
      }
      group.previousTime = time;
      group.members.forEach(draw);
    });
    frame = requestAnimationFrame(animate);
  }

  function syncAnimation() {
    const active = !document.hidden && !motion.matches &&
      [...visible].some((group) => !group.paused);
    if (active && frame === undefined) frame = requestAnimationFrame(animate);
    if (!active && frame !== undefined) {
      cancelAnimationFrame(frame);
      frame = undefined;
      visible.forEach((group) => { group.previousTime = undefined; });
    }
  }

  const resizeObserver = new ResizeObserver((entries) => {
    const affected = new Set();
    entries.forEach(({ target }) => {
      const scene = scenes.get(target);
      if (scene) resize(scene);
      affected.add(scene?.group ?? groups.get(target));
    });
    affected.forEach((group) => {
      if (group.grid) {
        // Lay out wrapped rows end to end, then draw only the portion inside each card.
        const grid = group.grid;
        const rows = [...new Set(group.members.map(({ canvas }) => canvas.parentElement.offsetTop))];
        group.gridWidth = grid.clientWidth;
        group.gridHeight = grid.clientHeight;
        group.waveWidth = group.gridWidth * rows.length;
        group.members.forEach((scene) => {
          const card = scene.canvas.parentElement;
          const row = rows.indexOf(card.offsetTop);
          scene.gridX = card.offsetLeft + card.clientLeft;
          scene.gridY = card.offsetTop + card.clientTop;
          scene.waveStart = row * group.gridWidth + scene.gridX;
        });
      }
      group.members.forEach(draw);
    });
  });
  const visibilityObserver = new IntersectionObserver((entries) => {
    entries.forEach(({ target, isIntersecting }) => {
      const group = groups.get(target);
      if (isIntersecting) visible.add(group);
      else {
        visible.delete(group);
        group.previousTime = undefined;
      }
    });
    syncAnimation();
  });

  canvases.forEach((canvas, index) => {
    const ctx = canvas.getContext("2d");
    const waveform = waveforms[canvas.dataset.waveform];
    if (!ctx || !waveform) return;
    const grid = canvas.closest(".dept-cards-row");
    const target = grid || canvas;
    let group = groups.get(target);
    if (!group) {
      group = { grid, seed: 0.65 + index * 2.4, elapsed: 0, members: [] };
      groups.set(target, group);
      if (grid) resizeObserver.observe(grid);
      visibilityObserver.observe(target);
      pauseLandingWavesOnHover(grid || canvas.parentElement, (paused) => {
        group.paused = paused;
        group.previousTime = undefined;
        syncAnimation();
      });
    }
    const scene = { canvas, ctx, waveform, group, width: 0, height: 0 };
    group.members.push(scene);
    scenes.set(canvas, scene);
    resizeObserver.observe(canvas);
  });
  new MutationObserver(() => scenes.forEach((scene) => {
    scene.layerOpacity = Number(getComputedStyle(scene.canvas).opacity);
    draw(scene);
  })).observe(document.body, {
    attributeFilter: ["class"],
  });
  motion.addEventListener("change", syncAnimation);
  document.addEventListener("visibilitychange", syncAnimation);
});

// Project antenna tips from the artwork's own coordinates using the image's cover sizing.
document.addEventListener("DOMContentLoaded", () => {
  const canvas = document.getElementById("telecomCanvas");
  if (!canvas) return;
  const ctx = canvas.getContext("2d");
  if (!ctx) return;

  const hero = canvas.closest(".hero-section");
  const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
  const effects = JSON.parse(hero.dataset.heroEffects);
  const towerRingInterval = 5.5 / 3;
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
  let ink = "224, 229, 229";
  let artwork;

  function project(x, y) {
    return { x: imageOffsetX + x * imageScale, y: imageOffsetY + y * imageScale };
  }

  function skylineHeight(x) {
    // Keep stars above the side trees/towers and the triangular building roof.
    if (x < 650 || x > 1490) return 145;
    if (x < 1050) return 470 + ((118 - 470) * (x - 650)) / 400;
    if (x <= 1123) return 118;
    return 118 + ((465 - 118) * (x - 1123)) / 367;
  }

  function sketchRing(x, y, radius, phase, alpha) {
    for (let stroke = 0; stroke < 2; stroke++) {
      ctx.beginPath();
      for (let step = 0; step <= 96; step++) {
        const angle = (step / 96) * Math.PI * 2;
        const roughness =
          Math.sin(angle * 17 + phase) * 1.15 + Math.sin(angle * 31 - phase * 1.7) * 0.55;
        const distance = radius + roughness + stroke * 1.4;
        const px = x + Math.cos(angle) * distance;
        const py = y + Math.sin(angle) * distance;
        if (step === 0) ctx.moveTo(px, py);
        else ctx.lineTo(px, py);
      }
      ctx.strokeStyle = `rgba(${ink}, ${alpha * (stroke ? 0.23 : 0.65)})`;
      ctx.lineWidth = stroke ? 0.55 : 0.85;
      ctx.stroke();
    }
  }

  function drawStars() {
    if (!width || !height) return;
    stars.forEach((star) => {
      const x = (star.x * width + elapsed * star.speed) % width;
      const y =
        (star.y * height * 0.72 - ((elapsed * star.speed * 0.35) % height) + height) % height;
      const sceneX = (x - imageOffsetX) / imageScale;
      const skyBottom = artwork.panorama
        ? project(sceneX, ((skylineHeight((sceneX / artwork.width) * 2172) - 20) / 724) * artwork.height).y
        : height * 0.44;
      const clearance = skyBottom - y - star.radius;
      if (clearance <= 0) return;
      const fade = Math.min(1, clearance / 10, y / 8);
      const twinkle = 0.85 + 0.15 * Math.sin(elapsed * 0.8 + star.phase);
      ctx.beginPath();
      ctx.arc(x, y, star.radius, 0, Math.PI * 2);
      ctx.fillStyle = `rgba(${ink}, ${star.alpha * fade * twinkle})`;
      ctx.fill();
    });
  }

  function drawScene() {
    ctx.clearRect(0, 0, width, height);
    if (!artwork) return;
    if (artwork.stars) drawStars();
    sources.forEach((source, index) => {
      // Three lightly roughened rings emitted from each configured origin.
      for (let ring = 0; ring < 3; ring++) {
        const progress = (elapsed / 5.5 + ring / 3 + index * 0.08 + 0.05) % 1;
        const radius = 6 + progress * Math.max(width * 0.2, 135);
        sketchRing(source.x, source.y, radius, index * 2 + ring, 0.72 * (1 - progress) ** 1.5);
      }
      ctx.beginPath();
      ctx.arc(source.x, source.y, 2, 0, Math.PI * 2);
      ctx.fillStyle = `rgb(${ink})`;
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
    if (!artwork || reducedMotion.matches || document.hidden) return;
    pointerWaves.push({ x: pointer.x, y: pointer.y, started: elapsed });
    // Bound the queue even when many pointer events arrive between frames.
    if (pointerWaves.length > 24) pointerWaves.shift();
    pointer.lastEmission = elapsed;
  }

  function trackPointer(event) {
    const rect = hero.getBoundingClientRect();
    pointer.x = event.clientX - rect.left;
    pointer.y = event.clientY - rect.top;
    pointer.active = event.pointerType !== "touch";
  }

  hero.addEventListener("pointerenter", trackPointer);
  hero.addEventListener("pointermove", trackPointer);
  hero.addEventListener("pointerdown", (event) => {
    if (!event.isPrimary || event.button !== 0) return;
    trackPointer(event);
    emitPointerWave();
  });
  hero.addEventListener("pointerleave", () => {
    pointer.active = false;
  });
  hero.addEventListener("pointercancel", () => {
    pointer.active = false;
  });

  function resizeCanvas() {
    width = hero.clientWidth;
    height = hero.clientHeight;
    const ratio = Math.min(window.devicePixelRatio || 1, 2);
    canvas.width = Math.round(width * ratio);
    canvas.height = Math.round(height * ratio);
    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    const dark = document.body.classList.contains("dark-mode");
    ink = dark ? "224, 229, 229" : "55, 57, 139";
    artwork = effects[dark ? "dark" : "light"];
    if (!artwork) return;
    // Match the centered cover sizing in landing-page.css.
    imageScale = Math.max(width / artwork.width, height / artwork.height);
    imageOffsetX = (width - artwork.width * imageScale) / 2;
    imageOffsetY = (height - artwork.height * imageScale) / 2;
    sources = artwork.points.map(([x, y]) =>
      project((x / 100) * artwork.width, (y / 100) * artwork.height),
    );
    stars = Array.from({ length: Math.max(28, Math.min(140, Math.round(width / 14))) }, () => ({
      x: Math.random(),
      y: Math.random(),
      radius: 0.8 + Math.random() * 1.05,
      speed: 2 + Math.random() * 3,
      alpha: 0.56 + Math.random() * 0.42,
      phase: Math.random() * Math.PI * 2,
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
  new MutationObserver(resizeCanvas).observe(document.body, { attributeFilter: ["class"] });
  reducedMotion.addEventListener("change", syncAnimation);
  document.addEventListener("visibilitychange", syncAnimation);
  resizeCanvas();
  syncAnimation();
});

// Pause while reading; leaving the card starts a fresh countdown.
document.addEventListener("DOMContentLoaded", () => {
  const card = document.querySelector("[data-announcements]");
  if (!card) return;
  const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
  const tabs = [...card.querySelectorAll(".announcement-tab")];
  const panels = [...card.querySelectorAll(".announcement-panel")];
  const explore = card.querySelector("[data-announcement-explore]");
  const positions = panels.map(() => 0);
  const duration = 5000;
  const transitionDuration = 900;
  card.style.setProperty("--announcement-transition-duration", `${transitionDuration}ms`);
  let category = 0;
  let hovered = card.matches(":hover");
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
    card.classList.remove("is-changing");
    card.querySelectorAll(".is-outgoing").forEach((slide) => slide.classList.remove("is-outgoing"));
  }
  function blockingReason() {
    if (reducedMotion.matches) return "reduced-motion";
    if (document.hidden) return "hidden";
    if (hovered) return "hover";
    if (card.querySelector(":focus-visible")) return "keyboard-focus";
    if (panels[category].querySelectorAll(".announcement-slide").length < 2) return "single-item";
    return "";
  }
  function sync() {
    stop();
    const reason = blockingReason();
    card.dataset.rotationState = reason || (transitioning ? "transition" : "running");
    card.dataset.rotationEnabled =
      panels[category].querySelectorAll(".announcement-slide").length > 1 ? "true" : "false";
    if (reason || transitioning) return;
    card.style.setProperty("--announcement-progress", "0");
    const started = performance.now();
    function tick(now) {
      if (blockingReason()) {
        sync();
        return;
      }
      const progress = Math.min(1, (now - started) / duration);
      card.style.setProperty("--announcement-progress", String(progress));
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
    const slides = [...panel.querySelectorAll(".announcement-slide")];
    if (!slides.length) {
      sync();
      return;
    }
    const previous = positions[category];
    const next = (index + slides.length) % slides.length;
    slides.forEach((slide, i) => {
      const visible = i === next || i === (next + 1) % slides.length;
      const wasVisible = i === previous || i === (previous + 1) % slides.length;
      slide.classList.toggle("is-active", visible);
      slide.dataset.pairPosition = i === next ? "first" : "second";
      if (wasVisible && !visible) slide.classList.add("is-outgoing");
      slide.setAttribute("aria-hidden", String(!visible));
      slide.inert = !visible;
    });
    positions[category] = next;
    panel.querySelectorAll(".announcement-dot").forEach((dot, i) => {
      dot.classList.toggle("is-active", i === next);
      dot.setAttribute("aria-pressed", String(i === next));
    });
    card.style.setProperty("--announcement-progress", "0");
    if (previous !== next && !blockingReason()) {
      void card.offsetWidth;
      card.classList.add("is-changing");
      transitioning = true;
      transitionTimer = setTimeout(() => {
        settleTransition();
        sync();
      }, transitionDuration);
    } else settleTransition();
    sync();
  }
  function activateTab(index) {
    settleTransition();
    category = index;
    tabs.forEach((tab, i) => {
      tab.classList.toggle("is-active", i === index);
      tab.setAttribute("aria-selected", String(i === index));
      tab.tabIndex = i === index ? 0 : -1;
      panels[i].hidden = i !== index;
    });
    explore.href = panels[index].dataset.archive;
    explore.firstChild.textContent = `Explore ${panels[index].dataset.categoryLabel} `;
    sync();
  }
  tabs.forEach((tab, index) => {
    tab.addEventListener("click", () => activateTab(index));
    tab.addEventListener("keydown", (event) => {
      let next;
      if (event.key === "ArrowRight") next = (index + 1) % tabs.length;
      if (event.key === "ArrowLeft") next = (index + tabs.length - 1) % tabs.length;
      if (event.key === "Home") next = 0;
      if (event.key === "End") next = tabs.length - 1;
      if (next === undefined) return;
      event.preventDefault();
      activateTab(next);
      tabs[next].focus();
      sync();
    });
  });
  panels.forEach((panel) =>
    panel.querySelectorAll(".announcement-dot").forEach((dot) => {
      dot.addEventListener("click", () => select(Number(dot.dataset.index)));
    }),
  );
  card.addEventListener("pointerenter", (event) => {
    if (event.pointerType === "touch") return;
    hovered = true;
    settleTransition();
    sync();
  });
  card.addEventListener("pointerleave", () => {
    hovered = false;
    sync();
  });
  card.addEventListener("pointercancel", () => {
    hovered = false;
    sync();
  });
  card.addEventListener("focusin", () => {
    settleTransition();
    sync();
  });
  card.addEventListener("focusout", () => requestAnimationFrame(sync));
  card.addEventListener("keydown", () => requestAnimationFrame(sync));
  reducedMotion.addEventListener("change", () => {
    settleTransition();
    sync();
  });
  document.addEventListener("visibilitychange", () => {
    settleTransition();
    sync();
  });
  sync();
});
