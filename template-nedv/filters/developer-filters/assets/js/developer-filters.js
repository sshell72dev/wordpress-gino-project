/**
 * JavaScript для фильтров застройщика
 * Обработка фильтрации и AJAX запросов
 */

(function($) {
    'use strict';

    // Инициализация фильтров
    $(document).ready(function() {
        initDeveloperFilters();
    });

    function initDeveloperFilters() {
        const $form = $('.developer-filters');
        const $filterBtns = $('.filter-btn[data-rooms]');
        const $customSelects = $('.custom-select');
        const $resetBtn = $('.filtr-btn-reset');
        const $viewBtn = $('.filtr-btn-view');

        // Обработка кнопок комнат
        $filterBtns.on('click', function() {
            $filterBtns.removeClass('active');
            $(this).addClass('active');
            
            const rooms = $(this).data('rooms');
            $form.find('input[name="rooms"]').remove();
            $form.append(`<input type="hidden" name="rooms" value="${rooms}">`);
            
            applyFilters();
        });

        // Обработка кастомных селектов
        $customSelects.each(function() {
            const $select = $(this);
            const $trigger = $select.find('.custom-select__trigger');
            const $options = $select.find('.custom-option');
            const $originalSelect = $select.siblings('select');

            $trigger.on('click', function(e) {
                e.stopPropagation();
                $select.toggleClass('open');
            });

            $options.on('click', function() {
                const value = $(this).text();
                $trigger.text(value);
                $options.removeClass('selected');
                $(this).addClass('selected');
                $select.removeClass('open');
                
                // Обновляем оригинальный select
                $originalSelect.val($(this).text()).trigger('change');
                applyFilters();
            });

            // Закрытие при клике вне селекта
            $(document).on('click', function() {
                $customSelects.removeClass('open');
            });
        });

        // Обработка полей ввода
        $form.find('input[name="area_from"], input[name="area_to"], input[name="price_from"], input[name="price_to"]').on('input', function() {
            clearTimeout(window.filterTimeout);
            window.filterTimeout = setTimeout(applyFilters, 500);
        });

        // Сброс фильтров
        $resetBtn.on('click', function(e) {
            e.preventDefault();
            resetFilters();
        });

        // Переключение вида
        $('.filter-btn-table, .filter-btn-list').on('click', function() {
            $('.filter-btn-table, .filter-btn-list').removeClass('active');
            $(this).addClass('active');
            
            const viewType = $(this).hasClass('filter-btn-table') ? 'grid' : 'list';
            updateView(viewType);
        });

        // Показать на карте
        $('.filter-btn.icon3').on('click', function() {
            showOnMap();
        });
    }

    function applyFilters() {
        const $form = $('.developer-filters');
        const formData = $form.serialize();
        
        // Показываем индикатор загрузки
        showLoadingIndicator();
        
        // AJAX запрос для фильтрации
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'nedv_filter_developer_properties',
                developer_id: getDeveloperId(),
                filters: formData,
                nonce: nedv_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    updateResults(response.data);
                } else {
                    console.error('Ошибка фильтрации:', response.data);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX ошибка:', error);
            },
            complete: function() {
                hideLoadingIndicator();
            }
        });
    }

    function resetFilters() {
        const $form = $('.developer-filters');
        
        // Сбрасываем все поля
        $form[0].reset();
        
        // Убираем активные классы с кнопок
        $('.filter-btn[data-rooms]').removeClass('active');
        
        // Сбрасываем кастомные селекты
        $('.custom-select').removeClass('open');
        $('.custom-select__trigger').each(function() {
            const $select = $(this).closest('.custom-select');
            const $firstOption = $select.find('.custom-option').first();
            $(this).text($firstOption.text());
            $select.find('.custom-option').removeClass('selected');
            $firstOption.addClass('selected');
        });
        
        // Применяем фильтры (показываем все объекты)
        applyFilters();
    }

    function updateResults(data) {
        // Обновляем количество объектов
        $('.filtr-btn-view').text(data.total_objects + ' объявлений');
        
        // Обновляем список объектов (если есть контейнер)
        if ($('.developer-object-block').length) {
            $('.developer-object-block').html(data.html);
        }
    }

    function updateView(viewType) {
        const $container = $('.developer-object-block');
        
        if (viewType === 'list') {
            $container.addClass('list-view').removeClass('grid-view');
        } else {
            $container.addClass('grid-view').removeClass('list-view');
        }
    }

    function showOnMap() {
        // Логика показа объектов на карте
        console.log('Показать объекты на карте');
    }

    function showLoadingIndicator() {
        $('.developer-filters').addClass('loading');
    }

    function hideLoadingIndicator() {
        $('.developer-filters').removeClass('loading');
    }

    function getDeveloperId() {
        // Получаем ID застройщика из URL или другого источника
        const path = window.location.pathname;
        const matches = path.match(/\/zastroyschiki\/([^\/]+)/);
        return matches ? matches[1] : null;
    }

})(jQuery);
