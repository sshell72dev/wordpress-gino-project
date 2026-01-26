<?php
/**
 * 404.php - Страница ошибки
 * 
 * @package nedv
 */

get_header(); ?>

<?php
// Подключаем блок страницы 404
get_template_part('template-nedv/blocks/error-404');
?>

<?php get_footer(); ?>