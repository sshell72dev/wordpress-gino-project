<?php
/**
 * Интеграция системы форм с блоками
 * 
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Обновляем блок консультации для использования новой системы форм
 */
function nedv_update_consultation_block()
{
    // Подключаем систему форм
    require_once get_template_directory() . '/template-nedv/forms/forms.php';

    // Создаем форму консультации
    $form_html = nedv_consultation_form();

    return $form_html;
}

/**
 * Обновляем блок модальных окон для использования новой системы форм
 */
function nedv_update_modals_block()
{
    // Подключаем систему форм
    require_once get_template_directory() . '/template-nedv/forms/forms.php';

    $html = '<!-- Модальное окно 1 -->';
    $html .= '<div id="modal1" class="modal hidden">';
    $html .= '<div class="modal-content sta">';
    $html .= '<span class="close-modal"></span>';
    $html .= '<h2 class="modal-title">Заголовок</h2>';
    $html .= '<p>Пожалуйста, введите контактную информацию и наш менеджер свяжется с вами для удобного времени просмотра.</p>';

    // Используем новую систему форм
    $html .= nedv_callback_form();

    $html .= '</div>';
    $html .= '</div>';

    $html .= '<!-- Модальное окно - сообщение отправлено -->';
    $html .= '<div id="sent-modal" class="modal hidden">';
    $html .= '<div class="modal-content">';
    $html .= '<span class="close-modal"></span>';
    $html .= '<h2 class="modal-title">Спасибо</h2>';
    $html .= '<p>Мы получили вашу заявку и ответим Вам в течении 15 минут</p>';
    $html .= '</div>';
    $html .= '</div>';

    return $html;
}

/**
 * Функция для создания формы в карточке недвижимости
 */
function nedv_property_card_form($property_id, $property_title)
{
    // Подключаем систему форм
    require_once get_template_directory() . '/template-nedv/forms/forms.php';

    return nedv_property_inquiry_form($property_id, $property_title);
}

/**
 * Функция для создания формы в шапке сайта
 */
function nedv_header_callback_form()
{
    // Подключаем систему форм
    require_once get_template_directory() . '/template-nedv/forms/forms.php';

    $fields = array(
        array(
            'type' => 'tel',
            'name' => 'phone',
            'placeholder' => 'Ваш телефон',
            'required' => true,
            'class' => 'phone',
            'id' => 'header-phone'
        ),
        array(
            'type' => 'checkbox',
            'name' => 'consent',
            'label' => 'Я даю согласие на обработку моих <a href="#">персональных данных</a>',
            'required' => true,
            'value' => '1',
            'id' => 'header-consent',
            'checked' => true
        )
    );

    return nedv_create_form(array(
        'form_type' => 'header_callback',
        'form_id' => 'header-callback-form',
        'fields' => $fields,
        'submit_text' => 'Заказать звонок',
        'submit_class' => 'btn btn-green'
    ));
}

/**
 * Функция для создания формы в футере
 */
function nedv_footer_contact_form()
{
    // Подключаем систему форм
    require_once get_template_directory() . '/template-nedv/forms/forms.php';

    $fields = array(
        array(
            'type' => 'text',
            'name' => 'name',
            'placeholder' => 'Ваше имя',
            'required' => true,
            'id' => 'footer-name'
        ),
        array(
            'type' => 'tel',
            'name' => 'phone',
            'placeholder' => 'Телефон',
            'required' => true,
            'class' => 'phone',
            'id' => 'footer-phone'
        ),
        array(
            'type' => 'email',
            'name' => 'email',
            'placeholder' => 'Email',
            'required' => false,
            'id' => 'footer-email'
        ),
        array(
            'type' => 'textarea',
            'name' => 'message',
            'placeholder' => 'Ваше сообщение',
            'required' => false,
            'id' => 'footer-message'
        ),
        array(
            'type' => 'checkbox',
            'name' => 'consent',
            'label' => 'Я даю согласие на обработку моих <a href="#">персональных данных</a>',
            'required' => true,
            'value' => '1',
            'id' => 'footer-consent',
            'checked' => true
        )
    );

    return nedv_create_form(array(
        'form_type' => 'contact',
        'form_id' => 'footer-contact-form',
        'fields' => $fields,
        'submit_text' => 'Отправить сообщение',
        'submit_class' => 'btn btn-blue'
    ));
}

/**
 * Функция для создания формы подписки на новости
 */
function nedv_newsletter_form()
{
    // Подключаем систему форм
    require_once get_template_directory() . '/template-nedv/forms/forms.php';

    $fields = array(
        array(
            'type' => 'email',
            'name' => 'email',
            'placeholder' => 'Ваш email',
            'required' => true,
            'id' => 'newsletter-email'
        ),
        array(
            'type' => 'checkbox',
            'name' => 'consent',
            'label' => 'Я даю согласие на обработку моих <a href="#">персональных данных</a>',
            'required' => true,
            'value' => '1',
            'id' => 'newsletter-consent',
            'checked' => true
        )
    );

    return nedv_create_form(array(
        'form_type' => 'newsletter',
        'form_id' => 'newsletter-form',
        'fields' => $fields,
        'submit_text' => 'Подписаться',
        'submit_class' => 'btn btn-outline-blue'
    ));
}

/**
 * Функция для создания формы бронирования просмотра
 */
function nedv_viewing_booking_form($property_id, $property_title)
{
    // Подключаем систему форм
    require_once get_template_directory() . '/template-nedv/forms/forms.php';

    $fields = array(
        array(
            'type' => 'text',
            'name' => 'name',
            'placeholder' => 'Ваше имя',
            'required' => true,
            'id' => 'booking-name'
        ),
        array(
            'type' => 'tel',
            'name' => 'phone',
            'placeholder' => 'Телефон',
            'required' => true,
            'class' => 'phone',
            'id' => 'booking-phone'
        ),
        array(
            'type' => 'email',
            'name' => 'email',
            'placeholder' => 'Email (необязательно)',
            'required' => false,
            'id' => 'booking-email'
        ),
        array(
            'type' => 'select',
            'name' => 'preferred_time',
            'placeholder' => 'Предпочтительное время',
            'required' => false,
            'id' => 'booking-time',
            'options' => array(
                '' => 'Выберите время',
                'morning' => 'Утром (9:00-12:00)',
                'afternoon' => 'Днем (12:00-18:00)',
                'evening' => 'Вечером (18:00-21:00)',
                'anytime' => 'В любое время'
            )
        ),
        array(
            'type' => 'textarea',
            'name' => 'message',
            'placeholder' => 'Дополнительные пожелания',
            'required' => false,
            'id' => 'booking-message'
        ),
        array(
            'type' => 'hidden',
            'name' => 'property_id',
            'value' => $property_id
        ),
        array(
            'type' => 'hidden',
            'name' => 'property_title',
            'value' => $property_title
        ),
        array(
            'type' => 'checkbox',
            'name' => 'consent',
            'label' => 'Я даю согласие на обработку моих <a href="#">персональных данных</a>',
            'required' => true,
            'value' => '1',
            'id' => 'booking-consent',
            'checked' => true
        )
    );

    return nedv_create_form(array(
        'form_type' => 'viewing_booking',
        'form_id' => 'viewing-booking-form',
        'fields' => $fields,
        'submit_text' => 'Забронировать просмотр',
        'submit_class' => 'btn btn-green'
    ));
}
