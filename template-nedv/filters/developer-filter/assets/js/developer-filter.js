/**
 * JavaScript для фильтров объектов застройщика
 * Модуль фильтрации и AJAX загрузки
 */

(function($) {
    'use strict';

    // Проверяем наличие необходимых данных
    if (typeof nedvDeveloperFilter === 'undefined') {
        console.error('nedvDeveloperFilter is not defined');
        return;
    }

    let filterTimeout;
    let currentView = 'table'; // table или list
    let currentPage = 1;
    let isLoading = false;

    // Инициализация
    $(document).ready(function() {
        initCustomSelects();
        initDeveloperFilters();
        initSwiper();
        initLoadMore();
    });

    function initCustomSelects() {
        $('.developer-filters .custom-select-wrapper').each(function() {
            const $wrapper = $(this);
            const $select = $wrapper.find('select');
            const $customSelect = $wrapper.find('.custom-select');
            const $trigger = $customSelect.find('.custom-select__trigger');
            const $options = $customSelect.find('.custom-options');
            const $customOptions = $customSelect.find('.custom-option');

            // Клик по триггеру
            $trigger.on('click', function(e) {
                e.stopPropagation();
                $('.custom-select').removeClass('open');
                $customSelect.toggleClass('open');
            });

            // Клик по опции
            $customOptions.on('click', function() {
                const value = $(this).data('value');
                const text = $(this).text().trim();

                // Обновляем оригинальный селект
                $select.val(value);

                // Обновляем отображение
                $trigger.text(text);

                // Обновляем выбранную опцию
                $customOptions.removeClass('selected');
                $(this).addClass('selected');

                // Скрываем опции
                $customSelect.removeClass('open');

                // Триггерим событие изменения
                $select.trigger('change');
            });

            // Закрытие при клике вне селекта
            $(document).on('click', function(e) {
                if (!$(e.target).closest($customSelect).length) {
                    $customSelect.removeClass('open');
                }
            });

            // Обновляем триггер при изменении селекта
            $select.on('change', function() {
                const selectedText = $select.find('option:selected').text().trim();
                $trigger.text(selectedText);
                $customOptions.removeClass('selected');
                $customOptions.filter('[data-value="' + $select.val() + '"]').addClass('selected');
            });
        });
    }

    function initDeveloperFilters() {
        const $form = $('.developer-filters');
        if (!$form.length) return;

        const $filterBtns = $('.filter-btn[data-rooms]');
        const $viewBtns = $('.filter-btn[data-view]');
        const $resetBtn = $('.filtr-btn-reset');
        const $selects = $form.find('select');

        // Обработка кнопок комнат
        $filterBtns.on('click', function() {
            $filterBtns.removeClass('active');
            $(this).addClass('active');
            applyFilters();
        });

        // Обработка селектов
        $selects.on('change', function() {
            applyFilters();
        });

        // Обработка полей ввода (debounce)
        $form.find('input[name="area_from"], input[name="area_to"], input[name="price_from"], input[name="price_to"]').on('input', function() {
            clearTimeout(filterTimeout);
            filterTimeout = setTimeout(applyFilters, 500);
        });

        // Сброс фильтров
        $resetBtn.on('click', function(e) {
            e.preventDefault();
            resetFilters();
        });

        // Переключение вида
        $viewBtns.on('click', function() {
            const view = $(this).data('view');
            if (view === 'map') {
                showOnMap();
            } else {
                switchView(view);
            }
        });
    }

    function applyFilters(page = 1) {
        if (isLoading) return;

        const $form = $('.developer-filters');
        const $container = $('#developer-properties-container');
        const $loadMoreBtn = $('.load-more-btn');

        // Собираем данные фильтров
        const filters = {
            finishing: $form.find('#finishing').val() || 'all',
            rooms: $form.find('.filter-btn[data-rooms].active').data('rooms') || 'all',
            area_from: $form.find('#area_from').val() || '',
            area_to: $form.find('#area_to').val() || '',
            price_from: $form.find('#price_from').val().replace(/\s/g, '') || '',
            price_to: $form.find('#price_to').val().replace(/\s/g, '') || '',
            delivery_date: $form.find('#delivery_date').val() || 'all'
        };

        isLoading = true;
        showLoading();

        // AJAX запрос
        $.ajax({
            url: nedvDeveloperFilter.ajaxurl,
            type: 'POST',
            data: {
                action: 'nedv_filter_developer_properties',
                developer_id: nedvDeveloperFilter.developer_id,
                filters: filters,
                posts_per_page: 12,
                paged: page,
                view_type: currentView,
                nonce: nedvDeveloperFilter.nonce
            },
            success: function(response) {
                if (response.success && response.data) {
                    updateResults(response.data, page);
                } else {
                    console.error('Ошибка фильтрации:', response.data);
                    showError('Ошибка при загрузке данных');
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX ошибка:', error);
                showError('Ошибка соединения с сервером');
            },
            complete: function() {
                isLoading = false;
                hideLoading();
            }
        });
    }

    function updateResults(data, page) {
        const $container = $('#developer-properties-container');
        const $loadMoreBtn = $('.load-more-btn');
        const $viewBtn = $('.filtr-btn-view');

        // Обновляем количество
        if (data.total_objects !== undefined) {
            const totalFormatted = data.total_objects.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
            $viewBtn.text(totalFormatted + ' объявлений');
        }

        // Обновляем контейнер
        if (page === 1) {
            $container.html(data.html || '<p>Объекты не найдены.</p>');
        } else {
            $container.append(data.html || '');
        }

        // Обновляем кнопку "Показать еще"
        if ($loadMoreBtn.length) {
            if (page < data.max_pages) {
                $loadMoreBtn.data('page', page + 1).show();
            } else {
                $loadMoreBtn.hide();
            }
        }

        // Переключаем вид
        if (currentView === 'list') {
            $container.removeClass('offers-table').addClass('offers-list');
        } else {
            $container.removeClass('offers-list').addClass('offers-table');
        }

        // Инициализируем Swiper для новых элементов
        initSwiper();

        // Скроллим к началу списка при первой загрузке
        if (page === 1 && $container.length) {
            $('html, body').animate({
                scrollTop: $container.offset().top - 100
            }, 300);
        }
    }

    function resetFilters() {
        const $form = $('.developer-filters');
        
        // Сбрасываем форму
        $form[0].reset();
        
        // Убираем активные классы
        $('.filter-btn[data-rooms]').removeClass('active');
        
        // Сбрасываем селекты
        $form.find('#finishing').val('all');
        $form.find('#delivery_date').val('all');
        
        // Применяем фильтры
        currentPage = 1;
        applyFilters(1);
    }

    function switchView(view) {
        currentView = view;
        const $container = $('#developer-properties-container');
        
        if (view === 'list') {
            $container.removeClass('offers-table apartment-row').addClass('offers-list');
            $('.filter-btn[data-view="list"]').addClass('active');
            $('.filter-btn[data-view="table"]').removeClass('active');
        } else {
            $container.removeClass('offers-list').addClass('offers-table apartment-row');
            $('.filter-btn[data-view="table"]').addClass('active');
            $('.filter-btn[data-view="list"]').removeClass('active');
        }
    }

    function showOnMap() {
        // Переход к секции карты
        const $mapSection = $('.object-map');
        if ($mapSection.length) {
            $('html, body').animate({
                scrollTop: $mapSection.offset().top - 100
            }, 500);
        }
    }

    function initLoadMore() {
        $(document).on('click', '.load-more-btn', function() {
            const $btn = $(this);
            const nextPage = parseInt($btn.data('page')) || 1;
            
            if (!isLoading && nextPage <= parseInt($btn.data('max-pages'))) {
                applyFilters(nextPage);
                $btn.data('page', nextPage + 1);
            }
        });
    }

    function initSwiper() {
        // Инициализация Swiper для галерей объектов
        $('.offerSwiper').each(function() {
            const $swiper = $(this);
            const swiperId = $swiper.attr('id') || 'swiper-' + Math.random().toString(36).substr(2, 9);
            
            if (!$swiper.attr('id')) {
                $swiper.attr('id', swiperId);
            }
            
            // Проверяем, не инициализирован ли уже
            if ($swiper.data('swiper')) {
                return;
            }

            // Инициализация Swiper
            if (typeof Swiper !== 'undefined') {
                const swiper = new Swiper('#' + swiperId, {
                    slidesPerView: 1,
                    spaceBetween: 0,
                    loop: $swiper.find('.swiper-slide').length > 1,
                    pagination: {
                        el: $swiper.find('.swiper-pagination')[0],
                        clickable: true
                    },
                    navigation: {
                        nextEl: $swiper.find('.swiper-button-next')[0],
                        prevEl: $swiper.find('.swiper-button-prev')[0]
                    }
                });
                
                $swiper.data('swiper', swiper);
            }
        });
    }

    function showLoading() {
        const $container = $('#developer-properties-container');
        if (!$container.find('.loading-indicator').length) {
            $container.prepend('<div class="loading-indicator" style="text-align: center; padding: 40px;"><p>Загрузка...</p></div>');
        }
    }

    function hideLoading() {
        $('.loading-indicator').remove();
    }

    function showError(message) {
        const $container = $('#developer-properties-container');
        $container.html('<div class="error-message" style="text-align: center; padding: 40px; color: #d32f2f;"><p>' + message + '</p></div>');
    }

    // Экспортируем функции для глобального доступа
    window.nedvDeveloperFilterHandler = {
        applyFilters: applyFilters,
        resetFilters: resetFilters,
        switchView: switchView
    };

})(jQuery);

