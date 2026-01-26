<?php
/**
 * Шаблон фильтров застройщика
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
?>

<form class="filters developer-filters" action="" method="">
    <div class="filter-blk">
        <span class="filter-title">Отделка:</span>
        <div class="developer-select">
            <div class="custom-select-wrapper">
                <select name="finishing" id="finishing">
                    <?php if (!empty($finishing_options)): ?>
                        <?php foreach ($finishing_options as $finishing): ?>
                            <option value="<?php echo esc_attr($finishing); ?>"><?php echo esc_html($finishing); ?></option>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <option value="Под отделку">Под отделку</option>
                        <option value="Евро">Евро</option>
                        <option value="Стандарт">Стандарт</option>
                        <option value="Чистовая с мебелью">Чистовая с мебелью</option>
                        <option value="Чистовая">Чистовая</option>
                        <option value="Предчистовая">Предчистовая</option>
                        <option value="Без отделки">Без отделки</option>
                    <?php endif; ?>
                </select>
                <div class="custom-select">
                    <div class="custom-select__trigger">
                        <?php echo !empty($finishing_options) ? esc_html($finishing_options[0]) : 'Под отделку'; ?>
                    </div>
                    <div class="custom-options">
                        <?php if (!empty($finishing_options)): ?>
                            <?php foreach ($finishing_options as $index => $finishing): ?>
                                <div class="custom-option <?php echo $index === 0 ? 'selected' : ''; ?>">
                                    <?php echo esc_html($finishing); ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="custom-option selected">Под отделку</div>
                            <div class="custom-option">Евро</div>
                            <div class="custom-option">Стандарт</div>
                            <div class="custom-option">Чистовая с мебелью</div>
                            <div class="custom-option">Чистовая</div>
                            <div class="custom-option">Предчистовая</div>
                            <div class="custom-option">Без отделки</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="filter-blk">
        <span class="filter-title">Количество комнат:</span>
        <div class="filter-btn-group developer-group">
            <?php if (!empty($rooms_options)): ?>
                <?php foreach ($rooms_options as $rooms): ?>
                    <button class="filter-btn" data-rooms="<?php echo esc_attr($rooms); ?>">
                        <?php echo $rooms == 0 ? 'Студия' : esc_html($rooms); ?>
                    </button>
                <?php endforeach; ?>
            <?php else: ?>
                <button class="filter-btn">Cтудия</button>
                <button class="filter-btn">1</button>
                <button class="filter-btn">2</button>
                <button class="filter-btn">3</button>
                <button class="filter-btn">4</button>
                <button class="filter-btn">5</button>
                <button class="filter-btn">6+</button>
            <?php endif; ?>
        </div>
    </div>

    <div class="filter-blk">
        <span class="filter-title">Площадь, м²</span>
        <div class="filter-form">
            <span>от</span> <input type="text" name="area_from" placeholder="<?php echo esc_attr($area_min); ?>"
                value="<?php echo esc_attr($area_min); ?>">
            <span>до</span><input type="text" name="area_to" placeholder="<?php echo esc_attr($area_max); ?>"
                value="<?php echo esc_attr($area_max); ?>">
            <span>м²</span>
        </div>
    </div>

    <div class="filter-blk">
        <span class="filter-title">Цена</span>
        <div class="filter-form">
            <span>от</span> <input type="text" name="price_from" placeholder="<?php echo esc_attr($price_min); ?>"
                value="<?php echo esc_attr($price_min); ?>">
            <span>до</span><input type="text" name="price_to" placeholder="<?php echo esc_attr($price_max); ?>"
                value="<?php echo esc_attr($price_max); ?>">
            <span>₽</span>
        </div>
    </div>

    <div class="developer-row">
        <div class="filter-blk developer-select">
            <div class="custom-select-wrapper">
                <select name="delivery_date" id="delivery_date">
                    <option value="">Срок сдачи</option>
                    <?php if (!empty($delivery_options)): ?>
                        <?php foreach ($delivery_options as $delivery): ?>
                            <option value="<?php echo esc_attr($delivery); ?>"><?php echo esc_html($delivery); ?></option>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <option value="Сдан">Сдан</option>
                        <option value="2024">2024</option>
                        <option value="2025">2025</option>
                        <option value="2026">2026</option>
                        <option value="2027 и позднее">2027 и позднее</option>
                    <?php endif; ?>
                </select>
                <div class="custom-select">
                    <div class="custom-select__trigger">Срок сдачи</div>
                    <div class="custom-options">
                        <div class="custom-option selected">Срок сдачи</div>
                        <?php if (!empty($delivery_options)): ?>
                            <?php foreach ($delivery_options as $delivery): ?>
                                <div class="custom-option"><?php echo esc_html($delivery); ?></div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="custom-option">Сдан</div>
                            <div class="custom-option">2024</div>
                            <div class="custom-option">2025</div>
                            <div class="custom-option">2026</div>
                            <div class="custom-option">2027 и позднее</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="filter-btn-group">
            <button type="button" class="filter-btn filter-btn-table icon1 active">Плиткой</button>
            <button type="button" class="filter-btn filter-btn-list icon2">Списком</button>
            <button type="button" class="filter-btn icon3">Показать на карте</button>
        </div>

        <div class="filter-more 7">
            <button type="reset" class="btn filtr-btn-reset">Сбросить фильтры</button>
            <button class="btn btn-blue filtr-btn-view"><?php echo esc_html($total_objects); ?> объявлений</button>
        </div>
    </div>
</form>