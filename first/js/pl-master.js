/* PeopleLink master data: suggestions while typing for common fields on every form
   (state, district, mandal, village, city, sub-community, gothram, native place, qualification, occupation, designation, company).
   Values come from the central list (matrimoney/api.php?action=master_values); new values are saved by the server when a form is saved.
   District follows the chosen State, Mandal the District, Village the Mandal, Sub-community the Community.
   Opt out on a field with data-master="off"; force a field with data-master="district" etc. */
(function () {
  if (window.PLMaster) return;
  var me = document.currentScript && document.currentScript.src;
  var API = me ? me.replace(/\/first\/js\/pl-master\.js.*$/, "/matrimoney/api.php") : "/peoplelink/matrimoney/api.php";
  var ALIAS = { state: "state", address_state: "state", district: "district", address_district: "district", mandal: "mandal", address_mandal: "mandal",
    village: "village", address_village: "village", city: "city", address_city: "city", current_city: "city", event_city: "city", ad_city: "city", work_location: "city",
    sub_community: "sub_community", subcommunity: "sub_community", gothram: "gothram", gotram: "gothram", community_gotram: "gothram",
    native_place: "native_place", family_location: "native_place", birth_place: "native_place",
    qualification: "qualification", education: "qualification", education_detail: "qualification", primary_education: "qualification",
    occupation: "occupation", profession: "occupation", primary_occupation: "occupation", designation: "designation", company: "company", company_name: "company",
    country: "country", address_country: "country", specialization: "specialization", specialisation: "specialization", industry: "industry" };
  var PLACES = ["state", "district", "mandal"], LEVEL = { district: 1, city: 2, mandal: 2, village: 3 };
  var cache = {};

  function fieldOf(el) {
    if (el.dataset.master) return el.dataset.master === "off" ? null : el.dataset.master;
    var n = (el.getAttribute("name") || "").toLowerCase(), m = n.match(/\[([a-z_]+)\]$/);
    return ALIAS[m ? m[1] : n] || null;
  }
  function scope(el) { return el.form || el.closest("form, section, .modal, body"); }
  /* the levels above a place that are filled in: "&state=Telangana&district=Khammam|Nalgonda" (filters take several values) */
  function above(el, field) {
    var out = "", all = Array.prototype.slice.call(scope(el).querySelectorAll("input, select")), many = !!el.closest("[data-plf-tags]");
    PLACES.slice(0, LEVEL[field] || 0).forEach(function (lv) {
      var hits = all.filter(function (x) { return x !== el && !x.disabled && fieldOf(x) === lv; });
      if (!many) hits = hits.slice(0, 1);
      var vals = hits.map(function (x) { return String(x.value || "").trim(); }).filter(Boolean);
      if (vals.length) out += "&" + lv + "=" + encodeURIComponent(vals.join("|"));
    });
    return out;
  }
  /* values already chosen in a filter box that takes several */
  function chosen(el) {
    var b = el.closest("[data-plf-tags]"); if (!b) return {};
    var o = {}; b.querySelectorAll("input[type=hidden]").forEach(function (x) { o[x.value.toLowerCase()] = 1; }); return o;
  }
  function communityId(el) {
    var c = scope(el).querySelector("[name='community_id'], [name='community']");
    if (c && /^\d+$/.test(c.value)) return c.value;
    return (window.MAT && MAT.community && MAT.community.id) || "";
  }
  function fetchValues(field, up, cid, q) {
    var key = [field, up, cid, q].join("|");
    if (cache[key]) return cache[key];
    var u = API + "?action=master_values&field=" + encodeURIComponent(field) + up + "&q=" + encodeURIComponent(q) + "&limit=" + (q ? 40 : 150) + (cid ? "&community_id=" + cid : "");
    return (cache[key] = fetch(u, { credentials: "same-origin", headers: { Accept: "application/json" } })
      .then(function (r) { return r.json(); }).then(function (r) { return (r && r.values) || []; }).catch(function () { delete cache[key]; return []; }));
  }

  /* one shared suggestion box */
  var box = null, cur = null, items = [], hi = -1;
  function ensureBox() {
    if (box) return box;
    box = document.createElement("ul"); box.className = "plm-list"; box.setAttribute("role", "listbox"); box.hidden = true;
    document.body.appendChild(box);
    box.addEventListener("mousedown", function (e) { var li = e.target.closest("li[data-v]"); if (li) { e.preventDefault(); pick(li.dataset.v); } });
    return box;
  }
  var styled = false;
  function ensureStyle() {
    if (styled) return; styled = true;
    var st = document.createElement("style");
    st.textContent = ".plm-list{position:fixed;z-index:30000;margin:0;padding:6px;list-style:none;background:#fff;border:1px solid #d7e3ec;border-radius:12px;box-shadow:0 16px 40px rgba(9,43,76,.16);max-height:260px;overflow:auto;font:14px Inter,system-ui,sans-serif}" +
      ".plm-list[hidden]{display:none}.plm-list li{padding:8px 10px;border-radius:8px;cursor:pointer;color:#092B4C}.plm-list li.on,.plm-list li:hover{background:#eef5fc;color:#07579D}" +
      ".plm-list li b{font-weight:700}.plm-list .plm-new{color:#6b8293;cursor:default;font-size:12.5px}.plm-list .plm-new:hover{background:none;color:#6b8293}" +
      ".plm-list li.plm-add{color:#07579D;font-weight:700;border-top:1px dashed #d7e3ec;margin-top:4px}.plm-list li.plm-add.on,.plm-list li.plm-add:hover{background:#eaf8e6;color:#2E8A1C}" +
      /* dropdown look: arrow on the right of every field that has a central list */
      "input.plm-combo{background-image:url(\"data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' fill='none' stroke='%236b8293' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E\");background-repeat:no-repeat;background-position:right 14px center;background-size:12px 8px;padding-right:36px!important;cursor:pointer}input.plm-combo:focus{cursor:text}";
    document.head.appendChild(st);
    window.addEventListener("scroll", place, true); window.addEventListener("resize", place);
  }
  function place() {
    if (!box || box.hidden || !cur) return;
    var r = cur.getBoundingClientRect();
    if (!r.width) { close(); return; }
    box.style.left = r.left + "px"; box.style.width = r.width + "px";
    var below = window.innerHeight - r.bottom;
    if (below < 200 && r.top > below) { box.style.top = ""; box.style.bottom = (window.innerHeight - r.top + 4) + "px"; }
    else { box.style.bottom = ""; box.style.top = (r.bottom + 4) + "px"; }
  }
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; }); }
  function show(el, list, q) {
    var have = chosen(el);
    ensureBox(); ensureStyle(); cur = el; items = list.filter(function (v) { return !have[v.toLowerCase()]; }).slice(0, 150); hi = -1;
    var qt = q.trim(), qn = qt.toLowerCase();
    var exact = items.some(function (v) { return v.toLowerCase() === qn; });
    var filter = !!(el.closest && el.closest("[data-plm-filter]")); // search filters only pick values, they never add new ones
    var add = !filter && qt.length > 1 && !exact; // typed a value that is not in the list yet: offer to add it
    if (!items.length && !add) {
      box.innerHTML = "<li class='plm-new'>" + (filter ? (qt ? "No saved value matches — the search will use what you typed." : "No saved values yet — type to search.") : (qt ? "Keep typing to add a new value." : "No saved values yet — type to add a new one.")) + "</li>";
      box.hidden = false; place(); return;
    }
    box.innerHTML = items.map(function (v, i) {
      var s = esc(v), k = qn ? v.toLowerCase().indexOf(qn) : -1;
      if (k > -1) s = esc(v.slice(0, k)) + "<b>" + esc(v.slice(k, k + qn.length)) + "</b>" + esc(v.slice(k + qn.length));
      return "<li role='option' data-v='" + esc(v) + "' data-i='" + i + "'>" + s + "</li>";
    }).join("") + (add ? "<li role='option' class='plm-add' data-v='" + esc(qt) + "' data-i='" + items.length + "'>+ Add “" + esc(qt) + "” — saved for everyone</li>" : "");
    if (add) items.push(qt);
    box.hidden = false; place();
  }
  function close() { if (box) box.hidden = true; cur = null; items = []; hi = -1; }
  function pick(v) {
    if (!cur) return;
    var el = cur; el.value = v; close();
    if (el.closest("[data-plf-tags]")) { el.dispatchEvent(new CustomEvent("plm:pick", { bubbles: true, detail: v })); return; }
    el.dispatchEvent(new Event("input", { bubbles: true })); el.dispatchEvent(new Event("change", { bubbles: true }));
  }
  function move(d) {
    if (!box || box.hidden || !items.length) return;
    hi = (hi + d + items.length) % items.length;
    box.querySelectorAll("li[data-v]").forEach(function (li, i) { li.classList.toggle("on", i === hi); if (i === hi) li.scrollIntoView({ block: "nearest" }); });
  }

  function attach(el) {
    if (el.__plm) return;
    var field = fieldOf(el); if (!field) return;
    if (el.tagName === "SELECT") { if (el.dataset.master) attachSelect(el, field); return; }
    if (el.type && !/^(text|search)$/.test(el.type)) return;
    if (el.readOnly || el.disabled) return;
    el.__plm = true;
    var listId = el.getAttribute("list");
    if (listId) { // the form already has its own suggestion list: add the central values to it
      el.addEventListener("focus", function () {
        var dl = document.getElementById(listId); if (!dl) return;
        fetchValues(field, above(el, field), communityId(el), "").then(function (vals) {
          var have = {}; dl.querySelectorAll("option").forEach(function (o) { have[(o.value || "").toLowerCase()] = 1; });
          vals.forEach(function (v) { if (!have[v.toLowerCase()]) { var o = document.createElement("option"); o.value = v; dl.appendChild(o); } });
        });
      });
      return;
    }
    el.setAttribute("autocomplete", "off");
    ensureStyle(); el.classList.add("plm-combo");
    if (!el.getAttribute("placeholder")) el.setAttribute("placeholder", "Select or type");
    var timer = null;
    function run() {
      var q = el.value.trim();
      fetchValues(field, above(el, field), communityId(el), q).then(function (vals) {
        if (document.activeElement !== el || el.value.trim() !== q) return;
        show(el, vals, q);
      });
    }
    el.addEventListener("focus", run);
    el.addEventListener("mousedown", function () { if (document.activeElement === el && (!box || box.hidden || cur !== el)) setTimeout(run, 0); });
    el.addEventListener("input", function () { clearTimeout(timer); timer = setTimeout(run, 180); });
    el.addEventListener("blur", function () { setTimeout(function () { if (cur === el) close(); }, 150); });
    el.addEventListener("keydown", function (e) {
      if (cur !== el || !box || box.hidden) return;
      if (e.key === "ArrowDown") { e.preventDefault(); move(1); }
      else if (e.key === "ArrowUp") { e.preventDefault(); move(-1); }
      else if (e.key === "Enter" && hi > -1) { e.preventDefault(); pick(items[hi]); }
      else if (e.key === "Escape") close();
    });
  }
  /* a select marked data-master gets the central values added as options */
  function attachSelect(sel, field) {
    sel.__plm = true;
    function fill() {
      fetchValues(field, above(sel, field), communityId(sel), "").then(function (vals) {
        var have = {}; Array.prototype.forEach.call(sel.options, function (o) { have[(o.value || o.text).toLowerCase()] = 1; });
        var other = Array.prototype.find.call(sel.options, function (o) { return /^other/i.test(o.text) || o.value === "__other"; });
        vals.forEach(function (v) { if (!have[v.toLowerCase()]) { var o = new Option(v, v); sel.insertBefore(o, other || null); } });
      });
    }
    sel.addEventListener("focus", fill); sel.addEventListener("mousedown", fill);
  }

  function scan(root) { (root || document).querySelectorAll("input, select").forEach(attach); }
  function start() {
    scan(document);
    // fields added later (e.g. "Add family member") get suggestions too
    new MutationObserver(function (ms) { ms.forEach(function (m) { m.addedNodes.forEach(function (n) { if (n.nodeType === 1) { if (/^(INPUT|SELECT)$/.test(n.tagName)) attach(n); else scan(n); } }); }); })
      .observe(document.body, { childList: true, subtree: true });
  }
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", start); else start();
  window.PLMaster = { attach: attach, scan: scan };
})();
