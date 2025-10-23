<?php
/**
 * Блок консультации
 * Повторяющийся блок для всех страниц
 *
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Подключаем систему форм
require_once get_template_directory() . '/template-nedv/forms/forms.php';
?>

<!-- Блок консультации -->
<section class="consultation blue">
    <div class="container">
        <div class="sta flex">
            <div class="content">
                <h2 class="title">Есть вопросы? <span>Будем рады ответить</span></h2>
                <p class="subtitle">Пожалуйста, введите контактную информацию и наш менеджер свяжется с вами для удобного времени просмотра.</p>
            </div>
            <div class="form-container">
                <?php echo nedv_consultation_form(); ?>
            </div>
        </div>
    </div>
</section>
