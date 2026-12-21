tinymce.PluginManager.add("cic_image_framing", function (editor) {
  const frameClass = /^cic-crop-(\d{1,3})-(\d{1,3})-(\d{1,3})$/;
  function selectedImage() {
    const node = editor.selection.getNode();
    return node?.tagName === "IMG" ? node : node?.closest("figure")?.querySelector("img");
  }

  editor.addButton("cic_image_framing", {
    text: "Image framing",
    tooltip: "Adjust the selected photo",
    onclick() {
      const image = selectedImage();
      const dialog = document.getElementById("cic-inline-image-frame");
      if (!image || !dialog) return;
      const control = dialog.querySelector("[data-image-frame]");
      const fields = ["x", "y", "zoom"].map((key) =>
        control.querySelector(`[data-frame-value="${key}"]`),
      );
      control.dispatchEvent(
        new CustomEvent("cic:frame-image", { detail: image.getAttribute("src") }),
      );
      const saved = Array.from(image.classList)
        .map((name) => name.match(frameClass))
        .find(Boolean);
      if (saved) {
        fields.forEach((field, index) => {
          field.value = saved[index + 1];
        });
        fields[0].dispatchEvent(new Event("input", { bubbles: true }));
      }
      dialog.returnValue = "";
      dialog.addEventListener(
        "close",
        () => {
          if (dialog.returnValue !== "apply") return;
          editor.undoManager.transact(() => {
            Array.from(image.classList)
              .filter((name) => frameClass.test(name))
              .forEach((name) => image.classList.remove(name));
            if (control.querySelector("[data-frame-enabled]").value === "1") {
              image.classList.add(`cic-crop-${fields.map((field) => field.value).join("-")}`);
            }
          });
          editor.nodeChanged();
        },
        { once: true },
      );
      dialog.showModal();
    },
    onPostRender() {
      const button = this;
      editor.on("NodeChange", () => button.disabled(!selectedImage()));
      button.disabled(true);
    },
  });
});
