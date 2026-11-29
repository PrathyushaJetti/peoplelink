<?php
// "FREE – No Additional Charges" strip for the services included with the one-time registration fee.
// Set $plFreeWhat (e.g. 'Community Jobs, Global Jobs and Career Opportunities') before including.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }
$plFreeWhat = $plFreeWhat ?? 'This service';
?>
<div class="pl-free-strip" role="note">
  <span class="pl-free-tag"><i class="fa-solid fa-circle-check"></i> FREE – No Additional Charges</span>
  <span class="pl-free-txt"><b><?= htmlspecialchars($plFreeWhat, ENT_QUOTES, 'UTF-8') ?></b> <?= str_contains($plFreeWhat, ',') || str_contains($plFreeWhat, ' and ') ? 'are' : 'is' ?> included free with your one-time PeopleLink registration.</span>
</div>
<style>
.pl-free-strip { max-width: 1200px; margin: 16px auto; padding: 10px 16px; display: flex; align-items: center; gap: 12px; flex-wrap: wrap; border: 1px solid #cdeedd; border-radius: 14px; background: #f2fbf6; font-family: Inter, system-ui, sans-serif; box-sizing: border-box; width: calc(100% - 32px); }
.pl-free-tag { display: inline-flex; align-items: center; gap: 7px; background: #1fa37a; color: #fff; border-radius: 30px; padding: 5px 12px; font-size: 13px; font-weight: 700; white-space: nowrap; }
.pl-free-txt { color: #13563f; font-size: 14px; }
@media (max-width: 560px) { .pl-free-strip { width: calc(100% - 24px); margin: 12px auto; } .pl-free-txt { font-size: 13px; } }
</style>
