/**
 * Filter UI Module for Houses
 * Handles user interface interactions for house filters
 */

window.NedvFilterUIDoma = window.NedvFilterUIDoma || {};

(function($) {
    'use strict';
    
    // Инициализация
    window.NedvFilterUIDoma.init = function() {
        initEventHandlers();
        initPriceFormatting();
    };
    
    function initEventHandlers() {
        // Обработчик отправки формы фильтрации домов
        $('.filters.doma-filters').on('submit', function(e) {
            e.preventDefault();
            if (window.HouseFilterCore) {
                window.HouseFilterCore.handleFilterChange();
            }
        });
        
        // Обработчик изменения полей фильтрации домов (только для селектов фильтров)
        $('.filters.doma-filters #property_type, .filters.doma-filters #rooms, .filters.doma-filters #floors, .filters.doma-filters #finishing, .filters.doma-filters input[type="text"]').on('change input', function() {
            if (window.HouseFilterCore) {
                window.HouseFilterCore.updateCurrentFilters();
                window.HouseFilterCore.handleFilterChange();
            }
        });
        
        // Обработчик кнопки "Показать" для домов
        $('.filters.doma-filters .filtr-btn-view').on('click', function(e) {
            e.preventDefault();
            if (window.HouseFilterCore) {
                window.HouseFilterCore.handleFilterChange();
            }
        });
        
        // Обработчик сброса фильтров домов - перезагрузка страницы без GET параметров
        $('.filters.doma-filters .filtr-btn-reset').on('click', function(e) {
            e.preventDefault();
            // Получаем базовый URL без параметров
            const baseUrl = window.location.protocol + '//' + window.location.host + window.location.pathname;
            // Перезагружаем страницу без GET параметров
            window.location.href = baseUrl;
        });
    }
    
    function initPriceFormatting() {
        // Обработчик изменения полей площади участка и цены с форматированием для домов
        $('.filters.doma-filters input[name="land_area_min"], .filters.doma-filters input[name="land_area_max"]').on('input', function() {
            var value = $(this).val().replace(/\D/g, ''); // Убираем все нецифровые символы
            $(this).val(value);
            if (window.HouseFilterCore) {
                window.HouseFilterCore.updateCurrentFilters();
            }
        });
        
        $('.filters.doma-filters input[name="price_min"], .filters.doma-filters input[name="price_max"]').on('input', function() {
            var value = $(this).val().replace(/\D/g, ''); // Убираем все нецифровые символы
            $(this).val(value);
            if (window.HouseFilterCore) {
                window.HouseFilterCore.updateCurrentFilters();
            }
        });
        
        // Обработчик для отображения отформатированной цены при потере фокуса для домов
        $('.filters.doma-filters input[name="price_min"], .filters.doma-filters input[name="price_max"]').on('blur', function() {
            var value = $(this).val();
            if (value && !isNaN(value)) {
                $(this).val(formatNumber(value));
            }
        });
        
        // Обработчик для возврата к числовому формату при фокусе для домов
        $('.filters.doma-filters input[name="price_min"], .filters.doma-filters input[name="price_max"]').on('focus', function() {
            var value = $(this).val().replace(/\D/g, '');
            $(this).val(value);
        });
    }
    
    function resetFilters() {
        console.log('Сбрасываем фильтры домов...');
        
        // Сбрасываем форму домов
        $('.filters.doma-filters')[0].reset();
        
        // Устанавливаем значения по умолчанию из скрытых полей (как при загрузке страницы)
        if ($('#default_property_type').val()) {
            $('.filters.doma-filters #property_type').val($('#default_property_type').val());
        }
        if ($('#default_rooms').val()) {
            $('.filters.doma-filters #rooms').val($('#default_rooms').val());
        }
        if ($('#default_floors').val()) {
            $('.filters.doma-filters #floors').val($('#default_floors').val());
        }
        if ($('#default_finishing').val()) {
            $('.filters.doma-filters #finishing').val($('#default_finishing').val());
        }
        if ($('#default_land_area_min').val()) {
            $('.filters.doma-filters input[name="land_area_min"]').val($('#default_land_area_min').val());
        }
        if ($('#default_land_area_max').val()) {
            $('.filters.doma-filters input[name="land_area_max"]').val($('#default_land_area_max').val());
        }
        if ($('#default_price_min').val()) {
            $('.filters.doma-filters input[name="price_min"]').val(formatNumber($('#default_price_min').val()));
        }
        if ($('#default_price_max').val()) {
            $('.filters.doma-filters input[name="price_max"]').val(formatNumber($('#default_price_max').val()));
        }
        if ($('#default_search').val()) {
            $('.filters.doma-filters input[name="search"]').val($('#default_search').val());
        }
        
        // Если нет значений по умолчанию, устанавливаем базовые значения для домов
        if (!$('.filters.doma-filters #property_type').val()) {
            // Определяем тип из URL
            const path = window.location.pathname;
            if (path.includes('/doma/')) {
                $('.filters.doma-filters #property_type').val('doma');
            } else if (path.includes('/taunhausy/')) {
                $('.filters.doma-filters #property_type').val('taunhausy');
            } else if (path.includes('/poselki/')) {
                $('.filters.doma-filters #property_type').val('poselki');
            } else if (path.includes('/usadby/')) {
                $('.filters.doma-filters #property_type').val('usadby');
            }
        }
        
        // Очищаем URL параметры
        var url = new URL(window.location);
        url.searchParams.delete('property_type');
        url.searchParams.delete('rooms');
        url.searchParams.delete('floors');
        url.searchParams.delete('land_area_min');
        url.searchParams.delete('land_area_max');
        url.searchParams.delete('price_min');
        url.searchParams.delete('price_max');
        url.searchParams.delete('finishing');
        url.searchParams.delete('search');
        window.history.replaceState({}, '', url);
        
        console.log('URL параметры домов очищены');
        
        // Обновляем текущие фильтры домов
        if (window.HouseFilterCore) {
            window.HouseFilterCore.updateCurrentFilters();
        }
        
        // Перезагружаем данные фильтров домов (это обновит селекты и кнопку)
        if (window.HouseFilterCore) {
            window.HouseFilterCore.loadFilterData();
        }
        
        // Небольшая задержка для обновления кастомных селектов домов
        setTimeout(function() {
            // Уведомляем другие модули о необходимости обновления кастомных селектов домов
            $(document).trigger('updateCustomSelectsDoma');
            
            console.log('Фильтры домов сброшены и обновлены');
        }, 100);
    }
    
    function formatNumber(number) {
        if (!number || isNaN(number)) return '';
        return parseInt(number).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }
    
    // Публичные методы
    window.NedvFilterUIDoma.resetFilters = resetFilters;
    
})(jQuery);
