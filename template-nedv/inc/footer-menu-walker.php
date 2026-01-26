<?php
/**
 * Custom Walker для меню футера
 * Сохраняет верстку с заголовками
 * 
 * @package nedv
 */

if (!defined('ABSPATH')) {
    exit;
}

class Footer_Menu_Walker extends Walker_Nav_Menu
{

    /**
     * Начало элемента списка (li)
     */
    function start_lvl(&$output, $depth = 0, $args = null)
    {
        // Не выводим вложенные уровни для футера
    }

    /**
     * Конец элемента списка (li)
     */
    function end_lvl(&$output, $depth = 0, $args = null)
    {
        // Не выводим вложенные уровни для футера
    }

    /**
     * Начало элемента (li)
     */
    function start_el(&$output, $item, $depth = 0, $args = null, $id = 0)
    {
        if (!isset($args)) {
            $args = new stdClass();
        }

        $indent = ($depth) ? str_repeat("\t", $depth) : '';

        $classes = empty($item->classes) ? array() : (array) $item->classes;
        $classes[] = 'menu-item-' . $item->ID;

        $class_names = join(' ', apply_filters('nav_menu_css_class', array_filter($classes), $item, $args));
        $class_names = $class_names ? ' class="' . esc_attr($class_names) . '"' : '';

        $id = apply_filters('nav_menu_item_id', 'menu-item-' . $item->ID, $item, $args);
        $id = $id ? ' id="' . esc_attr($id) . '"' : '';

        $output .= $indent . '<li' . $id . $class_names . '>';

        $attributes = !empty($item->attr_title) ? ' title="' . esc_attr($item->attr_title) . '"' : '';
        $attributes .= !empty($item->target) ? ' target="' . esc_attr($item->target) . '"' : '';
        $attributes .= !empty($item->xfn) ? ' rel="' . esc_attr($item->xfn) . '"' : '';
        $attributes .= !empty($item->url) ? ' href="' . esc_attr($item->url) . '"' : '';

        $item_output = isset($args->before) ? $args->before : '';
        $item_output .= '<a' . $attributes . '>';
        $item_output .= (isset($args->link_before) ? $args->link_before : '') . apply_filters('the_title', $item->title, $item->ID) . (isset($args->link_after) ? $args->link_after : '');
        $item_output .= '</a>';
        $item_output .= isset($args->after) ? $args->after : '';

        $output .= apply_filters('walker_nav_menu_start_el', $item_output, $item, $depth, $args);
    }

    /**
     * Конец элемента (li)
     */
    function end_el(&$output, $item, $depth = 0, $args = null)
    {
        $output .= "</li>\n";
    }
}

/**
 * Функция для вывода меню футера с заголовком
 */
function nedv_render_footer_menu($menu_location, $menu_title, $show_title_if_empty = true)
{
    // Получаем ID меню по локации
    $locations = get_nav_menu_locations();
    $has_menu = isset($locations[$menu_location]) && has_nav_menu($menu_location);

    // Если меню не назначено и не нужно показывать заголовок, не выводим ничего
    if (!$has_menu && !$show_title_if_empty) {
        return;
    }

    // Используем переданный заголовок
    $title = $menu_title;

    ?>
    <div class="nav-column">
        <?php if (!empty($title)): ?>
            <h3><?php echo esc_html($title); ?></h3>
        <?php endif; ?>
        <?php if ($has_menu): ?>
            <ul class="nav-links unstyled">
                <?php
                wp_nav_menu([
                    'theme_location' => $menu_location,
                    'container' => false,
                    'items_wrap' => '%3$s',
                    'walker' => new Footer_Menu_Walker(),
                    'fallback_cb' => false,
                ]);
                ?>
            </ul>
        <?php endif; ?>
    </div>
    <?php
}

