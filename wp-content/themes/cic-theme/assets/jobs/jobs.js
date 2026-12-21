document.addEventListener("DOMContentLoaded", () => {
  const page = document.querySelector(".jobs-page");
  const filters = page?.querySelector(".job-filters");
  if (!filters) return;

  const search = filters.querySelector("#job-search");
  const category = filters.querySelector("#job-category");
  const status = filters.querySelector("#job-status");
  const cards = [...page.querySelectorAll(".job-card")];
  const pager = page.querySelector(".job-pagination");
  const previous = pager.querySelector("[data-job-prev]");
  const next = pager.querySelector("[data-job-next]");
  const pageLabel = pager.querySelector("[data-job-page]");
  const count = page.querySelector(".job-result-count");
  const empty = page.querySelector(".job-no-results");
  const pageSize = 10;
  let currentPage = 1;
  let matches = [];

  function render() {
    const pages = Math.ceil(matches.length / pageSize);
    const start = (currentPage - 1) * pageSize;
    const visible = new Set(matches.slice(start, start + pageSize));
    cards.forEach((card) => { card.hidden = !visible.has(card); });
    count.textContent = matches.length
      ? `Showing ${start + 1}–${start + visible.size} of ${matches.length} listings`
      : "0 listings";
    empty.hidden = matches.length > 0;
    pager.hidden = pages < 2;
    previous.disabled = currentPage === 1;
    next.disabled = currentPage >= pages;
    pageLabel.textContent = `Page ${currentPage} of ${pages}`;
  }

  function update() {
    const term = search.value.trim().toLocaleLowerCase();
    matches = cards.filter((card) =>
      (category.value === "all" || category.value === card.dataset.category) &&
      (status.value === "all" || status.value === card.dataset.status) &&
      card.textContent.toLocaleLowerCase().includes(term),
    );
    currentPage = 1;
    render();
  }

  function changePage(step) {
    currentPage += step;
    render();
    count.scrollIntoView({ block: "center" });
  }

  previous.addEventListener("click", () => changePage(-1));
  next.addEventListener("click", () => changePage(1));
  filters.addEventListener("input", update);
  filters.addEventListener("change", update);
  filters.hidden = false;
  update();
});

