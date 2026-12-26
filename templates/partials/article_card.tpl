<article class="card">
    {{if $article.image_path}}
        <a class="card__image-link" href="/article/{{$article.slug|escape}}">
            <img class="card__image" src="{{$article.image_path|escape}}" alt="{{$article.title|escape}}">
        </a>
    {{/if}}
    <h3 class="card__title">
        <a href="/article/{{$article.slug|escape}}">{{$article.title|escape}}</a>
    </h3>
    <time class="card__date" datetime="{{$article.published_at|escape}}">{{$article.published_at|date_format:'%B %e, %Y'|escape}}</time>
    {{if $article.description}}
        <p class="card__excerpt">{{$article.description|escape}}</p>
    {{/if}}
    <a class="card__more" href="/article/{{$article.slug|escape}}">Continue Reading</a>
</article>
