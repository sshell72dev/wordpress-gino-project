<?php
/**
 * Блок страницы 404
 * Повторяющийся блок для страницы ошибки
 *
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Получаем данные из ACF
$error_title = get_field('error_404_title', 'option') ?: 'Страница не найдена';
$error_description = get_field('error_404_description', 'option') ?: 'Страница не найдена или находится в разработке';
$error_button_text = get_field('error_404_button_text', 'option') ?: 'Перейти на главную';
$error_button_url = get_field('error_404_button_url', 'option') ?: home_url('/');
?>

<section class="error-page">
    <div class="container">
        <div class="error-block">
            <span>Ошибка 404</span>
            <h1><?php echo esc_html($error_title); ?></h1>
            <p><?php echo esc_html($error_description); ?></p>
            <a href="<?php echo esc_url($error_button_url); ?>"
                class="btn btn-blue"><?php echo esc_html($error_button_text); ?></a>
        </div>
    </div>
</section>