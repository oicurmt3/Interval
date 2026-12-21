<?php
declare(strict_types=1);

/* Copy to config.php and set a password hash.
   Create the hash with: php -r "echo password_hash('your-save-key', PASSWORD_DEFAULT), PHP_EOL;"
   Never commit config.php. */
return [
    'save_key_hash' => '',
];
