document.querySelectorAll("[data-review-group]").forEach((group) => {
  const boxes = [...group.querySelectorAll("input")];
  const all = document.createElement("input");
  all.type = "checkbox";
  const legend = group.querySelector("legend");
  all.setAttribute("aria-label", "Select all " + legend.textContent);
  legend.prepend(all);
  function syncGroup() {
    all.checked = boxes.every((box) => box.checked);
    all.indeterminate = !all.checked && boxes.some((box) => box.checked);
  }
  all.addEventListener("change", () => {
    boxes.forEach((box) => {
      box.checked = all.checked;
    });
  });
  group.addEventListener("change", syncGroup);
  syncGroup();
});

const pickers = document.querySelectorAll(".review [data-picker]");
pickers.forEach((picker) => {
  const inputs = [...picker.querySelectorAll("input[name]")];
  const summary = picker.querySelector("summary");
  const mine = picker.querySelector("[data-mine]");
  function updateLabel() {
    const selected = inputs.filter((box) => box.checked);
    summary.textContent = selected.length === 0 ? picker.dataset.picker
      : selected.length > 1 ? selected.length + " selected"
      : selected[0].value === mine?.dataset.mine ? "My summary"
      : selected[0].closest("label").textContent.trim();
  }
  picker.addEventListener("change", updateLabel);
  picker.addEventListener("toggle", () => {
    if (picker.open) pickers.forEach((other) => {
      if (picker !== other) other.open = false;
    });
  });
  picker.addEventListener("click", (event) => {
    const action = event.target.closest("[data-clear], [data-mine]");
    if (!action) return;
    inputs.forEach((box) => {
      box.checked = box.value === action.dataset.mine;
      box.dispatchEvent(new Event("change", { bubbles: true }));
    });
    picker.open = false;
    summary.focus();
  });
  picker.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
      picker.open = false;
      summary.focus();
    }
  });
  picker.addEventListener("focusout", (event) => {
    if (event.relatedTarget && !picker.contains(event.relatedTarget)) picker.open = false;
  });
  updateLabel();
});
document.addEventListener("click", (event) => {
  pickers.forEach((picker) => {
    if (!picker.contains(event.target)) picker.open = false;
  });
});
