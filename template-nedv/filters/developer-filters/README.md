# Фильтры застройщика

## Структура папки

```
template-nedv/filters/developer-filters/
├── developer-filters.php          # Основной файл (точка входа)
├── functions.php                  # PHP функции для работы с данными
├── template.php                   # HTML шаблон фильтров
├── ajax-handlers.php              # AJAX обработчики
└── assets/
    ├── js/
    │   └── developer-filters.js   # JavaScript функциональность
    └── css/
        └── developer-filters.css   # Стили фильтров
```

## Описание файлов

### `developer-filters.php`

Основной файл, который подключает все необходимые компоненты:

- Функции для работы с данными
- HTML шаблон фильтров

### `functions.php`

Содержит PHP функции:

- `nedv_get_developer_filter_data()` - получение данных для фильтров
- `nedv_get_filtered_developer_properties()` - получение отфильтрованных объектов

### `template.php`

HTML шаблон с динамическими данными:

- Кастомные селекты для отделки и сроков сдачи
- Кнопки для количества комнат
- Поля ввода для площади и цены
- Переключатели вида отображения

### `ajax-handlers.php`

AJAX обработчики:

- `nedv_ajax_filter_developer_properties()` - фильтрация объектов
- Подключение скриптов и стилей
- Локализация данных для JavaScript

### `assets/js/developer-filters.js`

JavaScript функциональность:

- Обработка кастомных селектов
- Фильтрация в реальном времени
- AJAX запросы
- Переключение видов отображения

### `assets/css/developer-filters.css`

Стили для фильтров:

- Кастомные селекты
- Кнопки фильтров
- Адаптивный дизайн
- Анимации и переходы

## Использование

### В шаблонах застройщика:

```php
// В single-developer.php или archive-developer.php
get_template_part('template-nedv/filters/developer-filters');
```

### Подключение в functions.php:

```php
// Подключить AJAX обработчики
require_once get_template_directory() . '/template-nedv/filters/developer-filters/ajax-handlers.php';
```

## Особенности

1. **Динамические данные** - фильтры показывают только те опции, которые есть у конкретного застройщика
2. **AJAX фильтрация** - обновление результатов без перезагрузки страницы
3. **Кастомные селекты** - стилизованные выпадающие списки
4. **Адаптивность** - корректная работа на мобильных устройствах
5. **Безопасность** - проверка nonce и валидация данных

## Настройка

Для добавления новых типов фильтров:

1. Добавить поле в `functions.php` (функция `nedv_get_developer_filter_data`)
2. Обновить HTML в `template.php`
3. Добавить обработку в JavaScript
4. Обновить AJAX обработчик при необходимости
