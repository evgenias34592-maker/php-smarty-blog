{if $pagination.totalPages > 1}
<nav class="pagination" aria-label="Страницы">
    {if $pagination.currentPage > 1}
        <a href="{$category_path|escape:'html'}?page={$pagination.currentPage - 1}&amp;sort={$sort|escape:'url'}&amp;order={$order|escape:'url'}">← Назад</a>
    {/if}
    <span class="pagination__info">
        Страница {$pagination.currentPage|escape} из {$pagination.totalPages|escape}
    </span>
    {if $pagination.currentPage < $pagination.totalPages}
        <a href="{$category_path|escape:'html'}?page={$pagination.currentPage + 1}&amp;sort={$sort|escape:'url'}&amp;order={$order|escape:'url'}">Вперёд →</a>
    {/if}
</nav>
{/if}