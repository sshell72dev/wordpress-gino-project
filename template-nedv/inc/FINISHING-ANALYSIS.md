# Анализ функционала получения типов отделки (finishing)

## Найденные места использования `WHERE pm.meta_key = 'finishing'`

### 1. `template-nedv/filters/home-filter/home-filter.php` (строки 115-148)

**Контекст:** Функция `get_dynamic_filter_data()` для главной страницы

**Особенности:**

- ❌ НЕ фильтрует по `property_type` (получает все типы недвижимости)
- ✅ Использует `sanitize_title()` для значений
- ✅ Использует ключ `type` в результате (вместо `label`)
- ✅ Имеет fallback значения
- ❌ НЕ считает количество записей (COUNT)
- ⚠️ Использует `$wpdb->prepare()` но без параметров (избыточно)

**SQL структура:**

```sql
SELECT DISTINCT pm.meta_value as value
FROM wp_postmeta pm
INNER JOIN wp_posts p ON pm.post_id = p.ID
WHERE pm.meta_key = 'finishing'
AND p.post_type = 'property'
AND p.post_status = 'publish'
AND pm.meta_value != ''
ORDER BY pm.meta_value
```

**Метки:**

```php
$finishing_labels = [
    'clean' => 'Чистовая',
    'euro' => 'Евро',
    'furnished' => 'Чистовая с мебелью',
    'clean-furnished' => 'Чистовая с мебелью',
    'pre-clean' => 'Предчистовая',
    'standard' => 'Стандарт',
    'unfinished' => 'Без отделки',
    'all' => 'С отделкой, Под отделку',
    'none' => 'Без отделки'
];
```

---

### 2. `template-nedv/filters/doma-filter/doma-ajax-handler.php` (строки 126-160)

**Контекст:** Функция `nedv_doma_get_filter_data()` для AJAX фильтра домов

**Особенности:**

- ✅ Фильтрует по нескольким типам: `t.slug IN ('doma', 'taunhausy', 'poselki', 'usadby')`
- ✅ Использует JOIN с `term_relationships` для фильтрации
- ✅ Считает количество: `COUNT(*) as count`
- ✅ Использует ключ `label` в результате
- ❌ НЕ имеет fallback значений

**SQL структура:**

```sql
SELECT DISTINCT pm.meta_value as value, COUNT(*) as count
FROM wp_postmeta pm
INNER JOIN wp_posts p ON pm.post_id = p.ID
INNER JOIN wp_term_relationships tr ON p.ID = tr.object_id
INNER JOIN wp_term_taxonomy tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
INNER JOIN wp_terms t ON tt.term_id = t.term_id
WHERE pm.meta_key = 'finishing'
AND p.post_type = 'property'
AND p.post_status = 'publish'
AND tt.taxonomy = 'property_type'
AND t.slug IN ('doma', 'taunhausy', 'poselki', 'usadby')
AND pm.meta_value != ''
GROUP BY pm.meta_value
ORDER BY pm.meta_value
```

**Метки:**

```php
$finishing_labels = [
    'clean' => 'Чистовая',
    'euro' => 'Евро',
    'furnished' => 'Чистовая с мебелью',
    'standard' => 'Стандарт',
    'pre-clean' => 'Предчистовая',
    'unfinished' => 'Без отделки',
    'mixed' => 'С отделкой, Под отделку'  // Отличие: 'mixed' вместо 'all'
];
```

---

### 3. `template-nedv/kvartiry.php` (строки 111-139)

**Контекст:** Функция `get_filter_data_for_template()` для шаблона квартир

**Особенности:**

- ✅ Фильтрует по одному типу через EXISTS подзапрос
- ✅ Использует `$wpdb->prepare()` с параметром `$current_property_type`
- ✅ Считает количество: `COUNT(DISTINCT p.ID) as count`
- ✅ Использует ключ `label` в результате
- ❌ НЕ имеет fallback значений
- ⚠️ Меньший набор меток (только 4 значения)

**SQL структура:**

```sql
SELECT pm.meta_value, COUNT(DISTINCT p.ID) as count
FROM wp_postmeta pm
INNER JOIN wp_posts p ON pm.post_id = p.ID
WHERE pm.meta_key = 'finishing'
AND p.post_type = 'property'
AND p.post_status = 'publish'
AND pm.meta_value != ''
AND EXISTS (
    SELECT 1
    FROM wp_term_relationships tr
    INNER JOIN wp_term_taxonomy tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
    INNER JOIN wp_terms t ON tt.term_id = t.term_id
    WHERE tr.object_id = p.ID
    AND tt.taxonomy = 'property_type'
    AND t.slug = %s
)
GROUP BY pm.meta_value
ORDER BY pm.meta_value
```

**Метки:**

```php
$finishing_labels = [
    'clean' => 'Чистовая',
    'euro' => 'Евро',
    'furnished' => 'Чистовая с мебелью',
    'standard' => 'Стандарт'
    // Отличие: только 4 метки, нет 'pre-clean', 'unfinished', 'all', 'mixed'
];
```

---

