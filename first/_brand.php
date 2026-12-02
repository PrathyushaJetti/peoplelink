<?php
// Brand block for every site header (Issue 13): PLC emblem + company name + official domain.
// Used inside <a class="pl-logo"> in all headers, so the branding is the same on every page.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
?><img src="/peoplelink/first/images/plc-mark.png" alt="PeopleLink Communities logo" class="pl-brand-mark" width="72" height="54"><span class="pl-brand-text"><span class="pl-brand-name">People<span class="pl-brand-link">Link</span> Technologies</span><span class="pl-brand-ltd">Private Limited</span><span class="pl-brand-domain"><i class="fa-solid fa-globe" aria-hidden="true"></i>www.peoplelinkcommunities.com</span></span><?php if (empty($GLOBALS['plBrandCss'])): $GLOBALS['plBrandCss'] = true; ?>
<style>
/* PeopleLink brand: navy + orange from the PLC logo, Manrope / Inter like the rest of the site */
.pl-logo { display: inline-flex !important; align-items: center; gap: 10px; text-decoration: none !important; width: auto !important; max-width: none !important; height: auto !important; flex: none; }
.pl-logo .pl-brand-mark { display: block; height: 56px; width: auto; flex: none; mix-blend-mode: multiply; }
.pl-brand-text { display: flex; flex-direction: column; line-height: 1.1; min-width: 0; }
.pl-brand-name { font: 800 19px/1.1 "Manrope", "Inter", sans-serif; color: #0d2f7a; letter-spacing: -.015em; white-space: nowrap; }
.pl-brand-link { color: #f06a0f; }
.pl-brand-ltd { margin-top: 3px; font: 700 9.5px/1 "Inter", sans-serif; letter-spacing: .34em; text-transform: uppercase; color: #5b6b80; white-space: nowrap; }
.pl-brand-domain { margin-top: 5px; display: inline-flex; align-items: center; gap: 5px; font: 600 11.5px/1 "Inter", sans-serif; color: #1261a8; white-space: nowrap; }
.pl-brand-domain i { font-family: "Font Awesome 6 Free" !important; font-weight: 900 !important; font-style: normal; font-size: 10px; color: #42b72a; }
@media (max-width: 1280px) { .pl-logo .pl-brand-mark { height: 48px; } .pl-brand-name { font-size: 17px; } .pl-brand-ltd { font-size: 8.5px; letter-spacing: .3em; } .pl-brand-domain { font-size: 10.5px; } }
/* small laptops / landscape tablets (full menu still shown): compact brand and menu so nothing overlaps */
@media (min-width: 951px) and (max-width: 1200px) {
  .pl-logo { gap: 8px; } .pl-logo .pl-brand-mark { height: 40px; }
  .pl-brand-name { font-size: 14.5px; } .pl-brand-ltd { font-size: 7.5px; letter-spacing: .26em; } .pl-brand-domain { font-size: 9.5px; margin-top: 4px; }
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
@media (max-width: 380px) { .pl-logo { gap: 7px; } .pl-logo .pl-brand-mark { height: 40px; } .pl-brand-name { font-size: 15px; } .pl-brand-ltd { font-size: 7.5px; letter-spacing: .24em; } .pl-brand-domain { font-size: 9.5px; } }
</style>
<?php endif;
