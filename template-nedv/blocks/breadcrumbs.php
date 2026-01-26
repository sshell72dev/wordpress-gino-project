<?php
/**
 * Хлебные крошки (breadcrumbs)
 * Повторяющийся блок для всех страниц
 *
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Получаем текущую страницу
$current_page = '';
$breadcrumbs = array();

// Главная страница
$breadcrumbs[] = array(
    'title' => 'Главная',
    'url' => home_url('/'),
    'active' => false
);

// Определяем текущую страницу
if (is_tax('property_type')) {
    $current_term = get_queried_object();
    if ($current_term) {
        $breadcrumbs[] = array(
            'title' => 'Городская недвижимость',
            'url' => '#',
            'active' => false
        );
        $breadcrumbs[] = array(
            'title' => $current_term->name,
            'url' => '',
            'active' => true
        );
    }
} elseif (is_post_type_archive('developer')) {
    // Архив застройщиков
    $breadcrumbs[] = array(
        'title' => 'Застройщики',
        'url' => '',
        'active' => true
    );
} elseif (is_singular('developer')) {
    // Страница одного застройщика
    $breadcrumbs[] = array(
        'title' => 'Застройщики',
        'url' => get_post_type_archive_link('developer'),
        'active' => false
    );
    $breadcrumbs[] = array(
        'title' => get_the_title(),
        'url' => '',
        'active' => true
    );
} elseif (is_page()) {
    $page_title = get_the_title();
    $breadcrumbs[] = array(
        'title' => $page_title,
        'url' => '',
        'active' => true
    );
} elseif (is_single()) {
    $post_type = get_post_type();
    if ($post_type === 'property') {
        $breadcrumbs[] = array(
            'title' => 'Недвижимость',
            'url' => '#',
            'active' => false
        );
    }
    $breadcrumbs[] = array(
        'title' => get_the_title(),
        'url' => '',
        'active' => true
    );
}
?>

<!-- Хлебные крошки -->
<div class="breadcrumb-block">
    <div class="container">
        <ul class="breadcrumb unstyled">
            <?php foreach ($breadcrumbs as $crumb): ?>
                <li class="breadcrumb-item<?php echo $crumb['active'] ? ' active' : ''; ?>"<?php echo $crumb['active'] ? ' aria-current="page"' : ''; ?>>
                    <?php if ($crumb['active']): ?>
                        <?php echo esc_html($crumb['title']); ?>
                    <?php else: ?>
                        <a href="<?php echo esc_url($crumb['url']); ?>"><?php echo esc_html($crumb['title']); ?></a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
