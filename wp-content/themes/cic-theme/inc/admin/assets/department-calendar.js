jQuery(function ($) {
  const pdfId = document.getElementById("cic-department-calendar-pdf");
  const pdfName = document.getElementById("cic-department-calendar-pdf-name");
  let media;
  document
    .getElementById("cic-department-calendar-select-pdf")
    .addEventListener("click", () => {
      if (!media) {
        media = wp.media({
          title: "Choose a department calendar PDF",
          button: { text: "Use this PDF" },
          library: { type: "application/pdf" },
          multiple: false,
        });
        media.on("select", () => {
          const pdf = media.state().get("selection").first().toJSON();
          if (pdf.mime !== "application/pdf") return;
          pdfId.value = pdf.id;
          pdfName.textContent = pdf.title || pdf.filename;
        });
      }
      media.open();
    });
  document
    .getElementById("cic-department-calendar-remove-pdf")
    .addEventListener("click", () => {
      pdfId.value = "0";
      pdfName.textContent = "No PDF selected";
    });
});
