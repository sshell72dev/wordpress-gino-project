# Система фильтров

Модульная система фильтров для различных типов контента.

## Структура

```
template-nedv/filters/
├── developer-filters/           # Фильтры для застройщиков
│   ├── developer-filters.php   # Основной файл
│   ├── functions.php           # PHP функции
│   ├── template.php            # HTML шаблон
│   ├── ajax-handlers.php       # AJAX обработчики
│   ├── assets/                 # Ресурсы
│   │   ├── js/                 # JavaScript
│   │   └── css/                # Стили
│   └── README.md               # Документация
└── README.md                   # Общая документация
```

## Принципы организации

1. **Модульность** - каждый тип фильтров в отдельной папке
2. **Переиспользование** - общие функции и стили
3. **Расширяемость** - легко добавлять новые типы фильтров
4. **Стандартизация** - единая структура файлов

## Добавление новых фильтров

1. Создать папку для нового типа фильтров
2. Следовать стандартной структуре файлов
3. Подключить AJAX обработчики в `functions.php`
4. Добавить документацию в `README.md`

## Использование

```php
// В шаблонах
get_template_part('template-nedv/filters/developer-filters');

// Подключение в functions.php
require_once get_template_directory() . '/template-nedv/filters/developer-filters/ajax-handlers.php';
```
