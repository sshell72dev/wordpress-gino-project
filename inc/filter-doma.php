<?php
/**
 * House Filter Functions
 * Backend functionality for house filtering
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get house filter data via AJAX
 */
function nedv_get_house_filter_data() {
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'nedv_ajax_nonce')) {
        wp_die('Security check failed');
    }
    
    global $wpdb;
    
    $response = [
        'property_types' => [],
        'rooms' => [],
        'floors' => [],
        'finishing' => [],
        'districts' => []
    ];
    
    // Add static property types for houses
    $response['property_types'] = [
        [
            'value' => 'doma',
            'label' => 'Дома',
            'count' => 0
        ],
        [
            'value' => 'taunhausy',
            'label' => 'Таунхаусы',
            'count' => 0
        ],
        [
            'value' => 'poselki',
            'label' => 'Коттеджные поселки',
            'count' => 0
        ],
        [
            'value' => 'usadby',
            'label' => 'Усадьбы',
            'count' => 0
        ]
    ];
    
    // Add static rooms for houses
    $response['rooms'] = [
        [
            'value' => '2',
            'label' => '2-комнатный',
            'count' => 0
        ],
        [
            'value' => '3',
            'label' => '3-комнатный',
            'count' => 0
        ],
        [
            'value' => '4',
            'label' => '4-комнатный',
            'count' => 0
        ],
        [
            'value' => 'studio',
            'label' => 'Студия',
            'count' => 0
        ],
        [
            'value' => 'free',
            'label' => 'Свободная планировка',
            'count' => 0
        ]
    ];
    
    // Add static floors for houses
    $response['floors'] = [
        [
            'value' => '1',
            'label' => '1',
            'count' => 0
        ],
        [
            'value' => '2',
            'label' => '2',
            'count' => 0
        ],
        [
            'value' => '3',
            'label' => '3',
            'count' => 0
        ]
    ];
    
    // Add static finishing options for houses
    $response['finishing'] = [
        [
            'value' => 'mixed',
            'label' => 'С отделкой, Под отделку',
            'count' => 0
        ],
        [
            'value' => 'euro',
            'label' => 'Евро',
            'count' => 0
        ],
        [
            'value' => 'standard',
            'label' => 'Стандарт',
            'count' => 0
        ],
        [
            'value' => 'furnished',
            'label' => 'Чистовая с мебелью',
            'count' => 0
        ],
        [
            'value' => 'clean',
            'label' => 'Чистовая',
            'count' => 0
        ],
        [
            'value' => 'pre-clean',
            'label' => 'Предчистовая',
            'count' => 0
        ],
        [
            'value' => 'unfinished',
            'label' => 'Без отделки',
            'count' => 0
        ]
    ];
    
    // Get districts with counts
    $districts = $wpdb->get_results("
        SELECT DISTINCT pm.meta_value as value, pm.meta_value as label, COUNT(*) as count
        FROM {$wpdb->postmeta} pm
        INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
        WHERE pm.meta_key = 'district'
        AND p.post_type = 'property'
        AND p.post_status = 'publish'
        AND pm.meta_value IS NOT NULL
        AND pm.meta_value != ''
        GROUP BY pm.meta_value
        ORDER BY pm.meta_value
    ");
    
    foreach ($districts as $district) {
        $response['districts'][] = [
            'value' => $district->value,
            'label' => $district->label,
            'count' => $district->count
        ];
    }
    
    // Debug: Log the response
    error_log('House filter data response: ' . print_r($response, true));
    
    wp_send_json_success($response);
}

/**
 * Filter houses via AJAX
 */
