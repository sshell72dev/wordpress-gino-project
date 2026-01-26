/**
 * Filter UI Module
 * Handles user interface interactions for apartment filters
 */

window.NedvFilterUI = window.NedvFilterUI || {};

(function($) {
    'use strict';
    
    // Инициализация
    window.NedvFilterUI.init = function() {
        initEventHandlers();
        initPriceFormatting();
    };
    
    function initEventHandlers() {
        // Обработчик отправки формы фильтрации
        $('.filters').on('submit', function(e) {
            e.preventDefault();
            window.NedvFilterKvartiry.filterProperties();
        });
        
        // Обработчик изменения полей фильтрации (только для селектов фильтров)
        $('.filters #property_type, .filters #rooms, .filters #finishing, .filters input[type="text"]').on('change input', function() {
            window.NedvFilterKvartiry.updateCurrentFilters();
            
            // Не обновляем опции, если изменение идет от программного обновления
            if (window.NedvFilterKvartiry.isUpdatingFromProgrammatic) {
                console.log('Изменение от программного обновления, пропускаем обновление опций');
                return;
            }
            
            // Обновляем опции фильтров и применяем фильтр автоматически
            // Debounce для текстовых полей
            if ($(this).is('input[type="text"]')) {
                clearTimeout(window.filterTimeout);
                window.filterTimeout = setTimeout(function() {
                    window.NedvFilterKvartiry.updateFilterOptionsAndApply();
                }, 500);
            } else {
                window.NedvFilterKvartiry.updateFilterOptionsAndApply();
            }
        });

        // Обработчик изменения сортировки (не влияет на набор опций фильтров)
        $('.filters #sorting').on('change', function() {
            window.NedvFilterKvartiry.updateCurrentFilters();
            window.NedvFilterKvartiry.filterProperties();
        });
        
        // Обработчик кнопки "Показать"
        $('.filtr-btn-view').on('click', function(e) {
            e.preventDefault();
            window.NedvFilterKvartiry.filterProperties();
        });
        
        // Обработчик сброса фильтров - перезагрузка страницы без GET параметров
        $('.filtr-btn-reset').on('click', function(e) {
            e.preventDefault();
            // Получаем базовый URL без параметров
            const baseUrl = window.location.protocol + '//' + window.location.host + window.location.pathname;
            // Перезагружаем страницу без GET параметров
            window.location.href = baseUrl;
        });
    }
    
    function initPriceFormatting() {
        // Обработчик изменения полей площади и цены с форматированием
        $('.filters input[name="area_from"], .filters input[name="area_to"]').on('input', function() {
            var value = $(this).val().replace(/\D/g, ''); // Убираем все нецифровые символы
            $(this).val(value);
            window.NedvFilterKvartiry.updateCurrentFilters();
            
            if (!window.NedvFilterKvartiry.isUpdatingFromProgrammatic) {
                clearTimeout(window.filterTimeout);
                window.filterTimeout = setTimeout(function() {
                    window.NedvFilterKvartiry.updateFilterOptionsAndApply();
                }, 500);
            }
        });
        
        $('.filters input[name="price_from"], .filters input[name="price_to"]').on('input', function() {
            var value = $(this).val().replace(/\D/g, ''); // Убираем все нецифровые символы
            $(this).val(value);
            window.NedvFilterKvartiry.updateCurrentFilters();
            
            if (!window.NedvFilterKvartiry.isUpdatingFromProgrammatic) {
                clearTimeout(window.filterTimeout);
                window.filterTimeout = setTimeout(function() {
                    window.NedvFilterKvartiry.updateFilterOptionsAndApply();
                }, 500);
            }
        });
        
        // Обработчик для отображения отформатированной цены при потере фокуса
        $('.filters input[name="price_from"], .filters input[name="price_to"]').on('blur', function() {
            var value = $(this).val();
            if (value && !isNaN(value)) {
                $(this).val(formatNumber(value));
            }
        });
        
        // Обработчик для возврата к числовому формату при фокусе
        $('.filters input[name="price_from"], .filters input[name="price_to"]').on('focus', function() {
            var value = $(this).val().replace(/\D/g, '');
            $(this).val(value);
        });
    }
    
    function resetFilters() {
        console.log('Сбрасываем фильтры...');
        
        // Сбрасываем форму
        $('.filters')[0].reset();
        
        // Устанавливаем значения по умолчанию из скрытых полей (как при загрузке страницы)
        if ($('#default_property_type').val()) {
            $('#property_type').val($('#default_property_type').val());
        }
        if ($('#default_rooms').val()) {
            $('#rooms').val($('#default_rooms').val());
        }
        if ($('#default_area_from').val() && $('#default_area_from').val() !== '0') {
            $('input[name="area_from"]').val($('#default_area_from').val());
        }
        if ($('#default_area_to').val() && $('#default_area_to').val() !== '0') {
            $('input[name="area_to"]').val($('#default_area_to').val());
        }
        if ($('#default_price_from').val() && $('#default_price_from').val() !== '0') {
            $('input[name="price_from"]').val(formatNumber($('#default_price_from').val()));
        }
        if ($('#default_price_to').val() && $('#default_price_to').val() !== '0') {
            $('input[name="price_to"]').val(formatNumber($('#default_price_to').val()));
        }
        if ($('#default_finishing').val()) {
            $('#finishing').val($('#default_finishing').val());
        }
        if ($('#default_search').val()) {
            $('input[name="search"]').val($('#default_search').val());
        }
        
        // Если нет значений по умолчанию, устанавливаем базовые значения
        if (!$('#property_type').val()) {
            $('#property_type').val('kvartiry');
        }
        
        // Если нет значений для цены, устанавливаем из данных фильтров (только если они больше 0)
        if (!$('input[name="price_from"]').val() && window.NedvFilterKvartiry.filterData && window.NedvFilterKvartiry.filterData.price_range && window.NedvFilterKvartiry.filterData.price_range.min > 0) {
            $('input[name="price_from"]').val(formatNumber(window.NedvFilterKvartiry.filterData.price_range.min));
        }
        if (!$('input[name="price_to"]').val() && window.NedvFilterKvartiry.filterData && window.NedvFilterKvartiry.filterData.price_range && window.NedvFilterKvartiry.filterData.price_range.max > 0) {
            $('input[name="price_to"]').val(formatNumber(window.NedvFilterKvartiry.filterData.price_range.max));
        }
        
        // Если нет значений для площади, устанавливаем из данных фильтров (только если они больше 0)
        if (!$('input[name="area_from"]').val() && window.NedvFilterKvartiry.filterData && window.NedvFilterKvartiry.filterData.area_range && window.NedvFilterKvartiry.filterData.area_range.min > 0) {
            $('input[name="area_from"]').val(window.NedvFilterKvartiry.filterData.area_range.min);
        }
        if (!$('input[name="area_to"]').val() && window.NedvFilterKvartiry.filterData && window.NedvFilterKvartiry.filterData.area_range && window.NedvFilterKvartiry.filterData.area_range.max > 0) {
            $('input[name="area_to"]').val(window.NedvFilterKvartiry.filterData.area_range.max);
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
        
        console.log('URL параметры очищены');
        
        // Обновляем текущие фильтры
        window.NedvFilterKvartiry.updateCurrentFilters();
        
        // Сбрасываем флаг программного обновления
        window.NedvFilterKvartiry.isUpdatingFromProgrammatic = false;
        
        // Перезагружаем данные фильтров (это обновит селекты и кнопку)
        window.NedvFilterKvartiry.loadFilterData();
        
        // Небольшая задержка для обновления кастомных селектов
        setTimeout(function() {
            // Уведомляем другие модули о необходимости обновления кастомных селектов
            $(document).trigger('updateCustomSelects');
            
            console.log('Фильтры сброшены и обновлены');
        }, 100);
    }
    
    function formatNumber(number) {
        if (!number || isNaN(number)) return '';
        return parseInt(number).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }
    
    // Публичные методы
    window.NedvFilterUI.resetFilters = resetFilters;
    
})(jQuery);
