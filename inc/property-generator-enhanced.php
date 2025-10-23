<?php
/**
 * Enhanced Property Data Generator with Taxonomy Support
 * Расширенный генератор данных для объектов недвижимости с поддержкой таксономии
 */

// Предотвращаем прямой доступ
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Nedv_Property_Data_Generator_Enhanced {
    
    private $metro_stations = [
        'Сретенский бульвар', 'Тургеневская', 'Чистые пруды', 'Кутузовская', 'Парк Победы',
        'Маяковская', 'Новогиреево', 'Сокольники', 'Красносельская', 'Комсомольская',
        'Курская', 'Таганская', 'Марксистская', 'Площадь Ильича', 'Римская',
        'Крестьянская застава', 'Пролетарская', 'Волгоградский проспект', 'Текстильщики',
        'Кузьминки', 'Рязанский проспект', 'Выхино', 'Лермонтовский проспект',
        'Жулебино', 'Котельники', 'Белорусская', 'Динамо', 'Аэропорт', 'Сокол',
        'Войковская', 'Балтийская', 'Стрешнево', 'Щукинская', 'Октябрьское поле',
        'Полежаевская', 'Беговая', 'Улица 1905 года', 'Баррикадная', 'Пушкинская',
        'Тверская', 'Театральная', 'Охотный ряд', 'Библиотека имени Ленина',
        'Кропоткинская', 'Парк культуры', 'Фрунзенская', 'Спортивная', 'Воробьёвы горы',
        'Университет', 'Проспект Вернадского', 'Юго-Западная', 'Тропарёво', 'Румянцево',
        'Саларьево', 'Филатов луг', 'Прокшино', 'Ольховая', 'Коммунарка'
    ];
    
    private $finishing_options = [
        'euro' => 'Евро',
        'standard' => 'Стандарт', 
        'furnished' => 'Чистовая с мебелью',
        'clean' => 'Чистовая',
        'pre-clean' => 'Предчистовая',
        'unfinished' => 'Без отделки'
    ];
    
    private $building_types = [
        'monolith' => 'Монолит',
        'brick' => 'Кирпич',
        'panel' => 'Панель',
        'block' => 'Блок',
        'monolith_brick' => 'Монолит-кирпич',
        'wood' => 'Дерево',
        'aerated_concrete' => 'Газобетон'
    ];
    
    private $window_types = [
        'plastic' => 'Пластиковые',
        'wooden' => 'Деревянные',
        'aluminum' => 'Алюминиевые',
        'composite' => 'Композитные'
    ];
    
    private $security_options = [
        'none' => 'Без охраны',
        'concierge' => 'Консьерж',
        'security_24' => 'Круглосуточная охрана',
        'video_surveillance' => 'Видеонаблюдение',
        'access_control' => 'Контроль доступа',
        'full_security' => 'Полная охрана'
    ];
    
    private $infrastructure_options = [
        'school' => 'Школа',
        'kindergarten' => 'Детский сад',
        'hospital' => 'Больница',
        'pharmacy' => 'Аптека',
        'supermarket' => 'Супермаркет',
        'bank' => 'Банк',
        'atm' => 'Банкомат',
        'restaurant' => 'Ресторан',
        'cafe' => 'Кафе',
        'fitness' => 'Фитнес-центр',
        'park' => 'Парк',
        'playground' => 'Детская площадка',
        'parking' => 'Парковка',
        'metro' => 'Метро',
        'bus_stop' => 'Автобусная остановка'
    ];
    
    private $utilities_options = [
        'central_heating' => 'Центральное отопление',
        'individual_heating' => 'Индивидуальное отопление',
        'gas' => 'Газ',
        'electricity' => 'Электричество',
        'hot_water' => 'Горячая вода',
        'cold_water' => 'Холодная вода',
        'sewerage' => 'Канализация',
        'internet' => 'Интернет',
        'cable_tv' => 'Кабельное ТВ',
        'satellite_tv' => 'Спутниковое ТВ'
    ];
    
    private $special_features = [
        'fireplace' => 'Камин',
        'jacuzzi' => 'Джакузи',
        'sauna' => 'Сауна',
        'balcony' => 'Балкон',
        'loggia' => 'Лоджия',
        'terrace' => 'Терраса',
        'garden' => 'Сад',
        'garage' => 'Гараж',
        'storage' => 'Кладовка',
        'wardrobe' => 'Гардеробная',
        'study' => 'Кабинет',
        'library' => 'Библиотека',
        'wine_cellar' => 'Винный погреб',
        'gym' => 'Спортзал',
        'home_cinema' => 'Домашний кинотеатр'
    ];
    
    private $property_descriptions = [
        'Продается квартира с отделкой в клубном доме. Планировка: гостиная-столовая с зоной кухни, спальни с собственными ванными и гардеробными, гостевой санузел.',
        'Выполнена отделка с применением натуральных материалов, установлена встроенная кухня с бытовой техникой.',
        'Выполнено панорамное остекление, окна ориентированы на 2 стороны: в тихий переулок и во двор.',
        'В комплексе предусмотрен подземный паркинг с возможностью покупки машино-мест.',
        'Современная планировка с большими окнами и высокими потолками. Квартира готова к проживанию.',
        'Эксклюзивная квартира в престижном районе с развитой инфраструктурой.',
        'Просторная квартира с качественной отделкой и современными инженерными системами.',
        'Квартира с панорамными окнами и видом на парк. Развитая инфраструктура района.',
        'Современная квартира в новом жилом комплексе с полным набором удобств.',
        'Элитная квартира с дизайнерской отделкой и премиальными материалами.'
    ];
    
    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'wp_ajax_create_property_features', array( $this, 'ajax_create_property_features' ) );
        add_action( 'wp_ajax_nopriv_create_property_features', array( $this, 'ajax_create_property_features' ) );
        add_action( 'wp_ajax_assign_features_to_properties', array( $this, 'ajax_assign_features_to_properties' ) );
        add_action( 'wp_ajax_nopriv_assign_features_to_properties', array( $this, 'ajax_assign_features_to_properties' ) );
    }
    
    /**
     * Создание терминов в таксономии property_feature
     */
    public function create_property_feature_terms() {
        $created = 0;
        $errors = 0;
        
        // Объединяем все характеристики в один массив
        $all_features = array_merge(
            $this->finishing_options,
            $this->building_types,
            $this->window_types,
            $this->security_options,
            $this->infrastructure_options,
            $this->utilities_options,
            $this->special_features
        );
        
        foreach ( $all_features as $slug => $name ) {
            // Проверяем, существует ли уже такой термин
            $existing_term = get_term_by( 'slug', $slug, 'property_feature' );
            
            if ( ! $existing_term ) {
                $result = wp_insert_term( $name, 'property_feature', array(
                    'slug' => $slug,
                    'description' => 'Характеристика объекта недвижимости: ' . $name
                ) );
                
                if ( is_wp_error( $result ) ) {
                    error_log( 'Nedv Property Generator: Error creating term ' . $slug . ': ' . $result->get_error_message() );
                    $errors++;
                } else {
                    error_log( 'Nedv Property Generator: Created term ' . $slug . ' (ID: ' . $result['term_id'] . ')' );
                    $created++;
                }
            } else {
                error_log( 'Nedv Property Generator: Term ' . $slug . ' already exists (ID: ' . $existing_term->term_id . ')' );
            }
        }
        
        return array(
            'created' => $created,
            'errors' => $errors,
            'message' => "Создано терминов характеристик: {$created}, ошибок: {$errors}"
        );
    }
    
    /**
     * Привязка характеристик к объекту недвижимости
     */
    private function assign_features_to_property( $post_id, $features ) {
        if ( empty( $features ) || ! is_array( $features ) ) {
            return false;
        }
        
        $term_ids = array();
        
        foreach ( $features as $feature_slug ) {
            $term = get_term_by( 'slug', $feature_slug, 'property_feature' );
            if ( $term && ! is_wp_error( $term ) ) {
                $term_ids[] = $term->term_id;
            }
        }
        
        if ( ! empty( $term_ids ) ) {
            $result = wp_set_post_terms( $post_id, $term_ids, 'property_feature' );
            if ( is_wp_error( $result ) ) {
                error_log( 'Nedv Property Generator: Error assigning features to post ' . $post_id . ': ' . $result->get_error_message() );
                return false;
            } else {
                error_log( 'Nedv Property Generator: Assigned ' . count( $term_ids ) . ' features to post ' . $post_id );
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Привязка характеристик ко всем существующим объектам
     */
    public function assign_features_to_all_properties() {
        $properties = get_posts( array(
            'post_type' => 'property',
            'posts_per_page' => -1,
            'post_status' => 'publish'
        ) );
        
        $assigned = 0;
        $errors = 0;
        
        foreach ( $properties as $property ) {
            // Генерируем случайные характеристики для каждого объекта
            $selected_features = $this->generate_random_features();
            
            if ( $this->assign_features_to_property( $property->ID, $selected_features ) ) {
                $assigned++;
            } else {
                $errors++;
            }
        }
        
        return array(
            'assigned' => $assigned,
            'errors' => $errors,
            'message' => "Привязано характеристик к объектам: {$assigned}, ошибок: {$errors}"
        );
    }
    
    /**
     * Генерация случайных характеристик для объекта
     */
    private function generate_random_features() {
        $selected_features = array();
        
        // Добавляем основные характеристики (по одной из каждой категории)
        $finishing_keys = array_keys( $this->finishing_options );
        $selected_features[] = $finishing_keys[ array_rand( $finishing_keys ) ];
        
        $building_keys = array_keys( $this->building_types );
        $selected_features[] = $building_keys[ array_rand( $building_keys ) ];
        
        $window_keys = array_keys( $this->window_types );
        $selected_features[] = $window_keys[ array_rand( $window_keys ) ];
        
        $security_keys = array_keys( $this->security_options );
        $selected_features[] = $security_keys[ array_rand( $security_keys ) ];
        
        // Добавляем случайные характеристики из других категорий
        $infrastructure_count = rand( 2, 4 );
        $selected_infrastructure = array_rand( $this->infrastructure_options, min( $infrastructure_count, count( $this->infrastructure_options ) ) );
        if ( ! is_array( $selected_infrastructure ) ) {
            $selected_infrastructure = array( $selected_infrastructure );
        }
        $selected_features = array_merge( $selected_features, $selected_infrastructure );
        
        $utilities_count = rand( 3, 5 );
        $selected_utilities = array_rand( $this->utilities_options, min( $utilities_count, count( $this->utilities_options ) ) );
        if ( ! is_array( $selected_utilities ) ) {
            $selected_utilities = array( $selected_utilities );
        }
        $selected_features = array_merge( $selected_features, $selected_utilities );
        
        $features_count = rand( 2, 4 );
        $selected_special_features = array_rand( $this->special_features, min( $features_count, count( $this->special_features ) ) );
        if ( ! is_array( $selected_special_features ) ) {
            $selected_special_features = array( $selected_special_features );
        }
        $selected_features = array_merge( $selected_features, $selected_special_features );
        
        return array_unique( $selected_features );
    }
    
    /**
     * AJAX обработчик создания терминов характеристик
     */
    public function ajax_create_property_features() {
        check_ajax_referer( 'nedv_generate_data', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Недостаточно прав' );
        }
        
        $result = $this->create_property_feature_terms();
        wp_send_json_success( $result );
    }
    
    /**
     * AJAX обработчик привязки характеристик к объектам
     */
    public function ajax_assign_features_to_properties() {
        check_ajax_referer( 'nedv_generate_data', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Недостаточно прав' );
        }
        
        $result = $this->assign_features_to_all_properties();
        wp_send_json_success( $result );
    }
    
    /**
     * Добавляем пункт меню в админку
     */
    public function add_admin_menu() {
        add_submenu_page(
            'tools.php',
            'Генератор характеристик недвижимости',
            'Характеристики недвижимости',
            'manage_options',
            'nedv-property-features',
            array( $this, 'admin_page' )
        );
    }
    
    /**
     * Страница админки
     */
    public function admin_page() {
        ?>
        <div class="wrap">
            <h1>Генератор характеристик недвижимости</h1>
            
            <div class="card">
                <h2>Управление характеристиками</h2>
                <p>Этот инструмент создает термины в таксономии <code>property_feature</code> и привязывает их к объектам недвижимости.</p>
                
                <div class="feature-categories">
                    <h3>Доступные категории характеристик:</h3>
                    <ul>
                        <li><strong>Отделка:</strong> <?php echo implode(', ', $this->finishing_options); ?></li>
                        <li><strong>Типы зданий:</strong> <?php echo implode(', ', $this->building_types); ?></li>
                        <li><strong>Типы окон:</strong> <?php echo implode(', ', $this->window_types); ?></li>
                        <li><strong>Охрана:</strong> <?php echo implode(', ', $this->security_options); ?></li>
                        <li><strong>Инфраструктура:</strong> <?php echo implode(', ', $this->infrastructure_options); ?></li>
                        <li><strong>Коммуникации:</strong> <?php echo implode(', ', $this->utilities_options); ?></li>
                        <li><strong>Особые удобства:</strong> <?php echo implode(', ', $this->special_features); ?></li>
                    </ul>
                </div>
                
                <p class="submit">
                    <button type="button" id="create-features-btn" class="button button-primary">
                        Создать термины характеристик
                    </button>
                    <button type="button" id="assign-features-btn" class="button">
                        Привязать характеристики к объектам
                    </button>
                </p>
            </div>
            
            <div id="operation-progress" style="display: none;">
                <h3>Выполнение операции</h3>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: 0%;"></div>
                </div>
                <p id="progress-text">Подготовка...</p>
            </div>
            
            <div id="operation-results" style="display: none;">
                <h3>Результаты операции</h3>
                <div id="results-content"></div>
            </div>
        </div>
        
        <style>
        .progress-bar {
            width: 100%;
            height: 20px;
            background-color: #f0f0f0;
            border-radius: 10px;
            overflow: hidden;
            margin: 10px 0;
        }
        .progress-fill {
            height: 100%;
            background-color: #0073aa;
            transition: width 0.3s ease;
        }
        .result-item {
            padding: 10px;
            margin: 5px 0;
            border-left: 4px solid #0073aa;
            background-color: #f9f9f9;
        }
        .result-error {
            border-left-color: #dc3232;
            background-color: #fef7f7;
        }
        .result-success {
            border-left-color: #46b450;
            background-color: #f7fef7;
        }
        .feature-categories {
            margin: 20px 0;
            padding: 15px;
            background-color: #f9f9f9;
            border-radius: 5px;
        }
        .feature-categories ul {
            margin: 10px 0;
        }
        .feature-categories li {
            margin: 5px 0;
        }
        </style>
        
        <script>
        var ajaxurl = '<?php echo admin_url('admin-ajax.php'); ?>';
        </script>
        
        <script>
        jQuery(document).ready(function($) {
            // Создание терминов характеристик
            $('#create-features-btn').on('click', function() {
                if (confirm('Создать термины характеристик в таксономии property_feature?')) {
                    $('#operation-progress').show();
                    $('#operation-results').hide();
                    $('#create-features-btn').prop('disabled', true);
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'create_property_features',
                            nonce: '<?php echo wp_create_nonce('nedv_generate_data'); ?>'
                        },
                        success: function(response) {
                            console.log('Create Features Response:', response);
                            if (response.success) {
                                $('#results-content').html('<div class="result-item result-success"><strong>Создание терминов:</strong> ' + response.data.message + '</div>');
                                $('#operation-results').show();
                            } else {
                                alert('Ошибка: ' + response.data);
                            }
                        },
                        error: function(xhr, status, error) {
                            console.log('Create Features Error:', xhr, status, error);
                            alert('Ошибка соединения с сервером: ' + error);
                        },
                        complete: function() {
                            $('#operation-progress').hide();
                            $('#create-features-btn').prop('disabled', false);
                        }
                    });
                }
            });
            
            // Привязка характеристик к объектам
            $('#assign-features-btn').on('click', function() {
                if (confirm('Привязать характеристики ко всем существующим объектам недвижимости?')) {
                    $('#operation-progress').show();
                    $('#operation-results').hide();
                    $('#assign-features-btn').prop('disabled', true);
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'assign_features_to_properties',
                            nonce: '<?php echo wp_create_nonce('nedv_generate_data'); ?>'
                        },
                        success: function(response) {
                            console.log('Assign Features Response:', response);
                            if (response.success) {
                                $('#results-content').html('<div class="result-item result-success"><strong>Привязка характеристик:</strong> ' + response.data.message + '</div>');
                                $('#operation-results').show();
                            } else {
                                alert('Ошибка: ' + response.data);
                            }
                        },
                        error: function(xhr, status, error) {
                            console.log('Assign Features Error:', xhr, status, error);
                            alert('Ошибка соединения с сервером: ' + error);
                        },
                        complete: function() {
                            $('#operation-progress').hide();
                            $('#assign-features-btn').prop('disabled', false);
                        }
                    });
                }
            });
        });
        </script>
        <?php
    }
}

// Инициализируем класс
new Nedv_Property_Data_Generator_Enhanced();
