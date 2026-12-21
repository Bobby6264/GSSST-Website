document.querySelectorAll("[data-lab-media]").forEach((button) => {
  const input = document.getElementById(button.dataset.labMedia);
  const multiple = input.dataset.multiple === "true";
  button.addEventListener("click", () => {
    const picker = wp.media({ title: button.textContent, library: { type: "image" }, multiple });
    picker.on("open", () => {
      const selection = picker.state().get("selection");
      input.value.split(",").filter(Boolean).forEach((id) => {
        const attachment = wp.media.attachment(Number(id));
        attachment.fetch();
        selection.add(attachment);
      });
    });
    picker.on("select", () => {
      const images = picker.state().get("selection").toJSON();
      input.value = images.map(({ id }) => id).join(",");
      const preview = document.getElementById(input.id + "_preview");
      const template = preview.nextElementSibling;
      const existing = new Map([...preview.children].map((item) => [item.dataset.labImage, item]));
      const controls = images.map(({ id, url, sizes }) => {
        const key = String(id);
        if (existing.has(key)) return existing.get(key);

        const item = document.createElement("div");
        item.dataset.labImage = key;
        item.append(template.content.cloneNode(true));
        item.querySelectorAll("[name]").forEach((field) => {
          field.name = field.name.replace("IMAGE_ID", key);
        });
        const control = item.querySelector("[data-image-frame]");
        control.querySelector("img").src = sizes?.large?.url || url;
        control.hidden = false;
        return item;
      });
      preview.replaceChildren(...controls);
    });
    picker.open();
  });
});
