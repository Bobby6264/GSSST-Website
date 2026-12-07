document.addEventListener("DOMContentLoaded", () => {
  const directory = document.querySelector(".research-directory");
  if (!directory) return;
  const topics = [...directory.querySelectorAll(".research-area-links > li")];
  const toggle = directory.querySelector(".research-topics-toggle");
  const mobile = window.matchMedia("(max-width:600px)");
  let topicsExpanded = false;
  function renderTopics() {
    const limit = mobile.matches ? 8 : 12;
    topics.forEach((topic, index) => {
      topic.hidden =
        !topicsExpanded &&
        index >= limit &&
        !topic.querySelector("[aria-current]");
    });
    toggle.hidden = topics.length <= limit;
    toggle.textContent = topicsExpanded
      ? "Show fewer areas"
      : `View all ${topics.length} areas`;
    toggle.setAttribute("aria-expanded", String(topicsExpanded));
  }
  if (toggle) {
    toggle.addEventListener("click", () => {
      topicsExpanded = !topicsExpanded;
      renderTopics();
    });
    mobile.addEventListener("change", renderTopics);
    renderTopics();
  }
  const laboratoryList = directory.querySelector("#research-laboratory-list");
  const laboratoryToggle = directory.querySelector(
    ".research-laboratories-toggle",
  );
  if (laboratoryList && laboratoryToggle) {
    const laboratories = [...laboratoryList.children];
    let expanded = false;
    let listWidth = laboratoryList.clientWidth;
    function renderLaboratories() {
      laboratories.forEach((laboratory) => {
        laboratory.hidden = false;
      });
      const rowTops = new Set();
      const overflow = laboratories.filter((laboratory) => {
        rowTops.add(laboratory.offsetTop);
        return rowTops.size > 3;
      });
      if (!expanded)
        overflow.forEach((laboratory) => {
          laboratory.hidden = true;
        });
      laboratoryToggle.hidden = overflow.length === 0;
      laboratoryToggle.textContent = expanded ? "Show less" : "Show more";
      laboratoryToggle.setAttribute(
        "aria-expanded",
        String(expanded && overflow.length > 0),
      );
    }
    laboratoryToggle.addEventListener("click", () => {
      expanded = !expanded;
      renderLaboratories();
    });
    new ResizeObserver(() => {
      if (listWidth === laboratoryList.clientWidth) return;
      listWidth = laboratoryList.clientWidth;
      renderLaboratories();
    }).observe(laboratoryList);
    document.fonts?.ready.then(renderLaboratories);
    renderLaboratories();
  }
  const cards = [...directory.querySelectorAll("[data-project-status]")];
  const search = directory.querySelector("#research-project-search");
  const filters = [...directory.querySelectorAll("[data-project-filter]")];
  const results = directory.querySelector(".research-project-results");
  const empty = directory.querySelector(".research-project-empty");
  const more = directory.querySelector(".research-project-more");
  if (!search || !results || !empty || !more) return;
  const normalize = (value) =>
    value.normalize("NFKC").toLocaleLowerCase().replace(/\s+/g, " ").trim();
  const searchable = new Map(
    cards.map((card) => [card, normalize(card.dataset.projectSearch)]),
  );
  let selectedStatus = "all";
  let limit = 6;
  function renderProjects() {
    const query = normalize(search.value);
    const matching = cards.filter(
      (card) =>
        (selectedStatus === "all" ||
          card.dataset.projectStatus === selectedStatus) &&
        searchable.get(card).includes(query),
    );
    cards.forEach((card) => {
      card.hidden = true;
    });
    matching.slice(0, limit).forEach((card) => {
      card.hidden = false;
    });
    results.textContent = `${Math.min(limit, matching.length)} of ${matching.length} ${matching.length === 1 ? "project" : "projects"}`;
    empty.hidden = matching.length !== 0 || cards.length === 0;
    more.hidden = limit >= matching.length;
  }
  filters.forEach((button) =>
    button.addEventListener("click", () => {
      selectedStatus = button.dataset.projectFilter;
      filters.forEach((filter) =>
        filter.setAttribute("aria-pressed", String(filter === button)),
      );
      limit = 6;
      renderProjects();
    }),
  );
  search.addEventListener("input", () => {
    limit = 6;
    renderProjects();
  });
  more.querySelector("button").addEventListener("click", () => {
    const previouslyVisible = new Set(cards.filter((card) => !card.hidden));
    limit += 6;
    renderProjects();
    const firstNew = cards.find(
      (card) => !card.hidden && !previouslyVisible.has(card),
    );
    firstNew?.querySelector("h3 a")?.focus({ preventScroll: true });
  });
  directory.querySelector(".research-project-search").hidden = false;
  directory.querySelector(".research-project-controls").hidden = false;
  renderProjects();
});
