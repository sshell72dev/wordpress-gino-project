# Фильтр поиска квартир на карте (poisk-kvartiry-filter)

Модуль для поиска квартир на интерактивной карте Яндекс.Карт.

## Структура файлов

- `poisk-kvartiry-filter.php` - HTML-разметка фильтра и карты
- `poisk-kvartiry-ajax-handler.php` - AJAX-обработчики для фильтрации и получения данных
- `assets/js/poisk-kvartiry-filter.js` - JavaScript логика фильтра и карты
- `assets/css/poisk-kvartiry-filter.css` - Стили для фильтра

## Функциональность

- Фильтрация по типу недвижимости, комнатам, цене, метро
- Поиск по адресу, метро, району
- Отображение объектов на карте Яндекс.Карт
- Подсчет количества объектов
- Кнопка "Найти меня" для определения местоположения

## Использование

Подключить в шаблоне страницы:

```php
get_template_part('template-nedv/filters/poisk-kvartiry-filter/poisk-kvartiry-filter');
```

## AJAX действия

- `nedv_poisk_kvartiry_get_filter_data` - получение данных для фильтра
- `nedv_poisk_kvartiry_get_map_properties` - получение объектов для карты
- `nedv_poisk_kvartiry_count_properties` - подсчет объектов
