<?php
/**
 * Property Data Generator
 * Генератор случайных данных для объектов недвижимости
 */

// Предотвращаем прямой доступ
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Nedv_Property_Data_Generator {
    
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
    
    private $addresses = [
        'ЦАО, Басманный, Потаповский пер., д. 5, стр. 4',
        'ЦАО, Замоскворечье, ул. Большая Ордынка, д. 12',
        'ЦАО, Арбат, ул. Арбат, д. 25',
        'ЦАО, Хамовники, ул. Льва Толстого, д. 8',
        'ЦАО, Якиманка, ул. Большая Якиманка, д. 15',
        'САО, Тверской, ул. Тверская, д. 30',
        'САО, Беговой, ул. Беговая, д. 7',
        'САО, Савёловский, ул. Савёловская, д. 20',
        'СВАО, Алексеевский, ул. Алексеевская, д. 10',
        'СВАО, Бабушкинский, ул. Бабушкинская, д. 18',
        'СВАО, Бутырский, ул. Бутырская, д. 22',
        'СВАО, Лианозово, ул. Лианозовская, д. 35',
        'СВАО, Марфино, ул. Марфинская, д. 12',
        'СВАО, Марьина роща, ул. Марьинская, д. 28',
        'СВАО, Останкинский, ул. Останкинская, д. 40',
        'СВАО, Отрадное, ул. Отрадная, д. 15',
        'СВАО, Ростокино, ул. Ростокинская, д. 25',
        'СВАО, Свиблово, ул. Свибловская, д. 8',
        'СВАО, Северное Медведково, ул. Медведковская, д. 32',
        'СВАО, Северный, ул. Северная, д. 45',
        'СВАО, Тимирязевский, ул. Тимирязевская, д. 18',
        'СВАО, Ховрино, ул. Ховринская, д. 12',
        'ВАО, Богородское, ул. Богородская, д. 20',
        'ВАО, Вешняки, ул. Вешняковская, д. 15',
        'ВАО, Восточное Измайлово, ул. Измайловская, д. 25',
        'ВАО, Восточный, ул. Восточная, д. 30',
        'ВАО, Гольяново, ул. Гольяновская, д. 22',
        'ВАО, Ивановское, ул. Ивановская, д. 18',
        'ВАО, Измайлово, ул. Измайловская, д. 35',
        'ВАО, Косино-Ухтомский, ул. Косинская, д. 28',
        'ВАО, Лефортово, ул. Лефортовская, д. 12',
        'ВАО, Метрогородок, ул. Метрогородская, д. 40',
        'ВАО, Новогиреево, ул. Новогиреевская, д. 15',
        'ВАО, Новокосино, ул. Новокосинская, д. 25',
        'ВАО, Перово, ул. Перовская, д. 20',
        'ВАО, Преображенское, ул. Преображенская, д. 18',
        'ВАО, Северное Измайлово, ул. Северная Измайловская, д. 32',
        'ВАО, Соколиная Гора, ул. Соколиная Гора, д. 28',
        'ВАО, Сокольники, ул. Сокольническая, д. 22',
        'ЮВАО, Выхино-Жулебино, ул. Выхинская, д. 30',
        'ЮВАО, Капотня, ул. Капотнинская, д. 15',
        'ЮВАО, Кузьминки, ул. Кузьминская, д. 25',
        'ЮВАО, Лефортово, ул. Лефортовская, д. 20',
        'ЮВАО, Люблино, ул. Люблинская, д. 35',
        'ЮВАО, Марьино, ул. Марьинская, д. 28',
        'ЮВАО, Некрасовка, ул. Некрасовская, д. 18',
        'ЮВАО, Нижегородский, ул. Нижегородская, д. 22',
        'ЮВАО, Печатники, ул. Печатниковская, д. 12',
        'ЮВАО, Рязанский, ул. Рязанская, д. 40',
        'ЮВАО, Текстильщики, ул. Текстильщиковская, д. 25',
        'ЮВАО, Южнопортовый, ул. Южнопортовая, д. 30',
        'ЮАО, Бирюлёво Восточное, ул. Бирюлёвская, д. 20',
        'ЮАО, Бирюлёво Западное, ул. Бирюлёвская, д. 15',
        'ЮАО, Братеево, ул. Братеевская, д. 25',
        'ЮАО, Даниловский, ул. Даниловская, д. 18',
        'ЮАО, Донской, ул. Донская, д. 22',
        'ЮАО, Зябликово, ул. Зябликовская, д. 30',
        'ЮАО, Москворечье-Сабурово, ул. Москворечье-Сабуровская, д. 28',
        'ЮАО, Нагатино-Садовники, ул. Нагатинская, д. 35',
        'ЮАО, Нагатинский Затон, ул. Нагатинская, д. 20',
        'ЮАО, Нагорный, ул. Нагорная, д. 15',
        'ЮАО, Орехово-Борисово Северное, ул. Ореховская, д. 25',
        'ЮАО, Орехово-Борисово Южное, ул. Ореховская, д. 30',
        'ЮАО, Царицыно, ул. Царицынская, д. 18',
        'ЮАО, Чертаново Северное, ул. Чертановская, д. 22',
        'ЮАО, Чертаново Центральное, ул. Чертановская, д. 28',
        'ЮАО, Чертаново Южное, ул. Чертановская, д. 32',
        'ЗАО, Внуково, ул. Внуковская, д. 15',
        'ЗАО, Дорогомилово, ул. Дорогомиловская, д. 20',
        'ЗАО, Крылатское, ул. Крылатская, д. 25',
        'ЗАО, Кунцево, ул. Кунцевская, д. 18',
        'ЗАО, Можайский, ул. Можайская, д. 22',
        'ЗАО, Ново-Переделкино, ул. Ново-Переделкинская, д. 30',
        'ЗАО, Очаково-Матвеевское, ул. Очаковская, д. 28',
        'ЗАО, Проспект Вернадского, ул. Проспект Вернадского, д. 35',
        'ЗАО, Раменки, ул. Раменская, д. 20',
        'ЗАО, Солнцево, ул. Солнцевская, д. 15',
        'ЗАО, Тропарёво-Никулино, ул. Тропарёвская, д. 25',
        'ЗАО, Филёвский Парк, ул. Филёвская, д. 18',
        'ЗАО, Фили-Давыдково, ул. Фили-Давыдковская, д. 22',
        'СЗАО, Куркино, ул. Куркинская, д. 12',
        'СЗАО, Митино, ул. Митинская, д. 30',
        'СЗАО, Покровское-Стрешнево, ул. Покровская, д. 25',
        'СЗАО, Северное Тушино, ул. Тушинская, д. 20',
        'СЗАО, Строгино, ул. Строгинская, д. 18',
        'СЗАО, Хорошёво-Мнёвники, ул. Хорошёвская, д. 35',
        'СЗАО, Щукино, ул. Щукинская, д. 22',
        'ЮЗАО, Академический, ул. Академическая, д. 28',
        'ЮЗАО, Гагаринский, ул. Гагаринская, д. 15',
        'ЮЗАО, Зюзино, ул. Зюзинская, д. 20',
        'ЮЗАО, Коньково, ул. Коньковская, д. 25',
        'ЮЗАО, Котловка, ул. Котловская, д. 18',
        'ЮЗАО, Ломоносовский, ул. Ломоносовская, д. 30',
        'ЮЗАО, Обручевский, ул. Обручевская, д. 22',
        'ЮЗАО, Северное Бутово, ул. Бутовская, д. 35',
        'ЮЗАО, Тёплый Стан, ул. Тёплый Стан, д. 28',
        'ЮЗАО, Черёмушки, ул. Черёмушкинская, д. 20',
        'ЮЗАО, Южное Бутово, ул. Бутовская, д. 25',
        'ЮЗАО, Ясенево, ул. Ясеневская, д. 18'
    ];
    
    private $finishing_options = [
        'euro' => 'Евро',
        'standard' => 'Стандарт', 
        'furnished' => 'Чистовая с мебелью',
        'clean' => 'Чистовая',
        'pre-clean' => 'Предчистовая',
        'unfinished' => 'Без отделки'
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
    
    private $complex_descriptions = [
        'Жилой комплекс представляет собой современное и комфортное жилье, включающее все необходимые удобства для семейного проживания.',
        'Комплекс оборудован подземной парковкой, обеспечивающей безопасность и удобство для автовладельцев.',
        'В зданиях установлены современные лифты, обеспечивающие доступ на любой этаж.',
        'Территория комплекса озеленена и благоустроена, создавая приятную атмосферу для прогулок и отдыха на свежем воздухе.',
        'Для детей предусмотрена специальная игровая площадка, где они могут безопасно и весело проводить время.',
        'Современный жилой комплекс с развитой инфраструктурой и качественными материалами строительства.',
        'Эксклюзивный проект с индивидуальным подходом к каждому покупателю.',
        'Жилой комплекс с закрытой территорией и круглосуточной охраной.',
        'Современная архитектура и качественные материалы делают этот комплекс привлекательным для жизни.',
        'Развитая инфраструктура района обеспечивает комфортное проживание для всей семьи.'
    ];
    
    /**
     * Безопасное обновление поля ACF
     */
    private function safe_update_field( $field_name, $value, $post_id ) {
        if ( function_exists( 'update_field' ) ) {
            try {
                $result = update_field( $field_name, $value, $post_id );
                if ( $result ) {
                    error_log( "Nedv Property Generator: Successfully updated field '{$field_name}' for post ID {$post_id}" );
                } else {
                    error_log( "Nedv Property Generator: Failed to update field '{$field_name}' for post ID {$post_id} - update_field returned false" );
                }
                return $result;
            } catch ( Exception $e ) {
                error_log( "Nedv Property Generator: Exception updating field '{$field_name}': " . $e->getMessage() );
                return false;
            }
        } else {
            error_log( "Nedv Property Generator: update_field function not available" );
            return false;
        }
    }
    
    /**
     * Создает простой объект недвижимости без ACF полей
     */
    private function create_simple_property( $rooms, $area, $floor ) {
        $title = $rooms . '-комн. квартира, ' . $area . ' м², ' . $floor . '/' . rand( $floor, 30 ) . ' этаж';
        $price = rand( 5000000, 150000000 );
        
        $content = "Продается {$rooms}-комнатная квартира площадью {$area} м² на {$floor} этаже.\n\n";
        $content .= "Цена: " . number_format( $price, 0, ',', ' ' ) . " ₽\n\n";
        $content .= "Адрес: " . $this->addresses[ array_rand( $this->addresses ) ] . "\n\n";
        $content .= $this->property_descriptions[ array_rand( $this->property_descriptions ) ];
        
        $post_id = wp_insert_post( array(
            'post_title' => $title,
            'post_type' => 'property',
            'post_status' => 'publish',
            'post_content' => $content
        ) );
        
        return $post_id;
    }
    
    /**
     * Получает случайные изображения из медиабиблиотеки
     */
    private function get_random_images( $count = 5 ) {
        $images = get_posts( array(
            'post_type' => 'attachment',
            'post_mime_type' => 'image',
            'posts_per_page' => -1,
            'post_status' => 'inherit'
        ) );
        
        if ( empty( $images ) ) {
            return array();
        }
        
        // Перемешиваем массив и берем нужное количество
        shuffle( $images );
        return array_slice( $images, 0, min( $count, count( $images ) ) );
    }
    
    /**
     * Находит изображение по имени файла
     */
    private function find_image_by_filename( $filename ) {
        $images = get_posts( array(
            'post_type' => 'attachment',
            'post_mime_type' => 'image',
            'posts_per_page' => -1,
            'post_status' => 'inherit',
            'meta_query' => array(
                array(
                    'key' => '_wp_attached_file',
                    'value' => $filename,
                    'compare' => 'LIKE'
                )
            )
        ) );
        
        return ! empty( $images ) ? $images[0] : null;
    }
    
    /**
     * Получает конкретные изображения для галереи объекта
     */
    private function get_property_gallery_images() {
        $gallery_images = array();
        $image_files = array( 'object1.jpg', 'object2.jpg', 'object3.jpg', 'object4.jpg' );
        $found_files = array();
        
        foreach ( $image_files as $filename ) {
            $image = $this->find_image_by_filename( $filename );
            if ( $image ) {
                $gallery_images[] = $image;
                $found_files[] = $filename;
            }
        }
        
        // Логируем найденные файлы
        if ( ! empty( $found_files ) ) {
            error_log( 'Nedv Property Generator: Found gallery images: ' . implode( ', ', $found_files ) );
        }
        
        // Если конкретные изображения не найдены, используем случайные
        if ( empty( $gallery_images ) ) {
            error_log( 'Nedv Property Generator: Gallery images not found, using random images' );
            $gallery_images = $this->get_random_images( 4 );
        }
        
        return $gallery_images;
    }
    
    /**
     * Получает изображение планировки
     */
    private function get_plan_image() {
        $plan_image = $this->find_image_by_filename( 'plan.png' );
        
        if ( $plan_image ) {
            error_log( 'Nedv Property Generator: Found plan image: plan.png' );
        } else {
            error_log( 'Nedv Property Generator: Plan image not found, using random image' );
            // Если plan.png не найден, используем случайное изображение
            $random_images = $this->get_random_images( 1 );
            $plan_image = ! empty( $random_images ) ? $random_images[0] : null;
        }
        
        return $plan_image;
    }
    
    /**
     * Добавляет фотографии к объекту недвижимости
     */
    private function add_property_photos( $post_id ) {
        // Получаем конкретные изображения для галереи
        $gallery_images = $this->get_property_gallery_images();
        
        if ( empty( $gallery_images ) ) {
            error_log( 'Nedv Property Generator: No gallery images found for post ID ' . $post_id );
            return false;
        }
        
        $image_ids = array();
        foreach ( $gallery_images as $image ) {
            $image_ids[] = $image->ID;
        }
        
        error_log( 'Nedv Property Generator: Setting gallery for post ID ' . $post_id . ' with images: ' . implode( ', ', $image_ids ) );
        
        // Проверяем, существует ли поле галереи
        if ( function_exists( 'get_field_object' ) ) {
            $gallery_field = get_field_object( 'gallery', $post_id );
            if ( $gallery_field ) {
                error_log( 'Nedv Property Generator: Gallery field exists for post ID ' . $post_id );
                // Устанавливаем галерею изображений
                $result = $this->safe_update_field( 'gallery', $image_ids, $post_id );
                error_log( 'Nedv Property Generator: Gallery update result: ' . ( $result ? 'success' : 'failed' ) );
            } else {
                error_log( 'Nedv Property Generator: Gallery field does not exist for post ID ' . $post_id . ', trying direct meta update' );
                // Пробуем установить напрямую через мета-поля
                $meta_result = update_post_meta( $post_id, 'gallery', $image_ids );
                error_log( 'Nedv Property Generator: Direct meta update result: ' . ( $meta_result ? 'success' : 'failed' ) );
            }
        } else {
            error_log( 'Nedv Property Generator: get_field_object function not available' );
        }
        
        // Устанавливаем главное изображение (первое из галереи)
        if ( ! empty( $image_ids ) ) {
            $thumbnail_result = set_post_thumbnail( $post_id, $image_ids[0] );
            error_log( 'Nedv Property Generator: Thumbnail set result: ' . ( $thumbnail_result ? 'success' : 'failed' ) );
        }
        
        return true;
    }
    
    /**
     * Добавляет планировку к объекту недвижимости
     */
    private function add_property_plan( $post_id ) {
        $plan_image = $this->get_plan_image();
        
        if ( $plan_image ) {
            error_log( 'Nedv Property Generator: Setting floor_plan for post ID ' . $post_id . ' with image ID: ' . $plan_image->ID );
            
            // Проверяем, существует ли поле планировки
            if ( function_exists( 'get_field_object' ) ) {
                $plan_field = get_field_object( 'floor_plan', $post_id );
                if ( $plan_field ) {
                    error_log( 'Nedv Property Generator: Floor plan field exists for post ID ' . $post_id );
                    // Устанавливаем поле планировки
                    $result = $this->safe_update_field( 'floor_plan', $plan_image->ID, $post_id );
                    error_log( 'Nedv Property Generator: Floor plan update result: ' . ( $result ? 'success' : 'failed' ) );
                } else {
                    error_log( 'Nedv Property Generator: Floor plan field does not exist for post ID ' . $post_id . ', trying direct meta update' );
                    // Пробуем установить напрямую через мета-поля
                    $meta_result = update_post_meta( $post_id, 'floor_plan', $plan_image->ID );
                    error_log( 'Nedv Property Generator: Direct meta update result: ' . ( $meta_result ? 'success' : 'failed' ) );
                }
            } else {
                error_log( 'Nedv Property Generator: get_field_object function not available' );
            }
            
            return true;
        } else {
            error_log( 'Nedv Property Generator: No plan image found for post ID ' . $post_id );
        }
        
        return false;
    }
    
    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'wp_ajax_generate_property_data', array( $this, 'ajax_generate_data' ) );
        add_action( 'wp_ajax_nopriv_generate_property_data', array( $this, 'ajax_generate_data' ) );
        add_action( 'wp_ajax_test_images_search', array( $this, 'ajax_test_images' ) );
        add_action( 'wp_ajax_nopriv_test_images_search', array( $this, 'ajax_test_images' ) );
        add_action( 'wp_ajax_import_acf_fields', array( $this, 'ajax_import_acf_fields' ) );
        add_action( 'wp_ajax_nopriv_import_acf_fields', array( $this, 'ajax_import_acf_fields' ) );
        add_action( 'wp_ajax_update_rooms_from_titles', array( $this, 'ajax_update_rooms_from_titles' ) );
    }
    
    /**
     * AJAX обработчик тестирования изображений
     */
    public function ajax_test_images() {
        check_ajax_referer( 'nedv_generate_data', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Недостаточно прав' );
        }
        
        $result = array();
        
        // Тестируем поиск изображений галереи
        $gallery_images = $this->get_property_gallery_images();
        $result['gallery_images'] = array();
        foreach ( $gallery_images as $image ) {
            $result['gallery_images'][] = array(
                'id' => $image->ID,
                'title' => $image->post_title,
                'filename' => basename( get_attached_file( $image->ID ) )
            );
        }
        
        // Тестируем поиск изображения планировки
        $plan_image = $this->get_plan_image();
        if ( $plan_image ) {
            $result['plan_image'] = array(
                'id' => $plan_image->ID,
                'title' => $plan_image->post_title,
                'filename' => basename( get_attached_file( $plan_image->ID ) )
            );
        } else {
            $result['plan_image'] = null;
        }
        
        // Проверяем существование ACF полей
        $test_post_id = get_posts( array(
            'post_type' => 'property',
            'posts_per_page' => 1,
            'post_status' => 'publish'
        ) );
        
        if ( ! empty( $test_post_id ) ) {
            $test_post_id = $test_post_id[0]->ID;
            
            if ( function_exists( 'get_field_object' ) ) {
                // Получаем все поля ACF для этого поста
                $all_fields = get_fields( $test_post_id );
                
                // Проверяем конкретные поля
                $gallery_field = get_field_object( 'gallery', $test_post_id );
                $plan_field = get_field_object( 'floor_plan', $test_post_id );
                
                // Проверяем все группы полей ACF
                $field_groups = acf_get_field_groups( array( 'post_type' => 'property' ) );
                
                $result['acf_fields'] = array(
                    'gallery_exists' => ! empty( $gallery_field ),
                    'floor_plan_exists' => ! empty( $plan_field ),
                    'gallery_field' => $gallery_field,
                    'plan_field' => $plan_field,
                    'all_fields' => array_keys( $all_fields ? $all_fields : array() ),
                    'post_id' => $test_post_id,
                    'field_groups' => $field_groups,
                    'acf_version' => defined( 'ACF_VERSION' ) ? ACF_VERSION : 'unknown'
                );
            } else {
                $result['acf_fields'] = array( 'error' => 'ACF not available' );
            }
        } else {
            $result['acf_fields'] = array( 'error' => 'No property posts found' );
        }
        
        wp_send_json_success( $result );
    }
    
    /**
     * AJAX обработчик импорта ACF полей
     */
    public function ajax_import_acf_fields() {
        check_ajax_referer( 'nedv_generate_data', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Недостаточно прав' );
        }
        
        $result = array();
        
        // Проверяем наличие ACF
        if ( ! function_exists( 'acf_import_field_group' ) ) {
            wp_send_json_error( 'ACF плагин не активен или функция импорта недоступна' );
            return;
        }
        
        // Читаем файл acf-export.json
        $acf_file_path = plugin_dir_path( __FILE__ ) . 'acf-export.json';
        
        if ( ! file_exists( $acf_file_path ) ) {
            wp_send_json_error( 'Файл acf-export.json не найден' );
            return;
        }
        
        $acf_data = file_get_contents( $acf_file_path );
        $field_groups = json_decode( $acf_data, true );
        
        if ( ! $field_groups ) {
            wp_send_json_error( 'Ошибка парсинга JSON файла' );
            return;
        }
        
        $imported = 0;
        $errors = 0;
        
        foreach ( $field_groups as $field_group ) {
            try {
                // Импортируем группу полей
                $imported_group = acf_import_field_group( $field_group );
                
                if ( $imported_group ) {
                    $imported++;
                    $result['imported_groups'][] = $field_group['title'];
                } else {
                    $errors++;
                    $result['errors'][] = 'Не удалось импортировать группу: ' . $field_group['title'];
                }
            } catch ( Exception $e ) {
                $errors++;
                $result['errors'][] = 'Ошибка импорта группы ' . $field_group['title'] . ': ' . $e->getMessage();
            }
        }
        
        $result['summary'] = array(
            'imported' => $imported,
            'errors' => $errors,
            'total' => count( $field_groups )
        );
        
        wp_send_json_success( $result );
    }
    
    /**
     * Добавляем пункт меню в админку
     */
    public function add_admin_menu() {
        add_submenu_page(
            'tools.php',
            'Генератор данных недвижимости',
            'Генератор недвижимости',
            'manage_options',
            'nedv-property-generator',
            array( $this, 'admin_page' )
        );

        // Отдельная страница для обновления rooms по заголовкам
        add_submenu_page(
            'tools.php',
            'Обновить комнаты по заголовкам',
            'Обновить комнаты',
            'manage_options',
            'nedv-update-rooms',
            array( $this, 'admin_page_update_rooms' )
        );
    }
    
    /**
     * Страница админки
     */
    public function admin_page() {
        ?>
        <div class="wrap">
            <h1>Генератор данных недвижимости</h1>
            
            <div class="card">
                <h2>Настройки генерации</h2>
                <form id="property-generator-form">
                    <table class="form-table">
                        <tr>
                            <th scope="row">Количество объектов</th>
                            <td>
                                <input type="number" id="property-count" name="property_count" value="10" min="1" max="1000" />
                                <p class="description">Сколько объектов недвижимости создать</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Заполнить существующие</th>
                            <td>
                                <label>
                                    <input type="checkbox" id="fill-existing" name="fill_existing" checked />
                                    Заполнить пустые поля у существующих объектов
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Создать новые объекты</th>
                            <td>
                                <label>
                                    <input type="checkbox" id="create-new" name="create_new" checked />
                                    Создать новые объекты недвижимости
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Создать ЖК</th>
                            <td>
                                <label>
                                    <input type="checkbox" id="create-complexes" name="create_complexes" checked />
                                    Создать жилые комплексы
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Создать застройщиков</th>
                            <td>
                                <label>
                                    <input type="checkbox" id="create-developers" name="create_developers" checked />
                                    Создать застройщиков
                                </label>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">Добавить фотографии</th>
                            <td>
                                <label>
                                    <input type="checkbox" id="add-photos" name="add_photos" checked />
                                    Добавить фотографии и планировку
                                </label>
                                <p class="description">
                                    Галерея: object1.jpg, object2.jpg, object3.jpg, object4.jpg<br>
                                    Планировка: plan.png<br>
                                    Если файлы не найдены, будут использованы случайные изображения<br>
                                    <strong>Важно:</strong> Убедитесь, что ACF поля импортированы из файла inc/acf-export.json
                                </p>
                            </td>
                        </tr>
                    </table>
                    
                    <p class="submit">
                        <button type="button" id="generate-data-btn" class="button button-primary">
                            Начать генерацию
                        </button>
                        <button type="button" id="test-ajax-btn" class="button">
                            Тест соединения
                        </button>
                        <button type="button" id="test-images-btn" class="button">
                            Тест изображений
                        </button>
                        <button type="button" id="import-acf-btn" class="button">
                            Импорт ACF полей
                        </button>
                    </p>
                </form>
            </div>
            
            <div id="generation-progress" style="display: none;">
                <h3>Прогресс генерации</h3>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: 0%;"></div>
                </div>
                <p id="progress-text">Подготовка...</p>
            </div>
            
            <div id="generation-results" style="display: none;">
                <h3>Результаты генерации</h3>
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
        </style>
        
        <script>
        var ajaxurl = '<?php echo admin_url('admin-ajax.php'); ?>';
        </script>
        
        <script>
        jQuery(document).ready(function($) {
            // Тест AJAX соединения
            $('#test-ajax-btn').on('click', function() {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'generate_property_data',
                        nonce: '<?php echo wp_create_nonce('nedv_generate_data'); ?>',
                        property_count: 1,
                        fill_existing: false,
                        create_new: false,
                        create_complexes: false,
                        create_developers: false,
                        add_photos: false
                    },
                    success: function(response) {
                        console.log('Test Response:', response);
                        alert('Тест успешен! AJAX работает.');
                    },
                    error: function(xhr, status, error) {
                        console.log('Test Error:', xhr, status, error);
                        alert('Тест не прошел: ' + error);
                    }
                });
            });
            
            // Тест поиска изображений
            $('#test-images-btn').on('click', function() {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'test_images_search',
                        nonce: '<?php echo wp_create_nonce('nedv_generate_data'); ?>'
                    },
                    success: function(response) {
                        console.log('Images Test Response:', response);
                        alert('Результат теста изображений:\n' + JSON.stringify(response.data, null, 2));
                    },
                    error: function(xhr, status, error) {
                        console.log('Images Test Error:', xhr, status, error);
                        alert('Тест изображений не прошел: ' + error);
                    }
                });
            });
            
            // Импорт ACF полей
            $('#import-acf-btn').on('click', function() {
                if (confirm('Импортировать ACF поля из файла acf-export.json? Это может перезаписать существующие поля.')) {
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'import_acf_fields',
                            nonce: '<?php echo wp_create_nonce('nedv_generate_data'); ?>'
                        },
                        success: function(response) {
                            console.log('ACF Import Response:', response);
                            alert('Результат импорта ACF полей:\n' + JSON.stringify(response.data, null, 2));
                        },
                        error: function(xhr, status, error) {
                            console.log('ACF Import Error:', xhr, status, error);
                            alert('Ошибка импорта ACF полей: ' + error);
                        }
                    });
                }
            });
            
            $('#generate-data-btn').on('click', function() {
                var formData = {
                    action: 'generate_property_data',
                    nonce: '<?php echo wp_create_nonce('nedv_generate_data'); ?>',
                    property_count: $('#property-count').val(),
                    fill_existing: $('#fill-existing').is(':checked'),
                    create_new: $('#create-new').is(':checked'),
                    create_complexes: $('#create-complexes').is(':checked'),
                    create_developers: $('#create-developers').is(':checked'),
                    add_photos: $('#add-photos').is(':checked')
                };
                
                $('#generation-progress').show();
                $('#generation-results').hide();
                $('#generate-data-btn').prop('disabled', true);
                
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: formData,
                    timeout: 300000, // 5 минут таймаут
                    success: function(response) {
                        console.log('Response:', response);
                        if (response.success) {
                            $('#results-content').html(response.data.html);
                            $('#generation-results').show();
                        } else {
                            alert('Ошибка: ' + response.data);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.log('AJAX Error:', xhr, status, error);
                        console.log('Response Text:', xhr.responseText);
                        alert('Ошибка соединения с сервером: ' + error + '\nСтатус: ' + status);
                    },
                    complete: function() {
                        $('#generation-progress').hide();
                        $('#generate-data-btn').prop('disabled', false);
                    }
                });
            });
        });
        </script>
        <?php
    }
    
    /**
     * AJAX обработчик обновления rooms/room по заголовкам
     */
    public function ajax_update_rooms_from_titles() {
        if ( ! defined( 'ABSPATH' ) ) {
            wp_die( 'Прямой доступ запрещен' );
        }
        
        check_ajax_referer( 'nedv_generate_data', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Недостаточно прав' );
        }
        
        if ( ! post_type_exists( 'property' ) ) {
            wp_send_json_error( 'Тип поста "property" не зарегистрирован.' );
            return;
        }
        
        $dry_run = isset( $_POST['dry_run'] ) && $_POST['dry_run'] === 'true';
        
        $properties = get_posts( array(
            'post_type'      => 'property',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'fields'         => 'ids',
        ) );
        
        if ( empty( $properties ) ) {
            wp_send_json_success( array( 'message' => 'Объектов не найдено.' ) );
            return;
        }
        
        $updated = 0;
        $skipped = 0;
        
        foreach ( $properties as $post_id ) {
            $title = get_the_title( $post_id );
            $rooms = null;
            
            if ( preg_match( '/^\s*(\d+)\s*[\-–]?\s*комн\.?/iu', $title, $m ) ) {
                $rooms = intval( $m[1] );
            } elseif ( preg_match( '/^\s*(\d+)\s*[\-–]?\s*комнат/iu', $title, $m ) ) {
                $rooms = intval( $m[1] );
            }
            
            if ( $rooms === null ) {
                $skipped++;
                continue;
            }
            
            $current_rooms = get_post_meta( $post_id, 'rooms', true );
            $current_room  = get_post_meta( $post_id, 'room', true );
            $needs_update = (string) $current_rooms !== (string) $rooms || (string) $current_room !== (string) $rooms;
            
            if ( ! $needs_update ) {
                $skipped++;
                continue;
            }
            
            if ( ! $dry_run ) {
                if ( function_exists( 'update_field' ) ) {
                    update_field( 'rooms', (string) $rooms, $post_id );
                    update_field( 'room',  (string) $rooms, $post_id );
                } else {
                    update_post_meta( $post_id, 'rooms', (string) $rooms );
                    update_post_meta( $post_id, 'room',  (string) $rooms );
                }
            }
            $updated++;
        }
        
        $message = $dry_run
            ? sprintf( 'Dry-run: будет обновлено: %d, пропущено: %d', $updated, $skipped )
            : sprintf( 'Обновлено: %d, пропущено: %d', $updated, $skipped );
        
        wp_send_json_success( array( 'message' => $message ) );
    }

    /**
     * Отдельная страница админки: Обновление rooms/room по заголовкам
     */
    public function admin_page_update_rooms() {
        ?>
        <div class="wrap">
            <h1>Обновить комнаты по заголовкам</h1>
            <p>Сканирует все объекты типа <code>property</code>, ищет в начале заголовка число комнат (например, "3-комн", "2 комн.", "4-комнатная") и записывает его в метаполя <code>room</code> и <code>rooms</code>.</p>

            <div class="card" style="max-width:840px;">
                <h2>Запуск</h2>
                <label style="display:inline-flex;align-items:center;gap:8px;">
                    <input type="checkbox" id="rooms-dry-run-standalone" checked />
                    Прогон без изменений (dry-run)
                </label>
                <p class="submit">
                    <button type="button" id="update-rooms-btn-standalone" class="button button-primary">Обновить rooms по заголовкам</button>
                </p>
                <div id="rooms-update-results" style="display:none"></div>
            </div>
        </div>
        <script>
        var ajaxurl = '<?php echo admin_url('admin-ajax.php'); ?>';
        </script>
        <script>
        jQuery(document).ready(function($){
            $('#update-rooms-btn-standalone').on('click', function(){
                if (!confirm('Обновить метаполя rooms/room по числу комнат в начале заголовка?')) {
                    return;
                }
                var $btn = $(this);
                $btn.prop('disabled', true);

                // Собираем данные как FormData для более явной передачи, избегаем "пустых" значений
                var formData = new FormData();
                formData.append('action', 'update_rooms_from_titles');
                formData.append('nonce', '<?php echo wp_create_nonce('nedv_generate_data'); ?>');
                formData.append('dry_run', $('#rooms-dry-run-standalone').is(':checked') ? 'true' : 'false');

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(response) {
                        if (response && response.success) {
                            var d = response.data || {};
                            var html = '<div class="notice notice-success"><p><strong>' + (d.message || 'Готово') + '</strong></p></div>';
                            $('#rooms-update-results').html(html).show();
                        } else {
                            var err = response && typeof response.data === 'string' ? response.data : 'Ошибка выполнения';
                            var html = '<div class="notice notice-error"><p><strong>' + err + '</strong></p></div>';
                            $('#rooms-update-results').html(html).show();
                        }
                    },
                    error: function(xhr, status, error) {
                        var errorText = xhr && xhr.responseText ? xhr.responseText : '';
                        var html = '<div class="notice notice-error"><p><strong>Ошибка соединения: ' + error + '</strong></p><pre>' + errorText + '</pre></div>';
                        $('#rooms-update-results').html(html).show();
                        // Для отладки: логируем в консоль весь response
                        console.error('AJAX error:', status, error, errorText);
                    },
                    complete: function() {
                        $btn.prop('disabled', false);
                    }
                });
            });
        });
        </script>
        <?php
    }
    
    /**
     * AJAX обработчик генерации данных
     */
    public function ajax_generate_data() {
        // Проверяем, что мы в WordPress админке
        if ( ! defined( 'ABSPATH' ) ) {
            wp_die( 'Прямой доступ запрещен' );
        }
        
        check_ajax_referer( 'nedv_generate_data', 'nonce' );
        
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Недостаточно прав' );
        }
        
        $property_count = intval( $_POST['property_count'] );
        $fill_existing = $_POST['fill_existing'] === 'true';
        $create_new = $_POST['create_new'] === 'true';
        $create_complexes = $_POST['create_complexes'] === 'true';
        $create_developers = $_POST['create_developers'] === 'true';
        $add_photos = isset( $_POST['add_photos'] ) ? $_POST['add_photos'] === 'true' : true;
        
        $results = array();
        
        // Логируем начало обработки
        error_log( 'Nedv Property Generator: Starting data generation' );
        error_log( 'POST data: ' . print_r( $_POST, true ) );
        
        try {
            // Предупреждаем, если ACF не активен
            if ( ! function_exists( 'update_field' ) ) {
                error_log( 'ACF плагин не активен. Генератор будет работать в ограниченном режиме.' );
            }
            
            // Проверяем наличие пользовательских типов постов
            if ( ! post_type_exists( 'property' ) ) {
                wp_send_json_error( 'Тип поста "property" не зарегистрирован. Проверьте настройки темы.' );
                return;
            }
            
            // Создаем застройщиков
            if ( $create_developers ) {
                $results[] = $this->create_developers( 5, $add_photos );
            }
            
            // Создаем ЖК
            if ( $create_complexes ) {
                $results[] = $this->create_complexes( 10, $add_photos );
            }
            
            // Заполняем существующие объекты
            if ( $fill_existing ) {
                $results[] = $this->fill_existing_properties( $add_photos );
            }
            
            // Создаем новые объекты
            if ( $create_new ) {
                $results[] = $this->create_new_properties( $property_count, $add_photos );
            }
            
            wp_send_json_success( array(
                'html' => $this->format_results( $results )
            ) );
            
        } catch ( Exception $e ) {
            error_log( 'Nedv Property Generator Error: ' . $e->getMessage() );
            error_log( 'Stack trace: ' . $e->getTraceAsString() );
            wp_send_json_error( 'Ошибка генерации: ' . $e->getMessage() );
        }
    }
    
    /**
     * Создание застройщиков
     */
    public function create_developers( $count, $add_photos = true ) {
        $developers = array(
            'VESNA', 'ЛидЭстейт', 'ЛРС', 'ПИК', 'ГК Самолет',
            'Донстрой', 'ГК ФСК', 'ГК Эталон', 'ГК А101', 'ГК МИЦ'
        );
        
        $created = 0;
        $errors = 0;
        
        foreach ( $developers as $developer_name ) {
            if ( $created >= $count ) break;
            
            // Проверяем, существует ли уже такой застройщик
            $existing = get_posts( array(
                'post_type' => 'developer',
                'title' => $developer_name,
                'posts_per_page' => 1
            ) );
            
            if ( ! empty( $existing ) ) {
                continue;
            }
            
            $post_id = wp_insert_post( array(
                'post_title' => $developer_name,
                'post_type' => 'developer',
                'post_status' => 'publish',
                'post_content' => 'Описание застройщика ' . $developer_name
            ) );
            
            if ( $post_id ) {
                // Заполняем поля ACF (если доступно)
                if ( function_exists( 'update_field' ) ) {
                    $this->safe_update_field( 'website', 'https://' . strtolower( $developer_name ) . '.ru', $post_id );
                    $this->safe_update_field( 'phone', '+7 (495) ' . rand( 100, 999 ) . '-' . rand( 10, 99 ) . '-' . rand( 10, 99 ), $post_id );
                    
                    // Добавляем логотип застройщика
                    if ( $add_photos ) {
                        $logo_images = $this->get_random_images( 1 );
                        if ( ! empty( $logo_images ) ) {
                            $this->safe_update_field( 'logo', $logo_images[0]->ID, $post_id );
                        }
                    }
                }
                
                $created++;
            } else {
                $errors++;
            }
        }
        
        return array(
            'type' => 'developers',
            'created' => $created,
            'errors' => $errors,
            'message' => "Создано застройщиков: {$created}, ошибок: {$errors}"
        );
    }
    
    /**
     * Создание ЖК
     */
    public function create_complexes( $count, $add_photos = true ) {
        $complex_names = array(
            'ЖК "Чистые Пруды"', 'ЖК "Лаки"', 'ЖК "Лайн"', 'ЖК "Парк Фонте"',
            'ЖК "Сколково"', 'ЖК "Новорижский"', 'ЖК "Рублевский"', 'ЖК "Кутузовский"',
            'ЖК "Арбатский"', 'ЖК "Тверской"', 'ЖК "Замоскворецкий"', 'ЖК "Хамовники"',
            'ЖК "Якиманка"', 'ЖК "Таганский"', 'ЖК "Красносельский"', 'ЖК "Сокольники"'
        );
        
        $created = 0;
        $errors = 0;
        
        // Получаем всех застройщиков
        $developers = get_posts( array(
            'post_type' => 'developer',
            'posts_per_page' => -1,
            'post_status' => 'publish'
        ) );
        
        for ( $i = 0; $i < $count; $i++ ) {
            $complex_name = $complex_names[ array_rand( $complex_names ) ];
            
            // Проверяем, существует ли уже такой ЖК
            $existing = get_posts( array(
                'post_type' => 'complex',
                'title' => $complex_name,
                'posts_per_page' => 1
            ) );
            
            if ( ! empty( $existing ) ) {
                continue;
            }
            
            $post_id = wp_insert_post( array(
                'post_title' => $complex_name,
                'post_type' => 'complex',
                'post_status' => 'publish',
                'post_content' => 'Описание жилого комплекса ' . $complex_name
            ) );
            
            if ( $post_id ) {
                // Заполняем поля ACF (если доступно)
                if ( function_exists( 'update_field' ) ) {
                    if ( ! empty( $developers ) ) {
                        $developer = $developers[ array_rand( $developers ) ];
                        $this->safe_update_field( 'developer', $developer->ID, $post_id );
                    }
                    
                    $this->safe_update_field( 'delivery_term', rand( 1, 4 ) . ' кв. ' . rand( 2024, 2027 ), $post_id );
                    $this->safe_update_field( 'address', $this->addresses[ array_rand( $this->addresses ) ], $post_id );
                    
                    // Добавляем фотографии ЖК
                    if ( $add_photos ) {
                        $complex_images = $this->get_random_images( rand( 2, 5 ) );
                        if ( ! empty( $complex_images ) ) {
                            $image_ids = array();
                            foreach ( $complex_images as $image ) {
                                $image_ids[] = $image->ID;
                            }
                            $this->safe_update_field( 'gallery', $image_ids, $post_id );
                            
                            // Устанавливаем главное изображение
                            set_post_thumbnail( $post_id, $image_ids[0] );
                        }
                    }
                } else {
                    // Простая версия без ACF - добавляем только фотографии
                    if ( $add_photos ) {
                        $complex_images = $this->get_random_images( rand( 2, 5 ) );
                        if ( ! empty( $complex_images ) ) {
                            set_post_thumbnail( $post_id, $complex_images[0]->ID );
                        }
                    }
                }
                
                $created++;
            } else {
                $errors++;
            }
        }
        
        return array(
            'type' => 'complexes',
            'created' => $created,
            'errors' => $errors,
            'message' => "Создано ЖК: {$created}, ошибок: {$errors}"
        );
    }
    
    /**
     * Заполнение существующих объектов
     */
    public function fill_existing_properties( $add_photos = true ) {
        $properties = get_posts( array(
            'post_type' => 'property',
            'posts_per_page' => -1,
            'post_status' => 'publish'
        ) );
        
        $filled = 0;
        $errors = 0;
        
        foreach ( $properties as $property ) {
            $updated = $this->fill_property_fields( $property->ID, $add_photos );
            if ( $updated ) {
                $filled++;
            } else {
                $errors++;
            }
        }
        
        return array(
            'type' => 'existing_properties',
            'created' => $filled,
            'errors' => $errors,
            'message' => "Заполнено существующих объектов: {$filled}, ошибок: {$errors}"
        );
    }
    
    /**
     * Создание новых объектов
     */
    public function create_new_properties( $count, $add_photos = true ) {
        $created = 0;
        $errors = 0;
        
        // Получаем все ЖК
        $complexes = get_posts( array(
            'post_type' => 'complex',
            'posts_per_page' => -1,
            'post_status' => 'publish'
        ) );
        
        // Получаем все типы недвижимости
        $property_types = get_terms( array(
            'taxonomy' => 'property_type',
            'hide_empty' => false
        ) );
        
        for ( $i = 0; $i < $count; $i++ ) {
            $rooms = rand( 1, 5 );
            $area = rand( 30, 200 );
            $floor = rand( 1, 25 );
            
            // Если ACF доступен, используем полную версию
            if ( function_exists( 'update_field' ) ) {
                $title = $rooms . '-комн. квартира, ' . $area . ' м², ' . $floor . '/' . rand( $floor, 30 ) . ' этаж';
                
                $post_id = wp_insert_post( array(
                    'post_title' => $title,
                    'post_type' => 'property',
                    'post_status' => 'publish',
                    'post_content' => 'Описание квартиры'
                ) );
                
                if ( $post_id ) {
                    // Заполняем поля ACF
                    $this->fill_property_fields( $post_id, $add_photos );
                    
                    // Привязываем к ЖК
                    if ( ! empty( $complexes ) ) {
                        $complex = $complexes[ array_rand( $complexes ) ];
                        $this->safe_update_field( 'complex', $complex->ID, $post_id );
                    }
                    
                    // Привязываем к типу недвижимости
                    if ( ! empty( $property_types ) ) {
                        $property_type = $property_types[ array_rand( $property_types ) ];
                        wp_set_post_terms( $post_id, $property_type->term_id, 'property_type' );
                    }
                    
                    $created++;
                } else {
                    $errors++;
                }
            } else {
                // Простая версия без ACF
                $post_id = $this->create_simple_property( $rooms, $area, $floor );
                
                if ( $post_id ) {
                    // Добавляем фотографии
                    if ( $add_photos ) {
                        $this->add_property_photos( $post_id );
                    }
                    
                    // Добавляем планировку
                    $this->add_property_plan( $post_id );
                    
                    // Привязываем к типу недвижимости
                    if ( ! empty( $property_types ) ) {
                        $property_type = $property_types[ array_rand( $property_types ) ];
                        wp_set_post_terms( $post_id, $property_type->term_id, 'property_type' );
                    }
                    
                    $created++;
                } else {
                    $errors++;
                }
            }
        }
        
        return array(
            'type' => 'new_properties',
            'created' => $created,
            'errors' => $errors,
            'message' => "Создано новых объектов: {$created}, ошибок: {$errors}"
        );
    }
    
    /**
     * Заполнение полей объекта недвижимости
     */
    private function fill_property_fields( $post_id, $add_photos = true ) {
        try {
            // Основные характеристики
            $price = rand( 5000000, 150000000 );
            $area = rand( 30, 200 );
            $rooms = rand( 1, 5 );
            $bedrooms = max( 1, $rooms - 1 );
            $floor = rand( 1, 25 );
            $living_area = round( $area * rand( 60, 85 ) / 100 );
            $ceiling_height = rand( 25, 35 ) / 10; // 2.5 - 3.5 метра
            
            $this->safe_update_field( 'price', $price, $post_id );
            $this->safe_update_field( 'area', $area, $post_id );
            $this->safe_update_field( 'rooms', $rooms, $post_id );
            $this->safe_update_field( 'bedrooms', $bedrooms, $post_id );
            $this->safe_update_field( 'floor', $floor, $post_id );
            $this->safe_update_field( 'living_area', $living_area, $post_id );
            $this->safe_update_field( 'ceiling_height', $ceiling_height, $post_id );
            
            // Отделка
            $finishing_keys = array_keys( $this->finishing_options );
            $this->safe_update_field( 'finishing', $finishing_keys[ array_rand( $finishing_keys ) ], $post_id );
            
            // Год постройки
            $this->safe_update_field( 'year_built', rand( 2010, 2024 ), $post_id );
            
            // Дополнительные поля
            $this->safe_update_field( 'bathrooms', rand( 1, 3 ), $post_id );
            
            $balcony_options = array( 'none', 'balcony', 'loggia', 'both', 'terrace' );
            $this->safe_update_field( 'balcony', $balcony_options[ array_rand( $balcony_options ) ], $post_id );
            
            $view_options = array( 'courtyard', 'street', 'park', 'river', 'city', 'mixed' );
            $this->safe_update_field( 'view', $view_options[ array_rand( $view_options ) ], $post_id );
            
            $heating_options = array( 'central', 'individual', 'autonomous', 'electric' );
            $this->safe_update_field( 'heating', $heating_options[ array_rand( $heating_options ) ], $post_id );
            
            $parking_options = array( 'none', 'surface', 'underground', 'covered', 'garage' );
            $this->safe_update_field( 'parking', $parking_options[ array_rand( $parking_options ) ], $post_id );
            
            $elevator_options = array( 'none', 'passenger', 'cargo', 'both' );
            $this->safe_update_field( 'elevator', $elevator_options[ array_rand( $elevator_options ) ], $post_id );
            
            $condition_options = array( 'excellent', 'good', 'satisfactory', 'needs_repair' );
            $this->safe_update_field( 'condition', $condition_options[ array_rand( $condition_options ) ], $post_id );
            
            // Адрес
            $this->safe_update_field( 'address', $this->addresses[ array_rand( $this->addresses ) ], $post_id );
            
            // Описания
            $this->safe_update_field( 'description', $this->property_descriptions[ array_rand( $this->property_descriptions ) ], $post_id );
            $this->safe_update_field( 'complex_description', $this->complex_descriptions[ array_rand( $this->complex_descriptions ) ], $post_id );
            
            // Станции метро
            $metro_count = rand( 1, 3 );
            $metro_data = array();
            $used_stations = array();
            
            for ( $i = 0; $i < $metro_count; $i++ ) {
                $station = $this->metro_stations[ array_rand( $this->metro_stations ) ];
                if ( ! in_array( $station, $used_stations ) ) {
                    $metro_data[] = array(
                        'name' => $station,
                        'walk_time' => rand( 5, 20 )
                    );
                    $used_stations[] = $station;
                }
            }
            
            $this->safe_update_field( 'metro', $metro_data, $post_id );
            
            // Карта (заглушка)
            $map_iframe = '<iframe src="https://yandex.ru/map-widget/v1/-/CHG8MQZS?embed=1&mode=search" width="100%" height="400" frameborder="0"></iframe>';
            $this->safe_update_field( 'map_iframe', $map_iframe, $post_id );
            
            // Добавляем фотографии
            if ( $add_photos ) {
                $this->add_property_photos( $post_id );
            }
            
            // Добавляем планировку
            $this->add_property_plan( $post_id );
            
            return true;
            
        } catch ( Exception $e ) {
            return false;
        }
    }
    
    /**
     * Форматирование результатов
     */
    private function format_results( $results ) {
        $html = '';
        
        foreach ( $results as $result ) {
            $class = $result['errors'] > 0 ? 'result-error' : 'result-success';
            $html .= '<div class="result-item ' . $class . '">';
            $html .= '<strong>' . ucfirst( $result['type'] ) . ':</strong> ' . $result['message'];
            $html .= '</div>';
        }
        
        return $html;
    }
}

// Инициализируем класс
new Nedv_Property_Data_Generator();
