<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{if $page_title|default:''}{$page_title|escape} — {/if}Блог</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
<header class="site-header">
    <h1 class="logo"><a href="/">Блог</a></h1>
    <nav>
        <ul class="nav-categories">
            {foreach $nav_categories as $cat}
                <li><a href="/category/{$cat.slug|escape:'url'}">{$cat.name|escape}</a></li>
            {/foreach}
        </ul>
    </nav>
</header>
<main class="container">
    {block name=content}{/block}
</main>
<footer class="site-footer">
    <p>Тестовый блог на PHP + MySQL + Smarty</p>
</footer>
</body>
</html>