/* Logical screen width caps expanded desktop viewports when zoomed out. */
(() => {
  const resize = () => {
    const width = Math.max(320, window.screen.availWidth);
    const offset = Math.max(
      0,
      (document.documentElement.clientWidth - width) / 2,
    );
    document.documentElement.style.setProperty(
      "--cic-admin-shell-width",
      `${width}px`,
    );
    document.documentElement.style.setProperty(
      "--cic-admin-shell-offset",
      `${offset}px`,
    );
  };
  resize();
  window.addEventListener("resize", resize);
  new MutationObserver(resize).observe(document.body, {
    attributes: true,
    attributeFilter: ["class"],
  });

  // Use the browser's native "localhost says" dialog for completed operations.
  // Informational help and the WordPress version-update banner stay in place.
  const messages = [];
  document.querySelectorAll(".cic-admin-notification").forEach((data) => {
    try {
      messages.push(...JSON.parse(data.textContent));
    } catch (_) {
      /* Ignore malformed notification data. */
    }
    data.remove();
  });
  document
    .querySelectorAll(
      "#wpbody-content div.notice-success, #wpbody-content div.notice-error, #wpbody-content div.updated, #wpbody-content #message.error",
    )
    .forEach((notice) => {
      // Only page-level results, never widget errors or hidden no-JS fallbacks.
      const parent = notice.parentElement;
      const pageLevel =
        parent &&
        (parent.id === "wpbody-content" || parent.classList.contains("wrap"));
      if (
        !pageLevel ||
        notice.closest(
          '.postbox, #dashboard-widgets, .hide-if-js, [hidden], [aria-hidden="true"]',
        ) ||
        !notice.getClientRects().length ||
        window.getComputedStyle(notice).visibility === "hidden"
      )
        return;
      const copy = notice.cloneNode(true);
      copy
        .querySelectorAll(
          '.notice-dismiss, script, style, .hide-if-js, [hidden], [aria-hidden="true"]',
        )
        .forEach((element) => element.remove());
      const message = copy.textContent.replace(/\s+/g, " ").trim();
      if (message) messages.push(message);
      notice.remove();
    });
  if (messages.length) {
    const unique = [...new Set(messages)];
    window.setTimeout(() => window.alert(unique.join("\n\n")), 0);
  }

  // Local submit controls reuse the complete existing settings form and its
  // nonce/sanitizer, including unsaved additions, removals and reordered rows.
  const root = document.querySelector(".cic-admin-wrap");
  if (!root) return;
  const makeSave = () => {
    const button = document.createElement("button");
    button.type = "submit";
    button.className = "button button-primary button-small cic-inline-save";
    button.innerHTML =
      '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h12l4 4v12a2 2 0 0 1-2 2Z"/><path d="M7 3v6h10V3M7 21v-8h10v8"/></svg>';
    button.setAttribute("aria-label", "Save settings");
    button.title = "Save all changes on this settings page";
    return button;
  };

  root.querySelectorAll("form").forEach((form) => {
    form
      .querySelectorAll(".cic-admin-card > .cic-card-header")
      .forEach((header) => {
        // Only primary section cards; no row or nested-item save controls.
        const card = header.parentElement;
        if (
          card.parentElement.closest(".cic-admin-card") ||
          header.querySelector(".cic-inline-save")
        )
          return;
        header.classList.add("cic-card-header-with-save");
        header.append(makeSave());
      });
  });
})();
