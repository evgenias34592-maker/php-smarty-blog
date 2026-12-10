{extends file="layouts/base.tpl"}

{block name=content}
<article class="post-full">
    <header>
        <h2>{$post.title|escape}</h2>
        <p class="post-full__meta">
            <time datetime="{$post.published_at|escape}">{$post.published_at|escape}</time>
            · {$post.views|escape} просмотров
        </p>
        {if $categories|@count > 0}
            <ul class="post-tags">
                {foreach $categories as $cat}
                    <li><a href="/category/{$cat.slug|escape:'url'}">{$cat.name|escape}</a></li>
                {/foreach}
            </ul>
        {/if}
    </header>

    {if $post.safe_image|default:''}
        <figure class="post-full__figure">
            <img src="{$post.safe_image|escape:'html'}" alt="{$post.title|escape}" width="600" height="400">
        </figure>
    {/if}

  {if $post.excerpt|default:''}
        <p class="post-full__lead">{$post.excerpt|escape}</p>
    {/if}

    <div class="post-full__body">
        {$post.body|escape|nl2br nofilter}
    </div>
</article>

{if $similar_posts|@count > 0}
    {include file="partials/similar-posts.tpl" similar_posts=$similar_posts}
{/if}
{/block}