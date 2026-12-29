# Выбор метода извлечения в PHP

[English](../../guides/extraction.md) · **Русский**

Используйте [настроенный клиент](../getting-started/quickstart.md#вывод-таблиц). Каждый вызов возвращает [OperationResult](../reference/results.md). Правила распознавания описаны в документации утилит: [режимы работы с текстом](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/cli.md#text-modes) и [текстовый слой](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/guides/text-layer.md).

| Задача | Вызов в PHP | Как получить результат |
|---|---|---|
| Извлечь таблицы | `$pdf->extractTables($input, workers: 2)` | `data()` |
| Экспортировать существующий текст без OCR | `$pdf->extractTablesFromTextLayer($input)` | `data()` или `outputPath()` |
| Проверить существующий текст в режиме отладки | `$pdf->extractTablesDebug($input, textMode: 'native')` | `data()` и `artifacts()` |
| Сохранить PDF с возможностью поиска | `$pdf->addTextLayer($input, languages: 'eng')` | `outputPath()` |

## Экспорт без OCR

Укажите новое имя файла в существующем каталоге. После очистки файл JSON сохранится.

```php
$result = $pdf->extractTablesFromTextLayer('/data/report.pdf', '/data/tables.json');
try {
    foreach ($result->data() as $entry) {
        printf("Page %d: %d rows\n", $entry['page'], count($entry['table']));
    }
} finally {
    $result->cleanup();
}
```

## Несколько таблиц на одной странице

Каждый элемент массива соответствует таблице, а не странице. При группировке по `page` добавляйте таблицы в массив, чтобы не перезаписать предыдущие:

```php
$result = $pdf->extractTables($input);
try {
    $byPage = [];
    foreach ($result->data() as $entry) {
        $byPage[$entry['page']][] = $entry['table'];
    }
} finally {
    $result->cleanup();
}
```

Прежде чем использовать ключи массива как номера страниц исходного PDF, проверьте [правила нумерации страниц](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/json-output.md#page-numbering) или [сопоставьте таблицы с исходными страницами](../reference/debug-report.md#сопоставление-таблиц-с-исходными-страницами).

## Поиск по тексту английского скана

[Настройте клиент](../getting-started/quickstart.md) и укажите новый путь для файла за пределами рабочего каталога:

```php
$result = $pdf->addTextLayer('/data/scan.pdf', '/data/searchable.pdf', languages: 'eng');
try {
    echo $result->outputPath(), PHP_EOL;
} finally {
    $result->cleanup();
}
```

`extractTables()` не принимает параметр языка. Чтобы передать промежуточный PDF дальше, не сохраняя его постоянно, [выполните два вызова подряд](../reference/results.md#передача-временного-файла-другой-операции).

[Оглавление](../README.md) · [Параметры методов PHP](../reference/api.md#допустимые-значения) · [Проверка и экспорт таблиц](exporting-tables.md)
