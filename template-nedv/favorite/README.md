# Модуль избранного (Favorite)

Модуль для управления избранными объектами недвижимости.

## Структура

```
template-nedv/favorite/
├── favorite.php              # Основной файл модуля
├── inc/
│   └── ajax-handler.php      # AJAX обработчики
├── assets/
│   └── js/
│       └── favorite.js       # JavaScript функционал
└── README.md                 # Документация
```

## Функциональность

### Для всех пользователей:

- Добавление/удаление объектов в избранное через кнопку `.favorite-btn`
- Сохранение избранного в `localStorage` браузера
- Счетчик избранного в шапке сайта
- Автоматическое восстановление состояния кнопок при загрузке страницы

### Для авторизованных пользователей:

- Дополнительное сохранение избранного в базе данных WordPress
- Синхронизация между устройствами (через БД)

## Использование

### Подключение модуля

Модуль автоматически подключается через `wp_enqueue_scripts`. Убедитесь, что `favorite.php` включен в `functions.php`:

```php
require_once get_template_directory() . '/template-nedv/favorite/favorite.php';
```

### HTML разметка

Кнопка избранного должна иметь класс `.favorite-btn`:

```html
<button class="favorite-btn"></button>
```

Или с изображением:

```html
<button class="favorite-btn">
  <img src="path/to/icon.svg" alt="Избранное" />
</button>
```

### Инициализация новых карточек

После динамической загрузки карточек (например, через AJAX) вызывайте:

```javascript
if (typeof initializeFavoriteButtonsInNewCards === "function") {
  initializeFavoriteButtonsInNewCards();
}
```

Или напрямую:

```javascript
if (typeof NedvFavorite !== "undefined") {
  NedvFavorite.initializeNewCards();
}
```

### API для JavaScript

Модуль предоставляет глобальный объект `NedvFavorite`:

```javascript
// Проверка, является ли объект избранным
NedvFavorite.isFavorite(propertyId);

// Получение всех ID избранных объектов
NedvFavorite.getAllFavorites();

// Очистка всего избранного
NedvFavorite.clearAll();

// Инициализация новых карточек
NedvFavorite.initializeNewCards();
```

## Совместимость

Модуль сохраняет обратную совместимость с существующим кодом из `index.js`:

- Функция `initializeFavoriteButton(button)` - для инициализации одной кнопки
- Функция `initializeFavoriteButtonsInNewCards()` - для инициализации новых карточек

## AJAX Endpoints

### `nedv_toggle_favorite`

Переключение состояния избранного для объекта.

**Параметры:**

- `property_id` (int) - ID объекта недвижимости
- `add` (int) - 1 для добавления, 0 для удаления
- `nonce` (string) - токен безопасности

**Ответ:**

```json
{
  "success": true,
  "data": {
    "message": "Добавлено в избранное",
    "count": 5
  }
}
```

### `nedv_get_favorites`

Получение списка избранных объектов (только для авторизованных пользователей).

**Параметры:**

- `nonce` (string) - токен безопасности

**Ответ:**

```json
{
  "success": true,
  "data": {
    "favorites": [123, 456, 789],
    "count": 3
  }
}
```

## Особенности

1. **Определение ID объекта:**

   - Из текста `.offer-id` (формат: "ID 123")
   - Из `data-property-id` атрибута
   - Из URL ссылки на объект

2. **Хранение данных:**

   - Все пользователи: `localStorage` (ключ: `nedv_favorites`)
   - Авторизованные пользователи: дополнительно в `user_meta` (ключ: `user_favorites`)

3. **Обновление счетчика:**
   - Автоматически при клике на кнопку
   - Автоматически при загрузке страницы
   - Необходимо вызывать `updateCounter()` после динамической загрузки карточек

## Интеграция с фильтром

Для интеграции с фильтром на главной странице добавьте в обработчик успешного AJAX ответа:

```javascript
success: function(response) {
    // ... ваш код ...

    // Инициализация избранного для новых карточек
    if (typeof initializeFavoriteButtonsInNewCards === 'function') {
        initializeFavoriteButtonsInNewCards();
    }
}
```
