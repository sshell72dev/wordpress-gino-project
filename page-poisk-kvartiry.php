<?php
/**
 * Template Name: Поиск квартир на карте
 *
 * @package nedv
 */

get_header();
?>

<?php
// Подключаем фильтр поиска квартир на карте
get_template_part('template-nedv/filters/poisk-kvartiry-filter/poisk-kvartiry-filter');
?>

<?php
// Подключаем блок консультации
get_template_part('template-nedv/blocks/consultation');
?>

<?php
get_footer();

