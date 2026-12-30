<?php
// Brand block for every site header: the PRODUCT - PeopleLink Communities (PLC) - with its logo and domain.
// The parent company (PeopleLink Technologies Private Limited, PLT) is shown separately in the footer (_parent_company.php).
// Used inside <a class="pl-logo"> in all headers, so the branding is the same on every page.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
?><img src="/peoplelink/first/images/plc-mark.png" alt="PeopleLink Communities logo" class="pl-brand-mark" width="72" height="54"><span class="pl-brand-text"><span class="pl-brand-name">People<span class="pl-brand-link">Link</span> Communities</span><span class="pl-brand-ltd">Connecting the People</span><span class="pl-brand-domain"><i class="fa-solid fa-globe" aria-hidden="true"></i>www.peoplelinkcommunities.com</span></span><?php if (empty($GLOBALS['plBrandCss'])): $GLOBALS['plBrandCss'] = true; ?>
<link rel="stylesheet" href="/peoplelink/first/header-fit.css?v=<?= @filemtime(__DIR__ . "/header-fit.css") ?>">
<style>
/* PeopleLink brand: navy + orange from the PLC logo, Manrope / Inter like the rest of the site */
.pl-logo { display: inline-flex !important; align-items: center; gap: 10px; text-decoration: none !important; width: auto !important; max-width: none !important; height: auto !important; flex: none; }
.pl-logo .pl-brand-mark { display: block; height: 56px; width: auto; flex: none; mix-blend-mode: multiply; }
.pl-brand-text { display: flex; flex-direction: column; line-height: 1.1; min-width: 0; }
.pl-brand-name { font: 800 19px/1.1 "Manrope", "Inter", sans-serif; color: #0d2f7a; letter-spacing: -.015em; white-space: nowrap; }
.pl-brand-link { color: #f06a0f; }
.pl-brand-ltd { margin-top: 3px; font: 700 9.5px/1 "Inter", sans-serif; letter-spacing: .16em; text-transform: uppercase; color: #5b6b80; white-space: nowrap; }
.pl-brand-domain { margin-top: 5px; display: inline-flex; align-items: center; gap: 5px; font: 600 11.5px/1 "Inter", sans-serif; color: #1261a8; white-space: nowrap; }
.pl-brand-domain i { font-family: "Font Awesome 6 Free" !important; font-weight: 900 !important; font-style: normal; font-size: 10px; color: #42b72a; }
@media (max-width: 1280px) { .pl-logo .pl-brand-mark { height: 48px; } .pl-brand-name { font-size: 17px; } .pl-brand-ltd { font-size: 8.5px; letter-spacing: .14em; } .pl-brand-domain { font-size: 10.5px; } }
/* small laptops / landscape tablets (full menu still shown): compact brand and menu so nothing overlaps */
@media (min-width: 951px) and (max-width: 1200px) {
  .pl-logo { gap: 8px; } .pl-logo .pl-brand-mark { height: 40px; }
  .pl-brand-name { font-size: 14.5px; } .pl-brand-ltd { font-size: 7.5px; letter-spacing: .1em; } .pl-brand-domain { font-size: 9.5px; margin-top: 4px; }
  .pl-main-nav .pl-nav-link, .pl-main-nav .pl-nav-dropdown-btn { padding-left: 7px !important; padding-right: 7px !important; font-size: 14px !important; }
  .pl-community-button { padding: 9px 12px !important; font-size: 13px !important; }
}
@media (min-width: 951px) and (max-width: 1100px) {
  .pl-logo { margin-right: 14px; } .pl-logo .pl-brand-mark { height: 36px; }
  .pl-brand-name { font-size: 13.5px; } .pl-brand-ltd { font-size: 7px; } .pl-brand-domain { font-size: 9px; }
  .pl-main-nav .pl-nav-link, .pl-main-nav .pl-nav-dropdown-btn { padding-left: 5px !important; padding-right: 5px !important; font-size: 13.5px !important; }
  .pl-community-button { padding: 8px 10px !important; font-size: 12.5px !important; }
}
/* the narrowest full-menu width: icon-only Login and a tighter header so the menu never touches it */
@media (min-width: 951px) and (max-width: 1010px) {
  .pl-header-actions { gap: 6px !important; }
  .pl-header-actions .pl-login { padding-left: 8px !important; padding-right: 8px !important; font-size: 0 !important; }
  .pl-header-actions .pl-login i { font-size: 17px; }
  .pl-main-nav .pl-nav-link, .pl-main-nav .pl-nav-dropdown-btn { padding-left: 4px !important; padding-right: 4px !important; }
}
@media (max-width: 380px) { .pl-logo { gap: 7px; } .pl-logo .pl-brand-mark { height: 40px; } .pl-brand-name { font-size: 15px; } .pl-brand-ltd { font-size: 7.5px; letter-spacing: .08em; } .pl-brand-domain { font-size: 9.5px; } }

/* The whole header stays at the top while scrolling: the blue bar and the logo + menu row under it.
   position:sticky keeps the header's own space in the page, so it never covers content. */
.pl-header { position: sticky !important; top: calc(-1 * var(--pl-app-row, 0px)) !important; z-index: 9999; background: #fff; transition: box-shadow .25s ease; }
/* The menu row gets slimmer once the page scrolls. The margin gives that height back, so the page below does not jump. */
.pl-header.pl-header-scrolled { margin-bottom: var(--pl-shrink, 0px); box-shadow: 0 6px 24px rgba(9, 43, 76, .13) !important; border-bottom-color: rgba(9, 43, 76, .10); }
.pl-header.pl-header-scrolled .pl-navbar, .pl-header.pl-header-scrolled .pl-navbar > .pl-container { min-height: 72px !important; }
@media (min-width: 951px) { .pl-header.pl-header-scrolled .pl-main-nav .pl-nav-link, .pl-header.pl-header-scrolled .pl-main-nav .pl-nav-dropdown-btn { min-height: 72px !important; } }
/* Phones and tablets: a slim blue bar above the logo row. The app buttons row above it scrolls away with the page. */
@media (max-width: 950px) {
  .pl-header:has(.pl-app-top) { --pl-app-row: 44px; }
  .pl-header .pl-topbar { display: block !important; min-height: 30px !important; }
  .pl-header .pl-topbar > .pl-container { min-height: 30px !important; gap: 12px; }
  .pl-header .pl-top-left, .pl-header .pl-top-right { gap: 18px; }
  .pl-header .pl-top-left span, .pl-header .pl-top-right a { font-size: 11px !important; white-space: nowrap; }
  .pl-header.pl-header-scrolled .pl-navbar, .pl-header.pl-header-scrolled .pl-navbar > .pl-container { min-height: 58px !important; }
  .pl-header .pl-main-nav .pl-nav-link, .pl-header .pl-main-nav .pl-nav-dropdown-btn { min-height: 58px !important; }
  .pl-header.pl-header-scrolled .pl-brand-mark { height: 42px; }
}
@media (max-width: 640px) {
  .pl-header .pl-top-right { display: none !important; }
  .pl-header .pl-top-left { width: 100%; justify-content: space-between; gap: 8px; }
}
@media (max-width: 350px) { .pl-header .pl-top-left span { font-size: 10px !important; gap: 5px; } }
/* Only body hides sideways overflow. With a value on html as well, body becomes its own scroll box, and the header
   disappears whenever a menu or pop-up locks the page with body { overflow: hidden }. */
html { overflow: visible !important; }
body { overflow-x: hidden !important; }
/* long menus scroll inside themselves on short screens */
@media (min-width: 951px) { .pl-header .pl-dropdown-menu { max-height: calc(100vh - var(--pl-header-h, 112px) - 20px); overflow-y: auto; } }
/* pop-ups must open above the fixed header */
.pl-modal-backdrop, .mat-modal { z-index: 10050 !important; }
</style>
<script>
(function () {
  var s = document.currentScript, h = (s && s.closest('.pl-header')) || document.querySelector('.pl-header');
  if (!h || h.dataset.plSticky) return; h.dataset.plSticky = '1';
  var sticky = [];
  /* how much shorter the header is once scrolled; the same class is also set by each folder's main.js */
  function measure() {
    var on = h.classList.contains('pl-header-scrolled');
    h.classList.remove('pl-header-scrolled'); var full = h.offsetHeight;
    h.classList.add('pl-header-scrolled'); var small = h.offsetHeight;
    h.classList.toggle('pl-header-scrolled', on);
    h.style.setProperty('--pl-shrink', (full - small) + 'px');
  }
  /* other sticky boxes (sidebars, filters, sub-menus) sit just below the header instead of under it */
  function findSticky() {
    sticky.forEach(function (o) { o.el.style.top = ''; });
    sticky = [];
    document.querySelectorAll('body *').forEach(function (el) {
      if (h.contains(el)) return;
      var cs = getComputedStyle(el);
      if (cs.position !== 'sticky' || cs.top === 'auto') return;
      sticky.push({ el: el, top: parseFloat(cs.top) || 0 });
    });
  }
  function apply() {
    var sh = h.offsetHeight + (parseFloat(getComputedStyle(h).top) || 0); /* the part that stays on screen */
    document.documentElement.style.setProperty('--pl-header-h', sh + 'px');
    document.documentElement.style.scrollPaddingTop = (sh + 12) + 'px';
    sticky.forEach(function (o) { o.el.style.top = (o.top + sh) + 'px'; });
  }
  function all() { measure(); findSticky(); apply(); }
  /* shadow once the page scrolls (every header, not only the ones with id="peoplelinkHeader") */
  function onScroll() { h.classList.toggle('pl-header-scrolled', (window.pageYOffset || document.documentElement.scrollTop) > 30); }
  window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', all); else all();
  window.addEventListener('load', all);
  var rt; window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(all, 150); });
  /* the header gets a little shorter once scrolled (pl-header-scrolled): keep the offsets in step */
  if (window.MutationObserver) new MutationObserver(function () { setTimeout(apply, 260); }).observe(h, { attributes: true, attributeFilter: ['class'] });
})();
</script>
<?php endif;
