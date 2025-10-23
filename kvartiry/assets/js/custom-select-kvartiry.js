/**
 * Custom Select Module for Apartments
 * Handles custom dropdown functionality for apartment filters
 */

window.NedvCustomSelectKvartiry = window.NedvCustomSelectKvartiry || {};

(function($) {
    'use strict';
    
    // Инициализация
    window.NedvCustomSelectKvartiry.init = function() {
        // Инициализируем кастомные селекты при загрузке
        setTimeout(function() {
            initCustomSelects();
        }, 100);
        
        // Слушаем события обновления от других модулей
        $(document).on('updateCustomSelectsKvartiry', function() {
            updateAllCustomSelects();
        });
        
        $(document).on('filterDataLoadedKvartiry', function(event, filterData) {
            populateFilterOptions(filterData);
        });
    };
    
    function initCustomSelects() {
        console.log('Инициализируем обработчики событий для кастомных селектов квартир...');
        
        // Обработчик клика по триггеру селекта
        $(document).on('click', '.filters.property-filters .custom-select__trigger', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            var $trigger = $(this);
            var $customSelect = $trigger.closest('.custom-select');
            var $select = $customSelect.siblings('select');
            
            console.log('Клик по триггеру кастомного селекта квартир:', $select.attr('id'));
            
            // Закрываем все остальные селекты
            $('.filters.property-filters .custom-select').not($customSelect).removeClass('open');
            
            // Переключаем текущий селект
            $customSelect.toggleClass('open');
            
            console.log('Кастомный селект квартир переключен:', $customSelect.hasClass('open') ? 'открыт' : 'закрыт');
        });
        
        // Обработчик клика по опции
        $(document).on('click', '.filters.property-filters .custom-option', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
            var $option = $(this);
            var $customSelect = $option.closest('.custom-select');
            var $select = $customSelect.siblings('select');
            var value = $option.data('value');
            
            console.log('Клик по опции кастомного селекта квартир:', $select.attr('id'), 'значение:', value);
            
            // Обновляем нативный селект
                $select.val(value).trigger('change');
            
            // Обновляем кастомный селект
            updateCustomSelect($select);
            
            // Закрываем селект
                $customSelect.removeClass('open');
                
            console.log('Опция выбрана в кастомном селекте квартир:', value);
        });
        
        // Обработчик клика вне селекта
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.custom-select').length) {
                $('.filters.property-filters .custom-select').removeClass('open');
                console.log('Закрываем кастомные селекты фильтров квартир при клике вне их');
            }
        });
        
        // Инициализируем существующие кастомные селекты
        $('.filters.property-filters .custom-select').each(function() {
            var $customSelect = $(this);
            var $select = $customSelect.siblings('select');
            
            if ($select.length) {
                updateCustomSelect($select);
                console.log('Кастомный селект квартир инициализирован для:', $select.attr('id'));
            }
        });
    }
    
    function updateCustomSelect($select) {
        var $customSelect = $select.siblings('.custom-select');
        
        if (!$customSelect.length) {
            console.log('Кастомный селект квартир не найден для:', $select.attr('id'));
            return;
        }
        
            console.log('Обновляем кастомный селект квартир для:', $select.attr('id'));
            
            var selectedValue = $select.val();
            var $trigger = $customSelect.find('.custom-select__trigger');
        var $options = $customSelect.find('.custom-option');
        
            console.log('Выбранное значение:', selectedValue);
        
        // Обновляем текст триггера
        if (selectedValue) {
            var $selectedOption = $select.find('option[value="' + selectedValue + '"]');
            if ($selectedOption.length) {
                $trigger.text($selectedOption.text());
                console.log('Текст триггера обновлен:', $selectedOption.text());
            }
            } else {
            var placeholder = $select.find('option[value=""]').text() || 'Выберите...';
            $trigger.text(placeholder);
            console.log('Текст триггера сброшен на:', placeholder);
        }
        
        // Обновляем состояние опций
        $options.removeClass('selected');
        $options.filter('[data-value="' + selectedValue + '"]').addClass('selected');
        
        console.log('Кастомный селект квартир обновлен');
    }
    
    function updateAllCustomSelects() {
        console.log('Обновляем все кастомные селекты квартир...');
        
        $('.filters.property-filters select').each(function() {
            var $select = $(this);
            updateCustomSelect($select);
        });
        
        console.log('Все кастомные селекты квартир обновлены');
    }
    
    function populateFilterOptions(filterData) {
        console.log('Заполняем опции кастомных селектов квартир данными:', filterData);
        
        if (!filterData) {
            console.log('Данные фильтров не получены');
            return;
        }
        
        // Обновляем опции комнат
        if (filterData.rooms_options) {
            populateSelect('#rooms', filterData.rooms_options);
        }
        
        // Обновляем опции отделки
        if (filterData.finishing_options) {
            populateSelect('#finishing', filterData.finishing_options);
        }
        
        console.log('Опции кастомных селектов квартир заполнены');
    }
    
    function populateSelect(selector, options) {
        var $select = $(selector);
        
        if (!$select.length) {
            console.log('Селект не найден:', selector);
            return;
        }
        
        console.log('Заполняем селект:', selector, 'опциями:', options.length);
        
        var currentValue = $select.val();
        
        // Очищаем селект
        $select.empty();
        
        // Добавляем опцию по умолчанию
        $select.append('<option value="">Выберите...</option>');
        
        // Добавляем новые опции
        options.forEach(function(option) {
            var selected = (option.value == currentValue) ? ' selected' : '';
            $select.append('<option value="' + option.value + '"' + selected + '>' + option.label + '</option>');
        });
        
        // Устанавливаем значение
        $select.val(currentValue);
        
        // Обновляем кастомный селект
        updateCustomSelect($select);
        
        console.log('Селект заполнен:', selector);
    }
    
    // Экспортируем функции для внешнего использования
    window.NedvCustomSelectKvartiry.updateCustomSelect = updateCustomSelect;
    window.NedvCustomSelectKvartiry.updateAllCustomSelects = updateAllCustomSelects;
    window.NedvCustomSelectKvartiry.populateFilterOptions = populateFilterOptions;
    
})(jQuery);
