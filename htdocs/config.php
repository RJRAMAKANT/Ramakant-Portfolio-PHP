<?php
// =====================================================================
//  config.php
// =====================================================================

// ------------------------- Database ----------------------------------
define('DB_HOST', 'sql200.infinityfree.com');
define('DB_NAME', 'if0_43110289_Portfolio');
define('DB_USER', 'if0_43110289');
define('DB_PASS', 'Ramakanta12345');

// ------------------------- App ---------------------------------------
define('APP_NAME',     'Portfolio Website');
define('APP_URL',      'https://ramakantagahan.22web.org');   // NO trailing slash
define('APP_TIMEZONE', 'Asia/Kolkata');
define('SESSION_NAME', 'portfolio_session');                  // defined ONCE only
define('APP_SECRET',   'CHANGE-THIS-TO-A-LONG-RANDOM-TEXT');  

// ------------------------- Mail --------------------------------------
define('MAIL_MODE',      'smtp');          
define('SMTP_HOST',      'smtp.gmail.com');
define('SMTP_PORT',      587);
define('SMTP_SECURE',    'tls');           
define('SMTP_USER',      'ramakantgahan@gmail.com');
define('SMTP_PASS',      'heatplbxuafypgha');   
define('SMTP_FROM',      'ramakantgahan@gmail.com');
define('SMTP_FROM_NAME', 'Portfolio Website');

// ------------------------- Third party -------------------------------
define('GEOAPIFY_KEY', '942ee4681c84402895eb713c1228507a');

// ------------------------- Runtime -----------------------------------
date_default_timezone_set(APP_TIMEZONE);

// --------- Array view so install.php (require → array) still works ----
return [
    'db_host' => DB_HOST,
    'db_name' => DB_NAME,
    'db_user' => DB_USER,
    'db_pass' => DB_PASS,

    'mail_mode'      => MAIL_MODE,
    'mail_from'      => SMTP_FROM,
    'mail_from_name' => SMTP_FROM_NAME,
    'smtp_host'      => SMTP_HOST,
    'smtp_port'      => SMTP_PORT,
    'smtp_secure'    => SMTP_SECURE,
    'smtp_user'      => SMTP_USER,
    'smtp_pass'      => SMTP_PASS,

    'secret'   => APP_SECRET,
    'timezone' => APP_TIMEZONE,
];