/* Advanced filter panel behaviour (first/_filters.php)
   - boxes with a central list take several values, each one a small tag
   - State -> District -> Mandal -> Village: a new level empties the levels below it
   - the Apply button shows how many results the chosen filters will give
   - phones/tablets: the "Filters" button slides the panel in, backdrop / X / Escape closes it
   - empty fields are not sent, so the page address stays short and shareable
   Pages that load their results by script (Matrimony, Near Me) listen to "plf:apply" on the form. */
(function () {
  if (window.PLFilters) return;
  var BELOW = { country: ["state", "district", "mandal", "village", "city"], state: ["district", "mandal", "village", "city"], district: ["mandal", "village"], mandal: ["village"] };
  function all(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }
  function small() { return window.matchMedia("(max-width: 960px)").matches; }

  /* ---- open and close ---- */
  function panel(id) { return document.getElementById(id || "plfPanel") || document.querySelector(".plf"); }
  function open(id) {
    var p = panel(id); if (!p) return;
    if (!small()) {
      p.scrollIntoView({ behavior: "smooth", block: "start" });
      var first = p.querySelector(".plf-body input:not([type=hidden]), .plf-body select"); if (first) first.focus({ preventScroll: true });
      return;
    }
    p.classList.add("is-open"); document.body.classList.add("plf-lock");
    var b = p.previousElementSibling; if (b && b.classList.contains("plf-backdrop")) b.classList.add("is-open");
  }
  function close() {
    all(".plf.is-open, .plf-backdrop.is-open").forEach(function (x) { x.classList.remove("is-open"); });
    document.body.classList.remove("plf-lock");
  }

  /* ---- boxes with several values ---- */
  function typed(box) { return box.querySelector("input[type=text]"); }
  function tags(box) { return all(".plf-tag", box); }
  function add(box, v) {
    var i = typed(box); v = String(v || "").trim().replace(/\s+/g, " "); i.value = "";
    if (!v || tags(box).some(function (t) { return t.querySelector("input").value.toLowerCase() === v.toLowerCase(); })) return;
    var t = document.createElement("span"), h = document.createElement("input"), x = document.createElement("button");
    t.className = "plf-tag"; t.textContent = v;
    h.type = "hidden"; h.name = box.dataset.name + "[]"; h.value = v; h.dataset.master = box.dataset.plfTags;
    x.type = "button"; x.innerHTML = "&times;"; x.setAttribute("aria-label", "Remove " + v);
    t.appendChild(h); t.appendChild(x); box.insertBefore(t, i);
    look(box); if (tags(box).length === 1) clearBelow(box);
    changed(box.closest("form"));
  }
  function drop(box, t) { t.remove(); look(box); clearBelow(box); typed(box).focus(); changed(box.closest("form")); }
  function look(box) { var i = typed(box); i.placeholder = tags(box).length ? "Add another" : i.dataset.ph || ""; }
  function empty(box) { tags(box).forEach(function (t) { t.remove(); }); typed(box).value = ""; look(box); }
  function clearBelow(box) {
    var form = box.closest("form");
    (BELOW[box.dataset.name] || []).forEach(function (n) { var b = form.querySelector('[data-plf-tags][data-name="' + n + '"]'); if (b) empty(b); });
  }

  /* ---- what the form will send ---- */
  function values(form) {
    var p = new URLSearchParams();
    new FormData(form).forEach(function (v, k) { if (typeof v === "string" && v.trim() !== "") p.append(k, v.trim()); });
    return p;
  }
  function label(form, n) {
    var s = form.querySelector(".plf-apply span"); if (!s) return;
    s.textContent = n === null ? "Apply Filters" : n === 0 ? "No matches yet" : "Show " + n.toLocaleString("en-IN") + " " + (n === 1 ? form.dataset.nounOne : form.dataset.noun);
    form.querySelector(".plf-apply").classList.toggle("is-none", n === 0);
  }
  function changed(form) {
    if (!form) return;
    clearTimeout(form.plfTimer);
    form.plfTimer = setTimeout(function () {
      var p = values(form), run = (form.plfRun = (form.plfRun || 0) + 1), url;
      if (form.plfCountUrl) url = form.plfCountUrl(p);
      else { p.set("plf_count", "1"); url = form.getAttribute("action") + "?" + p; }
      if (!url) { label(form, null); return; }
      fetch(url, { credentials: "same-origin", headers: { Accept: "application/json" } }).then(function (r) { return r.json(); })
        .then(function (r) { if (run === form.plfRun) label(form, typeof r.total === "number" ? r.total : null); })
        .catch(function () { if (run === form.plfRun) label(form, null); });
    }, 350);
  }

  /* another category: its sub-categories and its own filters */
  function reload(form, id) {
    fetch(form.getAttribute("action") + "?" + values(form), { credentials: "same-origin" }).then(function (r) { return r.text(); }).then(function (t) {
      var fresh = new DOMParser().parseFromString(t, "text/html").querySelector(".plf-body"); if (!fresh) return;
      form.querySelector(".plf-body").innerHTML = fresh.innerHTML;
      var s = document.getElementById(id); if (s) s.focus({ preventScroll: true });
      changed(form);
    }).catch(function () {});
  }

  function apply(form) { form.dispatchEvent(new CustomEvent("plf:apply", { bubbles: true, detail: values(form) })); label(form, null); marks(form); }
  /* number of filters in use on each group and on the "Filters" button (script pages; the others get it from the server) */
  function marks(form) {
    var total = 0;
    all(".plf-group", form).forEach(function (g) {
      var names = {};
      all("input, select", g).forEach(function (x) { if ((/^(checkbox|radio)$/.test(x.type) ? x.checked : x.value.trim() !== "")) names[x.name.replace(/\[\]$/, "").replace(/_(min|max|from|to)$|_(min|max)(?=_)|^(min|max)_/, "")] = 1; });
      var n = Object.keys(names).length, b = g.querySelector("summary .plf-badge"); total += n;
      if (!n) { if (b) b.remove(); return; }
      if (!b) { b = document.createElement("span"); b.className = "plf-badge"; g.querySelector(".plf-chev").before(b); }
      b.textContent = n; g.open = true;
    });
    all('[data-plf-open]').forEach(function (o) {
      var b = o.querySelector(".plf-badge");
      if (!total) { if (b) b.remove(); return; }
      if (!b) { b = document.createElement("span"); b.className = "plf-badge"; o.appendChild(b); }
      b.textContent = total;
    });
  }
  /* the filters in use as chips above the results (script pages); a chip removes its filter */
  function chips(form, holder) {
    var list = [], tidy = function (t) { return t.replace(/\s*\((?!.*\().*\)\s*$/, "").trim(); };
    all(".plf-body .plf-field, .plf-body .plf-flag", form).forEach(function (f) {
      var name = tidy((f.querySelector(":scope > span, :scope > label") || f).textContent), box = f.querySelector("[data-plf-tags]");
      var push = function (text, undo) { list.push([text, undo]); };
      if (box) { tags(box).forEach(function (t) { push(name + ": " + t.querySelector("input").value, function () { t.remove(); look(box); clearBelow(box); }); }); return; }
      if (f.classList.contains("plf-flag")) { var c = f.querySelector("input"); if (c.checked) push(name, function () { c.checked = false; }); return; }
      var ticks = all("input[type=checkbox]", f);
      if (ticks.length) { ticks.forEach(function (c) { if (c.checked) push(name + ": " + c.nextElementSibling.textContent, function () { c.checked = false; }); }); return; }
      var x = all("input, select", f), text = function (i) { return i.value.trim() === "" ? "" : i.tagName === "SELECT" ? i.options[i.selectedIndex].text : i.type === "date" ? i.value.split("-").reverse().join("-") : i.value.trim(); };
      var a = text(x[0]), b = x[1] ? text(x[1]) : ""; if (!a && !b) return;
      push(name + ": " + (!x[1] ? a : a && b ? a + " – " + b : a ? "from " + a : "up to " + b), function () { x.forEach(function (i) { i.value = ""; }); });
    });
    holder.innerHTML = ""; holder.className = "plf-chips"; holder.hidden = !list.length; if (!list.length) return;
    list.forEach(function (c) {
      var b = document.createElement("button"); b.type = "button"; b.className = "plf-chip"; b.title = "Remove this filter"; b.textContent = c[0] + " ";
      var i = document.createElement("i"); i.className = "fa-solid fa-xmark"; b.appendChild(i);
      b.addEventListener("click", function () { c[1](); apply(form); }); holder.appendChild(b);
    });
    var every = document.createElement("button"); every.type = "button"; every.className = "plf-chip-clear"; every.textContent = "Clear all";
    every.addEventListener("click", function () { clearAll(form); apply(form); }); holder.appendChild(every);
  }
  function clearAll(form) {
    all("[data-plf-tags]", form).forEach(empty);
    all("input, select", form).forEach(function (x) { if (x.type === "hidden") return; if (/^(checkbox|radio)$/.test(x.type)) x.checked = false; else x.value = ""; });
  }

  document.addEventListener("click", function (e) {
    var o = e.target.closest("[data-plf-open]");
    if (o) { e.preventDefault(); open(o.getAttribute("data-plf-open")); return; }
    if (e.target.closest("[data-plf-close]")) { e.preventDefault(); close(); return; }
    var x = e.target.closest(".plf-tag button");
    if (x) { e.preventDefault(); drop(x.closest("[data-plf-tags]"), x.closest(".plf-tag")); return; }
    var c = e.target.closest("[data-plf-clear]");
    if (c) { e.preventDefault(); clearAll(c.closest("form")); apply(c.closest("form")); return; }
    var b = e.target.closest("[data-plf-tags]"); if (b && e.target === b) typed(b).focus();
  });
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") { close(); return; }
    var b = e.target.closest && e.target.closest("[data-plf-tags]"); if (!b || e.target !== typed(b)) return;
    if (e.key === "Enter" && !e.defaultPrevented && e.target.value.trim()) { e.preventDefault(); add(b, e.target.value); }
    else if (e.key === "Backspace" && !e.target.value && tags(b).length) { var t = tags(b); drop(b, t[t.length - 1]); }
  });
  document.addEventListener("plm:pick", function (e) { var b = e.target.closest("[data-plf-tags]"); if (b) { add(b, e.detail); typed(b).focus(); } });
  ["input", "change"].forEach(function (ev) {
    document.addEventListener(ev, function (e) { var f = e.target.closest && e.target.closest(".plf-form"); if (f) changed(f); });
  });
  document.addEventListener("change", function (e) { if (e.target.matches && e.target.matches("select[data-plf-reload]")) reload(e.target.form, e.target.id); });

  document.addEventListener("submit", function (e) {
    var form = e.target; if (!form.classList || !form.classList.contains("plf-form")) return;
    if (form.hasAttribute("data-plf-js")) { e.preventDefault(); all("[data-plf-tags]", form).forEach(function (b) { if (typed(b).value.trim()) add(b, typed(b).value); }); clearTimeout(form.plfTimer); close(); apply(form); return; }
    all("input, select", form).forEach(function (x) {
      if ((/^(text|number|date)$/.test(x.type) || x.tagName === "SELECT") && !String(x.value).trim()) x.disabled = true;
    });
    // the browser keeps disabled fields disabled when the user goes Back: undo after sending
    setTimeout(function () { all("[disabled]:not([data-plf-keep-off])", form).forEach(function (x) { x.disabled = false; }); }, 400);
  });

  window.PLFilters = { open: open, close: close, values: values, marks: marks, chips: chips, clear: clearAll, empty: empty, add: add, changed: changed };
})();
