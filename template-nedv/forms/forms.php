<?php
/**
 * Основной файл системы форм
 * 
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Подключаем обработчик форм
require_once get_template_directory() . '/template-nedv/forms/inc/form-handler.php';

// Инициализируем обработчик форм
new NedvFormHandler();

/**
 * Функция для подключения системы форм
 */
function nedv_init_forms()
{
    // Подключаем CSS
    /*wp_enqueue_style(
        'nedv-forms-css',
        get_template_directory_uri() . '/template-nedv/forms/assets/css/forms.css',
        array(),
        '1.0.0'
    );*/

    // Подключаем JS
    wp_enqueue_script(
        'nedv-forms-js',
        get_template_directory_uri() . '/template-nedv/forms/assets/js/forms.js',
        array('jquery'),
        '1.1.8',
        true
    );
}

// Подключаем систему форм
add_action('wp_enqueue_scripts', 'nedv_init_forms');

/**
 * Функция для создания HTML формы
 */
function nedv_create_form($args = array())
{
    $defaults = array(
        'form_type' => 'consultation',
        'form_class' => 'forms needs-validation',
        'form_id' => '',
        'fields' => array(),
        'submit_text' => 'Отправить',
        'submit_class' => 'btn btn-green'
    );

    $args = wp_parse_args($args, $defaults);

    $form_id = !empty($args['form_id']) ? 'id="' . esc_attr($args['form_id']) . '"' : '';

    $html = '<form ' . $form_id . ' class="' . esc_attr($args['form_class']) . '" data-form-type="' . esc_attr($args['form_type']) . '">';

    // Добавляем скрытые поля
    $html .= '<input type="hidden" name="form_type" value="' . esc_attr($args['form_type']) . '">';

    // Добавляем nonce для безопасности
    $nonce_name = 'nedv_' . $args['form_type'] . '_nonce';
    $nonce_action = 'nedv_' . $args['form_type'] . '_form';
    $html .= wp_nonce_field($nonce_action, $nonce_name, true, false);

    // Добавляем поля формы
    foreach ($args['fields'] as $field) {
        $html .= nedv_create_form_field($field);
    }

    // Добавляем кнопку отправки
    $html .= '<div class="form-group">';
    $html .= '<button type="submit" class="' . esc_attr($args['submit_class']) . '">' . esc_html($args['submit_text']) . '</button>';
    $html .= '</div>';

    $html .= '</form>';

    return $html;
}

/**
 * Функция для создания поля формы
 */
function nedv_create_form_field($args = array())
{
    $defaults = array(
        'type' => 'text',
        'name' => '',
        'label' => '',
        'placeholder' => '',
        'required' => false,
        'value' => '',
        'class' => '',
        'id' => '',
        'checked' => false
    );

    $args = wp_parse_args($args, $defaults);

    $html = '<div class="form-group">';

    // Добавляем label если есть
    if (!empty($args['label'])) {
        $html .= '<label for="' . esc_attr($args['id']) . '">' . esc_html($args['label']);
        if ($args['required']) {
            $html .= ' <span style="color: red;">*</span>';
        }
        $html .= '</label>';
    }

    // Создаем поле в зависимости от типа
    switch ($args['type']) {
        case 'textarea':
            $html .= '<textarea';
            $html .= ' name="' . esc_attr($args['name']) . '"';
            $html .= ' placeholder="' . esc_attr($args['placeholder']) . '"';
            $html .= ' class="' . esc_attr($args['class']) . '"';
            $html .= ' id="' . esc_attr($args['id']) . '"';
            if ($args['required']) {
                $html .= ' required';
            }
            $html .= '>' . esc_textarea($args['value']) . '</textarea>';
            break;

        case 'select':
            $html .= '<select';
            $html .= ' name="' . esc_attr($args['name']) . '"';
            $html .= ' class="' . esc_attr($args['class']) . '"';
            $html .= ' id="' . esc_attr($args['id']) . '"';
            if ($args['required']) {
                $html .= ' required';
            }
            $html .= '>';

            if (!empty($args['options'])) {
                foreach ($args['options'] as $value => $text) {
                    $selected = ($value == $args['value']) ? ' selected' : '';
                    $html .= '<option value="' . esc_attr($value) . '"' . $selected . '>' . esc_html($text) . '</option>';
                }
            }

            $html .= '</select>';
            break;

        case 'checkbox':
            $html .= '<label class="checks">';
            $html .= '<input type="checkbox"';
            $html .= ' name="' . esc_attr($args['name']) . '"';
            $html .= ' class="' . esc_attr($args['class']) . '"';
            $html .= ' id="' . esc_attr($args['id']) . '"';
            $html .= ' value="' . esc_attr($args['value']) . '"';
            if ($args['required']) {
                $html .= ' required';
            }
            if ($args['checked']) {
                $html .= ' checked';
            }
            $html .= '>';
            $html .= '<span class="checkbox-custom"></span>';
            $html .= '<span class="label">' . esc_html($args['label']) . '</span>';
            $html .= '</label>';
            break;

        case 'hidden':
            $html .= '<input type="hidden"';
            $html .= ' name="' . esc_attr($args['name']) . '"';
            $html .= ' value="' . esc_attr($args['value']) . '"';
            $html .= '>';
            break;

        default: // text, email, tel, etc.
            $html .= '<input type="' . esc_attr($args['type']) . '"';
            $html .= ' name="' . esc_attr($args['name']) . '"';
            $html .= ' placeholder="' . esc_attr($args['placeholder']) . '"';
            $html .= ' class="' . esc_attr($args['class']) . '"';
            $html .= ' id="' . esc_attr($args['id']) . '"';
            $html .= ' value="' . esc_attr($args['value']) . '"';
            if ($args['required']) {
                $html .= ' required';
            }
            $html .= '>';
            break;
    }

    $html .= '</div>';

    return $html;
}

