<?php
/**
 * Template Name: Сравнение
 * Description: Страница сравнения выбранных объектов
 */

get_header();

$ids_param = isset($_GET['ids']) ? sanitize_text_field(wp_unslash($_GET['ids'])) : '';
$ids = [];
if (!empty($ids_param)) {
    $ids = array_filter(array_map('intval', explode(',', $ids_param)));
}

$q = null;
if (!empty($ids)) {
    $q = new WP_Query([
        'post_type' => 'property',
        'post__in' => $ids,
        'posts_per_page' => -1,
        'orderby' => 'post__in',
    ]);
}
?>

<main>
    <section class="special-offers light">
        <div class="container">
            <div class="column-block">
                <div class="content">
                    <h1 class="title"><?php esc_html_e('Сравнение', 'nedv'); ?></h1>
                </div>
                <div class="offers-row" id="compare-list">
                    <?php if ($q instanceof WP_Query && $q->have_posts()): ?>
                        <table class="compare-table">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e('Параметр', 'nedv'); ?></th>
                                    <?php while ($q->have_posts()):
                                        $q->the_post(); ?>
                                        <th><?php the_title(); ?></th>
                                    <?php endwhile;
                                    wp_reset_postdata(); ?>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><?php esc_html_e('Цена', 'nedv'); ?></td>
                                    <?php foreach ($ids as $id): ?>
                                        <td><?php echo number_format((float) get_field('price', $id), 0, ',', ' '); ?> ₽</td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <td><?php esc_html_e('Адрес', 'nedv'); ?></td>
                                    <?php foreach ($ids as $id): ?>
                                        <td><?php echo esc_html(get_field('address', $id)); ?></td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <td><?php esc_html_e('Площадь', 'nedv'); ?></td>
                                    <?php foreach ($ids as $id): ?>
                                        <td><?php echo esc_html(get_field('area', $id)); ?> м²</td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <td><?php esc_html_e('Комнат', 'nedv'); ?></td>
                                    <?php foreach ($ids as $id): ?>
                                        <td><?php echo esc_html(get_field('rooms', $id)); ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <div class="sm-cont">
                            <p><?php esc_html_e('Список сравнения пуст. Добавьте объекты и обновите страницу.', 'nedv'); ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="sm-cont">
                    <button class="btn btn-outline-blue"
                        id="compare-clear"><?php esc_html_e('Очистить сравнение', 'nedv'); ?></button>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
    (function () {
        var STORAGE_KEY = 'nedv_compare';
        function getIds() {
            try { var raw = localStorage.getItem(STORAGE_KEY); if (!raw) return []; var arr = JSON.parse(raw); if (Array.isArray(arr)) return arr.map(function (v) { return parseInt(v, 10); }).filter(Boolean); } catch (e) { }
            return [];
        }
        var url = new URL(window.location.href);
        if (!url.searchParams.get('ids')) {
            var ids = getIds();
            if (ids.length) { url.searchParams.set('ids', ids.join(',')); window.location.replace(url.toString()); return; }
        }
        document.getElementById('compare-clear')?.addEventListener('click', function () {
            localStorage.removeItem(STORAGE_KEY);
            if (window.NedvCompare) { NedvCompare.clear(); }
            var newUrl = new URL(window.location.href); newUrl.searchParams.delete('ids'); history.replaceState({}, '', newUrl.toString());
            location.reload();
        });
    })();
</script>

<?php get_footer(); ?>