<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GymControl API - Swagger</title>
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css">
    <style>
        html { box-sizing: border-box; }
        *, *::before, *::after { box-sizing: inherit; }
        body { margin: 0; background: #f4f6f9; }
        .swagger-ui .topbar { background: #172033; }
        .swagger-ui .info { margin: 30px 0; }
        .swagger-ui .opblock-tag { border-bottom: 1px solid #d8dee9; }
    </style>
</head>
<body>
    <div id="swagger-ui"></div>
    <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
    <script>
        window.onload = () => SwaggerUIBundle({
            url: @json(url('/api/openapi.yaml').'?v='.filemtime(base_path('openapi.yaml'))),
            dom_id: '#swagger-ui',
            deepLinking: true,
            presets: [SwaggerUIBundle.presets.apis, SwaggerUIBundle.SwaggerUIStandalonePreset],
            layout: 'BaseLayout',
            docExpansion: 'list',
            filter: true,
            operationsSorter: 'method',
            displayRequestDuration: true,
            displayOperationId: true,
            persistAuthorization: true,
            tryItOutEnabled: true,
            defaultModelsExpandDepth: 0,
            validatorUrl: null,
        });
    </script>
</body>
</html>