/**
 * Функция для создания формы консультации
 */
function nedv_consultation_form()
{
    $fields = array(
        array(
            'type' => 'tel',
            'name' => 'phone',
            'placeholder' => 'Номер телефона',
            'required' => true,
            'class' => 'phone',
            'id' => 'consultation-phone'
        ),
        array(
            'type' => 'text',
            'name' => 'name',
            'placeholder' => 'Ваше имя',
            'required' => false,
            'id' => 'consultation-name'
        ),
        array(
            'type' => 'email',
            'name' => 'email',
            'placeholder' => 'Email (необязательно)',
            'required' => false,
            'id' => 'consultation-email'
        ),
        array(
            'type' => 'textarea',
            'name' => 'message',
            'placeholder' => 'Ваш вопрос (необязательно)',
            'required' => false,
            'id' => 'consultation-message'
        ),
        array(
            'type' => 'checkbox',
            'name' => 'consent',
            'label' => 'Я даю согласие на обработку моих <a href="#">персональных данных</a>',
            'required' => true,
            'value' => '1',
            'id' => 'consultation-consent',
            'checked' => true
        )
    );

    return nedv_create_form(array(
        'form_type' => 'consultation',
        'form_id' => 'consultation-form',
        'fields' => $fields,
        'submit_text' => 'Заказать звонок'
    ));
}

/**
 * Функция для создания формы обратного звонка
 */
function nedv_callback_form()
{
    $fields = array(
        array(
            'type' => 'tel',
            'name' => 'phone',
            'placeholder' => 'Ваш телефон',
            'required' => true,
            'class' => 'phone',
            'id' => 'callback-phone'
        ),
        array(
            'type' => 'text',
            'name' => 'name',
            'placeholder' => 'Ваше имя',
            'required' => false,
            'id' => 'callback-name'
        ),
        array(
            'type' => 'checkbox',
            'name' => 'consent',
            'label' => 'Я даю согласие на обработку моих <a href="#">персональных данных</a>',
            'required' => true,
            'value' => '1',
            'id' => 'callback-consent',
            'checked' => true
        )
    );

    return nedv_create_form(array(
        'form_type' => 'callback',
        'form_id' => 'callback-form',
        'fields' => $fields,
        'submit_text' => 'Заказать звонок'
    ));
}

/**
 * Функция для создания формы "Связаться с экспертом"
 */
function nedv_expert_form()
{
    $form_type = 'expert';
    $form_id = 'expert-form';

    // Создаем nonce
    $nonce_name = 'nedv_' . $form_type . '_nonce';
    $nonce_action = 'nedv_' . $form_type . '_form';

    $html = '<form id="' . esc_attr($form_id) . '" class="forms needs-validation" data-form-type="' . esc_attr($form_type) . '">';

    // Добавляем скрытые поля
    $html .= '<input type="hidden" name="form_type" value="' . esc_attr($form_type) . '">';
    $html .= wp_nonce_field($nonce_action, $nonce_name, true, false);

    // Поле телефона и кнопка в одной строке
    $html .= '<div class="form-group">';
    $html .= '<input type="tel" class="phone" name="phone" placeholder="Ваш телефон" required>';
    $html .= '<button type="submit" class="btn btn-green">Заказать звонок</button>';
    $html .= '</div>';

    // Чекбокс отдельно
    $html .= '<label class="checks">';
    $html .= '<input class="checkbox" type="checkbox" name="consent" value="1" required checked>';
    $html .= '<span class="checkbox-custom"></span>';
    $html .= '<span class="label">Я даю согласие на обработку моих <a href="#">персональных данных</a></span>';
    $html .= '</label>';

    $html .= '</form>';

    return $html;
}

/**
 * Функция для создания формы запроса по недвижимости
 */
function nedv_property_inquiry_form($property_id = '', $property_title = '')
{
    $fields = array(
        array(
            'type' => 'tel',
            'name' => 'phone',
            'placeholder' => 'Ваш телефон',
            'required' => true,
            'class' => 'phone',
            'id' => 'property-phone'
        ),
        array(
            'type' => 'text',
            'name' => 'name',
            'placeholder' => 'Ваше имя',
            'required' => false,
            'id' => 'property-name'
        ),
        array(
            'type' => 'email',
            'name' => 'email',
            'placeholder' => 'Email (необязательно)',
            'required' => false,
            'id' => 'property-email'
        ),
        array(
            'type' => 'textarea',
            'name' => 'message',
            'placeholder' => 'Ваш вопрос',
            'required' => false,
            'id' => 'property-message'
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
            'id' => 'property-consent',
            'checked' => true
        )
    );

    return nedv_create_form(array(
        'form_type' => 'property_inquiry',
        'form_id' => 'property-inquiry-form',
        'fields' => $fields,
        'submit_text' => 'Отправить запрос'
    ));
}