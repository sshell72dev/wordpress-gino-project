<?php
/**
 * Template Name: Поиск домов на карте
 *
 * @package nedv
 */

get_header();
?>

<?php
// Подключаем фильтр поиска домов на карте
get_template_part('template-nedv/filters/poisk-doma-filter/poisk-doma-filter');
?>

<?php
// Подключаем блок консультации
get_template_part('template-nedv/blocks/consultation');
?>

<?php
get_footer();

