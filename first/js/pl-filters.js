/* Issue 16: advanced filter panel behaviour (first/_filters.php)
   - phones/tablets: "Filters" button slides the panel in, backdrop / X / Escape closes it
   - State -> District -> Mandal -> Village: changing a level empties the levels below it
   - empty fields are not sent, so the page address stays short and shareable */
(function () {
  if (window.PLFilters) return;
  var BELOW = { state: ["district", "mandal", "village"], district: ["mandal", "village"], mandal: ["village"], country: ["state", "district", "mandal", "village"] };

  function panel(id) { return document.getElementById(id || "plfPanel") || document.querySelector(".plf"); }
  function open(id) {
    var p = panel(id); if (!p) return;
    p.classList.add("is-open"); document.body.classList.add("plf-lock");
    var b = p.previousElementSibling; if (b && b.classList.contains("plf-backdrop")) b.classList.add("is-open");
  }
  function close() {
    document.querySelectorAll(".plf.is-open, .plf-backdrop.is-open").forEach(function (x) { x.classList.remove("is-open"); });
    document.body.classList.remove("plf-lock");
  }

  document.addEventListener("click", function (e) {
    var o = e.target.closest("[data-plf-open]");
    if (o) { e.preventDefault(); open(o.getAttribute("data-plf-open")); return; }
    if (e.target.closest("[data-plf-close]")) { e.preventDefault(); close(); }
  });
  document.addEventListener("keydown", function (e) { if (e.key === "Escape") close(); });

  function levelOf(el) { return el.dataset.master || ""; }
  document.addEventListener("change", function (e) {
    var el = e.target, form = el.closest && el.closest(".plf-form"); if (!form) return;
    var lower = BELOW[levelOf(el)]; if (!lower) return;
    if (el.__plfLast === el.value) return; el.__plfLast = el.value;
    lower.forEach(function (lv) {
      form.querySelectorAll('input[data-master="' + lv + '"]').forEach(function (x) { if (x !== el && x.value) x.value = ""; });
    });
  });
  document.addEventListener("focusin", function (e) { var el = e.target; if (el.closest && el.closest(".plf-form") && el.dataset && el.dataset.master) el.__plfLast = el.value; });

  document.addEventListener("submit", function (e) {
    var form = e.target; if (!form.classList || !form.classList.contains("plf-form")) return;
    form.querySelectorAll("input, select").forEach(function (x) {
      if ((x.type === "text" || x.type === "number" || x.type === "date" || x.tagName === "SELECT") && !String(x.value).trim()) x.disabled = true;
    });
    // the browser keeps disabled fields disabled when the user goes Back: undo after sending
    setTimeout(function () { form.querySelectorAll("[disabled]:not([data-plf-keep-off])").forEach(function (x) { x.disabled = false; }); }, 400);
  });

  window.PLFilters = { open: open, close: close };
})();
