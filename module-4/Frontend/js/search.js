/* Matrimony search: the filter panel is first/_filters.php, the profiles come from the "search" action. */
document.addEventListener("DOMContentLoaded", function () {
  const { get, card, empty, loading, failed, pager, $ } = Mat;
  const form = $(".plf-form"), box = $("#results"), count = $("#resultCount"), sort = $("#sortBy"), chips = $("#activeFilters");
  let page = parseInt(new URLSearchParams(location.search).get("page") || "1", 10) || 1, run = 0;

  // number on the Apply button while choosing
  form.plfCountUrl = (p) => { p.set("action", "search"); p.set("per", "1"); return MAT.api + "?" + p; };

  async function load() {
    const p = PLFilters.values(form), mine = ++run;
    if (sort.value !== "recent") p.set("sort", sort.value);
    if (page > 1) p.set("page", page);
    history.replaceState(null, "", location.pathname + (p.toString() ? "?" + p : ""));
    PLFilters.marks(form); PLFilters.chips(form, chips);
    sort.classList.toggle("is-set", sort.value !== "recent");
    box.innerHTML = loading(6); count.textContent = "Loading…";
    p.set("per", "12");
    const r = await get("search", p);
    if (mine !== run) return;
    if (!r.ok) { box.innerHTML = failed(r, "location.reload()"); count.textContent = ""; return; }
    count.textContent = r.total + " profile" + (r.total === 1 ? "" : "s") + " found";
    $("[data-plf-total]", form).textContent = r.total + " matching profile" + (r.total === 1 ? "" : "s");
    box.innerHTML = r.profiles.length ? r.profiles.map((x) => card(x)).join("")
      : empty("fa-magnifying-glass", "No profiles match", "Try removing a filter or widening the age range.");
    pager($("#pager"), r.page, r.total_pages, (n) => { page = n; load(); });
  }

  form.addEventListener("plf:apply", () => {
    const a = parseInt(form.elements.age_min.value, 10), b = parseInt(form.elements.age_max.value, 10);
    if (a && b && a > b) { Mat.toast("Minimum age cannot be more than maximum age.", "err"); return; }
    page = 1; load();
  });
  sort.addEventListener("change", () => { page = 1; load(); });
  load();
});
