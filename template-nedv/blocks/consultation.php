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
                <p class="subtitle">Пожалуйста, введите контактную информацию и наш менеджер свяжется с вами для
                    удобного времени просмотра.</p>
            </div>
            <div class="form-container">
                <form action="" class="forms needs-validation" data-form-type="consultation">
                    <input type="hidden" name="nedv_form_nonce"
                        value="<?php echo wp_create_nonce('nedv_form_nonce'); ?>">
                    <div class="form-group">
                        <input type="tel" name="phone" class="phone" placeholder="Номер телефона" required="">
                        <button type="submit" class="btn btn-green">Заказать звонок</button>
                    </div>
                    <label class="checks">
                        <input class="checkbox" type="checkbox" checked="" name="privacy_agreement">
                        <span class="checkbox-custom"></span>
                        <span class="label">Я даю согласие на обработку моих <a href="#">персональных данных</a></span>
                    </label>
                </form>
            </div>
        </div>
    </div>
</section>