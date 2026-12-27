// Family Tree: connecting lines, add / edit forms, person details, photo preview.
(function () {
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* photo: preview, and large camera photos are made smaller before upload */
  $$("[data-photo-form]").forEach(function (form) {
    var input = $("input[type=file]", form), box = $(".pft-pic", form), img = $("img", box);
    input.addEventListener("change", function () {
      var file = input.files[0]; if (!file) return;
      if (!/^image\/(jpeg|png|webp)$/.test(file.type)) { input.value = ""; alert("Please choose a JPG, PNG or WEBP photo."); return; }
      var url = URL.createObjectURL(file); img.src = url; img.hidden = false; box.classList.add("has");
      var tick = $("[name=remove_photo]", form); if (tick) tick.checked = false;
      if (file.size < 1500000 || !window.DataTransfer) return;
      var big = new Image();
      big.onload = function () {
        var k = Math.min(1, 1400 / Math.max(big.width, big.height)), c = document.createElement("canvas");
        c.width = Math.round(big.width * k); c.height = Math.round(big.height * k); c.getContext("2d").drawImage(big, 0, 0, c.width, c.height);
        c.toBlob(function (b) { if (!b || input.files[0] !== file) return; var d = new DataTransfer(); d.items.add(new File([b], "photo.jpg", { type: "image/jpeg" })); input.files = d.files; }, "image/jpeg", 0.88);
      };
      big.src = url;
    });
  });
  $$("form").forEach(function (f) { if (f.closest(".pft")) f.addEventListener("submit", function (e) {
    var q = $("[data-confirm]", f); if (q && !confirm(q.dataset.confirm)) { e.preventDefault(); return; }
    if (f.dataset.sent) { e.preventDefault(); return; } f.dataset.sent = "1"; }); });
  window.addEventListener("pageshow", function () { $$(".pft form").forEach(function (f) { delete f.dataset.sent; }); });

  var tree = $("#pftTree"); if (!tree) return;
  var D = JSON.parse($("#pftData").textContent), P = D.people;

  /* lines from parents to their children */
  function draw() {
    var svg = $(".pft-svg", tree); svg.innerHTML = "";
    if (getComputedStyle(svg).display === "none") return;
    var base = tree.getBoundingClientRect(), groups = {}, d = "";
    var box = function (el) { var r = el.getBoundingClientRect(); return { l: r.left - base.left, r: r.right - base.left, t: r.top - base.top, b: r.bottom - base.top, x: (r.left + r.right) / 2 - base.left }; };
    $$(".pft-card[data-parents]").forEach(function (c) { if (c.dataset.parents) (groups[c.dataset.parents] = groups[c.dataset.parents] || []).push(c); });
    Object.keys(groups).forEach(function (key) {
      var par = key.split(",").map(function (id) { return document.getElementById("p" + id); }).filter(Boolean).map(box); if (!par.length) return;
      par.sort(function (a, b) { return a.b - b.b; });
      var low = par[par.length - 1], beside = par.length === 2 && par[0].b > low.t, x = beside ? (par[0].x + low.x) / 2 : low.x, y = beside ? Math.max(par[0].t, low.t) + 54 : low.b;
      var kids = groups[key].map(function (c) { var top = $('[data-top="' + c.dataset.id + '"]', tree), b = box(c); if (top) b.t = box(top).t; b.right = !!c.closest(".is-right"); b.gap = c.closest(".pft-side .pft-kids") ? 14 : 30; return b; });
      var first = Math.min.apply(null, kids.map(function (k) { return k.t; })), bus = first - 18, xs = [x];
      kids.forEach(function (k) {
        if (k.t - first < 70) { xs.push(k.x); d += "M" + k.x + " " + bus + "V" + k.t; return; }
        var same = kids.filter(function (o) { return o.right === k.right; });
        var rail = k.right ? Math.max.apply(null, same.map(function (o) { return o.r; })) + k.gap : Math.min.apply(null, same.map(function (o) { return o.l; })) - k.gap;
        xs.push(rail); d += "M" + rail + " " + bus + "V" + (k.t - 22) + "H" + k.x + "V" + k.t;
      });
      d += "M" + x + " " + y + "V" + bus + "M" + Math.min.apply(null, xs) + " " + bus + "H" + Math.max.apply(null, xs);
    });
    var p = document.createElementNS("http://www.w3.org/2000/svg", "path"); p.setAttribute("d", d); svg.appendChild(p);
  }
  draw(); window.addEventListener("load", draw); if (window.ResizeObserver) new ResizeObserver(draw).observe(tree); if (document.fonts) document.fonts.ready.then(draw);

  /* dialogs */
  $$("dialog.pft-dlg").forEach(function (dlg) { dlg.addEventListener("click", function (e) { if (e.target.closest("[data-close]") || (e.target === dlg && !dlg.classList.contains("is-form"))) dlg.close(); }); });
  $$("[data-open]").forEach(function (b) { b.addEventListener("click", function () { document.getElementById(b.dataset.open).showModal(); }); });

  var dlg = $("#pftForm"), form = dlg && $("form", dlg), F = function (n) { return form.elements[n]; };
  function late(on) { $("#pfLate input").checked = on; }
  function relation(connect) {
    var rel = F("relationship").value, id = F("id").value, opts = D.connect[rel] || {}, sel = F("connect"), n = 0, side = "side:Father" in opts;
    sel.innerHTML = "";
    var none = document.createElement("option"); none.value = ""; none.textContent = side ? "Choose" : "Not listed here"; sel.appendChild(none);
    Object.keys(opts).forEach(function (k) { if (k === "m:" + id) return; var o = document.createElement("option"); o.value = k; o.textContent = opts[k]; sel.appendChild(o); n++; });
    $("#pfConBox").hidden = !n; sel.disabled = !n; sel.required = side;
    sel.value = connect && opts[connect] ? connect : ""; if (!sel.value && n === 1) sel.selectedIndex = 1;
    var ask = rel && rel !== "Self" ? D.sex[rel] === null && rel !== "Spouse" : rel === "Self";
    $("#pfSexBox").hidden = !ask; F("gender").disabled = !ask; F("gender").required = !!ask;
  }
  function openForm(v, person) {
    form.reset(); var pic = $(".pft-pic", form), img = $("img", pic), self = v.relationship === "Self", id = v.id || "";
    var old = $("option[value=Self]", form); if (old) old.remove();
    if (self) { var o = document.createElement("option"); o.value = "Self"; o.textContent = "Head of the family"; F("relationship").appendChild(o); }
    $("#pfRelBox").hidden = self;
    F("action").value = id ? "family_member_edit" : "family_member_add"; F("id").value = id; F("id").disabled = !id;
    ["relationship", "full_name", "gender", "dob", "education", "occupation", "work_place", "phone", "address"].forEach(function (k) { F(k).value = v[k] || ""; });
    late(v.life_status === "Deceased"); relation(v.connect);
    img.hidden = !(person && person.photo); if (!img.hidden) img.src = person.thumb || person.photo; pic.classList.toggle("has", !img.hidden); $("#pfNoPhoto").hidden = img.hidden;
    $("#pfTitle").textContent = id ? (self ? "Edit your details" : "Edit " + (person ? person.name : "family member")) : "Add family member";
    $("#pfLate").hidden = self; if (!dlg.open) dlg.showModal(); dlg.scrollTop = 0; (v.relationship && !self ? F("full_name") : (self ? F("full_name") : F("relationship"))).focus();
  }
  if (form) {
    F("relationship").addEventListener("change", function () { relation(); });
    var same = $("[data-same]", form); if (same) same.addEventListener("click", function () { F("address").value = same.dataset.same; });
    document.addEventListener("click", function (e) {
      var a = e.target.closest("[data-add]"), b = e.target.closest("[data-edit]");
      if (a) { view.close(); openForm({ relationship: a.dataset.add, connect: a.dataset.connect || "" }); }
      if (b) openForm(P[b.dataset.edit].raw, P[b.dataset.edit]);
    });
  }

  /* one person: all details, and quick ways to add that person's family */
  var view = $("#pftView"), current;
  var MORE = { Self: [["Spouse", "husband or wife"], ["Son", "child"], ["Father", "parents"], ["Brother", "brother or sister"]],
    Son: [["Daughter-in-law", "wife"], ["Grandson", "child"]], Daughter: [["Son-in-law", "husband"], ["Grandson", "child"]],
    Brother: [["Sister-in-law", "wife"], ["Nephew", "child"]], Sister: [["Brother-in-law", "husband"], ["Nephew", "child"]],
    Uncle: [["Aunt", "wife"], ["Cousin", "child"]], Aunt: [["Uncle", "husband"], ["Cousin", "child"]],
    Father: [["Grandfather", "his parents", "side:Father"], ["Uncle", "his brother or sister", "side:Father"]], Mother: [["Grandfather", "her parents", "side:Mother"], ["Uncle", "her brother or sister", "side:Mother"]] };
  document.addEventListener("click", function (e) {
    var b = e.target.closest("[data-view]"); if (!b) return;
    var p = P[b.dataset.view]; current = b.dataset.view;
    var pic = $(".pv-pic", view); pic.innerHTML = "";
    if (p.photo) { var i = document.createElement("img"); i.src = p.photo; i.alt = p.name; pic.appendChild(i); } else pic.textContent = p.name.trim().split(/\s+/).slice(0, 2).map(function (w) { return w[0]; }).join("").toUpperCase();
    $(".pv-rel", view).textContent = (p.relationship === "Self" ? "Head of the family" : p.badge) + (p.note ? ", " + p.note.charAt(0).toLowerCase() + p.note.slice(1) : ""); $("#pvName").textContent = (p.late ? "Late " : "") + p.name;
    var ul = $(".pv-rows", view); ul.innerHTML = "";
    [["Education", p.education], ["Work", p.work], ["Date of birth", p.dob], ["Mobile", p.phone], ["Address", p.address]].forEach(function (r) { if (!r[1]) return; var li = document.createElement("li"), s = document.createElement("span"), t = document.createElement("strong"); s.textContent = r[0]; t.textContent = r[1]; li.append(s, t); ul.appendChild(li); });
    var more = $(".pv-more", view); if (more) {
      more.innerHTML = ""; (MORE[p.relationship] || []).forEach(function (m) { var a = document.createElement("button"); a.type = "button"; a.className = "pft-add"; a.dataset.add = m[0]; a.dataset.connect = m[2] || (p.relationship === "Self" ? "" : "m:" + current); a.innerHTML = '<i class="fa-solid fa-plus" aria-hidden="true"></i>'; a.append("Add " + m[1]); more.appendChild(a); });
      $("#pvDel").hidden = p.relationship === "Self"; $("#pvDel [name=id]").value = current; $("#pvDel button").dataset.confirm = "Remove " + p.name + " from the family tree?";
    }
    view.showModal();
  });
  if ($("#pvEdit")) $("#pvEdit").addEventListener("click", function () { view.close(); openForm(P[current].raw, P[current]); });

  /* the last save was refused: open the same form with what was typed */
  if (form && D.old && /^family_member_(add|edit)$/.test(D.old.do)) {
    openForm(D.old, P[D.old.id]);
    var msg = $(".pft-flash.is-error"); if (msg) { form.before(msg); dlg.addEventListener("close", function () { msg.remove(); }, { once: true }); }
  }
})();
