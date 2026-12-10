<?php

declare(strict_types=1);

namespace App\Controller;

use App\Bootstrap;
use App\Repository\PostRepository;

final class PostController extends BaseController
{
    public function show(array $params): void
    {
        $slug = $params['slug'] ?? '';
        $postRepo = new PostRepository(Bootstrap::pdo());
        $post = $postRepo->findBySlug($slug);
        if ($post === null) {
            $this->notFound();

            return;
        }

        $postId = (int) $post['id'];
        $postRepo->incrementViews($postId);
        $post['views'] = (int) $post['views'] + 1;

        $categories = $postRepo->findCategoriesByPostId($postId);
        $categoryIds = array_map(static fn (array $c): int => (int) $c['id'], $categories);

        $limit = (int) Bootstrap::appConfig()['similar_posts_limit'];
        $similar = $postRepo->findSimilar($postId, $categoryIds, $limit);

        $this->render('post/show.tpl', [
            'page_title' => $post['title'],
            'post' => $post,
            'categories' => $categories,
            'similar_posts' => $similar,
        ]);
    }
}