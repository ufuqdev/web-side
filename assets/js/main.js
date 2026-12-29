(() => {
  const header = document.querySelector(".site-header");
  const onScroll = () => {
    if (!header) return;
    header.classList.toggle("is-scrolled", window.scrollY > 24);
  };
  onScroll();
  window.addEventListener("scroll", onScroll, { passive: true });

  const nav = document.getElementById("site-nav");
  const toggle = document.querySelector(".nav-toggle");
  if (nav && toggle) {
    toggle.addEventListener("click", () => {
      const open = nav.classList.toggle("is-open");
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
    });
    nav.querySelectorAll("a").forEach((link) => {
      link.addEventListener("click", () => {
        nav.classList.remove("is-open");
        toggle.setAttribute("aria-expanded", "false");
      });
    });
  }

  const navDrops = [...document.querySelectorAll(".nav-drop")];
  if (navDrops.length) {
    const desktopNav = window.matchMedia("(min-width: 761px)");

    const setDropOpen = (drop, open) => {
      const toggleBtn = drop.querySelector(".nav-drop-toggle");
      drop.classList.toggle("is-open", open);
      if (toggleBtn) {
        toggleBtn.setAttribute("aria-expanded", open ? "true" : "false");
      }
    };

    const closeOtherDrops = (current) => {
      navDrops.forEach((drop) => {
        if (drop !== current) setDropOpen(drop, false);
      });
    };

    navDrops.forEach((drop) => {
      const dropToggle = drop.querySelector(".nav-drop-toggle");
      if (!dropToggle) return;
      let closeTimer = 0;

      dropToggle.addEventListener("click", (event) => {
        event.preventDefault();
        const open = !drop.classList.contains("is-open");
        closeOtherDrops(drop);
        setDropOpen(drop, open);
      });

      drop.addEventListener("mouseenter", () => {
        if (!desktopNav.matches) return;
        window.clearTimeout(closeTimer);
        closeOtherDrops(drop);
        setDropOpen(drop, true);
      });

      drop.addEventListener("mouseleave", () => {
        if (!desktopNav.matches) return;
        window.clearTimeout(closeTimer);
        closeTimer = window.setTimeout(() => setDropOpen(drop, false), 180);
      });
    });

    document.addEventListener("click", (event) => {
      navDrops.forEach((drop) => {
        if (!drop.contains(event.target)) {
          setDropOpen(drop, false);
        }
      });
    });
  }

  const slider = document.querySelector("[data-slider]");
  if (slider) {
    const slides = [...slider.querySelectorAll(".hero-slide")];
    const dots = [...slider.querySelectorAll("[data-dot]")];
    const countEl = slider.querySelector("[data-count]");
    const prevBtn = slider.querySelector("[data-prev]");
    const nextBtn = slider.querySelector("[data-next]");
    let index = 0;
    let timer;

    const pad = (n) => String(n).padStart(2, "0");
    const show = (i) => {
      index = (i + slides.length) % slides.length;
      slides.forEach((s, n) => s.classList.toggle("is-active", n === index));
      dots.forEach((d, n) => d.classList.toggle("is-active", n === index));
      if (countEl) {
        countEl.textContent = `${pad(index + 1)} / ${pad(slides.length)}`;
      }
      restart();
    };
    const next = () => show(index + 1);
    const prev = () => show(index - 1);
    const restart = () => {
      clearInterval(timer);
      if (slides.length > 1) {
        timer = setInterval(next, 6500);
      }
    };

    dots.forEach((dot) => {
      dot.addEventListener("click", () => show(Number(dot.dataset.dot)));
    });
    nextBtn?.addEventListener("click", next);
    prevBtn?.addEventListener("click", prev);

    slider.addEventListener("mouseenter", () => clearInterval(timer));
    slider.addEventListener("mouseleave", restart);

    let startX = 0;
    slider.addEventListener("touchstart", (e) => {
      startX = e.changedTouches[0].clientX;
    }, { passive: true });
    slider.addEventListener("touchend", (e) => {
      const dx = e.changedTouches[0].clientX - startX;
      if (Math.abs(dx) < 40) return;
      const rtl = document.documentElement.dir === "rtl";
      if (dx > 0) {
        rtl ? next() : prev();
      } else {
        rtl ? prev() : next();
      }
    }, { passive: true });

    document.addEventListener("keydown", (e) => {
      if (e.key === "ArrowLeft") {
        document.documentElement.dir === "rtl" ? next() : prev();
      }
      if (e.key === "ArrowRight") {
        document.documentElement.dir === "rtl" ? prev() : next();
      }
    });

    restart();
  }

  const lightbox = document.getElementById("lightbox");
  if (lightbox) {
    const img = lightbox.querySelector("img");
    const closeBtn = lightbox.querySelector(".lightbox-close");
    const items = [...document.querySelectorAll("[data-lightbox]")];
    const prevPhoto = lightbox.querySelector("[data-lightbox-prev]");
    const nextPhoto = lightbox.querySelector("[data-lightbox-next]");
    const caption = lightbox.querySelector("[data-lightbox-caption]");
    const count = lightbox.querySelector("[data-lightbox-count]");
    let current = 0;

    const showPhoto = (i) => {
      current = (i + items.length) % items.length;
      img.src = items[current].getAttribute("data-lightbox");
      img.alt = items[current].getAttribute("aria-label") || "";
      if (caption) caption.textContent = img.alt;
      if (count) count.textContent = `${current + 1} / ${items.length}`;
    };

    items.forEach((btn, i) => {
      btn.addEventListener("click", () => {
        showPhoto(i);
        lightbox.hidden = false;
        document.body.style.overflow = "hidden";
        closeBtn?.focus();
      });
    });
    const close = () => {
      lightbox.hidden = true;
      img.src = "";
      document.body.style.overflow = "";
      items[current]?.focus({ preventScroll: true });
    };
    closeBtn?.addEventListener("click", close);
    lightbox.addEventListener("click", (e) => {
      if (e.target === lightbox) close();
    });
    document.addEventListener("keydown", (e) => {
      if (lightbox.hidden) return;
      if (e.key === "Escape") close();
      if (!prevPhoto || (e.key !== "ArrowLeft" && e.key !== "ArrowRight")) return;
      const forward = (e.key === "ArrowRight") !== (document.documentElement.dir === "rtl");
      showPhoto(current + (forward ? 1 : -1));
    });

    if (prevPhoto && nextPhoto) {
      prevPhoto.hidden = nextPhoto.hidden = items.length < 2;
      prevPhoto.addEventListener("click", () => showPhoto(current - 1));
      nextPhoto.addEventListener("click", () => showPhoto(current + 1));

      let touchX = 0;
      lightbox.addEventListener("touchstart", (e) => {
        touchX = e.changedTouches[0].clientX;
      }, { passive: true });
      lightbox.addEventListener("touchend", (e) => {
        const dx = e.changedTouches[0].clientX - touchX;
        if (Math.abs(dx) < 40) return;
        const forward = (dx < 0) !== (document.documentElement.dir === "rtl");
        showPhoto(current + (forward ? 1 : -1));
      }, { passive: true });
    }
  }

  const escapeHtml = (value) =>
    String(value || "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");

  const readBranches = (mapEl) => {
    try {
      return JSON.parse(mapEl.dataset.branches || "[]");
    } catch (_) {
      return [];
    }
  };

  const createMap = (mapEl) => {
    if (!mapEl || !window.L) return null;
    const fallbackLat = Number(mapEl.dataset.lat || 26.4055718);
    const fallbackLng = Number(mapEl.dataset.lng || 43.9034549);
    const map = L.map(mapEl, { scrollWheelZoom: false });
    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
      attribution: "&copy; OpenStreetMap",
      maxZoom: 19,
    }).addTo(map);
    const refresh = () => map.invalidateSize();
    setTimeout(refresh, 80);
    setTimeout(refresh, 320);
    if (window.ResizeObserver) {
      new ResizeObserver(refresh).observe(mapEl);
    }
    return { map, fallbackLat, fallbackLng, markers: new Map() };
  };

  const fitMap = (state, points) => {
    if (!state) return;
    state.map.invalidateSize();
    if (points.length === 1) {
      state.map.setView(points[0], 15);
    } else if (points.length) {
      state.map.fitBounds(points, { padding: [40, 40], maxZoom: 12 });
    } else {
      state.map.setView([state.fallbackLat, state.fallbackLng], 6);
    }
    setTimeout(() => state.map.invalidateSize(), 120);
    setTimeout(() => state.map.invalidateSize(), 360);
  };

  const popupHtml = (b) =>
    `<strong>${escapeHtml(b.name)}</strong><br>${escapeHtml(b.address || "")}${
      b.brand ? "<br>" + escapeHtml(b.brand) : ""
    }${b.phone ? "<br>" + escapeHtml(b.phone) : ""}`;

  const locationMapEl = document.getElementById("location-map");
  const locationState = createMap(locationMapEl);
  if (locationState) {
    const points = [];
    readBranches(locationMapEl).forEach((b) => {
      if (!b.lat && !b.lng) return;
      const marker = L.marker([b.lat, b.lng]).addTo(locationState.map);
      marker.bindPopup(popupHtml(b));
      points.push([b.lat, b.lng]);
    });
    fitMap(locationState, points);
  }

  const branchesMapEl = document.getElementById("branches-map");
  const branchesState = createMap(branchesMapEl);
  const branchItems = [...document.querySelectorAll("[data-branch-id]")];
  const countEl = document.querySelector("[data-branch-count]");
  const emptyEl = document.querySelector("[data-branch-empty]");
  const filterBtns = [...document.querySelectorAll(".branch-filter")];

  const renderBranchMarkers = (region) => {
    if (!branchesState) return;
    branchesState.map.closePopup();
    branchesState.markers.forEach((marker) => branchesState.map.removeLayer(marker));
    branchesState.markers.clear();
    const points = [];
    readBranches(branchesMapEl).forEach((b) => {
      if (region && b.region !== region) return;
      if (!b.lat && !b.lng) return;
      const marker = L.marker([b.lat, b.lng]).addTo(branchesState.map);
      marker.bindPopup(popupHtml(b));
      branchesState.markers.set(Number(b.id), marker);
      points.push([b.lat, b.lng]);
    });
    fitMap(branchesState, points);
  };

  const applyRegionFilter = (region) => {
    let visible = 0;
    branchItems.forEach((item) => {
      const match = !region || item.dataset.region === region;
      item.hidden = !match;
      if (match) visible += 1;
    });
    if (countEl) countEl.textContent = String(visible);
    if (emptyEl) emptyEl.hidden = visible > 0;
    filterBtns.forEach((btn) => btn.classList.toggle("is-active", (btn.dataset.region || "") === region));
    renderBranchMarkers(region);
  };

  if (branchesState) {
    renderBranchMarkers("");
    filterBtns.forEach((btn) => {
      btn.addEventListener("click", () => applyRegionFilter(btn.dataset.region || ""));
    });
    document.querySelectorAll("[data-focus-branch]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const id = Number(btn.getAttribute("data-focus-branch"));
        const marker = branchesState.markers.get(id);
        if (!marker) return;
        branchesState.map.setView(marker.getLatLng(), 15);
        marker.openPopup();
        branchesMapEl.scrollIntoView({ behavior: "smooth", block: "center" });
      });
    });
  }

  const brandLogo = document.querySelector("[data-brand-logo]");
  if (brandLogo) {
    const applyLogoTheme = () => {
      try {
        const canvas = document.createElement("canvas");
        const size = 48;
        canvas.width = size;
        canvas.height = size;
        const ctx = canvas.getContext("2d", { willReadFrequently: true });
        if (!ctx) return;
        ctx.drawImage(brandLogo, 0, 0, size, size);
        const pixels = ctx.getImageData(0, 0, size, size).data;
        let ink = null;
        let accent = null;
        let paper = { r: 244, g: 244, b: 242, n: 0, rs: 0, gs: 0, bs: 0 };
        for (let i = 0; i < pixels.length; i += 4) {
          const r = pixels[i];
          const g = pixels[i + 1];
          const b = pixels[i + 2];
          const a = pixels[i + 3];
          if (a < 140) continue;
          const lum = 0.2126 * r + 0.7152 * g + 0.0722 * b;
          const max = Math.max(r, g, b);
          const min = Math.min(r, g, b);
          const sat = max === 0 ? 0 : (max - min) / max;
          if (lum >= 238) {
            paper.n += 1;
            paper.rs += r;
            paper.gs += g;
            paper.bs += b;
            continue;
          }
          if (!ink || lum < ink.lum) ink = { r, g, b, lum, sat };
          if (!accent || sat > accent.sat + 0.04) accent = { r, g, b, lum, sat };
        }
        if (!ink) return;
        if (!accent || accent.sat < 0.12) {
          accent = {
            r: Math.min(255, ink.r + 28),
            g: Math.min(255, ink.g + 28),
            b: Math.min(255, ink.b + 28),
            lum: Math.min(255, ink.lum + 28),
            sat: ink.sat,
          };
        }
        const hex = (c) => `#${[c.r, c.g, c.b].map((n) => n.toString(16).padStart(2, "0")).join("")}`;
        const root = document.body;
        root.style.setProperty("--brand-ink", hex(ink));
        root.style.setProperty("--brand-accent", hex(accent));
        if (paper.n) {
          const paperColor = {
            r: Math.round(paper.rs / paper.n),
            g: Math.round(paper.gs / paper.n),
            b: Math.round(paper.bs / paper.n),
          };
          root.style.setProperty("--brand-paper", hex(paperColor));
        }
        root.style.setProperty("--brand-on-accent", accent.lum > 168 ? "#141414" : "#ffffff");
      } catch (_) {
        /* Logo sampling is optional when the image cannot be read. */
      }
    };
    if (brandLogo.complete) applyLogoTheme();
    else brandLogo.addEventListener("load", applyLogoTheme);
  }

  const revealEls = document.querySelectorAll(
    ".section-head, .about-layout, .brands-grid, .services-grid, .goals-grid, .values-grid, .certs-head, .certs-grid, .location-layout, .branch-toolbar, .branches-layout, .contact-shell, .brand-story-layout"
  );
  revealEls.forEach((el) => el.classList.add("reveal"));
  const io = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add("is-visible");
          io.unobserve(entry.target);
        }
      });
    },
    { threshold: 0.12 }
  );
  revealEls.forEach((el) => io.observe(el));
})();
