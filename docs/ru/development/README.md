# Разработка и контрактные тесты

[English](../../development/README.md) · **Русский**

Запускайте команды из корня этого репозитория. Тесты PHP подменяют нативные утилиты тестовыми программами. Исходный код утилит, модели OCR и образцы PDF не нужны.

## Локальная проверка

Для запуска нужны PHP 8.3 или новее и Composer:

```sh
composer install
composer test
composer test -- --filter test_forwards_operation_and_options
composer lint
```

`composer lint` проверяет форматирование, а `composer format` исправляет его. Если установлен Laravel, запустите `composer test:laravel`. Чтобы использовать зависимости другого приложения, укажите в `PDF_TOOLS_AUTOLOAD` путь к его `vendor/autoload.php`. Тесты всё равно проверят код из этого репозитория.

Команда `composer test -- --filter DocumentationExamplesTest` запускает четыре [PHP-скрипта](../examples/README.md) с тестовой заменой утилит. `vendor/bin/phpunit` запускает оба набора тестов. Если Laravel не установлен или система не поддерживает нужные функции управления процессами, отдельные тесты будут пропущены.

## Проверка в Docker

Образ для разработки содержит PHP 8.3 и Composer 2. Docker Compose монтирует репозиторий в `/app`. Пересобирайте образ после изменений Dockerfile. При правке исходного кода пересборка не нужна. Из корня репозитория выполните:

```sh
# On Linux, match the checkout owner's UID and GID.
export LOCAL_UID=$(id -u) LOCAL_GID=$(id -g)
docker compose build --pull
docker compose run --rm php composer install
docker compose run --rm php composer test
docker compose run --rm php composer lint
docker compose run --rm php sh docker/test-laravel.sh
```

Скрипт проверки интеграции с Laravel устанавливает Laravel 12 во временный каталог. Файлы Composer и зависимости проекта не меняются. Нативных утилит для PDF в образе нет.

## Покрытие строк кода

Бейдж в README показывает, какой процент исполняемых строк в `src/` покрывают контрактные тесты и тесты интеграции с Laravel. Код нативных утилит в расчёт не входит. После успешной проверки основной ветки GitHub Actions обновляет SVG в ветке `coverage-badge`.

Подготовьте Docker по инструкции выше и запустите оба набора тестов с Xdebug в режиме сбора покрытия:

```sh
docker compose run --rm php sh docker/test-laravel.sh --coverage
```

PHPUnit выведет сводку и сохранит отчёт в `coverage/cobertura.xml`.

## Как проходит вызов

1. [PdfTablesToJson](../../../src/PdfTablesToJson.php) проверяет параметры, находит исполняемый файл по заданному имени и проверяет пути к исходному и выходному файлам.
2. Клиент создаёт каталог со случайным именем и правами `0700`, затем записывает в него `request.json`. Symfony Process запускает утилиту без командной оболочки, передавая `--request-json` и путь к запросу.
3. Клиент проверяет код завершения, поля ответа и обязательные файлы. Каждый путь из ответа должен вести либо в рабочий каталог этого вызова, либо точно к выходному файлу, указанному при вызове.
4. [OperationResult](../../../src/OperationResult.php) даёт доступ к ответу и поручает очистку классу [Workspace](../../../src/Workspace.php). При ошибке клиент пытается удалить рабочий каталог и передаёт диагностические данные через [OperationException](../../../src/Exception/OperationException.php).

## Карта исходного кода и тестов

Начните с [таблицы операций и инвариантов](../reference/api.md#таблица-операций). В контрактных тестах клиент запускает настоящий дочерний процесс, но вместо утилиты работает [тестовый PHP-скрипт](../../../tests/fixtures/native.php). [FilesystemTestCase](../../../tests/Support/FilesystemTestCase.php) создаёт каталоги для тестов и удаляет их после каждого теста.

| Что меняете | Где смотреть | Какие тесты запустить |
|---|---|---|
| Сигнатуры методов, значения по умолчанию или передачу параметров | [PdfTablesToJson](../../../src/PdfTablesToJson.php) → `execute()` → `request.json` | [Операции](../../../tests/Integration/PdfTablesToJsonOperationsTest.php) |
| Проверку структуры ответа и обязательных файлов | `response()` → `validateOperation()` → [OperationResult](../../../src/OperationResult.php) или [OperationException](../../../src/Exception/OperationException.php) | [Протокол](../../../tests/Integration/PdfTablesToJsonProtocolTest.php) |
| Ограничения на пути к утилитам и результатам | `execute()` и `output()` → [Workspace::contains()](../../../src/Workspace.php) | [Пути](../../../tests/Integration/PdfTablesToJsonPathsTest.php) и [Протокол](../../../tests/Integration/PdfTablesToJsonProtocolTest.php) |
| Сериализацию или очистку | `OperationResult::cleanup()` и обработка ошибок в `execute()` → `Workspace::remove()` | [Результат](../../../tests/Integration/OperationResultTest.php) и [Рабочий каталог](../../../tests/Integration/WorkspaceTest.php) |
| Управление процессами | `execute()` → Symfony Process → завершение группы процессов → очистка | [Таймаут](../../../tests/Integration/PdfTablesToJsonTimeoutTest.php) |
| Получение клиента и передачу вызовов в Laravel | [Конфигурация](../../../config/pdf-tools.php) → [провайдер](../../../src/Laravel/PdfToolsServiceProvider.php) → общий экземпляр клиента ← [фасад](../../../src/Laravel/PdfTablesToJson.php) | [Интеграция с Laravel](../../../tests/Laravel/PdfToolsServiceProviderTest.php) |

## Изменение контракта

Добавьте регрессионный тест, обновите тестовый скрипт, [сигнатуры и параметры PHP](../reference/api.md) и примеры. Новые операции и параметры требуют согласованных изменений в передаче и проверке аргументов нативных утилит и в [протоколе JSON](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/json-protocol.md). Проверьте обе реализации.

Здесь описывайте интеграцию и приводите примеры на PHP. Для алгоритмов, настройки OCR и форматов файлов давайте ссылки на [документацию нативных утилит](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/README.md). В локальных примерах используйте только синтетические PDF.

## Обновление документации на двух языках

Обновляйте `README.md` и `README.ru.md` вместе. Для каждой страницы `docs/<path>.md` поддерживайте перевод в `docs/ru/<path>.md`. Сразу под заголовком ставьте ссылку на другую языковую версию. Во внутренних ссылках учитывайте язык страницы и заголовков разделов. Примеры кода должны совпадать. Используйте общие скрипты, изображения, PDF и файлы JSON.

[Документация](../README.md) · [Обзор проекта](../../../README.ru.md)
