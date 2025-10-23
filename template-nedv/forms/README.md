# Система обработки форм

Модульная система для обработки форм на сайте недвижимости с полной валидацией и безопасностью.

## Структура

```
template-nedv/forms/
├── forms.php                 # Основной файл с функциями
├── inc/
│   └── form-handler.php      # Обработчик форм (PHP)
├── assets/
│   ├── js/
│   │   └── forms.js         # JavaScript для форм
│   └── css/
│       └── forms.css        # Стили для форм
└── README.md                # Документация
```

## Возможности

- ✅ **Полная валидация** - клиентская и серверная
- ✅ **Безопасность** - nonce проверка, санитизация данных
- ✅ **AJAX отправка** - без перезагрузки страницы
- ✅ **Маска телефона** - автоматическое форматирование
- ✅ **Уведомления** - красивые уведомления об успехе/ошибке
- ✅ **Модальные окна** - интеграция с существующими модалками
- ✅ **Адаптивность** - работает на всех устройствах
- ✅ **Сохранение в БД** - все заявки сохраняются
- ✅ **Email уведомления** - отправка на email администратора

## Использование

### 1. Подключение системы

```php
// В functions.php или в нужном шаблоне
require_once get_template_directory() . '/template-nedv/forms/forms.php';
```

### 2. Готовые формы

#### Форма консультации
```php
echo nedv_consultation_form();
```

#### Форма обратного звонка
```php
echo nedv_callback_form();
```

#### Форма запроса по недвижимости
```php
echo nedv_property_inquiry_form($property_id, $property_title);
```

### 3. Кастомная форма

```php
$fields = array(
    array(
        'type' => 'text',
        'name' => 'name',
        'placeholder' => 'Ваше имя',
        'required' => true,
        'id' => 'custom-name'
    ),
    array(
        'type' => 'tel',
        'name' => 'phone',
        'placeholder' => 'Телефон',
        'required' => true,
        'class' => 'phone',
        'id' => 'custom-phone'
    ),
    array(
        'type' => 'checkbox',
        'name' => 'consent',
        'label' => 'Согласие на обработку данных',
        'required' => true,
        'value' => '1',
        'id' => 'custom-consent'
    )
);

echo nedv_create_form(array(
    'form_type' => 'custom',
    'form_id' => 'custom-form',
    'fields' => $fields,
    'submit_text' => 'Отправить'
));
```

### 4. HTML форма с классами

```html
<form class="forms needs-validation" data-form-type="consultation">
    <div class="form-group">
        <input type="tel" name="phone" class="phone" placeholder="Телефон" required>
    </div>
    <div class="form-group">
        <input type="text" name="name" placeholder="Имя">
    </div>
    <label class="checks">
        <input type="checkbox" name="consent" required>
        <span class="checkbox-custom"></span>
        <span class="label">Согласие на обработку данных</span>
    </label>
    <button type="submit" class="btn btn-green">Отправить</button>
</form>
```

## Типы полей

- `text` - текстовое поле
- `email` - email поле с валидацией
- `tel` - телефон с маской
- `textarea` - многострочное поле
- `select` - выпадающий список
- `checkbox` - чекбокс
- `hidden` - скрытое поле

## Валидация

### Обязательные поля
Добавьте атрибут `required` к полю:
```html
<input type="text" name="name" required>
```

### Специальные классы
- `.phone` - автоматическая маска телефона
- `.needs-validation` - включает валидацию формы

### Сообщения об ошибках
Система автоматически показывает ошибки под полями с классом `.invalid-feedback`.

## События JavaScript

```javascript
// Обработка успешной отправки
$(document).on('nedv:form:success', function(e, form, data) {
    console.log('Форма отправлена успешно', data);
});

// Обработка ошибки
$(document).on('nedv:form:error', function(e, form, errors) {
    console.log('Ошибка отправки формы', errors);
});
```

## Настройка

### Изменение email получателя
```php
// В form-handler.php измените строку:
'to' => get_option('admin_email'),
// на:
'to' => 'your-email@example.com',
```

### Добавление новых типов форм
```php
// В form-handler.php добавьте в массив $subjects:
'my_form_type' => 'Новая заявка',
```

## Безопасность

- ✅ **Nonce проверка** - защита от CSRF атак
- ✅ **Санитизация данных** - очистка всех входящих данных
- ✅ **Валидация** - проверка на сервере и клиенте
- ✅ **Rate limiting** - можно добавить ограничение по времени
- ✅ **Логирование** - все ошибки записываются в лог

## База данных

Система автоматически создает таблицу `wp_nedv_form_submissions` для сохранения всех заявок:

```sql
CREATE TABLE wp_nedv_form_submissions (
    id mediumint(9) NOT NULL AUTO_INCREMENT,
    form_type varchar(50) NOT NULL,
    form_data longtext NOT NULL,
    ip_address varchar(45) NOT NULL,
    user_agent text NOT NULL,
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
);
```

## Стили

Система включает готовые стили для:
- Валидации полей (красные/зеленые границы)
- Уведомлений (всплывающие сообщения)
- Модальных окон
- Кнопок и форм
- Адаптивности

## Совместимость

- ✅ WordPress 5.0+
- ✅ PHP 7.4+
- ✅ jQuery 3.0+
- ✅ Все современные браузеры
- ✅ Мобильные устройства

## Отладка

Включите WP_DEBUG для просмотра ошибок:
```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

Логи сохраняются в `/wp-content/debug.log`.
