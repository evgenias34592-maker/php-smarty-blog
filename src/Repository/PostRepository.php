<?php

declare(strict_types=1);

namespace App\Repository;

use App\Service\ImageUrl;

final class PostRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findLatestByCategoryId(int $categoryId, int $limit = 3): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.id, p.title, p.slug, p.excerpt, p.image, p.views, p.published_at
             FROM posts p
             INNER JOIN post_category pc ON pc.post_id = p.id
             WHERE pc.category_id = ?
             ORDER BY p.published_at DESC, p.id DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $categoryId, \PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return $this->normalizeList($stmt->fetchAll());
    }

    public function countByCategoryId(int $categoryId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(DISTINCT p.id)
             FROM posts p
             INNER JOIN post_category pc ON pc.post_id = p.id
             WHERE pc.category_id = ?'
        );
        $stmt->execute([$categoryId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findByCategoryId(
        int $categoryId,
        string $orderColumn,
        string $direction,
        int $limit,
        int $offset
    ): array {
        $direction = $direction === 'ASC' ? 'ASC' : 'DESC';
        $allowedColumns = [
            'p.published_at' => true,
            'p.title' => true,
            'p.views' => true,
        ];
        if (!isset($allowedColumns[$orderColumn])) {
            $orderColumn = 'p.published_at';
        }

        $sql = sprintf(
            'SELECT p.id, p.title, p.slug, p.excerpt, p.image, p.views, p.published_at
             FROM posts p
             INNER JOIN post_category pc ON pc.post_id = p.id
             WHERE pc.category_id = :category_id
             ORDER BY %s %s, p.id DESC
             LIMIT :limit OFFSET :offset',
            $orderColumn,
            $direction
        );

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':category_id', $categoryId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        return $this->normalizeList($stmt->fetchAll());
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, title, slug, excerpt, body, image, views, published_at
             FROM posts WHERE slug = ? LIMIT 1'
        );
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }

        $row['safe_image'] = ImageUrl::forTemplate($row['image'] ?? null);

        return $row;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findCategoriesByPostId(int $postId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.id, c.name, c.slug
             FROM categories c
             INNER JOIN post_category pc ON pc.category_id = c.id
             WHERE pc.post_id = ?
             ORDER BY c.name ASC'
        );
        $stmt->execute([$postId]);

        return $stmt->fetchAll();
    }

    public function incrementViews(int $postId): void
    {
        $stmt = $this->pdo->prepare('UPDATE posts SET views = views + 1 WHERE id = ?');
        $stmt->execute([$postId]);
    }

    /**
     * @param list<int> $categoryIds
     * @return list<array<string, mixed>>
     */
    public function findSimilar(int $postId, array $categoryIds, int $limit = 3): array
    {
        $categoryIds = array_values(array_filter(array_map('intval', $categoryIds)));
        if ($categoryIds === []) {
            return [];
        }

        $limit = max(1, min(3, $limit));
        $placeholders = implode(',', array_fill(0, count($categoryIds), '?'));

        $sql = "SELECT DISTINCT p.id, p.title, p.slug, p.image, p.excerpt, p.views, p.published_at
                FROM posts p
                INNER JOIN post_category pc ON pc.post_id = p.id
                WHERE pc.category_id IN ($placeholders)
                  AND p.id <> ?
                ORDER BY p.published_at DESC, p.id DESC
                LIMIT ?";

        $stmt = $this->pdo->prepare($sql);
        $i = 1;
        foreach ($categoryIds as $catId) {
            $stmt->bindValue($i++, $catId, \PDO::PARAM_INT);
        }
        $stmt->bindValue($i++, $postId, \PDO::PARAM_INT);
        $stmt->bindValue($i, $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return $this->normalizeList($stmt->fetchAll());
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function normalizeList(array $rows): array
    {
        foreach ($rows as &$row) {
            $row['safe_image'] = ImageUrl::forTemplate($row['image'] ?? null);
        }

        return $rows;
    }
}