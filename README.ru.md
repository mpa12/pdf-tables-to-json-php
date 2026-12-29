# pdf-tables-to-json для PHP

[English](README.md) · **Русский**

[![Покрытие строк кода](https://raw.githubusercontent.com/mpa12/pdf-tables-to-json-php/coverage-badge/coverage.svg)](docs/ru/development/README.md#покрытие-строк-кода)

Извлекайте таблицы из сканов и PDF с текстовым слоем в PHP или Laravel. Клиент запускает
[девять локальных утилит](https://github.com/mpa12/pdf-tables-to-json) и возвращает строки таблиц в виде массивов текстовых значений.
Лучше всего подходят таблицы с видимыми границами ячеек. Таблицы без границ программа может пропустить.

[Первая таблица](docs/ru/getting-started/quickstart.md) · [От скана до JSON](docs/ru/examples/README.md) · [API для PHP](docs/ru/reference/api.md) · [Laravel](docs/ru/integration/laravel.md) · [Вся документация](docs/ru/README.md)

## Установка

Для установки нужны PHP 8.3 или новее и Composer:

```sh
composer require mpa12/pdf-tables-to-json
```

Отдельно [установите нативные утилиты](docs/ru/getting-started/installation.md) в той же среде, где работает PHP. Клиент запускает локальные процессы, поэтому PHP и утилитам нужна общая файловая система. От имени пользователя, который обрабатывает PDF, создайте закрытый рабочий каталог с правом записи за пределами корневого каталога сайта:

```sh
mkdir -p -m 700 /var/tmp/pdf-tools
```

## Извлечение таблиц

Подключите автозагрузчик Composer. В примере укажите каталог с утилитами и путь к своему PDF:

```php
use Mpa12\PdfTablesToJson\PdfTablesToJson;

$pdf = new PdfTablesToJson('/usr/bin', '/var/tmp/pdf-tools', timeout: 300);
$result = $pdf->extractTables('/data/input.pdf', workers: 2);
try {
    $tables = $result->data();
} finally {
    $result->cleanup();
}
```

После очистки массив `$tables` остаётся доступным. Если нужен временный файл, скопируйте его до очистки. Файлы, для которых вы [явно указали путь](docs/ru/reference/results.md#сохранение-файла), сохраняются.

## Документация

- [Методы и параметры](docs/ru/reference/api.md) · [Результаты и файлы](docs/ru/reference/results.md) · [Ошибки и таймауты](docs/ru/reference/error-codes.md)
- [Запуск примеров](docs/ru/examples/README.md) · [Экспорт в CSV](docs/ru/guides/exporting-tables.md#сохранение-в-csv) · [Чтение отладочного отчёта](docs/ru/reference/debug-report.md)
- [Laravel](docs/ru/integration/laravel.md) · [Docker](docs/ru/integration/docker.md) · [Эксплуатация и очереди](docs/ru/integration/production.md)
- [Совместимость](docs/ru/reference/compatibility.md) · [Частые вопросы](docs/ru/faq.md) · [Разработка и тесты](docs/ru/development/README.md)
