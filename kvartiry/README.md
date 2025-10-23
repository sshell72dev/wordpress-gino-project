# Модуль фильтрации квартир (Kvartiry Module)

Этот модуль содержит всю логику для фильтрации и отображения квартир на сайте недвижимости.

## Структура модуля

```
kvartiry/
├── kvartiry-module.php          # Основной файл модуля
├── inc/
│   ├── filter-kvartiry.php      # PHP функции для фильтрации
│   └── kvartiry-functions.php   # Вспомогательные функции
├── assets/
│   └── js/
│       ├── kvartiry.js          # Основной JavaScript файл
│       ├── filter-kvartiry.js   # Логика фильтрации
│       └── custom-select-kvartiry.js # Кастомные селекты
└── templates/
    └── kvartiry-template.php    # Шаблон отображения
```

## Основные компоненты

### 1. PHP Backend (`inc/filter-kvartiry.php`)
- `nedv_get_filter_data()` - получение данных фильтрации
- `nedv_filter_properties()` - фильтрация объектов
- `nedv_load_more_posts()` - загрузка дополнительных постов

### 2. JavaScript Frontend (`assets/js/`)
- `kvartiry.js` - основной оркестратор модуля
- `filter-kvartiry.js` - логика AJAX фильтрации
- `custom-select-kvartiry.js` - кастомные выпадающие списки

### 3. Шаблон (`templates/kvartiry-template.php`)
- HTML структура формы фильтров
- Отображение результатов поиска
- Кнопка "Показать еще"

## Использование

### Подключение модуля
Модуль автоматически подключается через `functions.php`:

```php
require_once get_template_directory() . '/kvartiry/kvartiry-module.php';
```

### Использование в шаблоне
```php
// Подключение шаблона модуля
include get_template_directory() . '/kvartiry/templates/kvartiry-template.php';
```

### Использование функций
```php
// Получение данных фильтрации
$filter_data = nedv_kvartiry_get_filter_data($url_params);

// Генерация кастомного селекта
echo nedv_kvartiry_generate_custom_select($name, $id, $options, $default_value);
```

## AJAX Endpoints

- `get_filter_data` - получение данных для фильтров
- `filter_properties` - фильтрация объектов
- `load_more_posts` - загрузка дополнительных постов

## Особенности

1. **Модульность** - вся логика изолирована в отдельной папке
2. **Переиспользование** - можно легко адаптировать для других типов недвижимости
3. **Производительность** - оптимизированные SQL запросы
4. **UX** - динамическое обновление фильтров без перезагрузки страницы

## Настройка

### Добавление новых фильтров
1. Добавьте поле в форму (`templates/kvartiry-template.php`)
2. Обновите логику в `inc/filter-kvartiry.php`
3. Добавьте обработчик в `assets/js/filter-kvartiry.js`

### Кастомизация стилей
Стили находятся в основном файле темы. Селекторы:
- `.filters.property-filters` - форма фильтров
- `.custom-select` - кастомные селекты
- `.offers-row` - контейнер результатов

## Отладка

Включите `WP_DEBUG` для просмотра отладочной информации:
```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

Логи AJAX запросов сохраняются в `/wp-content/debug.log`