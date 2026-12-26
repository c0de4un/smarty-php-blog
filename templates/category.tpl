{{extends file="layout.tpl"}}

{{block name="content"}}
    <header class="category-header">
        <h1 class="page-title">{{$category.name|escape}}</h1>
        {{if $category.description}}
            <p class="category-description">{{$category.description|escape}}</p>
        {{/if}}
    </header>

    <div class="toolbar">
        <span class="toolbar__label">Sort by:</span>
        <a class="sort-link{{if $sort == 'published_at'}} is-active{{/if}}" href="/category/{{$category.slug|escape}}?sort=published_at">Newest</a>
        <a class="sort-link{{if $sort == 'views'}} is-active{{/if}}" href="/category/{{$category.slug|escape}}?sort=views">Most viewed</a>
    </div>

    {{if $articles|count == 0}}
        <p class="empty">No articles in this category yet.</p>
    {{else}}
        <div class="grid">
            {{foreach $articles as $article}}
                {{include file="partials/article_card.tpl" article=$article}}
            {{/foreach}}
        </div>

        {{if $pages > 1}}
            <nav class="pagination">
                {{for $i=1 to $pages}}
                    <a class="pagination__link{{if $i == $page}} is-active{{/if}}" href="/category/{{$category.slug|escape}}?sort={{$sort|escape}}&page={{$i}}">{{$i}}</a>
                {{/for}}
            </nav>
        {{/if}}
    {{/if}}
{{/block}}
