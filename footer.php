<?php
/**
 * The template for displaying the footer
 *
 * @package nedv
 */
?>

<footer>
	<div class="container">
		<?php
		// Подключаем блок футера с ACF полями
		get_template_part('template-nedv/blocks/footer-contacts');
		?>
	</div>
</footer>

<?php
// Подключаем модальные окна
get_template_part('template-nedv/blocks/modals');
?>

<?php wp_footer(); ?>
</body>

</html>