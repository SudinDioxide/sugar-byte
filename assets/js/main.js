/**
 * Sugar Byte — Lightweight Vanilla ES6+ Accessibility & UX Script
 * Zero external libraries for SDG 9.c low-bandwidth performance.
 */
(function () {
  "use strict";

  const root = document.documentElement;
  const KEYS = {
    lite: "sb_lite_mode",
    contrast: "sb_high_contrast",
    scale: "sb_font_scale",
  };

  function announce(msg) {
    const el = document.getElementById("a11y-live-status");
    if (el) {
      el.textContent = msg;
    }
  }

  function applyPreferences() {
    const lite = localStorage.getItem(KEYS.lite) === "true";
    const contrast = localStorage.getItem(KEYS.contrast) === "true";
    const scale = localStorage.getItem(KEYS.scale) || "100";

    root.setAttribute("data-lite", lite ? "true" : "false");
    root.setAttribute("data-contrast", contrast ? "high" : "normal");
    root.setAttribute("data-font-scale", scale);

    const liteBtn = document.getElementById("toggle-lite-mode");
    if (liteBtn) {
      liteBtn.setAttribute("aria-pressed", lite ? "true" : "false");
      liteBtn.textContent = lite ? "Lite Mode: ON" : "Lite Mode: OFF";
    }

    const contrastBtn = document.getElementById("toggle-high-contrast");
    if (contrastBtn) {
      contrastBtn.setAttribute("aria-pressed", contrast ? "true" : "false");
      contrastBtn.textContent = contrast ? "High Contrast: ON" : "High Contrast";
    }

    document.querySelectorAll("[data-set-scale]").forEach((btn) => {
      const active = btn.getAttribute("data-set-scale") === scale;
      btn.setAttribute("aria-pressed", active ? "true" : "false");
    });
  }

  function toggleLiteMode() {
    const next = localStorage.getItem(KEYS.lite) !== "true";
    localStorage.setItem(KEYS.lite, String(next));
    applyPreferences();
    announce(next ? "Low-bandwidth Lite Mode enabled." : "Lite Mode disabled.");
  }

  function toggleHighContrast() {
    const next = localStorage.getItem(KEYS.contrast) !== "true";
    localStorage.setItem(KEYS.contrast, String(next));
    applyPreferences();
    announce(next ? "High-Contrast WCAG AAA mode enabled." : "Standard warm theme restored.");
  }

  document.addEventListener("DOMContentLoaded", () => {
    applyPreferences();

    const liteBtn = document.getElementById("toggle-lite-mode");
    if (liteBtn) liteBtn.addEventListener("click", toggleLiteMode);

    const contrastBtn = document.getElementById("toggle-high-contrast");
    if (contrastBtn) contrastBtn.addEventListener("click", toggleHighContrast);

    document.querySelectorAll("[data-set-scale]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const val = btn.getAttribute("data-set-scale") || "100";
        localStorage.setItem(KEYS.scale, val);
        applyPreferences();
        announce("Text size set to " + val + "%.");
      });
    });

    // Mobile Navigation Toggle
    const navToggle = document.getElementById("nav-toggle");
    const mainNav = document.getElementById("main-nav");
    if (navToggle && mainNav) {
      navToggle.addEventListener("click", () => {
        const expanded = navToggle.getAttribute("aria-expanded") === "true";
        navToggle.setAttribute("aria-expanded", String(!expanded));
        mainNav.classList.toggle("is-open", !expanded);
      });
    }

    // Keyboard Shortcuts (Alt+1 Home, Alt+2 Menu, Alt+3 Cart, Alt+L Lite, Alt+H Contrast, / Search)
    document.addEventListener("keydown", (e) => {
      const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : "";
      const isTyping = tag === "input" || tag === "textarea" || tag === "select";

      if (e.key === "/" && !isTyping) {
        const searchInput = document.getElementById("menu-search-input");
        if (searchInput) {
          e.preventDefault();
          searchInput.focus();
        }
      } else if (e.altKey && !e.ctrlKey && !e.metaKey) {
        const k = e.key.toLowerCase();
        if (k === "1") { window.location.href = "index.php"; }
        else if (k === "2") { window.location.href = "menu.php"; }
        else if (k === "3") { window.location.href = "cart.php"; }
        else if (k === "l") { e.preventDefault(); toggleLiteMode(); }
        else if (k === "h") { e.preventDefault(); toggleHighContrast(); }
      }
    });

    // Live SDG 9.c Page-Weight & Optimization Diagnostics (when present on sdg9-accessibility.php)
    const metricsEl = document.getElementById("sdg9-metrics");
    if (metricsEl) {
      const domNodes = document.getElementsByTagName("*").length;
      const scripts = document.scripts.length;
      const stylesheets = document.styleSheets.length;
      let transferKb = "N/A";
      if (window.performance && performance.getEntriesByType) {
        const nav = performance.getEntriesByType("navigation")[0];
        const res = performance.getEntriesByType("resource");
        let totalBytes = nav && nav.transferSize ? nav.transferSize : 0;
        res.forEach((r) => { totalBytes += r.transferSize || 0; });
        if (totalBytes > 0) {
          transferKb = (totalBytes / 1024).toFixed(1) + " KB";
        }
      }
      metricsEl.innerHTML =
        "<li><strong>External CSS/JS Frameworks:</strong> 0 (100% Vanilla)</li>" +
        "<li><strong>Loaded Stylesheets / Scripts:</strong> " + stylesheets + " CSS / " + scripts + " JS</li>" +
        "<li><strong>Current Page DOM Elements:</strong> " + domNodes + " nodes</li>" +
        "<li><strong>Measured Transfer Size:</strong> " + transferKb + "</li>";
    }

    // Client-side form validation helper
    document.querySelectorAll("form[data-validate]").forEach((form) => {
      form.addEventListener("submit", (e) => {
        if (!form.checkValidity()) {
          e.preventDefault();
          form.reportValidity();
        }
      });
    });

    // Subtle Web Audio API click sound on interactive buttons
    let audioCtx = null;
    function playClickSound() {
      try {
        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
        if (!AudioContextClass) return;
        if (!audioCtx) {
          audioCtx = new AudioContextClass();
        }
        if (audioCtx.state === "suspended") {
          audioCtx.resume();
        }
        const now = audioCtx.currentTime;
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = "sine";
        osc.frequency.setValueAtTime(620, now);
        osc.frequency.exponentialRampToValueAtTime(880, now + 0.045);
        gain.gain.setValueAtTime(0.08, now);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.055);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start(now);
        osc.stop(now + 0.06);
      } catch (err) {
        // Ignore audio errors if blocked by browser policy
      }
    }

    document.addEventListener("click", (e) => {
      const target = e.target && e.target.closest ? e.target.closest("button, .btn, .pill-tab, .nav-cart") : null;
      if (target) {
        playClickSound();
      }
    });
  });
})();
