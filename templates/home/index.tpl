{extends file="layouts/base.tpl"}

{block name=content}
<h2>Последние статьи по категориям</h2>

{if $sections|@count === 0}
    <p class="empty-state">Пока нет опубликованных статей.</p>
{else}
    {foreach $sections as $section}
        {include file="partials/category-section.tpl" category=$section.category posts=$section.posts}
    {/foreach}
{/if}
{/block}