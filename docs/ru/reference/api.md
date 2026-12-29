# API для PHP и контракт с утилитами

[English](../../reference/api.md) · **Русский**

[Сигнатуры](#сигнатуры-публичных-методов) · [Параметры](#допустимые-значения) · [Таблица операций](#таблица-операций) · [Структура массивов](#структура-массивов) · [Инварианты](#инварианты) · [Тесты](../development/README.md#карта-исходного-кода-и-тестов)

## Сигнатуры публичных методов

Пространство имён клиента — `Mpa12\PdfTablesToJson`. Все девять методов принимают путь к доступному для чтения PDF и возвращают `OperationResult`. Чтобы пропустить необязательные параметры, используйте именованные аргументы.

### [PdfTablesToJson](../../../src/PdfTablesToJson.php)

```php
public function __construct(string $binaryDirectory, string $workspaceDirectory, float $timeout = 300)

public function extractTables(string $input, int $workers = 2): OperationResult
public function extractTablesDebug(string $input, string $textMode = 'auto'): OperationResult
public function extractTablesFromTextLayer(string $input, ?string $output = null): OperationResult
public function enhanceContrast(string $input, ?string $output = null, int $threshold = 180): OperationResult
public function denoise(string $input, ?string $output = null, int $maxArea = 4, int $threshold = 245): OperationResult
public function deskew(string $input, ?string $output = null): OperationResult
public function highlightLines(string $input, ?string $output = null): OperationResult
public function filterTablePages(string $input, ?string $output = null): OperationResult
public function addTextLayer(string $input, ?string $output = null, string $languages = 'rus+eng'): OperationResult
```

[Фасад Laravel](../integration/laravel.md#вызов-через-фасад) передаёт те же девять вызовов зарегистрированному клиенту. Отдельных параметров у фасада нет.

### [OperationResult](../../../src/OperationResult.php)

Результат создаёт клиент. Конструктор и класс `Workspace` предназначены для внутреннего использования.

```php
public function data(): array
public function artifacts(): array
public function hasTables(): ?bool
public function outputPath(): ?string
public function workspaceDirectory(): string
public function toArray(): array
public function jsonSerialize(): array
public function toJson(int $flags = 0): string
public function cleanup(): void
```

### [Exception\OperationException](../../../src/Exception/OperationException.php)

Класс наследует `RuntimeException`. В качестве операции указано **имя исполняемого файла**, а не метода PHP. [Код ошибки](error-codes.md#диагностика-по-errorcode) доступен через `$e->errorCode`, а не `$e->getCode()`.

```php
public function __construct(
    public readonly string $operation,
    public readonly string $errorCode,
    string $message,
    public readonly string $stdout = '',
    public readonly string $stderr = '',
    public readonly ?int $exitCode = null,
    ?\Throwable $previous = null,
)
```

## Допустимые значения

| Аргумент | Что проверяет PHP |
|---|---|
| `timeout` | Положительное конечное число секунд на вызов |
| `workers` | От 1 до 32 на вызов. Учитывайте [число одновременных заданий в очереди](../integration/production.md#расчёт-времени-и-памяти) |
| `textMode` | `auto` или `native`, только для отладки |
| `threshold` | 0–255 для `enhanceContrast()`, 1–255 для `denoise()` |
| `maxArea` | 1–1000 для `denoise()` |
| `languages` | Имена моделей через `+`. Допустимы только латинские буквы ASCII, цифры и знак подчёркивания. Установите все модели на узле обработки. |
| `output` | `null` для временного файла или [новый путь для сохранения](results.md#сохранение-файла) |

## Таблица операций

Для каждого метода указаны исполняемый файл и ключи массива `artifacts()`. В двух последних столбцах показано, что возвращают методы PHP при работе с [совместимыми утилитами](compatibility.md). Поля запроса и структура ответа описаны в [протоколе JSON](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/json-protocol.md).

| Метод PHP | Исполняемый файл | Ключи `options` от PHP | Ключи и содержимое файлов | `data()` | `hasTables()` |
|---|---|---|---|---|---|
| `extractTables` | `pdf_extract_tables` | `workers` | `output` — JSON | Таблицы | Есть данные |
| `extractTablesDebug` | `pdf_extract_tables_debug` | `textMode` | `report` — отчёт JSON, `pdf` — итоговый PDF, `json` — таблицы в JSON | Таблицы | Отобрана хотя бы одна страница |
| `extractTablesFromTextLayer` | `pdf_extract_tables_from_text_layer` | — | `output` — JSON | Таблицы | Есть данные |
| `enhanceContrast` | `pdf_enhance_contrast` | `threshold` | `output` — PDF | `[]` | `null` |
| `denoise` | `pdf_denoise` | `maxArea`, `threshold` | `output` — PDF | `[]` | `null` |
| `deskew` | `pdf_deskew` | — | `output` — PDF | `[]` | `null` |
| `highlightLines` | `pdf_highlight_lines` | — | `output` — PDF | `[]` | `null` |
| `filterTablePages` | `pdf_filter_table_pages` | — | `output` — PDF, только если отобрана хотя бы одна страница | `[]` | Отобрана хотя бы одна страница |
| `addTextLayer` | `pdf_add_text_layer` | `languages` | `output` — PDF | `[]` | `null` |

Методы `extractTables()` и `extractTablesDebug()` не принимают `output`. Чтобы сохранить файлы, скопируйте их до очистки.

## Структура массивов

Типы результатов `data()` и `toArray()` в нотации PHPDoc при работе с нативными утилитами:

```php
/**
 * @phpstan-type TableEntry array{page: positive-int, table: list<list<string>>}
 * @phpstan-type Tables list<TableEntry>
 * @phpstan-type Success array{
 *     protocolVersion: 1,
 *     status: 'ok',
 *     data?: Tables,
 *     artifacts: array<string, string>,
 *     hasTables?: bool
 * }
 */
```

- `data()` возвращает `Tables`. Если поле `data` отсутствует или пусто, результат одинаковый: `[]`. Различить эти случаи можно с помощью `array_key_exists('data', $result->toArray())`.
- `artifacts()` возвращает ассоциативный массив `artifacts` из `Success`. Значения — канонические абсолютные пути. `jsonSerialize()` преобразует в объект только этот массив, поэтому для пустого массива файлов `toJson()` выводит `{}`. Если поля `hasTables` нет, только метод чтения возвращает `null`.
- Клиент возвращает таблицы без преобразований. Нумерацию страниц, порядок и объединение ячеек см. в [справочнике по формату JSON](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/json-output.md).

Эти типы описывают результат работы утилит. PHP-клиент проверяет структуру ответа, обязательные для операции поля и пути к файлам, но **не проверяет** каждую ячейку, строку или номер страницы. Для быстрого извлечения и экспорта из текстового слоя обязательно поле `data`. Поле `hasTables` и путь к JSON без явно заданного назначения для этих вызовов не обязательны. При работе с другими адаптерами учитывайте, что методы чтения могут вернуть null.

## Инварианты

1. **Запуск.** PHP находит утилиту по фиксированному имени в заданном каталоге и запускает её без командной оболочки.
2. **Ответ.** Клиент сверяет код завершения с [ответом утилиты](https://github.com/mpa12/pdf-tables-to-json/blob/c6a1d7bf209800122b5d041dd2eda60e279990ba/docs/reference/json-protocol.md#response). Если формат ответа неверен или данные противоречат друг другу, клиент выбрасывает `OperationException` со значением `invalid_response` в поле `errorCode`.
3. **Пустые результаты.** Если `filterTablePages()` не отобрал страниц (`false`), выходного файла нет. В режиме отладки клиент всегда получает три файла. При `false` в этом режиме обязательно `data: []`, но и при `true` возможен `[]`. Перед импортом проверьте `data()`.
4. **Пути.** Каждый файл результата должен быть доступен для чтения и находиться в рабочем каталоге вызова либо точно по указанному выходному пути. Этот путь должен отличаться от входного и находиться за пределами всего рабочего каталога. Родительский каталог должен быть доступен для записи. Утилиты не перезаписывают существующие файлы.
5. **Срок хранения.** После успешного вызова используйте `try`/`finally` и вызывайте `cleanup()` для каждого результата. Повторная очистка безопасна. Файлы по явно указанным путям сохраняются. При ошибке клиент пытается удалить рабочий каталог до того, как выбросит исключение. Деструктор очистку не выполняет.
6. **Ошибки.** Неверные настройки конструктора и значения параметров приводят к `InvalidArgumentException`. Ошибки выполнения, включая проверку путей, приводят к `OperationException`. Не передавайте внешним пользователям содержимое диагностических потоков и локальные пути.

[Оглавление](../README.md) · [Результаты и файлы](results.md) · [Изменение контракта](../development/README.md#изменение-контракта)
