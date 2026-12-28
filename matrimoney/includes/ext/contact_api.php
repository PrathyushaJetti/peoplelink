<?php
// Contact Us for the website and the app (see includes/contact.php). Both work without a login.
pl_action('contact_info', fn($x) => ['contact' => pl_contact_info()], true, false);
pl_action_nocomm('contact_info');
pl_action('contact_submit', fn($x) => pl_contact_submit($_POST, $x['user'], (int)$x['cid']), true, true);
pl_action_nocomm('contact_submit');
