/**
 * Filter UI Module for Apartments
 * Handles user interface interactions for apartment filters
 */

window.NedvFilterUIKvartiry = window.NedvFilterUIKvartiry || {};

(function($) {
    'use strict';
    
    // Инициализация
    window.NedvFilterUIKvartiry.init = function() {
        initEventHandlers();
        initPriceFormatting();
    };
    
    function initEventHandlers() {
        // Обработчик отправки формы фильтрации квартир - предотвращаем перезагрузку
        $('.filters.kvartiry-filters').off('submit').on('submit', function(e) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            console.log('[filter-ui-kvartiry] Попытка отправки формы предотвращена');
            if (window.NedvFilterKvartiry && window.NedvFilterKvartiry.filterProperties) {
                window.NedvFilterKvartiry.filterProperties();
            }
            return false;
        });
        
        // Обработчик изменения полей фильтрации квартир (только для селектов фильтров)
        $('.filters.kvartiry-filters #property_type, .filters.kvartiry-filters #rooms, .filters.kvartiry-filters #finishing, .filters.kvartiry-filters input[type="text"]').on('change input', function() {
            window.NedvFilterKvartiry.updateCurrentFilters();
            
            // Не обновляем опции, если изменение идет от программного обновления
            if (window.NedvFilterKvartiry.isUpdatingFromProgrammatic) {
                console.log('Изменение квартир от программного обновления, пропускаем обновление опций');
                return;
            }
            
            // Обновляем опции фильтров и применяем фильтр автоматически
            // Debounce для текстовых полей
            if ($(this).is('input[type="text"]')) {
                clearTimeout(window.filterTimeoutKvartiry);
                window.filterTimeoutKvartiry = setTimeout(function() {
                    window.NedvFilterKvartiry.updateFilterOptionsAndApply();
                }, 500);
            } else {
                window.NedvFilterKvartiry.updateFilterOptionsAndApply();
            }
        });

        // Обработчик изменения сортировки квартир (не влияет на набор опций фильтров)
        $('.filters.kvartiry-filters #sorting').on('change', function() {
            window.NedvFilterKvartiry.updateCurrentFilters();
            window.NedvFilterKvartiry.filterProperties();
        });
        
        // Обработчик кнопки "Показать" для квартир - предотвращаем перезагрузку страницы
        $('.filters.kvartiry-filters .filtr-btn-view').off('click').on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            console.log('[filter-ui-kvartiry] Кнопка нажата, предотвращаем перезагрузку');
            if (window.NedvFilterKvartiry && window.NedvFilterKvartiry.filterProperties) {
                window.NedvFilterKvartiry.filterProperties();
            }
            return false;
        });
        
        // Обработчик сброса фильтров квартир - перезагрузка страницы без GET параметров
        $('.filters.kvartiry-filters .filtr-btn-reset').on('click', function(e) {
            e.preventDefault();
            // Получаем базовый URL без параметров
            const baseUrl = window.location.protocol + '//' + window.location.host + window.location.pathname;
            // Перезагружаем страницу без GET параметров
            window.location.href = baseUrl;
        });
    }
    
    function initPriceFormatting() {
        // Обработчик изменения полей площади и цены с форматированием для квартир
        $('.filters.kvartiry-filters input[name="area_from"], .filters.kvartiry-filters input[name="area_to"]').on('input', function() {
            var value = $(this).val().replace(/\D/g, ''); // Убираем все нецифровые символы
            $(this).val(value);
            window.NedvFilterKvartiry.updateCurrentFilters();
            
            if (!window.NedvFilterKvartiry.isUpdatingFromProgrammatic) {
                clearTimeout(window.filterTimeoutKvartiry);
                window.filterTimeoutKvartiry = setTimeout(function() {
                    window.NedvFilterKvartiry.updateFilterOptionsAndApply();
                }, 500);
            }
        });
        
        $('.filters.kvartiry-filters input[name="price_from"], .filters.kvartiry-filters input[name="price_to"]').on('input', function() {
            var value = $(this).val().replace(/\D/g, ''); // Убираем все нецифровые символы
            $(this).val(value);
            window.NedvFilterKvartiry.updateCurrentFilters();
            
            if (!window.NedvFilterKvartiry.isUpdatingFromProgrammatic) {
                clearTimeout(window.filterTimeoutKvartiry);
                window.filterTimeoutKvartiry = setTimeout(function() {
                    window.NedvFilterKvartiry.updateFilterOptionsAndApply();
                }, 500);
            }
        });
        
        // Обработчик для отображения отформатированной цены при потере фокуса для квартир
        $('.filters.kvartiry-filters input[name="price_from"], .filters.kvartiry-filters input[name="price_to"]').on('blur', function() {
            var value = $(this).val();
            if (value && !isNaN(value)) {
                $(this).val(formatNumber(value));
            }
        });
        
        // Обработчик для возврата к числовому формату при фокусе для квартир
        $('.filters.kvartiry-filters input[name="price_from"], .filters.kvartiry-filters input[name="price_to"]').on('focus', function() {
            var value = $(this).val().replace(/\D/g, '');
            $(this).val(value);
        });
    }
    
    function resetFilters() {
        console.log('Сбрасываем фильтры квартир...');
        
        // Сбрасываем форму квартир
        $('.filters.kvartiry-filters')[0].reset();
        
        // Устанавливаем значения по умолчанию из скрытых полей (как при загрузке страницы)
        if ($('#default_property_type').val()) {
            $('.filters.kvartiry-filters #property_type').val($('#default_property_type').val());
        }
        if ($('#default_rooms').val()) {
            $('.filters.kvartiry-filters #rooms').val($('#default_rooms').val());
        }
        if ($('#default_area_from').val() && $('#default_area_from').val() !== '0') {
            $('.filters.kvartiry-filters input[name="area_from"]').val($('#default_area_from').val());
        }
        if ($('#default_area_to').val() && $('#default_area_to').val() !== '0') {
            $('.filters.kvartiry-filters input[name="area_to"]').val($('#default_area_to').val());
        }
        if ($('#default_price_from').val() && $('#default_price_from').val() !== '0') {
            $('.filters.kvartiry-filters input[name="price_from"]').val(formatNumber($('#default_price_from').val()));
        }
        if ($('#default_price_to').val() && $('#default_price_to').val() !== '0') {
            $('.filters.kvartiry-filters input[name="price_to"]').val(formatNumber($('#default_price_to').val()));
        }
        if ($('#default_finishing').val()) {
            $('.filters.kvartiry-filters #finishing').val($('#default_finishing').val());
        }
        if ($('#default_search').val()) {
            $('.filters.kvartiry-filters input[name="search"]').val($('#default_search').val());
        }
        
        // Если нет значений по умолчанию, устанавливаем базовые значения для квартир
        if (!$('.filters.kvartiry-filters #property_type').val()) {
            $('.filters.kvartiry-filters #property_type').val('kvartiry');
        }
        
        // Если нет значений для цены, устанавливаем из данных фильтров (только если они больше 0)
        if (!$('.filters.kvartiry-filters input[name="price_from"]').val() && window.NedvFilterKvartiry.filterData && window.NedvFilterKvartiry.filterData.price_range && window.NedvFilterKvartiry.filterData.price_range.min > 0) {
            $('.filters.kvartiry-filters input[name="price_from"]').val(formatNumber(window.NedvFilterKvartiry.filterData.price_range.min));
        }
        if (!$('.filters.kvartiry-filters input[name="price_to"]').val() && window.NedvFilterKvartiry.filterData && window.NedvFilterKvartiry.filterData.price_range && window.NedvFilterKvartiry.filterData.price_range.max > 0) {
            $('.filters.kvartiry-filters input[name="price_to"]').val(formatNumber(window.NedvFilterKvartiry.filterData.price_range.max));
        }
        
        // Если нет значений для площади, устанавливаем из данных фильтров (только если они больше 0)
        if (!$('.filters.kvartiry-filters input[name="area_from"]').val() && window.NedvFilterKvartiry.filterData && window.NedvFilterKvartiry.filterData.area_range && window.NedvFilterKvartiry.filterData.area_range.min > 0) {
            $('.filters.kvartiry-filters input[name="area_from"]').val(window.NedvFilterKvartiry.filterData.area_range.min);
        }
        if (!$('.filters.kvartiry-filters input[name="area_to"]').val() && window.NedvFilterKvartiry.filterData && window.NedvFilterKvartiry.filterData.area_range && window.NedvFilterKvartiry.filterData.area_range.max > 0) {
            $('.filters.kvartiry-filters input[name="area_to"]').val(window.NedvFilterKvartiry.filterData.area_range.max);
        }
        
        // Очищаем URL параметры
        var url = new URL(window.location);
        url.searchParams.delete('property_type');
        url.searchParams.delete('rooms');
        url.searchParams.delete('area_from');
        url.searchParams.delete('area_to');
        url.searchParams.delete('price_from');
        url.searchParams.delete('price_to');
        url.searchParams.delete('finishing');
        url.searchParams.delete('search');
        window.history.replaceState({}, '', url);
        
        console.log('URL параметры квартир очищены');
        
        // Обновляем текущие фильтры квартир
        window.NedvFilterKvartiry.updateCurrentFilters();
        
        // Сбрасываем флаг программного обновления
        window.NedvFilterKvartiry.isUpdatingFromProgrammatic = false;
        
        // Перезагружаем данные фильтров квартир (это обновит селекты и кнопку)
        window.NedvFilterKvartiry.loadFilterData();
        
        // Небольшая задержка для обновления кастомных селектов квартир
        setTimeout(function() {
            // Уведомляем другие модули о необходимости обновления кастомных селектов квартир
            $(document).trigger('updateCustomSelectsKvartiry');
            
            console.log('Фильтры квартир сброшены и обновлены');
        }, 100);
    }
    
    function formatNumber(number) {
        if (!number || isNaN(number)) return '';
        return parseInt(number).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }
    
    // Публичные методы
    window.NedvFilterUIKvartiry.init = initEventHandlers;
    window.NedvFilterUIKvartiry.resetFilters = resetFilters;
    
})(jQuery);
