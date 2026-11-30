<?php
// Koporora iyi dosiye uyite config.php, hanyuma wuzuze amakuru ya database yawe.
// Copy this file to config.php and fill in your hosting database details.
return [
    'db_host' => 'localhost',
    'db_name' => 'isezerano',
    'db_user' => 'isezerano_user',
    'db_pass' => 'CHANGE_ME',

    // Aderesi y'urubuga (nta / irangiza). Example: https://isezerano.rw
    'base_url' => '',

    'timezone' => 'Africa/Kigali',

    // Ingano ntarengwa ya dosiye (MB) — amajwi y'indirimbo ashobora kuba manini
    'max_upload_mb' => 40,

    // Shyira true gusa igihe ugerageza (debug)
    'debug' => false,
];
