<?php
/**
 * Template Name: Контакты
 * 
 * @package nedv
 */

get_header();

// Подключаем блок хлебных крошек
get_template_part('template-nedv/blocks/breadcrumbs');
?>

<main>
    <?php
    // Подключаем блок контактной информации
    get_template_part('template-nedv/blocks/contacts');
    ?>

    <?php
    // Подключаем блок консультации
    get_template_part('template-nedv/blocks/consultation');
    ?>
</main>

<?php get_footer(); ?>