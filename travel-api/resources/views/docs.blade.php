<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Corporate Travel API Docs</title>
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css" />
    <style>
        body {
            margin: 0;
            background: #f3f5f7;
        }

        .topbar {
            background: #0f172a;
            color: #fff;
            padding: 12px 20px;
            font-family: Arial, sans-serif;
            font-weight: 600;
            letter-spacing: 0.2px;
        }
    </style>
</head>
<body>
    <div class="topbar">Corporate Travel API - Swagger</div>
    <div id="swagger-ui"></div>

    <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
    <script>
        window.ui = SwaggerUIBundle({
            url: '/docs/openapi.json',
            dom_id: '#swagger-ui',
            deepLinking: true,
            docExpansion: 'none',
            persistAuthorization: true,
        });
    </script>
</body>
</html>
