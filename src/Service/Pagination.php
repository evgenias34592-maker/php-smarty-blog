<?php

declare(strict_types=1);

namespace App\Service;

final class Pagination
{
    public function __construct(
        public readonly int $currentPage,
        public readonly int $totalPages,
        public readonly int $totalItems,
        public readonly int $perPage,
    ) {
    }

    public static function fromTotal(int $total, int $page, int $perPage): self
    {
        $page = max(1, $page);
        $totalPages = $total > 0 ? (int) ceil($total / $perPage) : 1;
        if ($page > $totalPages && $total > 0) {
            $page = $totalPages;
        }

        return new self($page, $totalPages, $total, $perPage);
    }

    public function offset(): int
    {
        return ($this->currentPage - 1) * $this->perPage;
    }
}