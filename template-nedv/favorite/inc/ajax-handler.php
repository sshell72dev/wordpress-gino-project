<?php
/**
 * AJAX обработчик для модуля избранного
 * 
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Переключение избранного объекта
 */
function nedv_toggle_favorite()
{
    // Проверка nonce
    if (!wp_verify_nonce($_POST['nonce'] ?? '', 'nedv_favorite_nonce')) {
        wp_send_json_error(['message' => 'Ошибка безопасности']);
        return;
    }

    $property_id = intval($_POST['property_id'] ?? 0);
    $add = intval($_POST['add'] ?? 0);

    if ($property_id <= 0) {
        wp_send_json_error(['message' => 'Неверный ID объекта']);
        return;
    }

    // Проверяем существование объекта
    $post = get_post($property_id);
    if (!$post || $post->post_type !== 'property') {
        wp_send_json_error(['message' => 'Объект не найден']);
        return;
    }

    // Если пользователь авторизован, можно сохранять в БД
    if (is_user_logged_in()) {
        $user_id = get_current_user_id();
        $meta_key = 'user_favorites';

        $user_favorites = get_user_meta($user_id, $meta_key, true);
        if (!is_array($user_favorites)) {
            $user_favorites = [];
        }

        if ($add) {
            // Добавляем в избранное
            if (!in_array($property_id, $user_favorites)) {
                $user_favorites[] = $property_id;
                update_user_meta($user_id, $meta_key, $user_favorites);
            }
        } else {
            // Удаляем из избранного
            $user_favorites = array_diff($user_favorites, [$property_id]);
            $user_favorites = array_values($user_favorites); // Переиндексация
            update_user_meta($user_id, $meta_key, $user_favorites);
        }

        wp_send_json_success([
            'message' => $add ? 'Добавлено в избранное' : 'Удалено из избранного',
            'count' => count($user_favorites)
        ]);
    } else {
        // Для неавторизованных пользователей используем только localStorage
        wp_send_json_success([
            'message' => $add ? 'Добавлено в избранное' : 'Удалено из избранного',
            'local_storage_only' => true
        ]);
    }
}
add_action('wp_ajax_nedv_toggle_favorite', 'nedv_toggle_favorite');
add_action('wp_ajax_nopriv_nedv_toggle_favorite', 'nedv_toggle_favorite');

/**
 * Получение списка избранных объектов (для авторизованных пользователей)
 */
function nedv_get_favorites()
{
    // Проверка nonce
    if (!wp_verify_nonce($_POST['nonce'] ?? '', 'nedv_favorite_nonce')) {
        wp_send_json_error(['message' => 'Ошибка безопасности']);
        return;
    }

    if (!is_user_logged_in()) {
        wp_send_json_error(['message' => 'Требуется авторизация']);
        return;
    }

    $user_id = get_current_user_id();
    $meta_key = 'user_favorites';

    $user_favorites = get_user_meta($user_id, $meta_key, true);
    if (!is_array($user_favorites)) {
        $user_favorites = [];
    }

    wp_send_json_success([
        'favorites' => $user_favorites,
        'count' => count($user_favorites)
    ]);
}
add_action('wp_ajax_nedv_get_favorites', 'nedv_get_favorites');

