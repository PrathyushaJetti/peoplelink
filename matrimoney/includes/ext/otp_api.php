<?php
/* Issue 20: mobile OTP for registration (website sign-up and the app).
   phone_otp_send (POST phone) -> SMS with a 6-digit code (10 minutes, resend after 30 seconds) -> phone_otp_verify (POST phone, otp) or send "otp" with register. */
pl_action('phone_otp_send', fn($x) => pl_phone_otp_send((string)($_POST['phone'] ?? ''), 'signup'), true, true);
pl_action('phone_otp_verify', fn($x) => pl_phone_otp_verify((string)($_POST['phone'] ?? ''), (string)($_POST['otp'] ?? ''), 'signup'), true, true);
foreach (['phone_otp_send', 'phone_otp_verify'] as $__a) pl_action_nocomm($__a);
