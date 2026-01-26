<?php
/**
 * Модальные окна
 * Повторяющийся блок для всех страниц
 * Использует систему форм
 *
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
	exit;
}

// Подключаем систему форм
require_once get_template_directory() . '/template-nedv/forms/forms.php';

// Получаем настройки модальных окон из ACF
$modals_settings = get_field('modals_settings', 'option') ?: [];
$modal_title = $modals_settings['modal_title'] ?? 'Заказать звонок';
$modal_description = $modals_settings['modal_description'] ?? 'Пожалуйста, введите контактную информацию и наш менеджер свяжется с вами для удобного времени просмотра.';
$success_title = $modals_settings['success_title'] ?? 'Спасибо';
$success_message = $modals_settings['success_message'] ?? 'Мы получили вашу заявку и ответим Вам в течении 15 минут';
?>

<!-- Модальное окно 1 -->
<div id="modal1" class="modal hidden">
	<div class="modal-content sta">
		<span class="close-modal"></span>
		<h2 class="modal-title"><?php echo esc_html($modal_title); ?></h2>
		<p><?php echo esc_html($modal_description); ?></p>

		<?php
		// Используем систему форм для создания формы "Связаться с экспертом"
		if (function_exists('nedv_expert_form')) {
			echo nedv_expert_form();
		} else {
			// Fallback форма если функция не найдена
			echo '<form class="forms needs-validation" data-form-type="expert">';
			echo '<input type="hidden" name="form_type" value="expert">';
			echo wp_nonce_field('nedv_expert_form', 'nedv_expert_nonce', true, false);
			echo '<div class="form-group">';
			echo '<input type="tel" class="phone" name="phone" placeholder="Ваш телефон" required>';
			echo '<button type="submit" class="btn btn-green">Заказать звонок</button>';
			echo '</div>';
			echo '<label class="checks">';
			echo '<input type="checkbox" name="consent" value="1" required checked>';
			echo '<span class="checkbox-custom"></span>';
			$footer_bottom_options = get_field('footer_bottom', 'option');
			$privacy_url = !empty($footer_bottom_options['privacy_link']) ? $footer_bottom_options['privacy_link'] : '#';
			echo '<span class="label">Я даю согласие на обработку моих <a href="' . esc_url($privacy_url) . '">персональных данных</a></span>';
			echo '</label>';
			echo '</form>';
		}
		?>
	</div>
</div>

<!-- Модальное окно - сообщение отправлено -->
<div id="sent-modal" class="modal hidden">
	<div class="modal-content">
		<span class="close-modal"></span>
		<h2 class="modal-title"><?php echo esc_html($success_title); ?></h2>
		<p><?php echo esc_html($success_message); ?></p>
	</div>
</div>