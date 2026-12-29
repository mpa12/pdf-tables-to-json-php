# Запуск примеров на PHP

[English](../../examples/README.md) · **Русский**

В корне PHP-репозитория выполните `composer install` и [установите нативные утилиты](../getting-started/installation.md). Задайте пути в командной оболочке. Скрипты используют [client.php](../../examples/client.php) и не загружают Laravel или `.env`.

```sh
export PDF_TOOLS_BINARY_DIRECTORY=/usr/bin
export PDF_TOOLS_WORKSPACE_DIRECTORY="$(mktemp -d)"
php docs/examples/extract.php docs/examples/stock.pdf
php docs/examples/debug.php docs/examples/stock.pdf
php docs/examples/export-csv.php docs/examples/stock.pdf
```

| Скрипт | Результат |
|---|---|
| [extract.php](../../examples/extract.php) | Выводит в stdout таблицы в формате JSON без локальных путей. |
| [debug.php](../../examples/debug.php) | В терминале показывает пути и ждёт нажатия Enter перед очисткой. В неинтерактивном режиме выводит полный отчёт в stdout. Чтобы сохранить отчёт, перенаправьте вывод в **новый файл с ограниченным доступом**. |
| [export-csv.php](../../examples/export-csv.php) | Записывает [CSV](../guides/exporting-tables.md) с номерами страницы и таблицы в начале каждой строки. |
| [batch-processing.php](../../examples/batch-processing.php) | На каждый успешно обработанный PDF выводит строку JSON с именем файла и таблицами. Ошибки выводит в stderr. Если хотя бы один файл обработать не удалось, код завершения равен 1. |

```sh
php docs/examples/batch-processing.php /data/reports
```

Используйте доверенный каталог с PDF. При пакетной обработке скрипт пропускает символические ссылки и подкаталоги, а перед переходом к следующему файлу удаляет временные файлы предыдущего. Порядок обхода зависит от файловой системы. Если вы перенаправили вывод, проверьте код завершения, прежде чем использовать результат. В конце удалите пустой рабочий каталог командой `rmdir "$PDF_TOOLS_WORKSPACE_DIRECTORY"`.

## От скана до значения в JSON

[Скачать скан](../../examples/stock.pdf) · [Итоговый PDF](../../examples/19_final_result.pdf) · [Таблица в JSON](../../examples/20_result.json) · [Полный отладочный отчёт](../../examples/report.json)

Сколько ручек на складе? Правильный ответ — **360**, а не 36. Чтобы проверить такое значение, сначала посмотрите, где проходят границы столбцов, а затем проверьте, какой текст прочитала программа.

Запустите [скрипт из быстрого старта](../getting-started/quickstart.md#вывод-таблиц) для `stock.pdf`. Это искусственно созданный одностраничный скан с одной таблицей без текстового слоя. Ниже показаны исходная страница и файлы, полученные при отладке.

| Исходный скан | Найденные ячейки (`11_table_cells.pdf`) |
|---|---|
| ![Складская таблица со столбцами Item, Boxes и Units](../../assets/stock.png) | ![Четыре строки и три столбца, в ячейке R3C3 значение 360](../../assets/cells.png) |

Если записать результат в `$tables = $result->data()`, число коробок будет в `$tables[0]['table'][2][1]`, а число ручек — в `$tables[0]['table'][2][2]`.

| Итоговый PDF (`artifacts()['pdf']`) | Строки результата |
|---|---|
| ![Восстановленная сетка таблицы: в строке Pens указаны 36 коробок и 360 ручек](../../assets/result.png) | `Item` · `Boxes` · `Units`<br>`Folders` · `24` · `120`<br>`Pens` · `36` · `360`<br>`Clips` · `48` · `960` |

На этом скане после вызовов `extractTables()` и `extractTablesDebug()` метод `data()` вернул один и тот же [ожидаемый массив](../../examples/20_result.json).

## Проверка одной ячейки

Пример находит ячейку `R3C3` в [образце отчёта](../../examples/report.json) и по [индексам экспорта](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/debug-report.md#from-a-source-page-to-a-value) получает её значение из `data()`.

[Настройте клиент](../getting-started/quickstart.md#вывод-таблиц) и положите `stock.pdf` рядом со скриптом:

```php
$result = $pdf->extractTablesDebug(__DIR__.'/stock.pdf');
try {
    $report = json_decode(file_get_contents($result->artifacts()['report']), true, flags: JSON_THROW_ON_ERROR);
    $table = $report['pages'][0]['tables'][0];
    foreach ($table['cells'] as $cell) {
        if ($cell['id'] !== 'R3C3' || $cell['exportPosition'] === null) {
            continue;
        }
        [$row, $column] = $cell['exportPosition'];
        $value = $result->data()[$table['exportIndex']]['table'][$row][$column];
        printf("%s: %s → %s\n", $cell['id'], $cell['finalText'], $value);
    }
} finally {
    $result->cleanup();
}
```

Скрипт выведет `R3C3: 360 → 360`. Совпадение означает, что значение попало в JSON без изменений. Оно не подтверждает точность распознавания. Сверьте число с исходным сканом.

Для другого PDF [сопоставьте таблицы с исходными страницами](../reference/debug-report.md#сопоставление-таблиц-с-исходными-страницами). Если результат расходится со сканом, воспользуйтесь [руководством по диагностике](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/guides/visual-debugging.md) до вызова `cleanup()`.

В примере использованы синтетические данные. Не публикуйте отчёты по конфиденциальным документам.

[Оглавление](../README.md) · [Чтение отладочного отчёта в PHP](../reference/debug-report.md)
