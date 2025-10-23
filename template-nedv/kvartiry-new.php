<?php
/**
 * Template for displaying apartment listings
 * Uses the Kvartiry module
 */

get_header(); ?>

<div class="container">
    <div class="content">
        <?php
        // Подключаем шаблон модуля квартир
        include get_template_directory() . '/kvartiry/templates/kvartiry-template.php';
        ?>
    </div>
</div>

<?php get_footer(); ?>
