<?php
/**
 * Template Name: Избранное
 * Description: Страница с избранными объектами недвижимости (favorites)
 */

get_header();

// Читаем список ID из параметра ids (из localStorage будет подставлено скриптом ниже)
$ids_param = isset($_GET['ids']) ? sanitize_text_field(wp_unslash($_GET['ids'])) : '';
$favorite_ids = [];
if (!empty($ids_param)) {
    $favorite_ids = array_filter(array_map('intval', explode(',', $ids_param)));
}

// Готовим запрос, если есть ID
$favorites_query = null;
if (!empty($favorite_ids)) {
    $favorites_query = new WP_Query([
        'post_type' => 'property',
        'post__in' => $favorite_ids,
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
                    <h1 class="title"><?php esc_html_e('Избранное', 'nedv'); ?></h1>
                    <p class="subtitle" id="favorites-count">
                        <?php
                        if ($favorites_query instanceof WP_Query) {
                            echo esc_html($favorites_query->found_posts);
                        } else {
                            echo '0';
                        }
                        ?>
                        <?php esc_html_e('объектов недвижимости', 'nedv'); ?>
                    </p>
                </div>

                <div class="offers-row" id="favorites-list">
                    <?php if ($favorites_query instanceof WP_Query && $favorites_query->have_posts()): ?>
                        <?php while ($favorites_query->have_posts()):
                            $favorites_query->the_post(); ?>
                            <div class="offer-item">
                                <div class="offer-image">
                                    <a href="<?php the_permalink(); ?>">
                                        <?php
                                        $img_url = '';
                                        $img_alt = esc_attr(get_the_title());
                                        $gallery = get_field('gallery');

                                        if ($gallery && is_array($gallery)) {
                                            // Берем первый элемент и нормализуем
                                            $first = $gallery[0];
                                            if (is_numeric($first)) {
                                                $img_url = wp_get_attachment_image_url((int) $first, 'medium');
                                                $img_alt = get_post_meta((int) $first, '_wp_attachment_image_alt', true) ?: $img_alt;
                                            } elseif (is_array($first)) {
                                                if (!empty($first['sizes']['medium'])) {
                                                    $img_url = $first['sizes']['medium'];
                                                } elseif (!empty($first['url'])) {
                                                    $img_url = $first['url'];
                                                } elseif (!empty($first['ID'])) {
                                                    $img_url = wp_get_attachment_image_url((int) $first['ID'], 'medium');
                                                    $img_alt = get_post_meta((int) $first['ID'], '_wp_attachment_image_alt', true) ?: $img_alt;
                                                } elseif (!empty($first['id'])) {
                                                    $img_url = wp_get_attachment_image_url((int) $first['id'], 'medium');
                                                    $img_alt = get_post_meta((int) $first['id'], '_wp_attachment_image_alt', true) ?: $img_alt;
                                                }
                                                if (!empty($first['alt'])) {
                                                    $img_alt = $first['alt'];
                                                }
                                            }
                                        }

                                        if (!$img_url && has_post_thumbnail()) {
                                            $img_url = get_the_post_thumbnail_url(get_the_ID(), 'medium');
                                            $thumb_id = get_post_thumbnail_id(get_the_ID());
                                            if ($thumb_id) {
                                                $img_alt = get_post_meta($thumb_id, '_wp_attachment_image_alt', true) ?: $img_alt;
                                            }
                                        }

                                        if (!$img_url) {
                                            $img_url = get_template_directory_uri() . '/template-nedv/assets/img/property-default.jpg';
                                        }

                                        if ($img_url) {
                                            echo '<img src="' . esc_url($img_url) . '" alt="' . esc_attr($img_alt) . '">';
                                        }
                                        ?>
                                    </a>
                                    <div class="offer-info flex">
                                        <span class="offer-id">ID <?php echo get_the_ID(); ?></span>
                                        <span class="favorite-btn active" data-id="<?php echo get_the_ID(); ?>"></span>
                                    </div>
                                </div>
                                <div class="offer-content">
                                    <div class="offer-title">
                                        <a href="<?php the_permalink(); ?>"><span><?php the_title(); ?></span></a>
                                        <?php if (get_field('address')): ?>
                                            <p><?php echo esc_html(get_field('address')); ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="offer-price flex">
                                        <div class="price-block">
                                            <?php if (get_field('price')): ?>
                                                <span
                                                    class="current-price"><?php echo number_format((float) get_field('price'), 0, ',', ' '); ?>
                                                    ₽</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="offer-btn">
                                            <a href="<?php the_permalink(); ?>"
                                                class="btn btn-blue"><?php esc_html_e('Подробнее', 'nedv'); ?></a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile;
                        wp_reset_postdata(); ?>
                    <?php else: ?>
                        <div class="sm-cont" id="favorites-empty">
                            <p><?php esc_html_e('Список избранного пуст. Добавьте объекты, чтобы увидеть их здесь.', 'nedv'); ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="sm-cont">
                    <button class="btn btn-outline-blue"
                        id="favorites-clear"><?php esc_html_e('Очистить избранное', 'nedv'); ?></button>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
    (function () {
        // Ключ localStorage, используемый модулем избранного
        var STORAGE_KEY = 'nedv_favorites';

        function parseIdsFromStorageValue(raw) {
            try {
                var parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) return parsed.map(function (v) { return parseInt(v, 10); }).filter(Boolean);
                if (parsed && typeof parsed === 'object') return Object.keys(parsed).map(function (k) { return parseInt(k, 10); }).filter(Boolean);
            } catch (e) { }
            return [];
        }

        function getFavoriteIds() {
            // Предпочитаем API модуля, если доступен
            if (window.NedvFavorite && typeof NedvFavorite.getAllFavorites === 'function') {
                var ids = NedvFavorite.getAllFavorites();
                if (Array.isArray(ids) && ids.length) return ids.map(function (v) { return parseInt(v, 10); }).filter(Boolean);
            }
            // Иначе читаем напрямую из localStorage
            var raw = localStorage.getItem(STORAGE_KEY);
            if (raw) {
                return parseIdsFromStorageValue(raw);
            }
            return [];
        }

        // Если сервер не получил ids, подставляем из client-side и перезагружаем
        var url = new URL(window.location.href);
        if (!url.searchParams.get('ids')) {
            var ids = getFavoriteIds();
            if (ids.length) {
                url.searchParams.set('ids', ids.join(','));
                window.location.replace(url.toString());
                return;
            }
        }

        // Очистка избранного
        var clearBtn = document.getElementById('favorites-clear');
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                localStorage.removeItem(STORAGE_KEY);
                if (window.NedvFavorite && typeof NedvFavorite.clearAll === 'function') {
                    NedvFavorite.clearAll();
                }
                var list = document.getElementById('favorites-list');
                var count = document.getElementById('favorites-count');
                if (list) list.innerHTML = '<div class="sm-cont"><p>Список избранного пуст. Добавьте объекты, чтобы увидеть их здесь.</p></div>';
                if (count) count.innerText = '0';
                var newUrl = new URL(window.location.href);
                newUrl.searchParams.delete('ids');
                history.replaceState({}, '', newUrl.toString());
            });
        }
    })();
</script>

<?php get_footer(); ?>