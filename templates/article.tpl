{{extends file="layout.tpl"}}

{{block name="content"}}
    <article class="article">
        {{if $article.image_path}}
            <img class="article__image" src="{{$article.image_path|escape}}" alt="{{$article.title|escape}}">
        {{/if}}

        <h1 class="page-title">{{$article.title|escape}}</h1>

        <div class="article__meta">
            <time datetime="{{$article.published_at|escape}}">{{$article.published_at|date_format:'%B %e, %Y'|escape}}</time>
            <span class="article__views">{{$article.views|escape}} views</span>
        </div>

        {{if $article.description}}
            <p class="article__lead">{{$article.description|escape}}</p>
        {{/if}}

        <div class="article__content">
            {{$article.content|escape|nl2br}}
        </div>
    </article>

    {{if $similar|count > 0}}
        <section class="similar">
            <div class="category-section__header">
                <h2 class="category-section__title">Similar posts</h2>
            </div>
            <div class="grid">
                {{foreach $similar as $article}}
                    {{include file="partials/article_card.tpl" article=$article}}
                {{/foreach}}
            </div>
        </section>
    {{/if}}
{{/block}}
