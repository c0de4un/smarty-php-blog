{{extends file="layout.tpl"}}

{{block name="content"}}
    {{if $sections|count == 0}}
        <p class="empty">No posts yet.</p>
    {{else}}
        {{foreach $sections as $section}}
            <section class="category-section">
                <div class="category-section__header">
                    <h2 class="category-section__title">{{$section.name|escape}}</h2>
                    <a class="view-all" href="/category/{{$section.slug|escape}}">View All</a>
                </div>
                <div class="grid">
                    {{foreach $section.articles as $article}}
                        {{include file="partials/article_card.tpl" article=$article}}
                    {{/foreach}}
                </div>
            </section>
        {{/foreach}}
    {{/if}}
{{/block}}
