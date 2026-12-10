<?php

declare(strict_types=1);

return [
    'timezone' => $_ENV['APP_TIMEZONE'] ?? 'Europe/Moscow',
    'per_page' => 10,
    'home_posts_per_category' => 3,
    'similar_posts_limit' => 3,
    'allowed_image_hosts' => ['picsum.photos'],
];