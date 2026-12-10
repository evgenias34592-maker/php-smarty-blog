{extends file="layouts/base.tpl"}

{block name=content}
<header class="page-header">
    <h2>{$category.name|escape}</h2>
    {if $category.description|default:''}
        <p>{$category.description|escape}</p>
    {/if}
</header>

<form class="sort-form" method="get" action="{$category_path|escape:'html'}">
    <label>
        Сортировка:
        <select name="sort">
            <option value="date" {if $sort == 'date'}selected{/if}>по дате</option>
            <option value="title" {if $sort == 'title'}selected{/if}>по названию</option>
            <option value="views" {if $sort == 'views'}selected{/if}>по просмотрам</option>
        </select>
    </label>
    <label>
        Порядок:
        <select name="order">
            <option value="desc" {if $order == 'desc'}selected{/if}>убывание</option>
            <option value="asc" {if $order == 'asc'}selected{/if}>возрастание</option>
        </select>
    </label>
    <input type="hidden" name="page" value="1">
    <button type="submit">Применить</button>
</form>

{if $posts|@count === 0}
    <p class="empty-state">В этой категории пока нет статей.</p>
{else}
    <div class="post-grid">
        {foreach $posts as $post}
            {include file="partials/post-card.tpl" post=$post}
        {/foreach}
    </div>
    {include file="partials/pagination.tpl"}
{/if}
{/block}