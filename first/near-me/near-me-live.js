/* PeopleLink – Near Me. Members' listings come from nearme_list (the Directory, by distance); other shops, hospitals,
   restaurants and services around the same point come from nearme_places. The location is the device GPS
   or a typed city / area / PIN code (the server turns it into map coordinates), so results are always by distance.
   This script takes over the page controls (capture phase) so the old demo handlers in main.js do not run. */
(function () {
  "use strict";
  const API = ((window.PL_WEB || {}).api || "/peoplelink/matrimoney/api.php");
  const NM = window.NM || {};
  const $ = (id) => document.getElementById(id);
  const esc = (v) => String(v == null ? "" : v).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  const state = { lat: null, lng: null, place: "", category: "", type: "", kind: "", keyword: "", sort: "nearest", radius: NM.radius || 10, items: [], center: null, places: [], shown: 12 };
  let map = null, layer = null;

  function saveLoc() { try { sessionStorage.setItem("plNearMe", JSON.stringify({ lat: state.lat, lng: state.lng, place: state.place })); } catch (e) {} }
  function loadLoc() { try { const s = JSON.parse(sessionStorage.getItem("plNearMe") || "null"); if (s) Object.assign(state, s); } catch (e) {} }
  function status(msg) { const el = $("locationStatus"); if (el) el.innerHTML = '<i class="bi bi-geo-alt"></i> <span>' + esc(msg) + "</span>"; }
  function km(v) { return v < 1 ? Math.round(v * 1000) + " m" : (Math.round(v * 10) / 10) + " km"; }

  /* the filter panel (first/_filters.php). A State, District, Mandal, Village or City chosen there replaces the
     "around this place" search: everything in that place is shown, without a distance. */
  const PLACE = ["state", "district", "mandal", "village", "city"];
  const panel = () => document.querySelector(".plf-form");
  function chosen(form) {
    form = form || panel(); const p = form && window.PLFilters ? PLFilters.values(form) : new URLSearchParams();
    const names = []; PLACE.forEach((k) => p.getAll(k + "[]").forEach((v) => names.push(v)));
    return { p: p, places: names };
  }
  function query(c) {
    const q = new URLSearchParams(c.p);
    q.set("action", "nearme_list"); q.set("radius", String(state.radius)); q.set("sort", state.sort);
    if (!c.places.length) { if (state.lat !== null) { q.set("lat", state.lat); q.set("lng", state.lng); } else if (state.place) q.set("place", state.place); else return null; }
    if (state.category) q.set("category", state.category);
    if (state.type) q.set("profile_type", state.type);
    if (state.kind) q.set("kind", state.kind);
    if (state.keyword) q.set("q", state.keyword);
    return q;
  }
  let byPlace = false, turn = 0;

  async function search() {
    const grid = $("listingGrid"); if (!grid) return;
    const c = chosen(), form = panel(), q = query(c); byPlace = c.places.length > 0;
    if (form && window.PLFilters) {
      PLFilters.marks(form); PLFilters.chips(form, $("nmFilters"));
      history.replaceState(null, "", location.pathname + (c.p.toString() ? "?" + c.p : ""));
    }
    if (NM.enabled === false) { render([]); const s0 = $("resultsSummary"); if (s0) s0.textContent = "Near Me is switched off by the admin."; return; }
    const start = $("nmStart"); if (start) start.hidden = !!q;
    if (!q) {
      status("Choose a location to see what is nearby.");
      const sum0 = $("resultsSummary"); if (sum0) sum0.textContent = "Use your current location, or type a city, area or PIN code.";
      state.items = []; render([]); places(); const e0 = $("noResults"); if (e0) e0.hidden = true; return;
    }
    if (byPlace) status("Showing listings in " + c.places.join(", ") + ".");
    q.set("per", "50"); const mine = ++turn; // a later search wins over a slow earlier one
    grid.innerHTML = '<p style="grid-column:1/-1;text-align:center;padding:24px">Searching' + (byPlace ? "" : " nearby") + "…</p>";
    try {
      const res = await fetch(API + "?" + q.toString(), { credentials: "same-origin" });
      const r = await res.json(); if (mine !== turn) return;
      if (!r.ok) { grid.innerHTML = '<p style="grid-column:1/-1;text-align:center;padding:24px">' + esc(r.error || "Could not load nearby listings.") + "</p>"; return; }
      state.items = r.items || []; state.center = r.center || null;
      const sum = $("resultsSummary"), n = state.items.length;
      if (sum) sum.textContent = n + " listing" + (n === 1 ? "" : "s") + (state.center ? " within " + (r.radius_km || state.radius) + " km of " + (state.lat !== null ? "your location" : state.place) : " in " + (byPlace ? c.places.join(", ") : state.place))
        + (state.items.some((d) => d.serves_your_area && d.distance_km > (r.radius_km || state.radius)) ? " (including providers who travel to you)" : "");
      render(state.items); places();
    } catch (e) { grid.innerHTML = '<p style="grid-column:1/-1;text-align:center;padding:24px">Could not reach the server.</p>'; }
  }

  /* other places around the same point, not PeopleLink members */
  let asked = "";
  async function places() {
    const box = $("nmPlaces"), list = $("nmPlacesList"); if (!box) return;
    if (!NM.places || !state.center || state.category) { asked = ""; state.places = []; box.hidden = true; if (map) drawMap(); return; }
    const q = new URLSearchParams({ action: "nearme_places", lat: state.center.lat, lng: state.center.lng, radius: state.radius, kind: state.kind, q: state.keyword }), key = q.toString();
    if (key === asked && !box.hidden) return;
    asked = key; state.places = []; state.shown = 12; box.hidden = false; $("nmPlacesMore").hidden = true;
    list.innerHTML = '<p class="nm-places-note">Looking for other places nearby…</p>';
    let r = null;
    try { r = await (await fetch(API + "?" + key, { credentials: "same-origin" })).json(); } catch (e) {}
    if (key !== asked) return; // the member has already chosen something else
    state.places = (r && r.ok && r.items) || [];
    if (!r || !r.ok || r.busy) { asked = ""; list.innerHTML = '<p class="nm-places-note">Other places could not be loaded just now. <button type="button" class="nm-again" id="nmAgain">Try again</button></p>'; return; }
    drawPlaces(); if (map) drawMap();
  }
  function drawPlaces() {
    const box = $("nmPlaces"), list = $("nmPlacesList"), more = $("nmPlacesMore");
    box.hidden = !state.places.length; more.hidden = state.places.length <= state.shown;
    list.innerHTML = state.places.slice(0, state.shown).map(function (p) {
      const tel = String(p.phone || "").replace(/[^\d+]/g, "");
      return '<article class="nm-place"><strong>' + esc(p.name) + "</strong><span>" + esc(p.type) + ", <b>" + km(p.distance_km) + " away</b></span>" + (p.address ? "<span>" + esc(p.address) + "</span>" : "") +
        '<div><a href="https://www.google.com/maps/dir/?api=1&destination=' + p.latitude + "," + p.longitude + '" target="_blank" rel="noopener">Directions</a>' +
        (tel ? '<a href="tel:' + esc(tel) + '">Call</a>' : "") + (p.website ? '<a href="' + esc(p.website) + '" target="_blank" rel="noopener nofollow">Website</a>' : "") + "</div></article>";
    }).join("");
  }
  function setKind(k) {
    state.kind = k; state.category = ""; const s = $("searchCategory"); if (s) s.value = "";
    state.type = ""; const t = $("nmType"); if (t) t.value = "";
    markKind();
  }
  function markKind() { document.querySelectorAll("#nmKinds button").forEach((b) => { const on = b.dataset.kind === state.kind; b.classList.toggle("on", on); b.setAttribute("aria-pressed", on ? "true" : "false"); }); }

  function sorted(items) {
    const a = items.slice();
    if (state.sort === "name") a.sort((x, y) => String(x.business_name || x.name).localeCompare(String(y.business_name || y.name)));
    else if (state.sort === "recent") a.sort((x, y) => String(y.created_at).localeCompare(String(x.created_at)));
    else if (state.sort === "verified") a.sort((x, y) => (y.is_verified ? 1 : 0) - (x.is_verified ? 1 : 0) || (x.distance_km ?? 1e9) - (y.distance_km ?? 1e9));
    else a.sort((x, y) => (x.distance_km == null ? 1e9 : x.distance_km) - (y.distance_km == null ? 1e9 : y.distance_km));
    return a;
  }
  const title = (d) => d.profile_type === "Business" ? (d.business_name || d.name) : d.name;
  const dest = (d) => d.latitude && d.longitude ? d.latitude + "," + d.longitude : encodeURIComponent([d.area, d.city].filter(Boolean).join(", "));
  const detailsUrl = (d) => "near-me-details.php?id=" + d.id + (state.center ? "&lat=" + state.center.lat + "&lng=" + state.center.lng : "");

  function render(items) {
    const grid = $("listingGrid"), empty = $("noResults");
    const list = sorted(items);
    if (empty) empty.hidden = list.length !== 0 || (state.lat === null && !state.place && !byPlace);
    grid.innerHTML = list.map(function (d) {
      const biz = d.profile_type === "Business";
      const loc = [d.area, d.city].filter(Boolean).join(", ");
      const tel = String(d.phone || "").replace(/[^\d+]/g, "");
      let wa = String(d.whatsapp || "").replace(/\D/g, ""); if (wa.length === 10) wa = "91" + wa;
      return '<article class="near-listing-card"><div class="listing-card-top"><div class="listing-business-icon cat-blue">' +
        (d.logo || d.cover ? '<img src="' + esc(d.logo || d.cover) + '" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:inherit">' : '<i class="bi ' + (biz ? "bi-shop" : "bi-person-badge") + '"></i>') +
        '</div><span class="listing-type">' + esc(d.category_name || "") + "</span>" +
        '<button type="button" class="nm-save' + (d.saved ? " is-saved" : "") + '" data-save="' + d.id + '" aria-pressed="' + (d.saved ? "true" : "false") + '" title="Save"><i class="bi ' + (d.saved ? "bi-bookmark-fill" : "bi-bookmark") + '"></i></button></div>' +
        "<h3>" + esc(title(d)) + (d.is_verified ? ' <span class="nm-verified" title="Verified by the admin"><i class="bi bi-patch-check-fill"></i> Verified</span>' : "") + "</h3>" +
        '<p class="listing-service">' + esc([d.subcategory_name || String(d.services || "").split(",")[0].trim(), biz ? "Business" : "Professional"].filter(Boolean).join(" · ")) + "</p>" +
        '<p class="listing-description">' + esc(String(d.description || "").slice(0, 140)) + "</p>" +
        '<div class="listing-meta"><span><i class="bi bi-geo-alt"></i> ' + esc(loc || "—") + "</span>" + (d.distance_km != null ? '<span class="nm-dist"><i class="bi bi-signpost-2"></i> ' + km(d.distance_km) + " away</span>" : "") +
        (d.serves_your_area ? '<span class="nm-serves"><i class="bi bi-truck"></i> Serves your area</span>' : "") + "</div>" +
        '<div class="listing-actions"><a href="' + detailsUrl(d) + '" class="listing-view-details">View Details <i class="bi bi-arrow-up-right"></i></a>' +
        (tel ? '<a class="listing-contact" href="tel:' + esc(tel) + '"><i class="bi bi-telephone"></i> Call</a>' : '<a class="listing-contact" href="../bussiness/enquiry-contact.php?id=' + d.id + '"><i class="bi bi-chat-dots"></i> Enquire</a>') +
        (wa ? '<a class="listing-map" href="https://wa.me/' + wa + '" target="_blank" rel="noopener" aria-label="WhatsApp" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>' : "") +
        '<a class="listing-map" href="https://www.google.com/maps/dir/?api=1&destination=' + dest(d) + '" target="_blank" rel="noopener" aria-label="Directions" title="Directions"><i class="bi bi-sign-turn-right"></i></a></div></article>';
    }).join("");
    const links = $("mapListingLinks");
    if (links) links.innerHTML = list.filter((d) => !(d.latitude && d.longitude)).map((d) => '<a href="https://www.google.com/maps/search/?api=1&query=' + dest(d) + '" target="_blank" rel="noopener">' + esc(title(d)) + " (no map pin)</a>").join("");
    if (map) drawMap();
  }

  // Map view: OpenStreetMap through Leaflet (loaded on the page); your location / chosen place + the search radius + one pin per listing
  function drawMap() {
    if (!window.L) { const el = $("nmMap"); if (el) el.innerHTML = '<p style="padding:24px;text-align:center">The map could not be loaded. Use the Directions buttons instead.</p>'; return; }
    if (!map) {
      map = L.map("nmMap", { scrollWheelZoom: false });
      L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", { maxZoom: 19, attribution: "© OpenStreetMap contributors" }).addTo(map);
      layer = L.layerGroup().addTo(map);
    }
    layer.clearLayers();
    const pts = [];
    if (state.center) {
      const c = [state.center.lat, state.center.lng]; pts.push(c);
      L.circle(c, { radius: state.radius * 1000, color: "#1261a8", weight: 1, fillOpacity: .06 }).addTo(layer);
      L.circleMarker(c, { radius: 8, color: "#fff", weight: 3, fillColor: "#f28c18", fillOpacity: 1 }).addTo(layer).bindPopup(esc(state.lat !== null ? "You are here" : state.place));
    }
    state.items.forEach(function (d) {
      if (!(d.latitude && d.longitude)) return;
      const p = [+d.latitude, +d.longitude]; pts.push(p);
      L.marker(p).addTo(layer).bindPopup("<strong>" + esc(title(d)) + "</strong><br>" + esc(d.category_name || "") + (d.distance_km != null ? " · " + km(d.distance_km) : "") +
        '<br><a href="' + detailsUrl(d) + '">View details</a> · <a href="https://www.google.com/maps/dir/?api=1&destination=' + dest(d) + '" target="_blank" rel="noopener">Directions</a>');
    });
    state.places.forEach(function (p) {
      const c = [p.latitude, p.longitude]; pts.push(c);
      L.circleMarker(c, { radius: 6, color: "#fff", weight: 2, fillColor: "#14704f", fillOpacity: .95 }).addTo(layer).bindPopup("<strong>" + esc(p.name) + "</strong><br>" + esc(p.type) + ", " + km(p.distance_km) +
        '<br><a href="https://www.google.com/maps/dir/?api=1&destination=' + p.latitude + "," + p.longitude + '" target="_blank" rel="noopener">Directions</a>');
    });
    if (pts.length > 1) map.fitBounds(pts, { padding: [30, 30], maxZoom: 15 }); else if (pts.length) map.setView(pts[0], 13); else map.setView([20.6, 78.9], 4);
    setTimeout(() => map.invalidateSize(), 50);
  }

  // auto = asked by the page when it opens, so a refusal does not open the location box
  function useGps(auto) {
    if (!navigator.geolocation) { if (!auto) status("This browser cannot share your location. Type a place instead."); return; }
    const before = $("locationStatus") ? $("locationStatus").textContent.trim() : "";
    status("Finding your location…");
    navigator.geolocation.getCurrentPosition(function (p) {
      state.lat = +p.coords.latitude.toFixed(6); state.lng = +p.coords.longitude.toFixed(6); state.place = "";
      leavePlaces(); status("Showing what is near your current location."); saveLoc(); search();
    }, function () { if (auto) { status(before); return; } status("Your location was not shared. Type a city, area or PIN code instead."); openModal(); }, { timeout: 10000, maximumAge: 300000 });
  }
  // a new place to search around: the State / District / City filters no longer apply
  function leavePlaces() { document.querySelectorAll(".plf-form [data-plf-tags]").forEach((b) => { if (PLACE.includes(b.dataset.name)) PLFilters.empty(b); }); }
  function openModal() { const m = $("locationModal"); if (m) { m.hidden = false; const i = $("manualLocation"); if (i) setTimeout(() => i.focus(), 50); } }
  function closeModal() { const m = $("locationModal"); if (m) m.hidden = true; }
  function setPlace(v) { state.place = v; state.lat = null; state.lng = null; status("Showing what is around " + v + ". Use your current location for exact distances."); saveLoc(); }

  async function toggleSave(btn) {
    if (!window.PL || !PL.requireLogin()) return;
    const id = +btn.dataset.save;
    const r = await PL.post("directory_save", { id: id }); // toggles saved / not saved
    if (!r || r.ok === false) { PL.toast((r && r.error) || "Could not save.", true); return; }
    const on = !!r.saved;
    btn.setAttribute("aria-pressed", on ? "true" : "false"); btn.classList.toggle("is-saved", on);
    btn.innerHTML = '<i class="bi ' + (on ? "bi-bookmark-fill" : "bi-bookmark") + '"></i>';
    const it = state.items.find((d) => d.id === id); if (it) it.saved = on;
    PL.toast(on ? "Saved. Find it under Saved Professionals." : "Removed from saved.");
  }

  document.addEventListener("click", function (e) {
    const sv = e.target.closest("[data-save]"); if (sv && sv.closest("#listingGrid")) { e.preventDefault(); e.stopPropagation(); toggleSave(sv); return; }
    const t = e.target.closest("[data-nm], #useLocation, #chooseLocation, #nmKinds button, #nmPlacesMore, #nmAgain, #resetSearch, #listViewBtn, #mapViewBtn, [data-close-modal]");
    if (!t) return;
    e.preventDefault(); e.stopPropagation();
    if (t.id === "useLocation" || t.dataset.nm === "useLocation") useGps();
    else if (t.id === "chooseLocation" || t.dataset.nm) openModal();
    else if (t.matches("[data-close-modal]")) closeModal();
    else if (t.closest("#nmKinds")) { setKind(t.dataset.kind || ""); search(); }
    else if (t.id === "nmAgain") places();
    else if (t.id === "nmPlacesMore") { state.shown += 12; drawPlaces(); }
    else if (t.id === "resetSearch") {
      state.keyword = ""; const f = $("nearSearchForm"); if (f) f.reset(); setKind("");
      const rd = $("nmRadius"); if (rd) rd.value = String(state.radius);
      if (window.PLFilters && panel()) PLFilters.clear(panel()); search();
    } else if (t.id === "listViewBtn" || t.id === "mapViewBtn") {
      const showMap = t.id === "mapViewBtn"; $("mapPanel").hidden = !showMap; $("listingGrid").hidden = showMap;
      $("listViewBtn").classList.toggle("active", !showMap); $("mapViewBtn").classList.toggle("active", showMap);
      if (showMap) drawMap();
    }
  }, true);

  document.addEventListener("plf:apply", search);
  document.addEventListener("submit", function (e) {
    const f = e.target;
    if (f.id === "locationForm") {
      e.preventDefault(); e.stopPropagation();
      const v = ($("manualLocation").value || "").trim(); if (!v) return;
      setPlace(v); leavePlaces(); closeModal(); search();
    } else if (f.id === "nearSearchForm") {
      e.preventDefault(); e.stopPropagation();
      state.keyword = ($("keyword").value || "").trim(); state.category = $("searchCategory").value || ""; state.type = ($("nmType") || {}).value || "";
      if (state.category || state.type) { state.kind = ""; markKind(); }
      const area = ($("areaSearch").value || "").trim(); if (area) { setPlace(area); leavePlaces(); }
      const rad = $("nmRadius"); if (rad) state.radius = +rad.value || state.radius;
      search();
    }
  }, true);

  document.addEventListener("change", function (e) {
    if (e.target.id === "sortListings") { e.stopPropagation(); state.sort = e.target.value; render(state.items); }
    if (e.target.id === "nmRadius") { e.stopPropagation(); state.radius = +e.target.value || NM.radius || 10; search(); }
    if (e.target.id === "nmType") { e.stopPropagation(); state.type = e.target.value; if (state.type) { state.kind = ""; markKind(); } search(); }
  }, true);

  // run after the old demo script (main.js) so its sample text does not overwrite ours
  document.addEventListener("DOMContentLoaded", function () { setTimeout(init, 0); });
  function init() {
    loadLoc();
    const form = panel(); // number of listings on the Apply button while choosing
    if (form) form.plfCountUrl = () => { const q = query(chosen(form)); if (!q) return null; q.set("per", "1"); return API + "?" + q; };
    const u = new URLSearchParams(location.search); // shareable links: near-me.php?place=500016&category=14&view=map
    if (u.get("place")) { state.place = u.get("place").trim(); state.lat = state.lng = null; }
    if (u.get("category")) state.category = u.get("category");
    if (u.get("type")) { state.type = u.get("type"); const t = $("nmType"); if (t) t.value = state.type; }
    if (u.get("kind") && document.querySelector('#nmKinds [data-kind="' + CSS.escape(u.get("kind")) + '"]')) { state.kind = u.get("kind"); markKind(); }
    const fresh = state.lat === null && !state.place; // nothing chosen yet in this visit
    if (fresh && NM.city) state.place = NM.city; // start with the member's city
    if (state.lat !== null) status("Showing what is near your current location.");
    else if (state.place) status("Showing what is around " + state.place + ". Use your current location for exact distances.");
    const s = $("sortListings"); if (s) s.value = "nearest";
    const r = $("nmRadius"); if (r) r.value = String(state.radius);
    if (fresh && NM.enabled !== false) useGps(true); // the browser asks the member; without permission their city stays
    search().then(function () { if (u.get("view") === "map") { const mb = $("mapViewBtn"); if (mb) mb.click(); } });
  }
})();
