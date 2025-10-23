<?php
/**
 * Test template for kvartiry module
 */

get_header(); ?>

<div class="container">
    <div class="content">
        <h1>Тест модуля квартир</h1>
        
        <?php
        // Проверяем, что функции модуля доступны
        if (function_exists('nedv_kvartiry_get_filter_data')) {
            echo '<p style="color: green;">✅ Функция nedv_kvartiry_get_filter_data доступна</p>';
            
            // Тестируем получение данных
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
            
            $filter_data = nedv_kvartiry_get_filter_data($url_params);
            
            if ($filter_data) {
                echo '<p style="color: green;">✅ Данные фильтрации получены успешно</p>';
                echo '<pre>' . print_r($filter_data, true) . '</pre>';
            } else {
                echo '<p style="color: red;">❌ Ошибка получения данных фильтрации</p>';
            }
        } else {
            echo '<p style="color: red;">❌ Функция nedv_kvartiry_get_filter_data не найдена</p>';
        }
        
        if (function_exists('nedv_kvartiry_generate_custom_select')) {
            echo '<p style="color: green;">✅ Функция nedv_kvartiry_generate_custom_select доступна</p>';
        } else {
            echo '<p style="color: red;">❌ Функция nedv_kvartiry_generate_custom_select не найдена</p>';
        }
        
        if (function_exists('generate_custom_select')) {
            echo '<p style="color: green;">✅ Функция generate_custom_select доступна</p>';
        } else {
            echo '<p style="color: red;">❌ Функция generate_custom_select не найдена</p>';
        }
        ?>
        
        <!-- Простая форма для тестирования -->
        <form class="filters property-filters" action="" method="">
            <div class="filter-blk filter1">
                <label>Тип недвижимости:</label>
                <select name="property_type" id="property_type">
                    <option value="">Выберите...</option>
                    <option value="kvartiry">Квартиры</option>
                    <option value="doma">Дома</option>
                </select>
            </div>
            
            <div class="filter-blk filter2">
                <label>Комнаты:</label>
                <select name="rooms" id="rooms">
                    <option value="">Выберите...</option>
                    <option value="1">1-комнатная</option>
                    <option value="2">2-комнатная</option>
                    <option value="3">3-комнатная</option>
                </select>
            </div>
            
            <div class="filter-blk filter3">
                <label>Отделка:</label>
                <select name="finishing" id="finishing">
                    <option value="">Выберите...</option>
                    <option value="euro">Евро</option>
                    <option value="standard">Стандарт</option>
                </select>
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
