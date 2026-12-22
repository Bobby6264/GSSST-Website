jQuery(document).ready(function ($) {
  function syncThemeToggle() {
    var isDark = document.body.classList.contains("dark-mode");
    $(".dark-mode-toggle").attr("aria-pressed", String(isDark));
    $(".dark-mode-toggle i")
      .removeClass("fa-sun fa-moon fa-snowflake")
      .addClass(isDark ? "fa-moon" : "fa-sun");
  }

  syncThemeToggle();
  $(".dark-mode-toggle").on("click", function () {
    var isDark = document.body.classList.toggle("dark-mode");
    try {
      localStorage.setItem("gssst-theme", isDark ? "dark" : "light");
    } catch {}
    syncThemeToggle();
  });

  function closeDropdowns($items) {
    $items
      .find(".has-dropdown, .has-submenu")
      .addBack(".has-dropdown, .has-submenu")
      .removeClass("mobile-sub-open")
      .children("a")
      .attr("aria-expanded", "false");
  }

  function resetDropdowns() {
    closeDropdowns($(".top-bar .has-dropdown, .top-bar .has-submenu"));
  }

  var menu = document.querySelector(".top-bar .top-menu");
  if (menu && window.ResizeObserver) {
    var menuHeader = menu.closest(".top-bar");
    var menuSizeObserver = new ResizeObserver(function () {
      if (menu.classList.contains("mobile-open")) {
        menuHeader.style.setProperty(
          "--open-menu-height",
          menu.getBoundingClientRect().height + "px",
        );
      }
    });
    menuSizeObserver.observe(menu, { box: "border-box" });
  }

  // Mobile menu toggle
  $(".mobile-menu-toggle").on("click", function (e) {
    e.stopPropagation();
    $(this).toggleClass("active");
    $(".top-menu").toggleClass("mobile-open");
    $(this).attr("aria-expanded", $(".top-menu").hasClass("mobile-open") ? "true" : "false");
    if (!$(".top-menu").hasClass("mobile-open")) resetDropdowns();
  });

  // Mobile dropdown toggle inside top-menu
  $(".top-bar .has-dropdown > a, .top-bar .has-submenu > a").on("click", function (e) {
    if ($(this).attr("href") === "#") e.preventDefault();
    if ($(window).width() <= 768 || $(".top-bar").hasClass("nav-collapsed")) {
      var href = $(this).attr("href");
      var $parent = $(this).parent();
      var $dropdown = $parent.children(".dropdown-menu, .dropdown-submenu");
      if ($dropdown.length > 0) {
        // First tap opens the submenu; a second tap on its label follows the saved URL.
        if (
          !$parent.hasClass("mobile-sub-open") ||
          !href ||
          href === "#" ||
          href === "javascript:void(0)" ||
          $(e.target).closest(".nav-arrow").length > 0
        ) {
          e.preventDefault();
          var opening = !$parent.hasClass("mobile-sub-open");
          closeDropdowns($parent.siblings());
          closeDropdowns($parent);
          if (opening) $parent.addClass("mobile-sub-open");
          $(this).attr("aria-expanded", $parent.hasClass("mobile-sub-open") ? "true" : "false");
        }
      }
    }
  });

  $(".top-bar .top-menu a").on("click", function (event) {
    if (event.isDefaultPrevented()) return;
    if ($(window).width() <= 768 || $(".top-bar").hasClass("nav-collapsed")) {
      resetDropdowns();
      $(".top-menu").removeClass("mobile-open");
      $(".mobile-menu-toggle").removeClass("active").attr("aria-expanded", "false");
    }
  });

  // Close mobile menu when clicking outside
  $(document).on("click", function (e) {
    if (!$(e.target).closest(".top-bar").length) {
      $(".mobile-menu-toggle").removeClass("active").attr("aria-expanded", "false");
      $(".top-menu").removeClass("mobile-open");
      resetDropdowns();
    }
  });
  $(document).on("keydown", function (event) {
    if (event.key === "Escape" && $(".top-menu").hasClass("mobile-open")) {
      $(".top-menu").removeClass("mobile-open");
      resetDropdowns();
      $(".mobile-menu-toggle")
        .removeClass("active")
        .attr("aria-expanded", "false")
        .trigger("focus");
    }
  });

  // Collapse before the real desktop header runs out of room. Use its measured
  // content width and the two actual flex items, so zoom, fonts and DevTools
  // resizing follow the same breakpoint as the rendered navbar.
  function checkNavCollapse() {
    var $topBar = $(".top-bar");
    if (!$topBar.length) return;
    var topBar = $topBar[0];
    var container = topBar.querySelector(".container");
    var logo = topBar.querySelector(".logo");
    var menu = topBar.querySelector(".top-menu");
    var shouldCollapse = window.innerWidth <= 768;

    if (container && logo && menu && !shouldCollapse) {
      // Measure desktop geometry synchronously; restore the state before
      // the browser paints. The hidden mobile menu must never measure as zero.
      var wasCollapsed = $topBar.hasClass("nav-collapsed");
      var wasOpen = menu.classList.contains("mobile-open");
      menu.classList.remove("mobile-open");
      $topBar.removeClass("nav-collapsed").addClass("nav-measuring");
      var containerStyle = window.getComputedStyle(container);
      var contentWidth =
        container.clientWidth -
        parseFloat(containerStyle.paddingLeft) -
        parseFloat(containerStyle.paddingRight);
      var logoWidth = logo.getBoundingClientRect().width;
      var menuWidth = menu.getBoundingClientRect().width;
      var layout = window.getComputedStyle(container);
      var gap = parseFloat(layout.columnGap) || parseFloat(layout.gap) || 0;
      // Keep a small breathing space to avoid touching elements at the threshold.
      shouldCollapse = logoWidth + menuWidth + gap > contentWidth - (wasCollapsed ? 24 : 8);
      $topBar.removeClass("nav-measuring").toggleClass("nav-collapsed", wasCollapsed);
      menu.classList.toggle("mobile-open", wasOpen);
    }

    if (shouldCollapse) {
      $topBar.addClass("nav-collapsed");
    } else {
      if ($topBar.hasClass("nav-collapsed")) {
        $topBar.removeClass("nav-collapsed");
        $(".mobile-menu-toggle").removeClass("active").attr("aria-expanded", "false");
        $(".top-menu").removeClass("mobile-open");
        resetDropdowns();
      }
    }
  }

  // Initial check on document ready
  checkNavCollapse();

  // Re-verify once custom web fonts are ready
  if (document.fonts && document.fonts.ready) {
    document.fonts.ready.then(function () {
      checkNavCollapse();
    });
  }

  // Re-verify on window load (after images and stylesheets finish loading)
  $(window).on("load", function () {
    checkNavCollapse();
  });

  // Check on window resize
  $(window).on("resize orientationchange", function () {
    checkNavCollapse();
  });
  if (window.ResizeObserver) {
    var headerContainer = document.querySelector(".top-bar .container");
    var observedWidth = 0;
    if (headerContainer)
      new ResizeObserver(function (entries) {
        // Observe the stable outer wrapper, not the container whose padding
        // and height change when the menu collapses.
        var width = entries[0].contentRect.width;
        if (Math.abs(width - observedWidth) < 1) return;
        observedWidth = width;
        checkNavCollapse();
      }).observe(document.querySelector(".site-desktop-wrapper"));
  }
});

