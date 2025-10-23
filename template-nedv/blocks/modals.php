<?php
/**
 * Модальные окна
 * Повторяющийся блок для всех страниц
 *
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}
?>

<!-- Модальное окно 1 -->
<div id="modal1" class="modal hidden">
	<div class="modal-content sta">
		<span class="close-modal"></span>
		<h2 class="modal-title">Заголовок</h2>
		<p>Пожалуйста, введите контактную информацию и наш менеджер свяжется с вами для удобного времени просмотра.</p>
		<form action="" class="forms needs-validation">
			<div class="form-group">
				<input type="tel" class="phone" placeholder="Ваш телефон" required>
				<button type="submit" class="btn btn-green">Заказать звонок</button>
			</div>
			<label class="checks">
				<input class="checkbox" type="checkbox" checked="" name="checkbox-test">
				<span class="checkbox-custom"></span>
				<span class="label">Я даю согласие на обработку моих <a href="#">персональных данных</a></span>
			</label>
		</form>
	</div>
</div>

<!-- Модальное окно - сообщение отправлено -->
<div id="sent-modal" class="modal hidden">
	<div class="modal-content">
		<span class="close-modal"></span>
		<h2 class="modal-title">Спасибо</h2>
		<p>Мы получили вашу заявку и ответим Вам в течении 15 минут</p>
	</div>
</div>
