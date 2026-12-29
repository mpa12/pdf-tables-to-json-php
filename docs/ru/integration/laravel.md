# Laravel

[English](../../integration/laravel.md) · **Русский**

[Установите PHP-пакет и нативные утилиты](../getting-started/installation.md) на каждом узле, где обрабатываются PDF. Laravel автоматически обнаруживает `PdfToolsServiceProvider` и регистрирует PHP-клиент как singleton.

## Настройка обработчика очереди

Если утилиты установлены из пакета Debian, задайте в `.env` приложения следующие переменные:

```dotenv
PDF_TOOLS_BINARY_DIRECTORY=/usr/bin
PDF_TOOLS_WORKSPACE_DIRECTORY=/var/tmp/pdf-tools
PDF_TOOLS_TIMEOUT=300
```

По умолчанию клиент использует `/usr/local/bin`, `storage_path('app/pdf-tools')` и таймаут 300 секунд. Создайте рабочий каталог до первого обращения к клиенту. Проверьте право на запись от имени обработчика очереди, а не только пользователя, который развёртывает приложение.

Чтобы изменить значения по умолчанию, опубликуйте [файл конфигурации](../../../config/pdf-tools.php). Если используете `.env`, этот шаг можно пропустить:

```sh
php artisan vendor:publish --tag=pdf-tools-config
```

Если приложение кеширует конфигурацию, после изменений выполните `php artisan config:cache`. Перезапустите долгоживущие обработчики: клиент читает конфигурацию один раз, когда Laravel впервые создаёт его экземпляр.

## Внедрение клиента в задание

Передайте путь к файлу, который обработчик может прочитать. Laravel подставит клиент в `handle()`. Задайте [таймаут задания](../reference/error-codes.md#настройка-таймаута-обработчика) с запасом на всё время обработки.

```php
use Mpa12\PdfTablesToJson\PdfTablesToJson;

class ImportTables implements \Illuminate\Contracts\Queue\ShouldQueue
{
    public function __construct(public string $path) {}

    public function handle(PdfTablesToJson $pdf): void
    {
        $result = $pdf->extractTables($this->path);
        try {
            foreach ($result->data() as $entry) {
                // Store $entry['page'] and $entry['table'] in your application.
            }
        } finally {
            $result->cleanup();
        }
    }
}
```

## Вызов через фасад

Фасад находится в пространстве имён `Laravel`. Задайте ему псевдоним, чтобы не путать с классом клиента.

```php
use Mpa12\PdfTablesToJson\Laravel\PdfTablesToJson as PdfTools;

$result = PdfTools::extractTables('/data/report.pdf', workers: 2);
try {
    $tables = $result->data();
} finally {
    $result->cleanup();
}
```

[Оглавление](../README.md) · [Эксплуатация и очереди](production.md#обработчики-очереди)
