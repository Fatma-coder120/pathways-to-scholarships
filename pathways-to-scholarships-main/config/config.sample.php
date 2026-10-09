<?php
/**
 * Copy this file to config.php and enter your local settings.
 * Never put real credentials in config.sample.php or commit config.php.
 */
return [
    'app_base_url' => '',
    // Update this to the id of the seeded development user when the schema is ready.
    'dev_user_id' => 1,
    'database' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'scholarships',
        'username' => 'root',
        // XAMPP commonly uses a blank local password. Set your own if configured.
        'password' => '',
    ],
];
