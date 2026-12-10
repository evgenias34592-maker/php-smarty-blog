<section class="similar-posts">
    <h3>Похожие статьи</h3>
    <div class="post-grid post-grid--compact">
        {foreach $similar_posts as $post}
            {include file="partials/post-card.tpl" post=$post}
        {/foreach}
    </div>
</section>