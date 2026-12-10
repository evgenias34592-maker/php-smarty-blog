<section class="category-section">
    <header class="category-section__header">
        <h3><a href="/category/{$category.slug|escape:'url'}">{$category.name|escape}</a></h3>
        {if $category.description|default:''}
            <p class="category-section__desc">{$category.description|escape}</p>
        {/if}
    </header>
    <div class="post-grid">
        {foreach $posts as $post}
            {include file="partials/post-card.tpl" post=$post}
        {/foreach}
    </div>
    <p><a class="link-more" href="/category/{$category.slug|escape:'url'}">Смотреть все статьи</a></p>
</section>