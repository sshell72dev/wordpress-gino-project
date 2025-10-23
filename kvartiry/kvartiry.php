<?php
/**
 * Модуль фильтрации квартир
 * 
 * Этот файл инициализирует весь функционал фильтрации квартир
 * и подключает необходимые скрипты и стили.
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Инициализация модуля фильтрации квартир
 */
function kvartiry_init() {
    // Подключаем PHP функции
    require_once get_template_directory() . '/kvartiry/includes/filter-kvartiry.php';
    
    // Подключаем скрипты и стили
    add_action('wp_enqueue_scripts', 'kvartiry_enqueue_scripts');
}

/**
 * Подключение скриптов и стилей для фильтрации квартир
 */
function kvartiry_enqueue_scripts() {
    // Проверяем, что мы на странице квартир
    if (!is_tax('property_type') && !is_page_template('template-nedv/kvartiry.php')) {
        return;
    }
    
    $current_term = get_queried_object();
    if ($current_term && isset($current_term->slug) && $current_term->slug !== 'kvartiry') {
        return;
    }
    
    // Подключаем jQuery (если еще не подключен)
    wp_enqueue_script('jquery');
    
    // Подключаем скрипты фильтрации квартир
    wp_enqueue_script(
        'kvartiry-custom-select',
        get_template_directory_uri() . '/kvartiry/assets/js/custom-select-kvartiry.js',
        array('jquery'),
        '1.0.0',
        true
    );
    
    wp_enqueue_script(
        'kvartiry-filter',
        get_template_directory_uri() . '/kvartiry/assets/js/filter-kvartiry.js',
        array('jquery', 'kvartiry-custom-select'),
        '1.0.0',
        true
    );
    
    // Локализация для AJAX
    wp_localize_script('kvartiry-filter', 'nedv_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('filter_properties_nonce'),
        'theme_url' => get_template_directory_uri()
    ));
}

/**
 * Получение данных фильтрации для шаблона
 */
function kvartiry_get_filter_data_for_template() {
    // Получаем текущий тип недвижимости из URL
    $current_property_type = '';
    if (is_tax('property_type')) {
        $current_term = get_queried_object();
        if ($current_term && isset($current_term->slug)) {
            $current_property_type = $current_term->slug;
        }
    }
    
    // Если тип не определен, используем 'kvartiry' по умолчанию
    if (empty($current_property_type)) {
        $current_property_type = 'kvartiry';
    }
    
    // Получаем параметры из URL
    $url_params = array(
        'property_type' => $current_property_type,
        'rooms' => isset($_GET['rooms']) ? sanitize_text_field($_GET['rooms']) : '',
        'area_from' => isset($_GET['area_from']) ? intval($_GET['area_from']) : '',
        'area_to' => isset($_GET['area_to']) ? intval($_GET['area_to']) : '',
        'price_from' => isset($_GET['price_from']) ? intval($_GET['price_from']) : '',
        'price_to' => isset($_GET['price_to']) ? intval($_GET['price_to']) : '',
        'finishing' => isset($_GET['finishing']) ? sanitize_text_field($_GET['finishing']) : '',
        'search' => isset($_GET['search']) ? sanitize_text_field($_GET['search']) : ''
    );
    
    // Получаем данные фильтрации через AJAX функцию
    $filter_data = array();
    
    // Имитируем AJAX запрос для получения данных
    $_POST['action'] = 'get_filter_data';
    $_POST['nonce'] = wp_create_nonce('filter_properties_nonce');
    $_POST['current_filters'] = json_encode($url_params);
    
    // Сохраняем оригинальный буфер вывода
    ob_start();
    
    // Вызываем функцию получения данных
    nedv_get_filter_data();
    
    // Получаем JSON ответ
    $json_response = ob_get_clean();
    $response = json_decode($json_response, true);
    
    if ($response && isset($response['success']) && $response['success']) {
        $filter_data = $response;
    }
    
    // Очищаем POST данные
    unset($_POST['action'], $_POST['nonce'], $_POST['current_filters']);
    
    return array(
        'filter_data' => $filter_data,
        'url_params' => $url_params
    );
}

/**
 * Генерация кастомного селекта
 */
function kvartiry_generate_custom_select($name, $id, $options, $selected_value = '', $placeholder = 'Выберите...') {
    $html = '<div class="custom-select-wrapper">';
    $html .= '<select name="' . esc_attr($name) . '" id="' . esc_attr($id) . '">';
    $html .= '<option value="">' . esc_html($placeholder) . '</option>';
    
    if (!empty($options) && is_array($options)) {
        foreach ($options as $option) {
            $value = isset($option['value']) ? $option['value'] : '';
            $label = isset($option['label']) ? $option['label'] : $value;
            $count = isset($option['count']) ? $option['count'] : 0;
            
            $is_selected = ($value === $selected_value) ? ' selected' : '';
            $html .= '<option value="' . esc_attr($value) . '"' . $is_selected . '>' . esc_html($label) . '</option>';
        }
    }
    
    $html .= '</select>';
    
    // Генерируем кастомный селект
    $html .= '<div class="custom-select">';
    $html .= '<div class="custom-select__trigger">' . esc_html($placeholder) . '</div>';
    $html .= '<div class="custom-options">';
    $html .= '<div class="custom-option selected" data-value="">' . esc_html($placeholder) . '</div>';
    
    if (!empty($options) && is_array($options)) {
        foreach ($options as $option) {
            $value = isset($option['value']) ? $option['value'] : '';
            $label = isset($option['label']) ? $option['label'] : $value;
            $count = isset($option['count']) ? $option['count'] : 0;
            
            $is_selected = ($value === $selected_value) ? ' selected' : '';
            $html .= '<div class="custom-option' . $is_selected . '" data-value="' . esc_attr($value) . '">' . esc_html($label) . '</div>';
        }
    }
    
    $html .= '</div>';
    $html .= '</div>';
    $html .= '</div>';
    
    return $html;
}

/**
 * Функция для склонения слова "предложений"
 */
function get_property_declension($count) {
	$last_digit = $count % 10;
	$last_two_digits = $count % 100;
	
	if ($last_two_digits >= 11 && $last_two_digits <= 19) {
		return 'предложений';
	} elseif ($last_digit == 1) {
		return 'предложение';
	} elseif ($last_digit >= 2 && $last_digit <= 4) {
		return 'предложения';
	} else {
		return 'предложений';
	}
}

// Инициализируем модуль
kvartiry_init();
