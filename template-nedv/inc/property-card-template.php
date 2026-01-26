<?php
/**
 * Шаблон для генерации карточки недвижимости
 * Используется в различных шаблонах страниц
 *
 * @param int $post_id ID поста
 * @param int $offer_index Индекс для уникальных ID слайдеров
 * @return string HTML карточки
 */
if (!function_exists('nedv_render_property_card')) {
    function nedv_render_property_card($post_id = null, $offer_index = 0)
    {
        if (!$post_id) {
            global $post;
            $post_id = $post->ID;
        }

        setup_postdata($post_id);

        // Получаем данные для data-атрибутов
        $price = get_field('price', $post_id) ? intval(get_field('price', $post_id)) : 0;
        $area = get_field('area', $post_id) ? intval(get_field('area', $post_id)) : 0;
        $date = get_post_time('U', true, $post_id);

        // Получаем галерею изображений
        $gallery = get_field('gallery', $post_id);
        if (!$gallery || !is_array($gallery)) {
            $gallery = array();
        }

        // Если есть миниатюра, добавляем её в начало галереи
        if (has_post_thumbnail($post_id)) {
            $thumbnail_id = get_post_thumbnail_id($post_id);
            array_unshift($gallery, $thumbnail_id);
        }

        // Если галерея пуста, используем миниатюру
        if (empty($gallery) && has_post_thumbnail($post_id)) {
            $gallery = array(get_post_thumbnail_id($post_id));
        }

        ob_start();
        ?>
        <div class="offer-item" data-price="<?php echo esc_attr($price); ?>" data-area="<?php echo esc_attr($area); ?>"
            data-date="<?php echo esc_attr($date); ?>">
            <div class="offer-image">
                <?php if (!empty($gallery)): ?>
                    <div class="swiper offerSwiper offerSwiper-offer-<?php echo $offer_index; ?>">
                        <div class="swiper-wrapper">
                            <?php foreach ($gallery as $image_id):
                                $image = wp_get_attachment_image_src($image_id, 'large');
                                if ($image):
                                    ?>
                                    <div class="swiper-slide">
                                        <img src="<?php echo esc_url($image[0]); ?>" alt="">
                                    </div>
                                    <?php
                                endif;
                            endforeach; ?>
                        </div>
                        <div class="swiper-btn">
                            <div class="swiper-button-prev swiper-button-prev-offer-<?php echo $offer_index; ?>"></div>
                            <div class="swiper-button-next swiper-button-next-offer-<?php echo $offer_index; ?>"></div>
                        </div>
                        <div class="swiper-pagination swiper-pagination-fraction">
                            <span class="swiper-pagination-current">1</span> / <span
                                class="swiper-pagination-total"><?php echo count($gallery); ?></span>
                        </div>
                    </div>

                    <?php if (count($gallery) > 1): ?>
                        <div class="swiper offerSwiper2 offerSwiper2-offer-<?php echo $offer_index; ?>">
                            <div class="swiper-wrapper">
                                <?php
                                $thumb_count = 0;
                                foreach ($gallery as $image_id):
                                    $thumb = wp_get_attachment_image_src($image_id, 'thumbnail');
                                    if ($thumb):
                                        $thumb_count++;
                                        ?>
                                        <div class="swiper-slide">
                                            <img src="<?php echo esc_url($thumb[0]); ?>" alt="">
                                            <?php if ($thumb_count === 4 && count($gallery) > 4): ?>
                                                <div class="more-photos-overlay">Ещё фото</div>
                                            <?php endif; ?>
                                        </div>
                                        <?php
                                    endif;
                                endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <div class="offer-info flex">
                    <span class="offer-id">ID <?php echo $post_id; ?></span>
                </div>
            </div>
            <div class="offer-content">
                <span class="favorite-btn"></span>
                <div class="offer-title">
                    <a href="<?php echo get_permalink($post_id); ?>">
                        <span><?php echo get_the_title($post_id); ?></span>
                    </a>
                    <?php
                    // Определяем тип недвижимости для заголовка
                    $property_type_terms = wp_get_post_terms($post_id, 'property_type');
                    $property_type_slug = '';
                    if (!is_wp_error($property_type_terms) && !empty($property_type_terms)) {
                        $property_type_slug = $property_type_terms[0]->slug;
                    }

                    $title_parts = array();

                    // Для квартир используем rooms и floor
                    if ($property_type_slug === 'kvartiry' || strpos($property_type_slug, 'kvartiry') !== false) {
                        $rooms = get_field('rooms', $post_id);
                        $floor = get_field('floor', $post_id);
                        if ($rooms) {
                            // Обрабатываем специальные значения
                            if ($rooms === 'studio' || $rooms === '1' || $rooms === 1) {
                                $title_parts[] = '1-комн. квартира';
                            } elseif ($rooms === 'free' || $rooms === '0') {
                                $title_parts[] = 'Свободная планировка';
                            } else {
                                $title_parts[] = $rooms . '-комн. квартира';
                            }
                        } else {
                            $title_parts[] = 'квартира';
                        }
                        if ($area) {
                            $title_parts[] = $area . ' м²';
                        }
                        if ($floor) {
                            $title_parts[] = $floor . ' этаж';
                        }
                    } else {
                        // Для домов и другой недвижимости
                        if ($property_type_slug) {
                            $title_parts[] = ucfirst(str_replace('-', ' ', $property_type_slug));
                        }
                        if ($area) {
                            $title_parts[] = $area . ' м²';
                        }
                        if (get_field('land_area', $post_id)) {
                            $title_parts[] = get_field('land_area', $post_id) . ' сот.';
                        }
                        if (get_field('property_type', $post_id)) {
                            $title_parts[] = get_field('property_type', $post_id);
                        }
                    }
                    ?>
                    <p><?php echo implode(', ', $title_parts); ?></p>
                    <ul class="offer-tag unstyled">
                        <?php if (get_field('property_is_action', $post_id)): ?>
                            <li class="action">Акция</li>
                        <?php endif; ?>
                        <?php
                        $finishing_field = get_field('finishing', $post_id);
                        if ($finishing_field):
                            $finishing_labels = array(
                                'clean' => 'Чистовая',
                                'euro' => 'Евро',
                                'furnished' => 'Чистовая с мебелью',
                                'standard' => 'Стандарт',
                                'pre-clean' => 'Предчистовая',
                                'unfinished' => 'Без отделки'
                            );
                            $finishing_label = isset($finishing_labels[$finishing_field]) ? $finishing_labels[$finishing_field] : $finishing_field;
                            ?>
                            <li><?php echo esc_html($finishing_label); ?></li>
                        <?php endif; ?>
                        <?php if (get_field('furnished', $post_id)): ?>
                            <li>С мебелью</li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="offer-developer">
                    <ul class="offer-features unstyled">
                        <?php
                        // ЖК / Building
                        $building = get_field('building', $post_id);
                        $complex = get_field('complex', $post_id);
                        $complex_url = '';
                        if ($complex) {
                            $complex_post = get_post($complex);
                            if ($complex_post) {
                                $complex_url = get_permalink($complex_post->ID);
                            }
                        }
                        if ($building): ?>
                            <li class="feature building">
                                <?php if ($complex_url): ?>
                                    <a href="<?php echo esc_url($complex_url); ?>">ЖК «<?php echo esc_html($building); ?>»</a>
                                <?php else: ?>
                                    ЖК «<?php echo esc_html($building); ?>»
                                <?php endif; ?>
                            </li>
                        <?php endif; ?>
                        <?php
                        // Сдача / Delivery
                        $delivery = get_field('delivery', $post_id);
                        if ($delivery): ?>
                            <li class="feature delivery"><?php echo esc_html($delivery); ?></li>
                        <?php endif; ?>
                        <?php if (get_field('address', $post_id)): ?>
                            <li class="feature place"><?php echo esc_html(get_field('address', $post_id)); ?></li>
                        <?php endif; ?>
                        <?php if (get_field('distance_from_mkad', $post_id)): ?>
                            <li class="feature distance">от МКАДА -
                                <?php echo esc_html(get_field('distance_from_mkad', $post_id)); ?> км
                            </li>
                        <?php endif; ?>
                        <?php
                        $metro = get_field('metro', $post_id);
                        if ($metro && is_array($metro) && !empty($metro)):
                            $metro_names = array();
                            foreach ($metro as $metro_item) {
                                if (isset($metro_item['name']) && !empty($metro_item['name'])) {
                                    $metro_name = $metro_item['name'];
                                    if (isset($metro_item['walk']) && !empty($metro_item['walk'])) {
                                        $metro_name .= ' - ' . $metro_item['walk'];
                                    }
                                    $metro_names[] = $metro_name;
                                }
                            }
                            if (!empty($metro_names)):
                                foreach ($metro_names as $metro_name):
                                    ?>
                                    <li class="feature metro">
                                        <div class="metro-icons-container">
                                            <span class="metro-icon-wrapper">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="9" height="7" fill="none">
                                                    <path fill="#666666" fill-rule="evenodd"
                                                        d="M2.92.356C2.916.36 2.387 1.67 1.742 3.267 1.098 4.866.57 6.177.568 6.18a2.067 2.067 0 0 1-.285.006H0v.486h3.24v-.486l-.32-.001-.322-.001.374-.922.376-.921c.002 0 .26.524.576 1.163L4.5 6.667c.001 0 .262-.524.578-1.164.317-.64.577-1.163.579-1.163.001 0 .17.415.374.921l.37.922-.32.001-.321.001v.486H9v-.486h-.566l-.015-.037-1.174-2.916C6.608 1.649 6.085.353 6.084.353c-.001 0-.358.741-.792 1.647-.434.906-.79 1.647-.792 1.647-.001 0-.35-.726-.774-1.614C2.851.202 2.923.35 2.92.356Z"
                                                        clip-rule="evenodd"></path>
                                                </svg>
                                            </span>
                                        </div>
                                        <?php echo esc_html($metro_name); ?>
                                    </li>
                                    <?php
                                endforeach;
                            endif;
                        elseif ($metro && is_string($metro) && !empty($metro)):
                            ?>
                            <li class="feature metro">
                                <div class="metro-icons-container">
                                    <span class="metro-icon-wrapper">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="9" height="7" fill="none">
                                            <path fill="#666666" fill-rule="evenodd"
                                                d="M2.92.356C2.916.36 2.387 1.67 1.742 3.267 1.098 4.866.57 6.177.568 6.18a2.067 2.067 0 0 1-.285.006H0v.486h3.24v-.486l-.32-.001-.322-.001.374-.922.376-.921c.002 0 .26.524.576 1.163L4.5 6.667c.001 0 .262-.524.578-1.164.317-.64.577-1.163.579-1.163.001 0 .17.415.374.921l.37.922-.32.001-.321.001v.486H9v-.486h-.566l-.015-.037-1.174-2.916C6.608 1.649 6.085.353 6.084.353c-.001 0-.358.741-.792 1.647-.434.906-.79 1.647-.792 1.647-.001 0-.35-.726-.774-1.614C2.851.202 2.923.35 2.92.356Z"
                                                clip-rule="evenodd"></path>
                                        </svg>
                                    </span>
                                </div>
                                <?php echo esc_html($metro); ?>
                            </li>
                        <?php endif; ?>
                    </ul>
                    <?php
                    // Пробуем разные поля для застройщика
                    $developer_id = get_field('developer', $post_id);
                    if (!$developer_id) {
                        $developer_id = get_field('property_developer', $post_id);
                    }

                    if ($developer_id):
                        $developer = get_post($developer_id);
                        if ($developer):
                            $dev_logo = get_field('developer_logo', $developer_id);
                            if (!$dev_logo && has_post_thumbnail($developer_id)) {
                                $dev_logo = get_the_post_thumbnail_url($developer_id, 'thumbnail');
                            }
                            ?>
                            <a href="<?php echo get_permalink($developer_id); ?>" class="offer-developer-block">
                                <p>Застройщик <span><?php echo esc_html($developer->post_title); ?></span></p>
                                <?php if ($dev_logo): ?>
                                    <?php if (is_string($dev_logo)): ?>
                                        <img src="<?php echo esc_url($dev_logo); ?>" alt="<?php echo esc_attr($developer->post_title); ?>">
                                    <?php else: ?>
                                        <?php echo get_the_post_thumbnail($developer_id, 'thumbnail'); ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </a>
                            <?php
                        endif;
                    endif;
                    ?>
                </div>
                <div class="offer-price flex">
                    <div class="price-block">
                        <?php if (get_field('old_price', $post_id)): ?>
                            <span class="old-price"><?php echo number_format(get_field('old_price', $post_id), 0, ',', ' '); ?>
                                ₽</span>
                        <?php endif; ?>
                        <?php if (get_field('price', $post_id)): ?>
                            <span class="current-price"><?php echo number_format(get_field('price', $post_id), 0, ',', ' '); ?>
                                ₽ <span class="analysis"></span></span>
                        <?php endif; ?>
                        <?php
                        $price_per_meter = 0;
                        if (get_field('price', $post_id) && get_field('area', $post_id)) {
                            $price_per_meter = intval(get_field('price', $post_id)) / intval(get_field('area', $post_id));
                        }
                        ?>
                        <?php if ($price_per_meter > 0): ?>
                            <span class="price-meter"><?php echo number_format($price_per_meter, 0, ',', ' '); ?> ₽/м²</span>
                        <?php endif; ?>
                    </div>
                    <div class="offer-btn">
                        <?php
                        $phone = get_field('global_phone', 'option') ?: '+7 (999) 000 98 80';
                        ?>
                        <a href="tel:<?php echo esc_attr($phone); ?>"
                            class="btn btn-outline-green"><?php echo esc_html($phone); ?></a>
                        <button class="btn btn-green btn-modal" data-modal="#modal1" data-title="Назначить просмотр">Назначить
                            просмотр</button>
                        <a href="<?php echo get_permalink($post_id); ?>" class="btn btn-outline-blue">Подробнее</a>
                    </div>
                </div>
                <div class="offer-descrition">
                    <p><?php echo get_the_excerpt($post_id); ?></p>
                </div>
            </div>
        </div>
        <?php
        wp_reset_postdata();
        return ob_get_clean();
    }
}

