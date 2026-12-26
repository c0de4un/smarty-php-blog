<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{$pageTitle|default:'Blogs'|escape}}</title>
    <link rel="stylesheet" href="/css/app.css?v=mockup1">
</head>
<body>
    <header class="site-header">
        <div class="container">
            <a class="site-logo" href="/">Blogs</a>
        </div>
    </header>

    <main class="container site-main">
        {{block name="content"}}{{/block}}
    </main>

    <footer class="site-footer">
        <div class="container">
            <p>Copyright AICCC. All Rights Reserved.</p>
        </div>
    </footer>
</body>
</html>
