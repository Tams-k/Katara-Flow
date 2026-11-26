<?php
date_default_timezone_set('Africa/Nairobi');

// Database settings. XAMPP's default MySQL login is user "root" with an empty password.
define('DB_HOST', 'localhost');
define('DB_NAME', 'katara_flow_app');
define('DB_USER', 'root');
define('DB_PASS', '');

// Sign-in security
define('IDLE_TIMEOUT_SECONDS', 900);   // sign a person out after 15 minutes without activity
define('OTP_ENABLED', true);           // two-step verification (a code sent to email or phone) at sign-in
define('OTP_DELIVERY', 'demo');        // 'demo' shows the code on screen. Real email/SMS needs a provider (see README)
define('OTP_TTL_SECONDS', 300);        // a code is valid for 5 minutes
define('OTP_MAX_ATTEMPTS', 3);         // wrong guesses allowed per code
