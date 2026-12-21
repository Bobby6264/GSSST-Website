/* The People banner traces the reference tree before animating messages along it. */
(() => {
  const canvas = document.querySelector(".faculty-network-canvas");
  const ctx = canvas?.getContext("2d");
  if (!ctx) return;

  const hero = canvas.closest(".faculty-directory-hero");
  const logo = document.querySelector(".site-header .dept-logo-img");
  const motion = window.matchMedia("(prefers-reduced-motion: reduce)");
  const tau = Math.PI * 2;
  const branchDelay = 0.18;
  const endpointFade = 0.55;
  const messagePause = 0.85;
  const messageInterval = 6.5;
  const messageTravel = 4.8;

  // Coordinates are traced from the supplied completed frame. Each branch
  // starts at a previously defined junction. Endpoints carry a minimum width.
  const branches = [
    { id: "fork", parent: "logo", path: [[275, 422]], weight: 7 },
    { id: "upper", parent: "fork", path: [[356, 384], [394, 384]], weight: 4.5 },
    { id: "upperTip", parent: "upper", path: [[430, 363], [482, 363]], minWidth: 0 },
    { id: "upperSplit", parent: "upper", path: [[422, 393], [446, 393]], weight: 2.4 },
    { id: "upperInner", parent: "upperSplit", path: [[479, 393], [499, 396]], minWidth: 1080 },
    { id: "upperOuter", parent: "upperSplit", path: [[471, 379], [529, 379]], minWidth: 640 },
    { id: "middle", parent: "fork", path: [[301, 412], [391, 409]], weight: 6 },
    { id: "right", parent: "middle", path: [[455, 427], [489, 427]], weight: 4.2 },
    { id: "rightUpper", parent: "right", path: [[526, 405], [575, 404]], minWidth: 0 },
    { id: "rightSplit", parent: "right", path: [[541, 427]], weight: 3 },
    { id: "rightTip", parent: "rightSplit", path: [[602, 426], [624, 436], [666, 436]], minWidth: 0 },
    { id: "rightLower", parent: "rightSplit", path: [[570, 443], [619, 454]], minWidth: 820 },
    { id: "middleLower", parent: "middle", path: [[456, 453]], weight: 3.4 },
    { id: "middleOuter", parent: "middleLower", path: [[502, 454], [528, 466], [576, 469]], minWidth: 820 },
    { id: "middleTip", parent: "middleLower", path: [[489, 476], [532, 485]], minWidth: 0 },
    { id: "lower", parent: "fork", path: [[313, 440]], weight: 5 },
    { id: "lowerInner", parent: "lower", path: [[313, 467], [344, 486]], minWidth: 640 },
    { id: "lowerSplit", parent: "lower", path: [[348, 456]], weight: 3 },
    { id: "lowerUpper", parent: "lowerSplit", path: [[389, 454], [420, 469]], minWidth: 1080 },
    { id: "lowerTip", parent: "lowerSplit", path: [[352, 477], [392, 496]], minWidth: 0 },
  ];
  const clamp = (value) => Math.max(0, Math.min(1, value));
  let width = 0;
  let height = 0;
  let visible = false;
  let frame = 0;
  let elapsed = 0;
  let lastTime = null;
  let tree;
  let leaves;
  let routes;
  let root;
  let scale;
  let growthEnd;

  function measurePath(points) {
    let length = 0;
    const segments = points.slice(1).map((end, index) => {
      const start = points[index];
      const distance = Math.hypot(end.x - start.x, end.y - start.y);
      const segment = { start, end, distance, offset: length };
      length += distance;
      return segment;
    });
    return { segments, length };
  }

  function along({ start, end }, progress) {
    return { x: start.x + (end.x - start.x) * progress, y: start.y + (end.y - start.y) * progress };
  }

  function pathBetween(source, target) {
    const ancestors = new Set();
    for (let node = source; node; node = node.parent) ancestors.add(node);
    const descending = [];
    let junction = target;
    while (!ancestors.has(junction)) {
      descending.unshift(junction);
      junction = junction.parent;
    }
    const points = [source.end];
    for (let node = source; node !== junction; node = node.parent) {
      points.push(...node.points.slice(0, -1).reverse());
    }
    descending.forEach((node) => points.push(...node.points.slice(1)));
    return measurePath(points);
  }

  function layout() {
    // Prune whole twigs and keep the junctions that lead to retained endpoints.
    const byId = new Map(branches.map((branch) => [branch.id, branch]));
    const retained = new Set();
    const endpoints = branches.filter((branch) => branch.minWidth <= width);
    endpoints.forEach((endpoint) => {
      for (let branch = endpoint; branch; branch = byId.get(branch.parent)) retained.add(branch.id);
    });

    const padding = Math.max(14, width * 0.055);
    const xScale = (width - padding * 2) / 602;
    scale = Math.min(1.45, Math.max(0.62, xScale));
    const yScale = Math.min(1.65, Math.max(0.83, xScale));
    const baseline = height * (width < 640 ? 0.39 : 0.43);
    const project = ([x, y]) => ({ x: padding + (x - 78) * xScale, y: baseline + (y - 422) * yScale });
    root = { end: project([190, 422]), arrival: 0.25 };
    const nodes = new Map([["logo", root]]);
    tree = branches.filter(({ id }) => retained.has(id)).map((branch) => {
      const parent = nodes.get(branch.parent);
      const points = [parent.end, ...branch.path.map(project)];
      const path = measurePath(points);
      const duration = branchDelay + (path.length / width) * 3.7;
      const node = {
        ...path, points, parent, duration,
        end: points.at(-1),
        arrival: parent.arrival + duration,
        weight: (branch.weight ?? 1.25) * scale,
        endpoint: branch.minWidth !== undefined,
      };
      nodes.set(branch.id, node);
      return node;
    });
    leaves = endpoints.map(({ id }) => nodes.get(id)).sort((a, b) => a.end.y - b.end.y);
    routes = leaves.map((leaf, index) => pathBetween(leaf, leaves[(index + 1) % leaves.length]));
    growthEnd = Math.max(...leaves.map((leaf) => leaf.arrival)) + endpointFade;
  }

  function stroke(path, from, to, color, weight) {
    ctx.beginPath();
    let started = false;
    path.segments.forEach((segment) => {
      if (segment.offset >= to || segment.offset + segment.distance <= from) return;
      const start = along(segment, clamp((from - segment.offset) / segment.distance));
      const end = along(segment, clamp((to - segment.offset) / segment.distance));
      if (!started) ctx.moveTo(start.x, start.y);
      ctx.lineTo(end.x, end.y);
      started = true;
    });
    ctx.strokeStyle = color;
    ctx.lineWidth = weight;
    ctx.stroke();
  }

  function drawPerson({ x, y }, color, surface, opacity, activity) {
    ctx.save();
    ctx.translate(x, y);
    ctx.scale(scale, scale);
    ctx.globalAlpha = opacity;
    if (activity > 0) {
      ctx.beginPath();
      ctx.arc(0, 0, 12 + 12 * activity, 0, tau);
      ctx.globalAlpha = 1 - activity;
      ctx.strokeStyle = color;
      ctx.lineWidth = 1;
      ctx.stroke();
      ctx.globalAlpha = opacity;
    }
    ctx.beginPath();
    ctx.arc(0, 0, 11, 0, tau);
    ctx.fillStyle = surface;
    ctx.fill();
    ctx.globalAlpha = opacity * 0.32;
    ctx.strokeStyle = color;
    ctx.lineWidth = 1;
    ctx.stroke();

    ctx.globalAlpha = opacity;
    ctx.fillStyle = color;
    ctx.beginPath();
    ctx.arc(0, -3, 2.6, 0, tau);
    ctx.fill();
    ctx.beginPath();
    ctx.moveTo(-4.7, 5);
    ctx.bezierCurveTo(-4.7, -1.8, 4.7, -1.8, 4.7, 5);
    ctx.closePath();
    ctx.fill();
    ctx.restore();
  }

  function render(time) {
    if (!width || !height) return;
    ctx.clearRect(0, 0, width, height);
    const ink = "#8cc9f0";
    const surface = "#101d32";
    const still = motion.matches;
    ctx.lineCap = "round";
    ctx.lineJoin = "round";
    if (logo?.complete && logo.naturalWidth) {
      const logoWidth = Math.min(root.end.x - 8, width * 0.158);
      const logoHeight = Math.min(height * 0.51, logoWidth * logo.naturalHeight / logo.naturalWidth);
      const fittedWidth = logoHeight * logo.naturalWidth / logo.naturalHeight;
      ctx.save();
      ctx.filter = "brightness(0) invert(81%) sepia(27%) saturate(630%) hue-rotate(166deg)";
      ctx.drawImage(logo, root.end.x - fittedWidth + 1, root.end.y - logoHeight * 0.53, fittedWidth, logoHeight);
      ctx.restore();
    }

    tree.forEach((branch) => {
      const progress = still ? 1 : clamp((time - branch.parent.arrival) / branch.duration);
      if (!progress) return;
      const start = branch.parent.end;
      const tip = along({ start, end: branch.end }, progress);
      const gradient = ctx.createLinearGradient(start.x, start.y, tip.x, tip.y);
      gradient.addColorStop(0, branch.parent === root ? surface : ink);
      gradient.addColorStop(0.55, ink);
      gradient.addColorStop(1, branch.endpoint || progress < 1 ? surface : ink);
      stroke(branch, 0, branch.length * progress, gradient, branch.weight);
    });

    const messageTime = Math.max(0, time - growthEnd - messagePause);
    const index = Math.floor(messageTime / messageInterval) % routes.length;
    const phase = messageTime % messageInterval;
    if (!still && phase > 0 && phase < messageTravel) {
      const route = routes[index];
      const travel = phase / messageTravel * route.length;
      ctx.save();
      ctx.globalAlpha = clamp(phase / 0.45);
      ctx.shadowColor = "#66d9ff";
      ctx.shadowBlur = 8;
      stroke(route, Math.max(0, travel - 28 * scale), travel, "#a9edff", 2.7 * scale);
      ctx.restore();
    }
    leaves.forEach((leaf, leafIndex) => {
      const opacity = still ? 1 : clamp((time - leaf.arrival) / endpointFade);
      const receiver = (index + 1) % leaves.length;
      const activity = !still && leafIndex === receiver && phase > messageTravel
        ? (phase - messageTravel) / (messageInterval - messageTravel)
        : 0;
      if (opacity) drawPerson(leaf.end, ink, surface, opacity, activity);
    });
  }

  function resize() {
    const bounds = canvas.getBoundingClientRect();
    width = bounds.width;
    height = bounds.height;
    if (!width || !height) return;
    const pixelRatio = Math.min(window.devicePixelRatio || 1, 2);
    canvas.width = Math.round(width * pixelRatio);
    canvas.height = Math.round(height * pixelRatio);
    ctx.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);
    layout();
    render(elapsed);
  }

  function animate(timestamp) {
    if (lastTime !== null) elapsed += (timestamp - lastTime) / 1000;
    lastTime = timestamp;
    render(elapsed);
    frame = requestAnimationFrame(animate);
  }

  function syncAnimation() {
    cancelAnimationFrame(frame);
    lastTime = null;
    if (motion.matches) {
      render(0);
    } else if (visible && !document.hidden) {
      frame = requestAnimationFrame(animate);
    }
  }

  new ResizeObserver(resize).observe(hero);
  new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    syncAnimation();
  }).observe(hero);
  document.addEventListener("visibilitychange", syncAnimation);
  motion.addEventListener("change", syncAnimation);
  logo?.addEventListener("load", () => render(elapsed));
  resize();
})();
