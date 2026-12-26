{{extends file="layout.tpl"}}

{{block name="content"}}
    <div class="error-page">
        <p class="error-page__code">500</p>
        <h1 class="error-page__title">Internal Server Error</h1>
        <p class="error-page__message">Something went wrong. Please try again later.</p>
        <a class="button" href="/">Back to home</a>
    </div>
{{/block}}