### 4. `kvartiry/inc/kvartiry-functions.php` (строки 108-142)

**Контекст:** Функция `nedv_get_filter_data_for_template()` для модуля квартир

**Особенности:**

- ✅ Фильтрует по одному типу через JOIN
- ✅ Использует `$wpdb->prepare()` с параметром `$current_property_type`
- ✅ Считает количество: `COUNT(*) as count`
- ✅ Использует ключ `label` в результате
- ❌ НЕ имеет fallback значений
- ✅ Полный набор меток

**SQL структура:**

```sql
SELECT DISTINCT pm.meta_value as finishing, COUNT(*) as count
FROM wp_postmeta pm
INNER JOIN wp_posts p ON pm.post_id = p.ID
INNER JOIN wp_term_relationships tr ON p.ID = tr.object_id
INNER JOIN wp_term_taxonomy tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
INNER JOIN wp_terms t ON tt.term_id = t.term_id
WHERE pm.meta_key = 'finishing'
AND p.post_type = 'property'
AND p.post_status = 'publish'
AND pm.meta_value != ''
AND tt.taxonomy = 'property_type'
AND t.slug = %s
GROUP BY pm.meta_value
ORDER BY pm.meta_value
```

**Метки:**

```php
$finishing_labels = [
    'euro' => 'Евро',
    'standard' => 'Стандарт',
    'furnished' => 'Чистовая с мебелью',
    'clean' => 'Чистовая',
    'pre-clean' => 'Предчистовая',
    'unfinished' => 'Без отделки'
];
```

---

## Сходства

1. ✅ Все используют `WHERE pm.meta_key = 'finishing'`
2. ✅ Все фильтруют по `post_type = 'property'` и `post_status = 'publish'`
3. ✅ Все проверяют `pm.meta_value != ''`
4. ✅ Все используют маппинг labels для перевода значений на русский
5. ✅ Все возвращают массив с `value` и `type`/`label`
6. ✅ Все сортируют по `pm.meta_value`

## Различия

| Параметр                | home-filter.php | doma-ajax-handler.php | kvartiry.php       | kvartiry-functions.php |
| ----------------------- | --------------- | --------------------- | ------------------ | ---------------------- |
| Фильтр по property_type | ❌ Нет          | ✅ Массив типов       | ✅ Один тип        | ✅ Один тип            |
| Метод фильтрации        | -               | JOIN                  | EXISTS             | JOIN                   |
| Подсчет количества      | ❌              | ✅ COUNT(\*)          | ✅ COUNT(DISTINCT) | ✅ COUNT(\*)           |
| Ключ результата         | `type`          | `label`               | `label`            | `label`                |
| Fallback значения       | ✅              | ❌                    | ❌                 | ❌                     |
| sanitize_title          | ✅              | ❌                    | ❌                 | ❌                     |
| Количество меток        | 9               | 7                     | 4                  | 6                      |

## Вывод: можно ли объединить?

**✅ ДА, можно и нужно объединить!**

Все реализации выполняют одну и ту же задачу - получение типов отделки из базы данных с разными параметрами фильтрации. Различия минимальны и могут быть параметризованы.

## Решение

Создана универсальная функция `nedv_get_finishing_types()` в файле `template-nedv/inc/finishing-functions.php`, которая:

1. ✅ Поддерживает фильтрацию по одному типу, нескольким типам или без фильтрации
2. ✅ Опционально считает количество записей
3. ✅ Опционально использует fallback значения
4. ✅ Поддерживает разные ключи результата (`type` или `label`)
5. ✅ Опционально применяет `sanitize_title()` к значениям
6. ✅ Позволяет переопределять стандартные метки
7. ✅ Использует единый набор меток по умолчанию

## Примеры использования

### Пример 1: Как в home-filter.php (все типы, без подсчета, с fallback)

```php
$finishing_types = nedv_get_finishing_types([
    'property_type_slug' => null,
    'include_count' => false,
    'use_fallback' => true,
    'output_key' => 'type',
    'sanitize_value' => true
]);
```

### Пример 2: Как в doma-ajax-handler.php (несколько типов, с подсчетом)

```php
$finishing_types = nedv_get_finishing_types([
    'property_type_slug' => ['doma', 'taunhausy', 'poselki', 'usadby'],
    'include_count' => true,
    'output_key' => 'label'
]);
```

### Пример 3: Как в kvartiry.php (один тип, с подсчетом)

```php
$finishing_types = nedv_get_finishing_types([
    'property_type_slug' => $current_property_type,
    'include_count' => true,
    'output_key' => 'label'
]);
```

### Пример 4: С кастомным порядком сортировки

```php
// Задаем свой порядок отображения
$finishing_types = nedv_get_finishing_types([
    'property_type_slug' => 'kvartiry',
    'include_count' => true,
    'sort_order' => ['euro', 'standard', 'clean', 'furnished', 'pre-clean', 'unfinished']
    // Результат будет отсортирован в указанном порядке, а не по алфавиту
]);
```

## Управление порядком элементов

**✅ ДА, можно менять местами названия!**

Добавлен параметр `sort_order` для управления порядком отображения элементов:

