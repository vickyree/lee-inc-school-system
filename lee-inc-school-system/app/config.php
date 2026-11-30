<?php
declare(strict_types=1);

// Copy to config.php and replace credentials. Never upload config.php to a public repository.
return [
    'db_host' => '127.0.0.1',
    'db_name' => 'lee_inc_school_system',
    'db_user' => 'root',
    'db_pass' => '',
    // Development-only school selector. A secure login will set $_SESSION['school_id'] later.
    'school_id' => 1,
];
