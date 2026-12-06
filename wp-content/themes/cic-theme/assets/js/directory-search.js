document.addEventListener("DOMContentLoaded", () => {
  const directory = document.querySelector(
    ".staff-directory, .alumni-directory",
  );
  if (!directory) return;
  const controls = directory.querySelector("[data-directory-controls]");
  const search = directory.querySelector("[data-directory-query]");
  const checkboxes = [
    ...directory.querySelectorAll(".directory-category-filters input"),
  ];
  const all = checkboxes.find((input) => input.value === "all");
  const cards = [...directory.querySelectorAll("[data-directory-search]")];
  const status = directory.querySelector("[data-directory-status]");
  const empty = directory.querySelector("[data-directory-empty]");
  if (!controls || !search || !status) return;
  const normalize = (text) => text.normalize("NFKC").toLocaleLowerCase().trim();
  function filter() {
    const selected = checkboxes
      .filter((input) => input.checked)
      .map((input) => input.value);
    const query = normalize(search.value);
    let count = 0;
    cards.forEach((card) => {
      card.hidden =
        (checkboxes.length > 0 &&
          !selected.includes("all") &&
          !selected.includes(card.dataset.directoryCategory)) ||
        !normalize(card.dataset.directorySearch).includes(query);
      if (!card.hidden) count++;
    });
    status.textContent = `${count} of ${cards.length} shown`;
    if (empty) empty.hidden = count !== 0;
  }
  checkboxes.forEach((input) =>
    input.addEventListener("change", () => {
      if (input === all && all.checked)
        checkboxes.forEach((other) => {
          if (other !== all) other.checked = false;
        });
      else if (input !== all) all.checked = false;
      if (!checkboxes.some((other) => other.checked)) all.checked = true;
      filter();
    }),
  );
  search.addEventListener("input", filter);
  controls.hidden = false;
  filter();
});
