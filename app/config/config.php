<?php
declare(strict_types=1);

$profile = getenv('APP_PROFILE') ?: 'vulnerable';
if (!in_array($profile, ['vulnerable', 'fixed'], true)) {
    $profile = 'vulnerable';
}

return [
    'profile' => $profile,
    'name' => 'Faro Store',
    'base_path' => BASE_PATH,
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '3306',
        'name' => getenv('DB_DATABASE') ?: 'faro_store',
        'user' => getenv('DB_USERNAME') ?: 'faro',
        'pass' => getenv('DB_PASSWORD') ?: 'faro',
    ],
    'uploads_dir' => BASE_PATH . '/public/uploads',
    'storage_dir' => BASE_PATH . '/storage',
];
