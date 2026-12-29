# Извлечение первой таблицы

[English](../../getting-started/quickstart.md) · **Русский**

Сначала [установите клиент и утилиты](installation.md). Скачайте [stock.pdf](../../examples/stock.pdf) и сохраните рядом с `vendor/`. Это одностраничный скан складской ведомости. В примере используются `/usr/bin` и `/var/tmp/pdf-tools`. Замените их на свои пути.

## Вывод таблиц

Сохраните этот код в файле `extract.php` рядом с `vendor/`:

```php
<?php

use Mpa12\PdfTablesToJson\PdfTablesToJson;

require __DIR__.'/vendor/autoload.php';

$pdf = new PdfTablesToJson(
    binaryDirectory: '/usr/bin',
    workspaceDirectory: '/var/tmp/pdf-tools',
    timeout: 300,
);

$result = $pdf->extractTables($argv[1], workers: 2);
try {
    echo json_encode($result->data(), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
} finally {
    $result->cleanup();
}
```

```sh
php extract.php stock.pdf
```

Скрипт выводит массив JSON, а не полный ответ с локальными путями. Если получили `[]`, [откройте отладочные файлы](../reference/debug-report.md#просмотр-временных-файлов). Если возникло исключение, см. [Ошибки и таймауты](../reference/error-codes.md).

## Проверка результата

Должна получиться одна таблица вместе с заголовком. В третьей строке указаны 36 коробок с ручками и 360 ручек поштучно:

```json
[
  {"page": 1, "table": [
    ["Item", "Boxes", "Units"],
    ["Folders", "24", "120"],
    ["Pens", "36", "360"],
    ["Clips", "48", "960"]
  ]}
]
```

Числа передаются как строки. До очистки вызовите `$result->data()` и сохраните массив, если он понадобится позже. В остальных руководствах используется тот же клиент `$pdf`.

[Оглавление](../README.md) · [Запуск скриптов из репозитория](../examples/README.md) · [Выбор метода извлечения](../guides/extraction.md)