document.addEventListener("DOMContentLoaded", () => {
  const hero = document.querySelector(".jobs-page .department-page-hero");
  if (!hero) return;

  const canvas = document.createElement("canvas");
  const ctx = canvas.getContext("2d");
  if (!ctx) return;
  canvas.className = "jobs-hero-canvas";
  canvas.setAttribute("aria-hidden", "true");
  hero.prepend(canvas);

  const motion = matchMedia("(prefers-reduced-motion: reduce)");
  let width, height, frame, previousTime;
  let elapsed = 0;
  let visible = false;

  const ease = (t) => t * t * (3 - 2 * t);
  const progress = (time, start, end) => Math.max(0, Math.min(1, (time - start) / (end - start)));

  function polygon(points) {
    ctx.beginPath();
    ctx.moveTo(...points[0]);
    points.slice(1).forEach(([x, y]) => ctx.lineTo(x, y));
    ctx.closePath();
  }

  function drawTerminal(floor, projects, focus, chosen) {
    const center = width * .61;
    const horizon = floor - height * .08;
    ctx.lineWidth = 1;
    ctx.strokeStyle = "rgba(111,179,219,.20)";
    ctx.beginPath();
    for (let i = -12; i <= 12; i++) {
      ctx.moveTo(center + i * width * .025, horizon);
      ctx.lineTo(center + i * width * .16, height);
    }
    for (const depth of [0, .10, .22, .38, .60, .91]) {
      const y = horizon + (height - horizon) * depth;
      ctx.moveTo(0, y);
      ctx.lineTo(width, y);
    }
    ctx.stroke();

    const bay = width / projects.length;
    projects.forEach((title, index) => {
      const x = index * bay + 6;
      const right = x + bay - 12;
      const bottom = horizon - 9;
      const current = index === focus;
      const selected = index === chosen;
      polygon([[x, 13], [right - 19, 13], [right, 37], [right, bottom],
        [x + 13, bottom], [x, bottom - 18]]);
      ctx.strokeStyle = selected ? "#c5aa75" : current ? "#8bd9ee" : "rgba(111,179,219,.37)";
      ctx.fillStyle = selected ? "rgba(197,170,117,.14)" : current ? "rgba(111,211,240,.14)" : "rgba(61,116,151,.12)";
      ctx.fill();
      ctx.stroke();
      ctx.fillStyle = ctx.strokeStyle;
      ctx.fillRect(x + 10, 31, Math.min(48, bay * .26), 2);
      for (let slot = 0; slot < 3; slot++) {
        ctx.fillRect(right - 23, bottom - 28 + slot * 5, 12, 1);
      }
      ctx.fillStyle = selected ? "#f0d69d" : "#b9daee";
      const font = Math.min(21, bay * .125);
      ctx.font = `600 ${font}px system-ui`;
      ctx.textAlign = "center";
      ctx.textBaseline = "middle";
      title.forEach((line, row) => {
        ctx.fillText(line, (x + right) / 2, bottom * .46 + row * font * 1.25, bay - 20);
      });
    });
  }

  function drawPerson(x, y, size, stride, looking) {
    ctx.save();
    ctx.translate(x, y);
    ctx.scale(size, size);
    ctx.strokeStyle = "rgba(111,211,240,.55)";
    ctx.lineWidth = .018;
    ctx.beginPath();
    ctx.ellipse(0, 0, .36, .075, 0, 0, Math.PI * 2);
    ctx.stroke();

    ctx.strokeStyle = "#a9cce4";
    ctx.fillStyle = "#172e44";
    ctx.lineWidth = .025;
    ctx.lineJoin = "round";
    polygon([[-.17,-.64],[.14,-.64],[.21,-.55],[.13,-.32],[-.09,-.32],[-.18,-.46]]);
    ctx.fill();
    ctx.stroke();
    polygon([[-.13,-.92],[.08,-.97],[.20,-.88],[.18,-.73],[.08,-.68],[-.12,-.72],[-.18,-.81]]);
    ctx.fill();
    ctx.stroke();
    ctx.fillStyle = "#80d9ee";
    ctx.fillRect(-.08 + looking * .065, -.86, .22, .045);
    ctx.fillRect(-.06, -.54, .13, .03);

    for (const side of [-1, 1]) {
      const boot = side * (.13 + stride);
      ctx.lineCap = "round";
      ctx.lineWidth = .048;
      ctx.beginPath();
      ctx.moveTo(side * .08, -.31);
      ctx.lineTo(side * .12 + boot * .36, -.16);
      ctx.lineTo(boot, -.025);
      ctx.moveTo(side * .15, -.56);
      ctx.lineTo(side * .24 - stride * .32, -.44);
      ctx.lineTo(side * .27, looking && side === 1 ? -.52 : -.33);
      ctx.stroke();
      ctx.fillRect(boot - .045, -.038, .11, .039);
    }
    ctx.restore();
  }

  function draw() {
    if (!width || !height) return;
    ctx.clearRect(0, 0, width, height);
    const cycle = Math.floor(elapsed / 16);
    const time = motion.matches ? 6.5 : elapsed % 16;
    const projects = [
      ["5G Beamforming", "Testbed"],
      ["Optical Fiber", "Sensing"],
      ["Satellite IoT", "Gateway"],
      ["Spectrum", "Monitoring"],
      ["mmWave Channel", "Sounding"],
    ].slice(0, width < 570 ? 3 : width < 920 ? 4 : 5);
    const chosen = (cycle + 1) % projects.length;
    const size = Math.min(94, height * .25, width * .19);
    const floor = height * .70;
    const bay = width / projects.length;
    const destination = (chosen + .5) * bay;
    const scan = progress(time, 3, 7.8);
    const browseX = bay * (.5 + (projects.length - 1) * scan);
    const select = ease(progress(time, 7.8, 10));
    const departure = progress(time, 11.5, 15.5);
    const arrival = ease(progress(time, 0, 2.2));
    const x = time < 3
      ? -size + (bay * .5 + size) * arrival
      : browseX + (destination - browseX) * select + (width + size - destination) * departure;
    const focus = time >= 3 && time < 10 ? Math.min(projects.length - 1, Math.max(0, Math.floor(x / bay))) : -1;
    drawTerminal(floor, projects, focus, time >= 10 ? chosen : -1);

    if (time >= 2.2 && time < 3.4) {
      ctx.fillStyle = "#c5aa75";
      ctx.font = `400 ${size * .32}px system-ui`;
      ctx.textAlign = "center";
      ctx.fillText("?", x + size * .27, floor - size * 1.12);
    }

    const walking = time < 2.2 || time >= 3 && time < 10 || departure > 0 && departure < 1;
    drawPerson(x, floor, size, walking ? Math.sin(time * 10) * .21 : 0, focus >= 0 ? .7 : 0);

    if (time >= 10) {
      const transfer = ease(progress(time, 10, 11.2));
      const copyX = destination + (x + size * .34 - destination) * transfer;
      const copyY = height * .26 + (floor - size * .52 - height * .26) * transfer;
      const scale = 1 - transfer * .52;
      const copyWidth = Math.min(bay * .62, 106) * scale;
      const copyHeight = size * .51 * scale;
      ctx.fillStyle = "#243847";
      ctx.strokeStyle = "#f0d69d";
      ctx.fillRect(copyX - copyWidth / 2, copyY - copyHeight / 2, copyWidth, copyHeight);
      ctx.strokeRect(copyX - copyWidth / 2, copyY - copyHeight / 2, copyWidth, copyHeight);
      ctx.fillStyle = "#f0d69d";
      ctx.font = `600 ${Math.max(5, 12 * scale)}px system-ui`;
      ctx.textAlign = "center";
      ctx.textBaseline = "middle";
      projects[chosen].forEach((line, row) => {
        ctx.fillText(line, copyX, copyY + (row - .5) * copyHeight * .35, copyWidth - 4);
      });
    }
  }

  function tick(time) {
    if (previousTime !== undefined) elapsed += Math.min(.08, (time - previousTime) / 1000);
    previousTime = time;
    draw();
    frame = requestAnimationFrame(tick);
  }

  function sync() {
    cancelAnimationFrame(frame);
    previousTime = undefined;
    if (visible && !document.hidden && !motion.matches) frame = requestAnimationFrame(tick);
    else if (motion.matches) draw();
  }

  new ResizeObserver(() => {
    width = canvas.clientWidth;
    height = canvas.clientHeight;
    const dpr = Math.min(devicePixelRatio || 1, 2);
    canvas.width = Math.round(width * dpr);
    canvas.height = Math.round(height * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    draw();
  }).observe(canvas);
  new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    sync();
  }).observe(canvas);
  document.addEventListener("visibilitychange", sync);
  motion.addEventListener("change", sync);
});