document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll("form[data-live-search]").forEach((form) => {
    const main = form.closest("main");
    const results = main.querySelector("[data-live-results]");
    const submit = form.querySelector("[data-live-submit]");
    const clear = form.querySelector("[data-live-clear]");
    let timer;
    let currentRequest;

    async function refresh() {
      const request = new AbortController();
      currentRequest = request;
      const url = new URL(form.action);
      for (const [name, value] of new FormData(form)) {
        if (value !== "") url.searchParams.set(name, value);
      }
      try {
        const response = await fetch(url, { signal: request.signal });
        if (!response.ok) throw new Error("Search unavailable");
        const next = new DOMParser().parseFromString(await response.text(), "text/html");
        const nextResults = next.querySelector("[data-live-results]");
        if (!nextResults) throw new Error("Search results missing");
        if (request.signal.aborted) return;
        results.replaceChildren(...nextResults.childNodes);
        const links = main.querySelector("[data-live-filter-links]");
        const nextLinks = next.querySelector("[data-live-filter-links]");
        if (links && nextLinks) links.replaceChildren(...nextLinks.childNodes);
        if (clear) clear.hidden = next.querySelector("[data-live-clear]").hidden;
        history.replaceState(history.state, "", url);
        submit.hidden = true;
      } catch (error) {
        if (!request.signal.aborted) submit.hidden = false;
      }
    }

    function queue(delay) {
      clearTimeout(timer);
      currentRequest?.abort();
      timer = setTimeout(refresh, delay);
    }

    submit.hidden = true;
    form.addEventListener("input", () => queue(260));
    form.addEventListener("change", () => queue(0));
    form.addEventListener("submit", (event) => {
      if (!submit.hidden) return;
      event.preventDefault();
      queue(0);
    });
  });
});
