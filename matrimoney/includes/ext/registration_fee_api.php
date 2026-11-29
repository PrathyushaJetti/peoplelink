<?php
// Registration fee details (see includes/registration_fee.php)
/* registration fee details for the app / website */
pl_action('registration_fee', function ($x) {
    $p = pl_reg_fee_package();
    return ['amount' => pl_reg_fee_amount(), 'currency' => 'INR', 'package_id' => $p ? (int)$p['id'] : null, 'collecting' => pl_reg_fee_on(),
        'due' => pl_reg_fee_due($x['user']), 'free_services' => array_column(PL_FREE_SERVICES, 0), 'free_note' => 'FREE – No Additional Charges'];
}, true, false);
pl_action_nocomm('registration_fee');