function nedv_filter_houses() {
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'nedv_ajax_nonce')) {
        wp_die('Security check failed');
    }
    
    // Sanitize input parameters
    $property_type = sanitize_text_field($_POST['property_type'] ?? '');
    $rooms = sanitize_text_field($_POST['rooms'] ?? '');
    $floors = sanitize_text_field($_POST['floors'] ?? '');
    $finishing = sanitize_text_field($_POST['finishing'] ?? '');
    $district = sanitize_text_field($_POST['district'] ?? '');
    $area_min = sanitize_text_field($_POST['area_min'] ?? '');
    $area_max = sanitize_text_field($_POST['area_max'] ?? '');
    $price_min = sanitize_text_field($_POST['price_min'] ?? '');
    $price_max = sanitize_text_field($_POST['price_max'] ?? '');
    $land_area_min = sanitize_text_field($_POST['land_area_min'] ?? '');
    $land_area_max = sanitize_text_field($_POST['land_area_max'] ?? '');
    $search = sanitize_text_field($_POST['search'] ?? '');
    $page = intval($_POST['page'] ?? 1);
    $per_page = intval($_POST['per_page'] ?? 12);
    
    // Build query arguments
    $args = [
        'post_type' => 'property',
        'post_status' => 'publish',
        'posts_per_page' => $per_page,
        'paged' => $page,
        'meta_query' => [],
        'tax_query' => []
    ];
    
    // Add property type filter
    if (!empty($property_type)) {
        $args['meta_query'][] = [
            'key' => 'property_type',
            'value' => $property_type,
            'compare' => '='
        ];
    }
    
    // Add rooms filter
    if (!empty($rooms)) {
        $args['meta_query'][] = [
            'key' => 'bedrooms',
            'value' => $rooms,
            'compare' => '='
        ];
    }
    
    // Add floors filter
    if (!empty($floors)) {
        $args['meta_query'][] = [
            'key' => 'floors',
            'value' => $floors,
            'compare' => '='
        ];
    }
    
    // Add finishing filter
    if (!empty($finishing)) {
        $args['meta_query'][] = [
            'key' => 'finishing',
            'value' => $finishing,
            'compare' => '='
        ];
    }
    
    // Add district filter
    if (!empty($district)) {
        $args['meta_query'][] = [
            'key' => 'district',
            'value' => $district,
            'compare' => '='
        ];
    }
    
    // Add area range filter
    if (!empty($area_min) || !empty($area_max)) {
        $area_query = [
            'key' => 'area',
            'type' => 'NUMERIC'
        ];
        
        if (!empty($area_min) && !empty($area_max)) {
            $area_query['value'] = [$area_min, $area_max];
            $area_query['compare'] = 'BETWEEN';
        } elseif (!empty($area_min)) {
            $area_query['value'] = $area_min;
            $area_query['compare'] = '>=';
        } elseif (!empty($area_max)) {
            $area_query['value'] = $area_max;
            $area_query['compare'] = '<=';
        }
        
        $args['meta_query'][] = $area_query;
    }
    
    // Add price range filter
    if (!empty($price_min) || !empty($price_max)) {
        $price_query = [
            'key' => 'price',
            'type' => 'NUMERIC'
        ];
        
        if (!empty($price_min) && !empty($price_max)) {
            $price_query['value'] = [$price_min, $price_max];
            $price_query['compare'] = 'BETWEEN';
        } elseif (!empty($price_min)) {
            $price_query['value'] = $price_min;
            $price_query['compare'] = '>=';
        } elseif (!empty($price_max)) {
            $price_query['value'] = $price_max;
            $price_query['compare'] = '<=';
        }
        
        $args['meta_query'][] = $price_query;
    }
    
    // Add land area range filter
    if (!empty($land_area_min) || !empty($land_area_max)) {
        $land_area_query = [
            'key' => 'land_area',
            'type' => 'NUMERIC'
        ];
        
        if (!empty($land_area_min) && !empty($land_area_max)) {
            $land_area_query['value'] = [$land_area_min, $land_area_max];
            $land_area_query['compare'] = 'BETWEEN';
        } elseif (!empty($land_area_min)) {
            $land_area_query['value'] = $land_area_min;
            $land_area_query['compare'] = '>=';
        } elseif (!empty($land_area_max)) {
            $land_area_query['value'] = $land_area_max;
            $land_area_query['compare'] = '<=';
        }
        
        $args['meta_query'][] = $land_area_query;
    }
    
    // Add search filter
    if (!empty($search)) {
        $args['s'] = $search;
    }
    
    // Execute query
    $query = new WP_Query($args);
    
    $houses = [];
    
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            
            $house = [
                'id' => get_the_ID(),
                'title' => get_the_title(),
                'permalink' => get_permalink(),
                'excerpt' => get_the_excerpt(),
                'thumbnail' => get_the_post_thumbnail_url(get_the_ID(), 'medium'),
                'price' => get_post_meta(get_the_ID(), 'price', true),
                'old_price' => get_post_meta(get_the_ID(), 'old_price', true),
                'area' => get_post_meta(get_the_ID(), 'area', true),
                'bedrooms' => get_post_meta(get_the_ID(), 'bedrooms', true),
                'floors' => get_post_meta(get_the_ID(), 'floors', true),
                'land_area' => get_post_meta(get_the_ID(), 'land_area', true),
                'finishing' => get_post_meta(get_the_ID(), 'finishing', true),
                'furnished' => get_post_meta(get_the_ID(), 'furnished', true),
                'address' => get_post_meta(get_the_ID(), 'address', true),
                'district' => get_post_meta(get_the_ID(), 'district', true),
                'distance_from_mkad' => get_post_meta(get_the_ID(), 'distance_from_mkad', true),
                'metro' => get_post_meta(get_the_ID(), 'metro', true),
                'property_type' => get_post_meta(get_the_ID(), 'property_type', true),
                'images' => []
            ];
            
            // Get house images
            $images = get_post_meta(get_the_ID(), 'images', true);
            if ($images && is_array($images)) {
                $house['images'] = array_slice($images, 0, 6); // Limit to 6 images
            } else {
                // Fallback to featured image
                $house['images'] = [$house['thumbnail']];
            }
            
            // Get developer info
            $developer_id = get_post_meta(get_the_ID(), 'developer', true);
            if ($developer_id) {
                $developer = get_post($developer_id);
                if ($developer) {
                    $house['developer'] = [
                        'name' => $developer->post_title,
                        'permalink' => get_permalink($developer_id),
                        'logo' => get_the_post_thumbnail_url($developer_id, 'thumbnail')
                    ];
                }
            }
            
            $houses[] = $house;
        }
    }
    
    wp_reset_postdata();
    
    $response = [
        'houses' => $houses,
        'total' => $query->found_posts,
        'page' => $page,
        'per_page' => $per_page,
        'max_pages' => $query->max_num_pages
    ];
    
    wp_send_json_success($response);
}

