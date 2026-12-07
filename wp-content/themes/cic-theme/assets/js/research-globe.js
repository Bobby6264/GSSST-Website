(() => {
  "use strict";
  const canvas = document.querySelector(".research-globe-canvas");
  const ctx = canvas?.getContext("2d");
  if (!ctx) return;

  const hero = canvas.parentElement;
  const motion = matchMedia("(prefers-reduced-motion: reduce)");
  const tau = 2 * Math.PI;
  const count = 110;
  const goldenAngle = Math.PI * (3 - Math.sqrt(5));
  let starSeed = 473;
  const random = () => {
    starSeed = (starSeed * 16807) % 2147483647;
    return (starSeed - 1) / 2147483646;
  };
  const stars = Array.from({ length: 76 }, (_, index) => ({
    x: random(),
    y: random(),
    size: 0.45 + random() * 1.05,
    alpha: 0.34 + random() * 0.48,
    reveal: index >= 28,
    phase: random() * tau,
  }));
  const nodes = Array.from({ length: count }, (_, i) => {
    const y = 1 - (2 * (i + 0.5)) / count;
    const ring = Math.sqrt(1 - y * y);
    return [
      ring * Math.cos(i * goldenAngle),
      y,
      ring * Math.sin(i * goldenAngle),
    ];
  });
  const edges = [];
  nodes.forEach((a, i) => {
    for (let j = i + 1; j < count; j++) {
      const b = nodes[j];
      if (Math.hypot(a[0] - b[0], a[1] - b[1], a[2] - b[2]) < 0.39)
        edges.push([i, j]);
    }
  });

  let width, height, radius, cx, cy;
  let pitch = -0.18;
  let cursor;
  let visible = false;
  let frame;
  let previous;
  let time = 0;
  let pulses = [];

  function project([x, y, z], yaw, tilt) {
    const side = x * Math.cos(yaw) - z * Math.sin(yaw);
    const depth = x * Math.sin(yaw) + z * Math.cos(yaw);
    const up = y * Math.cos(tilt) - depth * Math.sin(tilt);
    const front = y * Math.sin(tilt) + depth * Math.cos(tilt);
    const scale = 3.5 / (3.5 - front);
    return {
      x: cx + side * radius * scale,
      y: cy + up * radius * scale,
      depth: front,
      scale,
    };
  }

  function line(a, b, color) {
    ctx.beginPath();
    ctx.moveTo(a.x, a.y);
    ctx.lineTo(b.x, b.y);
    ctx.strokeStyle = color;
    ctx.stroke();
  }

  function circle(point, size, color, fill = false, start = 0, end = tau) {
    ctx.beginPath();
    ctx.arc(point.x, point.y, size, start, end);
    if (fill) {
      ctx.fillStyle = color;
      ctx.fill();
    } else {
      ctx.strokeStyle = color;
      ctx.stroke();
    }
  }

  // Simplified coastlines in longitude and latitude, projected with the globe.
  const continents = [
    [
      [-168, 65],
      [-145, 70],
      [-115, 73],
      [-84, 67],
      [-58, 53],
      [-77, 45],
      [-81, 26],
      [-98, 18],
      [-118, 31],
      [-127, 50],
      [-155, 59],
    ],
    [
      [-81, 11],
      [-61, 12],
      [-46, 1],
      [-34, -8],
      [-45, -25],
      [-57, -39],
      [-69, -55],
      [-75, -35],
      [-71, -16],
    ],
    [
      [-17, 36],
      [10, 37],
      [33, 31],
      [44, 12],
      [51, 10],
      [40, -11],
      [35, -25],
      [19, -35],
      [10, -25],
      [-2, 4],
      [-16, 14],
    ],
    [
      [-10, 37],
      [-10, 54],
      [15, 71],
      [40, 69],
      [64, 75],
      [103, 77],
      [140, 70],
      [176, 61],
      [144, 48],
      [130, 33],
      [108, 19],
      [104, 4],
      [83, 10],
      [72, 25],
      [53, 27],
      [35, 42],
      [25, 36],
      [10, 44],
    ],
    [
      [112, -12],
      [129, -12],
      [143, -10],
      [153, -26],
      [146, -40],
      [119, -35],
      [112, -26],
    ],
    [
      [-72, 60],
      [-58, 77],
      [-28, 82],
      [-19, 70],
      [-44, 60],
    ],
  ];

  function onLand(lon, lat) {
    return continents.some((outline) => {
      let inside = false;
      for (let i = 0, j = outline.length - 1; i < outline.length; j = i++) {
        const [x1, y1] = outline[i];
        const [x2, y2] = outline[j];
        if (
          y1 > lat !== y2 > lat &&
          lon < x1 + ((x2 - x1) * (lat - y1)) / (y2 - y1)
        )
          inside = !inside;
      }
      return inside;
    });
  }

  const land = [];
  for (let lat = -56; lat <= 82; lat += 3) {
    for (let lon = -178; lon < 180; lon += 3.5) {
      if (!onLand(lon, lat)) continue;
      const latitude = (lat * Math.PI) / 180;
      const longitude = (lon * Math.PI) / 180;
      land.push([
        Math.cos(latitude) * Math.cos(longitude),
        -Math.sin(latitude),
        Math.cos(latitude) * Math.sin(longitude),
      ]);
    }
  }

  function satellite(point, angle, size, color) {
    ctx.save();
    ctx.translate(point.x, point.y);
    ctx.rotate(angle);
    ctx.fillStyle = color;
    ctx.fillRect(-size, -size * 0.65, size * 2, size * 1.3);
    ctx.fillRect(-size * 3, -size * 0.4, size * 1.65, size * 0.8);
    ctx.fillRect(size * 1.35, -size * 0.4, size * 1.65, size * 0.8);
    ctx.restore();
  }

  function draw() {
    if (!radius) return;
    ctx.clearRect(0, 0, width, height);
    stars.forEach((star) => {
      const hover = cursor ? 1 : 0;
      const twinkle = motion.matches
        ? 0
        : Math.sin(time * 1.4 + star.phase) * 0.08;
      const alpha = star.reveal
        ? hover
          ? 0.4 + Math.max(0, twinkle)
          : 0
        : star.alpha + twinkle;
      if (alpha <= 0) return;
      ctx.beginPath();
      ctx.arc(star.x * width, star.y * height, star.size, 0, tau);
      ctx.fillStyle = `rgba(207,235,255,${alpha})`;
      ctx.shadowColor = "#8bdcff";
      ctx.shadowBlur = star.reveal && hover ? 7 : 0;
      ctx.fill();
      ctx.shadowBlur = 0;
    });
    const orbit = time * 0.12 + 0.65;
    cx = width * (0.62 + Math.cos(orbit) * 0.19);
    cy = height * (0.5 + Math.sin(orbit) * 0.19);
    const centre = { x: cx, y: cy };
    for (let i = 0; i < 3; i++) {
      const angle = time * (0.08 + i * 0.0225) + (i * tau) / 3;
      const distant = {
        x: width * 0.53 + Math.cos(angle) * width * (0.38 + i * 0.09),
        y: height * 0.49 + Math.sin(angle) * height * (0.31 + i * 0.14),
      };
      if (
        distant.x < -16 ||
        distant.x > width + 16 ||
        distant.y < -16 ||
        distant.y > height + 16
      )
        continue;
      satellite(distant, angle + Math.PI / 2, 2.8, "#78cde89c");
    }

    const glow = ctx.createRadialGradient(
      cx,
      cy,
      radius * 0.78,
      cx,
      cy,
      radius * 1.22,
    );
    glow.addColorStop(0, "#10324b");
    glow.addColorStop(0.52, "#16425e");
    glow.addColorStop(0.68, "#56b9db45");
    glow.addColorStop(1, "#56b9db00");
    circle(centre, radius * 1.22, glow, true);
    const yaw = time * 0.2;
    for (const node of land) {
      const point = project(node, yaw, pitch);
      if (point.depth > 0.04) {
        circle(
          point,
          Math.max(1, radius * 0.014) * point.scale,
          `rgba(120,216,230,${0.2 + point.depth * 0.52})`,
          true,
        );
      }
    }

    const points = nodes.map((node) => project(node, yaw, pitch));
    edges.forEach(([i, j]) => {
      const depth = (points[i].depth + points[j].depth) / 2;
      line(
        points[i],
        points[j],
        `rgba(74,196,231,${depth > 0 ? 0.1 + depth * 0.24 : 0.05})`,
      );
    });

    let lock;
    let closest = 130;
    points
      .map((point, index) => ({ point, index }))
      .sort((a, b) => a.point.depth - b.point.depth)
      .forEach(({ point, index }) => {
        const alpha = point.depth > 0 ? 0.45 + point.depth * 0.45 : 0.18;
        const relay = index % 13 === 0;
        circle(
          point,
          (relay ? 2.7 : 1.7) * point.scale,
          `rgba(${relay ? "245,182,67" : "96,221,248"},${alpha})`,
          true,
        );
        if (!cursor || point.depth <= 0) return;
        const distance = Math.hypot(point.x - cursor.x, point.y - cursor.y);
        if (distance < closest) {
          closest = distance;
          lock = point;
        }
      });

    ctx.setLineDash([4, 5]);
    for (let i = 0; i < 3; i++) {
      const angle = time * (0.27 + i * 0.04) + (i * tau) / 3;
      const relay = project(
        [
          1.48 * Math.cos(angle),
          0.82 * Math.sin(angle),
          1.15 * Math.sin(angle),
        ],
        i * 1.07,
        pitch + i * 0.3,
      );
      if (relay.depth < 0 && Math.hypot(relay.x - cx, relay.y - cy) < radius)
        continue;
      line(relay, centre, relay.depth > 0 ? "#efb54d70" : "#efb54d30");
      satellite(
        relay,
        angle + Math.PI / 2,
        3.2 * relay.scale,
        relay.depth > 0 ? "#efc275" : "#b9905790",
      );
    }
    if (lock) line(lock, cursor, "#ffbe58bd");
    ctx.setLineDash([]);
    if (lock) circle(lock, 7, "#ffbe58bd");

    pulses = pulses.filter((pulse) => time - pulse.start < 1);
    pulses.forEach((pulse) => {
      const age = time - pulse.start;
      circle(pulse, 6 + age * 115, `rgba(98,220,255,${0.7 * (1 - age)})`);
    });
  }

  function tick(now) {
    const dt =
      previous === undefined ? 0 : Math.min((now - previous) / 1000, 0.05);
    previous = now;
    time += dt;
    const target = cursor ? (cursor.y / height - 0.5) * 1.25 : -0.18;
    pitch += (target - pitch) * (1 - Math.exp(-dt * 7));
    draw();
    frame = requestAnimationFrame(tick);
  }

  function sync() {
    cancelAnimationFrame(frame);
    previous = undefined;
    if (visible && !document.hidden && !motion.matches)
      frame = requestAnimationFrame(tick);
    else if (motion.matches) {
      cursor = undefined;
      pulses = [];
      draw();
    }
  }

  function resize() {
    ({ width, height } = canvas.getBoundingClientRect());
    const dpr = Math.min(devicePixelRatio || 1, 2);
    canvas.width = Math.round(width * dpr);
    canvas.height = Math.round(height * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    radius = Math.min(height * 0.36, width * 0.23);
    draw();
  }

  function position(event) {
    const bounds = canvas.getBoundingClientRect();
    return { x: event.clientX - bounds.left, y: event.clientY - bounds.top };
  }
  hero.addEventListener("pointermove", (event) => {
    if (!motion.matches && event.pointerType !== "touch")
      cursor = position(event);
  });
  hero.addEventListener("pointerleave", () => {
    cursor = undefined;
  });
  hero.addEventListener("click", (event) => {
    if (
      !motion.matches &&
      event.detail &&
      !event.target.closest("a,button,input")
    ) {
      pulses.push({ ...position(event), start: time });
      if (pulses.length > 12) pulses.shift();
    }
  });
  new ResizeObserver(resize).observe(canvas);
  new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    sync();
  }).observe(hero);
  motion.addEventListener("change", sync);
  document.addEventListener("visibilitychange", sync);
  resize();
})();
