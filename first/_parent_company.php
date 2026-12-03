<?php
// Issue 14: the parent company (PLT), shown separately from the product (PLC) in every footer.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
?>
<div class="pl-parent-co" aria-label="Parent company">
    <div class="pl-parent-wrap">
        <div class="pl-parent-main">
            <span class="pl-parent-logo"><img src="/peoplelink/first/images/plt-logo.jpeg" alt="PeopleLink Technologies Private Limited (PLT) logo" loading="lazy"></span>
            <div class="pl-parent-text">
                <small>Parent company</small>
                <strong>PeopleLink Technologies Private Limited (PLT)</strong>
                <span>PeopleLink Communities is a product of PeopleLink Technologies Private Limited.</span>
            </div>
        </div>
        <div class="pl-parent-product">
            <img src="/peoplelink/first/images/plc-mark.png" alt="PeopleLink Communities (PLC) logo" loading="lazy">
            <div><small>Product</small><b>PeopleLink Communities (PLC)</b><span>www.peoplelinkcommunities.com</span></div>
        </div>
    </div>
</div>
<?php if (empty($GLOBALS['plParentCss'])): $GLOBALS['plParentCss'] = true; ?>
<style>
.pl-parent-co { background: #0a1b33; border-top: 1px solid rgba(255,255,255,.08); padding: 22px 0; font-family: "Inter", sans-serif; }
.pl-parent-wrap { width: min(1180px, calc(100% - 40px)); margin: 0 auto; display: flex; align-items: center; justify-content: space-between; gap: 20px; flex-wrap: wrap; }
.pl-parent-main { display: flex; align-items: center; gap: 16px; min-width: 0; }
.pl-parent-logo { flex: none; width: 118px; height: 78px; border-radius: 12px; background: #fff; display: grid; place-items: center; overflow: hidden; box-shadow: 0 8px 22px rgba(0,0,0,.25); }
.pl-parent-logo img { width: 100%; height: 100%; object-fit: contain; }
.pl-parent-text small, .pl-parent-product small { display: block; font-size: 10.5px; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; color: #8fb3d9; }
.pl-parent-text strong { display: block; font: 800 17px/1.3 "Manrope", "Inter", sans-serif; color: #fff; margin: 3px 0 4px; }
.pl-parent-text span { font-size: 13.5px; color: #c4d2e3; line-height: 1.5; }
.pl-parent-product { display: flex; align-items: center; gap: 10px; padding: 10px 14px; border: 1px solid rgba(255,255,255,.12); border-radius: 14px; background: rgba(255,255,255,.04); }
.pl-parent-product img { height: 40px; width: auto; border-radius: 8px; background: #fff; padding: 3px; }
.pl-parent-product b { display: block; font: 700 14px "Manrope", "Inter", sans-serif; color: #fff; }
.pl-parent-product span { font-size: 12px; color: #9fd48c; }
@media (max-width: 640px) { .pl-parent-main { flex-direction: column; align-items: flex-start; } .pl-parent-product { width: 100%; } }
</style>
<?php endif;
