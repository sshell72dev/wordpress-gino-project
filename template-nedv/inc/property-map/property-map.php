<?php
/**
 * Модуль карты для страницы объекта недвижимости (single-property)
 * 
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Получаем данные для карты
$address = get_field('address');
$coordinates = get_field('coordinates');
$latitude = get_field('latitude');
$longitude = get_field('longitude');
$map_iframe = get_field('map_iframe');

// Определяем, какой тип карты использовать
$use_leaflet = true; // Используем Leaflet вместо iframe
$has_coordinates = false;
$final_lat = null;
$final_lng = null;

// Проверяем наличие координат
if (!empty($coordinates) && is_array($coordinates) && count($coordinates) === 2) {
    $final_lat = floatval($coordinates[0]);
    $final_lng = floatval($coordinates[1]);
    $has_coordinates = true;
} elseif (!empty($latitude) && !empty($longitude) && is_numeric($latitude) && is_numeric($longitude)) {
    $final_lat = floatval($latitude);
    $final_lng = floatval($longitude);
    $has_coordinates = true;
}

// Если координат нет, но есть адрес - будем геокодировать через JS
$needs_geocoding = !$has_coordinates && !empty($address);
?>

<section class="object-map light" id="map">
    <div class="container">
        <div class="column-block">
            <div class="content">
                <h2 class="title"><?php esc_html_e('Расположение на карте', 'nedv'); ?></h2>
                <?php if (!empty($address)): ?>
                    <p><?php echo esc_html($address); ?></p>
                <?php endif; ?>
            </div>
            <div class="map-section">
                <div class="map-container">
                    <?php if ($use_leaflet): ?>
                        <!-- Leaflet карта -->
                        <div id="property-map-container" class="property-map-container"
                            data-post-id="<?php echo esc_attr(get_the_ID()); ?>"
                            data-address="<?php echo esc_attr($address ? $address : ''); ?>"
                            data-latitude="<?php echo $final_lat !== null ? esc_attr($final_lat) : ''; ?>"
                            data-longitude="<?php echo $final_lng !== null ? esc_attr($final_lng) : ''; ?>"
                            style="min-height: 400px; height: 100%; width: 100%;"></div>
                    <?php else: ?>
                        <!-- Fallback на iframe если указан -->
                        <?php if (!empty($map_iframe)): ?>
                            <?php echo wp_kses_post($map_iframe); ?>
                        <?php else: ?>
                            <div id="property-map-container" class="property-map-container"
                                data-post-id="<?php echo esc_attr(get_the_ID()); ?>"
                                data-address="<?php echo esc_attr($address ? $address : ''); ?>"
                                data-latitude="<?php echo $final_lat !== null ? esc_attr($final_lat) : ''; ?>"
                                data-longitude="<?php echo $final_lng !== null ? esc_attr($final_lng) : ''; ?>"
                                style="min-height: 400px; height: 100%; width: 100%;"></div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>