# Фильтр для страницы домов (doma-filter)

Модуль фильтрации для страниц домов, таунхаусов, поселков и усадеб.

## Структура модуля

```
doma-filter/
├── doma-filter.php          # HTML-разметка фильтра
├── doma-ajax-handler.php    # AJAX обработчики
├── assets/
│   ├── js/
│   │   └── doma-filter.js   # JavaScript с префиксом doma-
│   └── css/
│       └── doma-filter.css  # Стили фильтра
└── README.md
```

## Использование

Модуль автоматически подключается на страницах с таксономией `property_type`, если slug термина входит в список: `doma`, `taunhausy`, `poselki`, `usadby`.

В шаблоне `doma.php` используется:

```php
<?php
get_template_part('template-nedv/filters/doma-filter/doma-filter');
?>
```

## Префикс doma-

Все элементы фильтра используют префикс `doma-`:

- ID элементов: `doma-property_type`, `doma-rooms`, `doma-floors`, и т.д.
- AJAX действия: `nedv_doma_get_filter_data`, `nedv_doma_filter_properties`
- Nonce: `nedv_doma_ajax_nonce`
- JavaScript объект: `nedv_doma_ajax`

Это гарантирует отсутствие конфликтов с другими фильтрами.

## AJAX обработчики

- `nedv_doma_get_filter_data` - получение данных для заполнения фильтров
- `nedv_doma_filter_properties` - фильтрация объектов недвижимости

## Особенности

- Динамическое заполнение опций фильтров из базы данных
- Кастомные селекты с префиксом doma-
- Форматирование числовых полей (цена, площадь участка)
- Интеграция с избранным
- Скрытие пустых old-price элементов
- Инициализация Swiper для карточек
