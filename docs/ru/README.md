# Извлечение таблиц из PDF в JSON на PHP

[English](../README.md) · **Русский**

[Установка клиента](getting-started/installation.md) · [Первая таблица](getting-started/quickstart.md) · [Запуск примеров](examples/README.md) · [API для PHP](reference/api.md) · [Частые вопросы](faq.md)

Здесь описано, как вызывать утилиты из PHP и Laravel. Если вы ещё выбираете инструмент, сначала проверьте, [подходит ли ваш PDF для извлечения таблиц](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/README.md#will-it-work-on-my-pdf).

## Руководства по PHP

| Задача | Что прочитать |
|---|---|
| Выбрать метод или язык распознавания | [Извлечение таблиц](guides/extraction.md) |
| Сохранить файл или передать его в следующий вызов | [Результаты и очистка](reference/results.md#сохранение-файла) |
| Сверить значение с исходным PDF | [Чтение отладочного отчёта](reference/debug-report.md) · [Проверка одной ячейки](examples/README.md#проверка-одной-ячейки) |
| Импортировать строки или записать CSV | [Проверка и экспорт таблиц](guides/exporting-tables.md) |
| Развернуть клиент | [Laravel](integration/laravel.md) · [Docker](integration/docker.md) · [Эксплуатация и очереди](integration/production.md) |

## Справочник по PHP

- [Сигнатуры и параметры](reference/api.md) · [Таблица операций](reference/api.md#таблица-операций) · [Структура массивов](reference/api.md#структура-массивов)
- [OperationResult](reference/results.md) · [Ошибки и таймауты](reference/error-codes.md) · [Совместимость](reference/compatibility.md)
- [Разработка и тесты](development/README.md)

## Документация нативных утилит на английском языке

- [Этапы извлечения](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/guides/how-it-works.md) · [Визуальная диагностика](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/guides/visual-debugging.md) · [Частые вопросы об утилитах](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/faq.md)
- [Таблицы в JSON и нумерация страниц](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/json-output.md) · [Отладочные файлы и поля отчёта](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/debug-report.md) · [Протокол JSON](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/json-protocol.md)
