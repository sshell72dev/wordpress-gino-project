<?php
/**
 * Test template to check if module works
 */

get_header(); ?>

<div class="container">
    <div class="content">
        <h1>Тест модуля квартир</h1>
        
        <?php
        // Проверяем доступность функций
        echo '<div style="background: #f0f0f0; padding: 10px; margin: 10px 0;">';
        echo '<h3>Проверка функций модуля:</h3>';
        echo 'nedv_kvartiry_get_filter_data: ' . (function_exists('nedv_kvartiry_get_filter_data') ? '✅ найдена' : '❌ не найдена') . '<br>';
        echo 'nedv_kvartiry_generate_custom_select: ' . (function_exists('nedv_kvartiry_generate_custom_select') ? '✅ найдена' : '❌ не найдена') . '<br>';
        echo 'generate_custom_select: ' . (function_exists('generate_custom_select') ? '✅ найдена' : '❌ не найдена') . '<br>';
        echo 'nedv_get_filter_data_for_template: ' . (function_exists('nedv_get_filter_data_for_template') ? '✅ найдена' : '❌ не найдена') . '<br>';
        echo '</div>';
        
        // Проверяем текущую страницу
        echo '<div style="background: #e0e0e0; padding: 10px; margin: 10px 0;">';
        echo '<h3>Информация о странице:</h3>';
        echo 'is_tax: ' . (is_tax() ? 'да' : 'нет') . '<br>';
        echo 'is_tax(property_type): ' . (is_tax('property_type') ? 'да' : 'нет') . '<br>';
        $current_term = get_queried_object();
        echo 'Текущий термин: ' . ($current_term ? $current_term->slug : 'не определен') . '<br>';
        echo 'get_query_var(property_type): ' . get_query_var('property_type') . '<br>';
        echo '</div>';
        
        // Тестируем получение данных
        if (function_exists('nedv_kvartiry_get_filter_data')) {
            echo '<div style="background: #d0f0d0; padding: 10px; margin: 10px 0;">';
            echo '<h3>Тест получения данных:</h3>';
            
            $url_params = array(
                'property_type' => 'kvartiry',
                'rooms' => '',
                'area_from' => '',
                'area_to' => '',
                'price_from' => '',
                'price_to' => '',
                'finishing' => '',
                'search' => '',
            );
            
            try {
                $filter_data = nedv_kvartiry_get_filter_data($url_params);
                echo 'Данные получены успешно!<br>';
                echo 'Количество типов недвижимости: ' . count($filter_data['property_types']) . '<br>';
                echo 'Количество вариантов комнат: ' . count($filter_data['rooms_options']) . '<br>';
                echo 'Количество вариантов отделки: ' . count($filter_data['finishing_options']) . '<br>';
            } catch (Exception $e) {
                echo 'Ошибка: ' . $e->getMessage() . '<br>';
            }
            echo '</div>';
        }
        ?>
        
        <!-- Простая форма для тестирования -->
        <form class="filters property-filters" action="" method="">
            <div class="filter-blk filter1">
                <label>Тип недвижимости:</label>
                <?php 
                if (function_exists('nedv_kvartiry_generate_custom_select')) {
                    $test_options = array(
                        array('value' => 'kvartiry', 'label' => 'Квартиры'),
                        array('value' => 'doma', 'label' => 'Дома'),
                    );
                    echo nedv_kvartiry_generate_custom_select('property_type', 'property_type', $test_options, 'kvartiry', 'Выберите...');
                } else {
                    echo '<select name="property_type" id="property_type"><option value="">Выберите...</option></select>';
                }
                ?>
            </div>
            
            <div class="filter-blk filter2">
                <label>Комнаты:</label>
                <?php 
                if (function_exists('nedv_kvartiry_generate_custom_select')) {
                    $test_rooms = array(
                        array('value' => '1', 'label' => '1-комнатная'),
                        array('value' => '2', 'label' => '2-комнатная'),
                        array('value' => '3', 'label' => '3-комнатная'),
                    );
                    echo nedv_kvartiry_generate_custom_select('rooms', 'rooms', $test_rooms, '', 'Выберите...');
                } else {
                    echo '<select name="rooms" id="rooms"><option value="">Выберите...</option></select>';
                }
                ?>
            </div>
            
            <button type="submit" class="btn btn-blue">Тест фильтрации</button>
        </form>
        
        <!-- Контейнер для результатов -->
        <div class="offers-row offers-table apartment-row">
            <p>Результаты будут здесь...</p>
        </div>
    </div>
</div>

<?php get_footer(); ?>
