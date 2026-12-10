<article class="post-card">
    {if $post.safe_image|default:''}
        <a href="/post/{$post.slug|escape:'url'}" class="post-card__image">
            <img src="{$post.safe_image|escape:'html'}" alt="{$post.title|escape}" width="600" height="400" loading="lazy">
        </a>
    {/if}
    <h4><a href="/post/{$post.slug|escape:'url'}">{$post.title|escape}</a></h4>
    {if $post.excerpt|default:''}
        <p class="post-card__excerpt">{$post.excerpt|escape}</p>
    {/if}
    <p class="post-card__meta">
        <time datetime="{$post.published_at|escape}">{$post.published_at|escape}</time>
        · {$post.views|escape} просмотров
    </p>
</article>