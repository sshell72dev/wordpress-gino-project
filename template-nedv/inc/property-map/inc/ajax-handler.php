<?php
/**
 * AJAX обработчик для геокодирования адресов (property-map)
 * 
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Геокодирование адреса через Яндекс.Геокодер API
 * 
 * @param string $address Адрес для геокодирования
 * @return array|false Массив с координатами [lat, lng] или false при ошибке
 */
function nedv_geocode_address($address)
{
    if (empty($address)) {
        return false;
    }

    // API ключ для Яндекс.Геокодера (можно настроить через ACF options)
    $yandex_api_key = get_field('yandex_maps_api_key', 'option');

    // Если ключа нет, используем публичный Nominatim (OpenStreetMap)
    if (empty($yandex_api_key)) {
        return nedv_geocode_address_nominatim($address);
    }

    // Геокодирование через Яндекс.API
    $encoded_address = urlencode($address);
    $api_url = "https://geocode-maps.yandex.ru/1.x/?format=json&apikey={$yandex_api_key}&geocode={$encoded_address}";

    $response = wp_remote_get($api_url, array(
        'timeout' => 10,
        'sslverify' => true
    ));

    if (is_wp_error($response)) {
        error_log('[property-map] Yandex Geocoding error: ' . $response->get_error_message());
        // Fallback на Nominatim
        return nedv_geocode_address_nominatim($address);
    }

    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    if (empty($data) || !isset($data['response']['GeoObjectCollection']['featureMember'][0])) {
        error_log('[property-map] Yandex Geocoding: no results for address: ' . $address);
        // Fallback на Nominatim
        return nedv_geocode_address_nominatim($address);
    }

    $geo_object = $data['response']['GeoObjectCollection']['featureMember'][0]['GeoObject'];
    $pos = $geo_object['Point']['pos'];
    list($lng, $lat) = explode(' ', $pos);

    error_log('[property-map] Yandex Geocoding success for: ' . $address . ' -> ' . $lat . ', ' . $lng);

    return array(
        'latitude' => floatval($lat),
        'longitude' => floatval($lng),
        'source' => 'yandex'
    );
}

/**
 * Геокодирование адреса через Nominatim (OpenStreetMap)
 * 
 * @param string $address Адрес для геокодирования
 * @return array|false Массив с координатами [lat, lng] или false при ошибке
 */
function nedv_geocode_address_nominatim($address)
{
    if (empty($address)) {
        return false;
    }

    // Добавляем "Россия, Москва" если адрес не содержит страну/город
    $search_address = $address;
    if (stripos($address, 'россия') === false && stripos($address, 'москва') === false) {
        $search_address = 'Россия, Москва, ' . $address;
    }

    $encoded_address = urlencode($search_address);
    $api_url = "https://nominatim.openstreetmap.org/search?format=json&q={$encoded_address}&limit=1&addressdetails=1";

    // Важно: добавляем User-Agent для Nominatim (требование их API)
    $response = wp_remote_get($api_url, array(
        'timeout' => 10,
        'sslverify' => true,
        'headers' => array(
            'User-Agent' => 'WordPress Property Map Plugin/1.0 (contact@example.com)'
        )
    ));

    if (is_wp_error($response)) {
        error_log('[property-map] Nominatim Geocoding error: ' . $response->get_error_message());
        return false;
    }

    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    if (empty($data) || !is_array($data) || count($data) === 0) {
        error_log('[property-map] Nominatim Geocoding: no results for address: ' . $address);
        return false;
    }

    $result = $data[0];
    $lat = floatval($result['lat']);
    $lng = floatval($result['lon']);

    error_log('[property-map] Nominatim Geocoding success for: ' . $address . ' -> ' . $lat . ', ' . $lng);

    return array(
        'latitude' => $lat,
        'longitude' => $lng,
        'source' => 'nominatim'
    );
}

/**
 * AJAX обработчик для геокодирования адреса
 */
function nedv_property_map_geocode_address()
{
    // Проверка nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'nedv_property_map_nonce')) {
        wp_send_json_error(['message' => 'Ошибка безопасности']);
        return;
    }

    $address = isset($_POST['address']) ? sanitize_text_field($_POST['address']) : '';

    if (empty($address)) {
        wp_send_json_error(['message' => 'Адрес не указан']);
        return;
    }

    // Пробуем геокодирование
    $coordinates = nedv_geocode_address($address);

    if ($coordinates) {
        wp_send_json_success($coordinates);
    } else {
        wp_send_json_error(['message' => 'Не удалось определить координаты для указанного адреса']);
    }
}

// Регистрация AJAX обработчиков
add_action('wp_ajax_nedv_property_map_geocode_address', 'nedv_property_map_geocode_address');
add_action('wp_ajax_nopriv_nedv_property_map_geocode_address', 'nedv_property_map_geocode_address');

/**
 * Сохранение координат объекта в ACF полях
 */
function nedv_save_property_coordinates()
{
    $nonce_ok = (isset($_POST['nonce']) && wp_verify_nonce($_POST['nonce'], 'nedv_property_map_nonce'));

    $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
    $lat = isset($_POST['latitude']) ? floatval($_POST['latitude']) : 0;
    $lng = isset($_POST['longitude']) ? floatval($_POST['longitude']) : 0;

    if ($post_id <= 0 || !$lat || !$lng) {
        wp_send_json_error(['message' => 'Некорректные параметры']);
        return;
    }

    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'property') {
        wp_send_json_error(['message' => 'Объект не найден']);
        return;
    }

    if (function_exists('update_field')) {
        update_field('latitude', $lat, $post_id);
        update_field('longitude', $lng, $post_id);
        update_field('coordinates', [$lat, $lng], $post_id);
    } else {
        update_post_meta($post_id, 'latitude', $lat);
        update_post_meta($post_id, 'longitude', $lng);
        update_post_meta($post_id, 'coordinates', wp_json_encode([$lat, $lng]));
    }

    wp_send_json_success(['message' => 'Координаты сохранены', 'nonce_ok' => $nonce_ok]);
}
add_action('wp_ajax_nedv_save_property_coordinates', 'nedv_save_property_coordinates');
add_action('wp_ajax_nopriv_nedv_save_property_coordinates', 'nedv_save_property_coordinates');