- **По умолчанию** (`sort_order = null`): сортировка по алфавиту (как в БД)
- **С кастомным порядком** (`sort_order = ['euro', 'standard', ...]`): элементы будут отсортированы в указанном порядке

**Пример:**

```php
$finishing_types = nedv_get_finishing_types([
    'sort_order' => [
        'all',           // С отделкой, Под отделку - первым
        'euro',         // Евро - вторым
        'standard',     // Стандарт - третьим
        'clean',        // Чистовая - четвертым
        'furnished',    // Чистовая с мебелью - пятым
        'pre-clean',    // Предчистовая - шестым
        'unfinished'    // Без отделки - последним
    ]
]);
```

Элементы, не указанные в `sort_order`, будут добавлены в конец в алфавитном порядке.

## Сортировка через админку WordPress

**✅ ДА, можно настроить порядок через админку!**

Добавлена возможность управления порядком типов отделки через админку WordPress с использованием ACF (Advanced Custom Fields).

### Как использовать:

1. **Перейдите в админку WordPress:**

   - `Настройки сайта` → `Фильтры`

2. **Найдите поле "Порядок отображения типов отделки"**

3. **Добавьте типы отделки в нужном порядке:**

   - Нажмите "Добавить тип отделки"
   - Выберите значение из выпадающего списка
   - Перетащите строки для изменения порядка (drag & drop)

4. **Сохраните изменения**

### Как это работает:

- Функция `nedv_get_finishing_types()` **автоматически** использует порядок из админки, если он задан
- Если порядок не задан в админке, используется сортировка по алфавиту
- Если в коде явно указан параметр `sort_order`, он имеет приоритет над настройками админки

### Пример использования:

```php
// Автоматически использует порядок из админки (если задан)
$finishing_types = nedv_get_finishing_types([
    'property_type_slug' => 'kvartiry',
    'include_count' => true
]);

// Или явно указать свой порядок (игнорирует админку)
$finishing_types = nedv_get_finishing_types([
    'property_type_slug' => 'kvartiry',
    'sort_order' => ['euro', 'standard', 'clean'] // Приоритет над админкой
]);
```

### Технические детали:

- Настройки хранятся в ACF Options (`get_field('finishing_sort_order', 'option')`)
- Функция `nedv_get_finishing_sort_order_from_admin()` извлекает порядок из настроек
- Поддерживается drag & drop для изменения порядка в админке
- Изменения применяются ко всем фильтрам сайта автоматически

## Следующие шаги

1. ✅ Создана универсальная функция
2. ✅ Добавлена поддержка сортировки через админку (ACF)
3. ✅ Создано ACF поле для управления порядком
4. ✅ Заменено использование в основных файлах на новую функцию
5. ✅ Удален дублирующийся код из основных файлов
6. ⏳ Протестировать все места использования на реальном сайте

## Выполненные замены:

### ✅ `template-nedv/filters/home-filter/home-filter.php`

- **Было:** 48 строк кода с SQL запросом, маппингом меток и fallback значениями
- **Стало:** 8 строк с вызовом универсальной функции
- **Параметры:** `property_type_slug: null`, `use_fallback: true`, `output_key: 'type'`, `sanitize_value: true`

### ✅ `template-nedv/filters/doma-filter/doma-ajax-handler.php` (основной запрос)

- **Было:** 35 строк кода с SQL запросом и маппингом меток
- **Стало:** 17 строк с вызовом универсальной функции и преобразованием формата
- **Параметры:** `property_type_slug: ['doma', 'taunhausy', 'poselki', 'usadby']`, `include_count: true`, `output_key: 'label'`
- **Примечание:** Оставлен сложный динамический запрос в AJAX обработчике (строки 970-1073) с дополнительными фильтрами - это специфическая логика

### ✅ `template-nedv/kvartiry.php`

- **Было:** 29 строк кода с SQL запросом и маппингом меток
- **Стало:** 14 строк с вызовом универсальной функции и преобразованием формата
- **Параметры:** `property_type_slug: $current_property_type`, `include_count: true`, `output_key: 'label'`

### ✅ `kvartiry/inc/kvartiry-functions.php`

- **Было:** 36 строк кода с SQL запросом и маппингом меток
- **Стало:** 14 строк с вызовом универсальной функции и преобразованием формата
- **Параметры:** `property_type_slug: $current_property_type`, `include_count: true`, `output_key: 'label'`

## Статистика рефакторинга:

- **Удалено строк кода:** ~148 строк дублирующегося кода
- **Добавлено строк кода:** ~56 строк (универсальная функция + вызовы)
- **Чистая экономия:** ~92 строки кода
- **Улучшение:** Единая точка управления, поддержка сортировки через админку, легче поддерживать

## Файлы, созданные/измененные:

- ✅ `template-nedv/inc/finishing-functions.php` - универсальная функция
- ✅ `inc/acf-finishing-sort.json` - ACF поле для сортировки
- ✅ `inc/acf.php` - добавлена подстраница "Фильтры"
- ✅ `functions.php` - подключен файл finishing-functions.php
