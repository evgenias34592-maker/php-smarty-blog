<?php

declare(strict_types=1);

use App\Bootstrap;
use App\Database\Connection;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$basePath = dirname(__DIR__, 2);
Bootstrap::init($basePath);

$pdo = Connection::get();

$categories = [
    ['name' => 'Технологии', 'slug' => 'tech', 'description' => 'Новости IT и разработки'],
    ['name' => 'Путешествия', 'slug' => 'travel', 'description' => 'Заметки о поездках'],
    ['name' => 'Кулинария', 'slug' => 'food', 'description' => 'Рецепты и обзоры'],
    ['name' => 'Книги', 'slug' => 'books', 'description' => 'Что почитать'],
    ['name' => 'Спорт', 'slug' => 'sport', 'description' => 'Тренировки и соревнования'],
    ['name' => 'Музыка', 'slug' => 'music', 'description' => 'Альбомы и концерты'],
];

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
$pdo->exec('TRUNCATE TABLE post_category');
$pdo->exec('TRUNCATE TABLE posts');
$pdo->exec('TRUNCATE TABLE categories');
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

$pdo->beginTransaction();

try {
    $catStmt = $pdo->prepare(
        'INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)'
    );
    $categoryIds = [];
    foreach ($categories as $cat) {
        $catStmt->execute([$cat['name'], $cat['slug'], $cat['description']]);
        $categoryIds[] = (int) $pdo->lastInsertId();
    }

    $postStmt = $pdo->prepare(
        'INSERT INTO posts (title, slug, excerpt, body, image, views, published_at)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $linkStmt = $pdo->prepare(
        'INSERT INTO post_category (post_id, category_id) VALUES (?, ?)'
    );

    $postCount = 40;
    for ($i = 1; $i <= $postCount; $i++) {
        $title = "Статья №{$i}: " . fakeTitle($i);
        $slug = 'post-' . $i;
        $excerpt = "Краткое описание статьи {$i} для списков и карточек.";
        $body = "Полный текст статьи {$i}.\n\n" . str_repeat(
            "Это демонстрационный абзац с содержимым для тестового блога. ",
            3
        );
        $views = random_int(0, 5000);
        $daysAgo = random_int(0, 90);
        $publishedAt = (new DateTimeImmutable("-{$daysAgo} days"))
            ->format('Y-m-d H:i:s');

        $postStmt->execute([
            $title,
            $slug,
            $excerpt,
            $body,
            null,
            $views,
            $publishedAt,
        ]);
        $postId = (int) $pdo->lastInsertId();

        $placeholderIndex = (($postId - 1) % 4) + 1;
        $imageUrl = sprintf('/uploads/placeholder-%d.jpg', $placeholderIndex);
        $pdo->prepare('UPDATE posts SET image = ? WHERE id = ?')->execute([$imageUrl, $postId]);

        $numCats = random_int(1, 3);
        $picked = array_rand(array_flip($categoryIds), $numCats);
        $picked = is_array($picked) ? $picked : [$picked];
        foreach ($picked as $catId) {
            $linkStmt->execute([$postId, (int) $catId]);
        }
    }

    $pdo->commit();
    echo "Seed completed: " . count($categoryIds) . " categories, {$postCount} posts.\n";
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'Seed failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

/**
 * @return string
 */
function fakeTitle(int $i): string
{
    $titles = [
        'Как устроен чистый PHP',
        'Заметки о MySQL',
        'Smarty без фреймворка',
        'Docker для локальной разработки',
        'Безопасность PDO',
        'Пагинация в списках',
        'Похожие материалы',
        'Маршрутизация вручную',
    ];

    return $titles[$i % count($titles)];
}