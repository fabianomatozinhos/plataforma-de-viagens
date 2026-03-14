<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Infrastructure\Broker\RabbitMqEventConsumer;
use OpenApi\Generator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('docs:generate', function (): void {
    $openapi = Generator::scan([
        app_path('OpenApi'),
        app_path('Http/Controllers/Api'),
    ]);

    $targetDir = storage_path('api-docs');
    $targetPath = $targetDir.'/openapi.json';

    if (! is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    file_put_contents($targetPath, $openapi->toJson(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    $this->info('Documentacao OpenAPI gerada em: '.$targetPath);
})->purpose('Gerar documentacao OpenAPI (Swagger) da API');

Artisan::command('broker:consume {--limit=0}', function (): void {
    app(RabbitMqEventConsumer::class)->consume((int) $this->option('limit'));
})->purpose('Consumir eventos do broker RabbitMQ para processamento local');
