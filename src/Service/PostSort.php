<?php

declare(strict_types=1);

namespace App\Service;

final class PostSort
{
    private const ALLOWED_SORT = [
        'date' => 'p.published_at',
        'title' => 'p.title',
        'views' => 'p.views',
    ];

    /**
     * @return array{column: string, direction: string, sortKey: string}
     */
    public static function resolve(?string $sort, ?string $order): array
    {
        $sortKey = $sort !== null && isset(self::ALLOWED_SORT[$sort]) ? $sort : 'date';
        $direction = strtolower((string) $order) === 'asc' ? 'ASC' : 'DESC';

        return [
            'column' => self::ALLOWED_SORT[$sortKey],
            'direction' => $direction,
            'sortKey' => $sortKey,
        ];
    }
}