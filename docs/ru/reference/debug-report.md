# Чтение отладочного отчёта в PHP

[English](../../reference/debug-report.md) · **Русский**

## Просмотр временных файлов

[Настройте окружение для примеров](../examples/README.md) и выполните:

```sh
php docs/examples/debug.php docs/examples/stock.pdf
```

В терминале откройте файлы по указанным путям до нажатия Enter. При перенаправлении вывода скрипт записывает отчёт в stdout и сразу удаляет временные файлы. Ограничьте доступ к отчёту. В [руководстве по визуальной диагностике](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/guides/visual-debugging.md) описано, что проверять. Вместо выходного каталога CLI используйте пути, которые вернул PHP.

В приложении обращайтесь к `$result->artifacts()['report']`, а не к `outputPath()` или `toJson()`. Последний метод сериализует результат вызова PHP, а не содержимое файла. Описание полей и отладочных файлов см. в [справочнике по отчёту](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/debug-report.md).

## Сопоставление таблиц с исходными страницами

Используйте отчёт и массив таблиц **из одного вызова**. [Настройте клиент](../getting-started/quickstart.md#вывод-таблиц) и укажите путь к PDF в `$input`:

```php
$result = $pdf->extractTablesDebug($input);
try {
    $report = json_decode(file_get_contents($result->artifacts()['report']), true, flags: JSON_THROW_ON_ERROR);
    $bySourcePage = [];
    $tables = $result->data();
    foreach ($report['pages'] as $page) {
        if (! $page['kept']) {
            continue;
        }
        foreach ($page['tables'] as $table) {
            if ($table['exportIndex'] !== null) {
                $bySourcePage[$page['sourcePage']][] = $tables[$table['exportIndex']]['table'];
            }
        }
    }
} finally {
    $result->cleanup();
}
```

В массиве `$bySourcePage` таблицы сгруппированы по страницам исходного PDF. Страниц без экспортированных таблиц в нём нет. Для [складской ведомости](../examples/README.md#проверка-одной-ячейки) значение `$bySourcePage[1][0][2][2]` равно `"360"`.

[Оглавление](../README.md) · [Пример отчёта](../../examples/report.json) · [Сохранение файла](results.md#сохранение-файла)
