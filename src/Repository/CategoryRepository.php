<?php

declare(strict_types=1);

namespace App\Repository;

final class CategoryRepository
{
    public function __construct(private readonly \PDO $pdo)
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findAll(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, name, slug, description FROM categories ORDER BY name ASC'
        );

        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, name, slug, description FROM categories WHERE slug = ? LIMIT 1'
        );
        $stmt->execute([$slug]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findAllHavingPosts(): array
    {
        $stmt = $this->pdo->query(
            'SELECT DISTINCT c.id, c.name, c.slug, c.description
             FROM categories c
             INNER JOIN post_category pc ON pc.category_id = c.id
             ORDER BY c.name ASC'
        );

        return $stmt->fetchAll();
    }
}