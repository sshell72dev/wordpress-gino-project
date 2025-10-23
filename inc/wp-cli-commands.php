<?php
/**
 * WP-CLI команды для генерации данных недвижимости
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    return;
}

class Nedv_Property_CLI_Command extends WP_CLI_Command {
    
    /**
     * Генерирует данные для объектов недвижимости
     *
     * ## OPTIONS
     *
     * [--count=<count>]
     * : Количество новых объектов для создания
     * ---
     * default: 10
     * ---
     *
     * [--fill-existing]
     * : Заполнить пустые поля у существующих объектов
     * ---
     * default: true
     * ---
     *
     * [--create-complexes]
     * : Создать жилые комплексы
     * ---
     * default: true
     * ---
     *
     * [--create-developers]
     * : Создать застройщиков
     * ---
     * default: true
     * ---
     *
     * [--add-photos]
     * : Добавить фотографии из медиабиблиотеки
     * ---
     * default: true
     * ---
     *
     * ## EXAMPLES
     *
     *     wp nedv generate-properties --count=50
     *     wp nedv generate-properties --count=20 --fill-existing=false
     *     wp nedv generate-properties --create-complexes=false
     *     wp nedv generate-properties --add-photos=false
     *
     * @when after_wp_load
     */
    public function generate_properties( $args, $assoc_args ) {
        $count = isset( $assoc_args['count'] ) ? intval( $assoc_args['count'] ) : 10;
        $fill_existing = isset( $assoc_args['fill-existing'] ) ? filter_var( $assoc_args['fill-existing'], FILTER_VALIDATE_BOOLEAN ) : true;
        $create_complexes = isset( $assoc_args['create-complexes'] ) ? filter_var( $assoc_args['create-complexes'], FILTER_VALIDATE_BOOLEAN ) : true;
        $create_developers = isset( $assoc_args['create-developers'] ) ? filter_var( $assoc_args['create-developers'], FILTER_VALIDATE_BOOLEAN ) : true;
        $add_photos = isset( $assoc_args['add-photos'] ) ? filter_var( $assoc_args['add-photos'], FILTER_VALIDATE_BOOLEAN ) : true;
        
        WP_CLI::log( 'Начинаем генерацию данных недвижимости...' );
        
        $generator = new Nedv_Property_Data_Generator();
        
        try {
            // Создаем застройщиков
            if ( $create_developers ) {
                WP_CLI::log( 'Создаем застройщиков...' );
                $result = $generator->create_developers( 5, $add_photos );
                WP_CLI::success( "Создано застройщиков: {$result['created']}" );
            }
            
            // Создаем ЖК
            if ( $create_complexes ) {
                WP_CLI::log( 'Создаем жилые комплексы...' );
                $result = $generator->create_complexes( 10, $add_photos );
                WP_CLI::success( "Создано ЖК: {$result['created']}" );
            }
            
            // Заполняем существующие объекты
            if ( $fill_existing ) {
                WP_CLI::log( 'Заполняем существующие объекты...' );
                $result = $generator->fill_existing_properties( $add_photos );
                WP_CLI::success( "Заполнено существующих объектов: {$result['created']}" );
            }
            
            // Создаем новые объекты
            WP_CLI::log( "Создаем {$count} новых объектов..." );
            $result = $generator->create_new_properties( $count, $add_photos );
            WP_CLI::success( "Создано новых объектов: {$result['created']}" );
            
            WP_CLI::success( 'Генерация данных завершена успешно!' );
            
        } catch ( Exception $e ) {
            WP_CLI::error( 'Ошибка при генерации данных: ' . $e->getMessage() );
        }
    }
    
    /**
     * Очищает все данные недвижимости
     *
     * ## OPTIONS
     *
     * [--confirm]
     * : Подтвердить удаление всех данных
     *
     * ## EXAMPLES
     *
     *     wp nedv clear-all --confirm
     *
     * @when after_wp_load
     */
    public function clear_all( $args, $assoc_args ) {
        if ( ! isset( $assoc_args['confirm'] ) ) {
            WP_CLI::error( 'Для подтверждения удаления всех данных используйте флаг --confirm' );
        }
        
        WP_CLI::log( 'Удаляем все объекты недвижимости...' );
        
        // Удаляем все объекты недвижимости
        $properties = get_posts( array(
            'post_type' => 'property',
            'posts_per_page' => -1,
            'post_status' => 'any'
        ) );
        
        $deleted = 0;
        foreach ( $properties as $property ) {
            if ( wp_delete_post( $property->ID, true ) ) {
                $deleted++;
            }
        }
        
        WP_CLI::success( "Удалено объектов недвижимости: {$deleted}" );
        
        // Удаляем все ЖК
        $complexes = get_posts( array(
            'post_type' => 'complex',
            'posts_per_page' => -1,
            'post_status' => 'any'
        ) );
        
        $deleted_complexes = 0;
        foreach ( $complexes as $complex ) {
            if ( wp_delete_post( $complex->ID, true ) ) {
                $deleted_complexes++;
            }
        }
        
        WP_CLI::success( "Удалено ЖК: {$deleted_complexes}" );
        
        // Удаляем всех застройщиков
        $developers = get_posts( array(
            'post_type' => 'developer',
            'posts_per_page' => -1,
            'post_status' => 'any'
        ) );
        
        $deleted_developers = 0;
        foreach ( $developers as $developer ) {
            if ( wp_delete_post( $developer->ID, true ) ) {
                $deleted_developers++;
            }
        }
        
        WP_CLI::success( "Удалено застройщиков: {$deleted_developers}" );
        
        WP_CLI::success( 'Все данные недвижимости удалены!' );
    }
    
    /**
     * Показывает статистику по объектам недвижимости
     *
     * ## EXAMPLES
     *
     *     wp nedv stats
     *
     * @when after_wp_load
     */
    public function stats( $args, $assoc_args ) {
        $property_count = wp_count_posts( 'property' );
        $complex_count = wp_count_posts( 'complex' );
        $developer_count = wp_count_posts( 'developer' );
        
        WP_CLI::log( 'Статистика недвижимости:' );
        WP_CLI::log( "Объекты недвижимости: {$property_count->publish}" );
        WP_CLI::log( "Жилые комплексы: {$complex_count->publish}" );
        WP_CLI::log( "Застройщики: {$developer_count->publish}" );
        
        // Статистика по типам недвижимости
        $property_types = get_terms( array(
            'taxonomy' => 'property_type',
            'hide_empty' => false
        ) );
        
        if ( ! empty( $property_types ) ) {
            WP_CLI::log( "\nТипы недвижимости:" );
            foreach ( $property_types as $type ) {
                $count = $type->count;
                WP_CLI::log( "- {$type->name}: {$count}" );
            }
        }
        
        // Статистика по ценам
        $properties = get_posts( array(
            'post_type' => 'property',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'meta_query' => array(
                array(
                    'key' => 'price',
                    'value' => 0,
                    'compare' => '>',
                    'type' => 'NUMERIC'
                )
            )
        ) );
        
        if ( ! empty( $properties ) ) {
            $prices = array();
            foreach ( $properties as $property ) {
                $price = get_field( 'price', $property->ID );
                if ( $price ) {
                    $prices[] = $price;
                }
            }
            
            if ( ! empty( $prices ) ) {
                $min_price = min( $prices );
                $max_price = max( $prices );
                $avg_price = array_sum( $prices ) / count( $prices );
                
                WP_CLI::log( "\nЦены:" );
                WP_CLI::log( "Минимальная: " . number_format( $min_price, 0, ',', ' ' ) . " ₽" );
                WP_CLI::log( "Максимальная: " . number_format( $max_price, 0, ',', ' ' ) . " ₽" );
                WP_CLI::log( "Средняя: " . number_format( $avg_price, 0, ',', ' ' ) . " ₽" );
            }
        }
    }

    /**
     * Обновляет метаполе комнат по заголовкам объектов.
     *
     * Ищет в начале заголовка число комнат: "3-комн", "2 комн.", "4-комнатная" и т.п.
     * Обновляет оба ключа мета: rooms и room.
     *
     * ## OPTIONS
     *
     * [--dry-run]
     * : Показать изменения без сохранения
     * ---
     * default: false
     * ---
     *
     * [--status=<status>]
     * : Статус постов для выборки (publish|any)
     * ---
     * default: publish
     * ---
     *
     * ## EXAMPLES
     *
     *     wp nedv update-rooms-from-titles
     *     wp nedv update-rooms-from-titles --dry-run
     *     wp nedv update-rooms-from-titles --status=any
     *
     * @when after_wp_load
     */
    public function update_rooms_from_titles( $args, $assoc_args ) {
        $dry_run = isset( $assoc_args['dry-run'] ) ? filter_var( $assoc_args['dry-run'], FILTER_VALIDATE_BOOLEAN ) : false;
        $status  = isset( $assoc_args['status'] ) ? sanitize_text_field( $assoc_args['status'] ) : 'publish';

        WP_CLI::log( 'Сканируем объекты для обновления meta rooms/room по заголовкам...' );
        if ( $dry_run ) {
            WP_CLI::log( 'Режим dry-run: изменения сохраняться не будут.' );
        }

        $properties = get_posts( array(
            'post_type'      => 'property',
            'posts_per_page' => -1,
            'post_status'    => $status === 'any' ? 'any' : 'publish',
            'fields'         => 'ids',
        ) );

        if ( empty( $properties ) ) {
            WP_CLI::success( 'Объектов не найдено.' );
            return;
        }

        $updated = 0;
        $skipped = 0;

        foreach ( $properties as $post_id ) {
            $title = get_the_title( $post_id );

            // Пытаемся извлечь число комнат из начала заголовка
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

            if ( $needs_update ) {
                WP_CLI::log( sprintf( '#%d "%s" -> rooms: %s, room: %s => %d', $post_id, $title, (string) $current_rooms === '' ? '∅' : (string) $current_rooms, (string) $current_room === '' ? '∅' : (string) $current_room, $rooms ) );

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
            } else {
                $skipped++;
            }
        }

        if ( $dry_run ) {
            WP_CLI::success( sprintf( 'Dry-run завершен. Будет обновлено: %d, пропущено: %d', $updated, $skipped ) );
        } else {
            WP_CLI::success( sprintf( 'Готово. Обновлено: %d, пропущено: %d', $updated, $skipped ) );
        }
    }
}

// Регистрируем команды WP-CLI
WP_CLI::add_command( 'nedv', 'Nedv_Property_CLI_Command' );
