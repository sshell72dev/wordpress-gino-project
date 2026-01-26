<?php
/**
 * Шаблон фильтров для объектов застройщика
 *
 * @package nedv
 */

// Предотвращаем прямой доступ
if (!defined('ABSPATH')) {
    exit;
}

// Получаем ID текущего застройщика
$developer_id = get_the_ID();

// Получаем данные для фильтров
$filter_data = nedv_get_developer_filter_data($developer_id);

// Извлекаем данные
$finishing_options = $filter_data['finishing_options'];
$rooms_options = $filter_data['rooms_options'];
$area_min = $filter_data['area_min'];
$area_max = $filter_data['area_max'];
$price_min = $filter_data['price_min'];
$price_max = $filter_data['price_max'];
$delivery_options = $filter_data['delivery_options'];
$total_objects = $filter_data['total_objects'];

// Преобразуем price_min и price_max в числа для форматирования
$price_min_num = is_numeric($price_min) ? (float) $price_min : 0;
$price_max_num = is_numeric($price_max) ? (float) $price_max : 0;

// Маппинг значений отделки
$finishing_labels = [
    'clean' => 'Чистовая',
    'euro' => 'Евро',
    'furnished' => 'Чистовая с мебелью',
    'standard' => 'Стандарт',
    'pre_clean' => 'Предчистовая',
    'no_finishing' => 'Без отделки',
    'Под отделку' => 'Под отделку'
];
?>

<form class="filters developer-filters" action="" method="">
    <div class="filter-blk">
        <span class="filter-title">Отделка:</span>
        <div class="developer-select">
            <div class="custom-select-wrapper">
                <select name="finishing" id="finishing">
                    <option value="all">Все варианты</option>
                    <?php foreach ($finishing_options as $finishing): ?>
                        <?php
                        $finishing_value = $finishing;
                        $finishing_display = isset($finishing_labels[$finishing]) ? $finishing_labels[$finishing] : $finishing;
                        ?>
                        <option value="<?php echo esc_attr($finishing_value); ?>">
                            <?php echo esc_html($finishing_display); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="custom-select">
                    <div class="custom-select__trigger">Все варианты</div>
                    <div class="custom-options">
                        <div class="custom-option selected" data-value="all">Все варианты</div>
                        <?php foreach ($finishing_options as $finishing): ?>
                            <?php
                            $finishing_value = $finishing;
                            $finishing_display = isset($finishing_labels[$finishing]) ? $finishing_labels[$finishing] : $finishing;
                            ?>
                            <div class="custom-option" data-value="<?php echo esc_attr($finishing_value); ?>">
                                <?php echo esc_html($finishing_display); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="filter-blk">
        <span class="filter-title">Количество комнат:</span>
        <div class="filter-btn-group developer-group">
            <button type="button" class="filter-btn" data-rooms="all">Все</button>
            <?php foreach ($rooms_options as $rooms): ?>
                <button type="button" class="filter-btn" data-rooms="<?php echo esc_attr($rooms); ?>">
                    <?php echo ($rooms == 0) ? 'Студия' : esc_html($rooms); ?>
                    <?php if ($rooms == 6): ?>+<?php endif; ?>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="filter-blk">
        <span class="filter-title">Площадь, м²</span>
        <div class="filter-form">
            <span>от</span>
            <input type="text" name="area_from" id="area_from" placeholder="<?php echo esc_attr($area_min); ?>"
                value="">
            <span>до</span>
            <input type="text" name="area_to" id="area_to" placeholder="<?php echo esc_attr($area_max); ?>" value="">
            <span>м²</span>
        </div>
    </div>

    <div class="filter-blk">
        <span class="filter-title">Цена</span>
        <div class="filter-form">
            <span>от</span>
            <input type="text" name="price_from" id="price_from"
                placeholder="<?php echo esc_attr($price_min_num > 0 ? number_format($price_min_num, 0, ',', ' ') : '0'); ?>"
                value="">
            <span>до</span>
            <input type="text" name="price_to" id="price_to"
                placeholder="<?php echo esc_attr($price_max_num > 0 ? number_format($price_max_num, 0, ',', ' ') : '0'); ?>"
                value="">
            <span>₽</span>
        </div>
    </div>

    <div class="developer-row">
        <div class="filter-blk developer-select">
            <div class="custom-select-wrapper">
                <select name="delivery_date" id="delivery_date">
                    <option value="all">Срок сдачи</option>
                    <?php foreach ($delivery_options as $delivery): ?>
                        <option value="<?php echo esc_attr($delivery); ?>"><?php echo esc_html($delivery); ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="custom-select">
                    <div class="custom-select__trigger">Срок сдачи</div>
                    <div class="custom-options">
                        <div class="custom-option selected" data-value="all">Срок сдачи</div>
                        <?php foreach ($delivery_options as $delivery): ?>
                            <div class="custom-option" data-value="<?php echo esc_attr($delivery); ?>">
                                <?php echo esc_html($delivery); ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="filter-btn-group">
            <button type="button" class="filter-btn filter-btn-table icon1 active" data-view="table">Плиткой</button>
            <button type="button" class="filter-btn filter-btn-list icon2" data-view="list">Списком</button>
            <button type="button" class="filter-btn icon3" data-view="map">Показать на карте</button>
        </div>

        <div class="filter-more 6">
            <button type="reset" class="btn filtr-btn-reset">Сбросить фильтры</button>
            <button type="button" class="btn btn-blue filtr-btn-view"
                disabled><?php echo esc_html(number_format($total_objects, 0, ',', ' ')); ?> объявлений</button>
        </div>
    </div>
</form>