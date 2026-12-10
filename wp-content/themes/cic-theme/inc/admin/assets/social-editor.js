jQuery(function ($) {
  $(".cic-social-editor").each(function () {
    const editor = $(this);
    let index = Date.now();
    function updateEmptyState() {
      editor
        .find(".cic-social-empty")
        .prop(
          "hidden",
          editor.find(".cic-social-rows > .cic-social-editor-row").length > 0,
        );
    }
    updateEmptyState();
    editor.on("click", ".cic-social-add", function () {
      editor
        .find(".cic-social-rows")
        .append(
          editor
            .find("template")
            .html()
            .replaceAll("__INDEX__", String(index++)),
        );
      updateEmptyState();
    });
    editor.on("click", ".cic-social-remove", function () {
      $(this).closest(".cic-social-editor-row").remove();
      updateEmptyState();
    });
    function updateFrame(row, url) {
      const control = row.find("[data-image-frame]").get(0);
      control.dispatchEvent(new CustomEvent("cic:frame-image", { bubbles: true, detail: url }));
    }
    function defaultIcon(row) {
      const option = row.find("option:selected");
      const symbol = $('<span aria-hidden="true">').addClass(
        "cic-social-icon cic-social-icon--" + option.attr("data-brand"),
      );
      symbol.append($("<i>").attr("class", option.attr("data-icon")));
      row.find(".cic-social-preview").empty().append(symbol);
    }
    editor.on("change", "select", function () {
      const row = $(this).closest(".cic-social-editor-row");
      if (!Number(row.find(".cic-social-image").val())) defaultIcon(row);
    });
    editor.on("click", ".cic-social-image-clear", function () {
      const row = $(this).closest(".cic-social-editor-row");
      row.find(".cic-social-image").val("");
      updateFrame(row, "");
      defaultIcon(row);
      $(this).siblings(".cic-social-image-picker").text("Choose symbol");
    });
    editor.on("click", ".cic-social-image-picker", function () {
      const button = $(this),
        row = button.closest(".cic-social-editor-row");
      const frame = wp.media({
        title: "Choose link symbol",
        library: { type: "image" },
        multiple: false,
      });
      frame.on("select", function () {
        const attachment = frame.state().get("selection").first().toJSON();
        if (Number(row.find(".cic-social-image").val()) !== attachment.id) updateFrame(row, attachment.url);
        row.find(".cic-social-image").val(attachment.id);
        row
          .find(".cic-social-preview")
          .empty()
          .append($('<img alt="">').attr("src", attachment.url));
        button.text("Change symbol");
      });
      frame.open();
    });
  });
});