/**
 * Enqueue house filter scripts
 */
function nedv_enqueue_house_filter_scripts() {
    // Only load on house-related pages (doma, taunhausy, poselki, usadby)
    if (is_tax('property_type') && (is_tax('property_type', 'doma') || is_tax('property_type', 'taunhausy') || is_tax('property_type', 'poselki') || is_tax('property_type', 'usadby'))) {
        wp_enqueue_script('nedv-filter-doma-core', get_template_directory_uri() . '/template-nedv/assets/js/filter-doma-core.js', ['jquery'], '1.0.0', true);
        wp_enqueue_script('nedv-custom-select-doma', get_template_directory_uri() . '/template-nedv/assets/js/custom-select-doma.js', ['jquery'], '1.0.0', true);
        wp_enqueue_script('nedv-filter-ui-doma', get_template_directory_uri() . '/template-nedv/assets/js/filter-ui-doma.js', ['jquery'], '1.0.0', true);
        wp_enqueue_script('nedv-filter-doma', get_template_directory_uri() . '/template-nedv/assets/js/filter-doma.js', ['jquery', 'nedv-filter-doma-core', 'nedv-custom-select-doma', 'nedv-filter-ui-doma'], '1.0.0', true);
        
        // Localize script with AJAX data
        wp_localize_script('nedv-filter-doma', 'nedv_ajax', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('nedv_ajax_nonce'),
            'template_url' => get_template_directory_uri()
        ]);
    }
}

// AJAX handlers
add_action('wp_ajax_get_house_filter_data', 'nedv_get_house_filter_data');
add_action('wp_ajax_nopriv_get_house_filter_data', 'nedv_get_house_filter_data');

add_action('wp_ajax_filter_houses', 'nedv_filter_houses');
add_action('wp_ajax_nopriv_filter_houses', 'nedv_filter_houses');

// Enqueue scripts
add_action('wp_enqueue_scripts', 'nedv_enqueue_house_filter_scripts');
