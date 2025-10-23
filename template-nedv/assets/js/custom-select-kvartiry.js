/**
 * Custom Select Module for Apartments
 * Handles custom dropdown functionality for apartment filters
 */

window.NedvCustomSelectKvartiry = window.NedvCustomSelectKvartiry || {};

(function($) {
    'use strict';
    
    // Инициализация
    window.NedvCustomSelectKvartiry.init = function() {
        // Создаем кастомные селекты сразу при загрузке (даже без данных)
        $('.filters.kvartiry-filters #property_type, .filters.kvartiry-filters #rooms, .filters.kvartiry-filters #finishing').each(function() {
            var $select = $(this);
            createCustomSelect($select);
        });
        
        // Инициализируем кастомные селекты при загрузке
        setTimeout(function() {
            initCustomSelects();
        }, 1000);
        
        // Слушаем события обновления от других модулей
        $(document).on('updateCustomSelectsKvartiry', function() {
            updateAllCustomSelects();
        });
        
        $(document).on('filterDataLoadedKvartiry', function(event, filterData) {
            populateFilterOptions(filterData);
        });
    };
    
    function createCustomSelect($select) {
        // Проверяем, что кастомный селект еще не создан
        if ($select.parent().hasClass('custom-select-wrapper')) {
            return;
        }
        
        // Проверяем, что это селект фильтров недвижимости
        if (!$select.closest('.filters.property-filters').length) {
            console.log('Пропускаем создание кастомного селекта недвижимости - не в фильтрах недвижимости:', $select.attr('id'));
            return;
        }
        
        console.log('Создаем кастомный селект квартир для:', $select.attr('id'));
        
        // Создаем обертку
        var $wrapper = $('<div class="custom-select-wrapper"></div>');
        $select.before($wrapper);
        $wrapper.append($select);
        
        // Создаем кастомный селект
        var $customSelect = $('<div class="custom-select"></div>');
        
        // Создаем триггер
        var $trigger = $('<div class="custom-select__trigger"></div>');
        $trigger.text($select.find('option:selected').text());
        
        // Создаем список опций
        var $optionsList = $('<div class="custom-options"></div>');
        
        // Добавляем опции
        $select.find('option').each(function() {
            var $option = $(this);
            var $customOption = $('<div class="custom-option"></div>')
                .attr('data-value', $option.val())
                .text($option.text());
            
            if ($option.is(':selected')) {
                $customOption.addClass('selected');
            }
            
            $optionsList.append($customOption);
        });
        
        // Собираем структуру
        $customSelect.append($trigger);
        $customSelect.append($optionsList);
        $wrapper.append($customSelect);
        
        console.log('Кастомный селект квартир создан для:', $select.attr('id'));
    }
    
    function populateSelect(selector, options) {
        console.log('Селекты уже заполнены в PHP, пропускаем:', selector);
        // Ничего не делаем - селекты уже заполнены в PHP
    }
    
    function populateFilterOptions(filterData) {
        console.log('Данные фильтров уже загружены в PHP, пропускаем заполнение');
        // Ничего не делаем - данные уже загружены в PHP
    }
    
    function updateCustomSelectAfterPopulate($select) {
        console.log('Обновляем кастомный селект квартир после заполнения для:', $select.attr('id'));
        
        // Обновляем кастомный селект после заполнения опций
        var $customSelect = $select.siblings('.custom-select');
        if ($customSelect.length === 0) {
            $customSelect = $select.closest('.custom-select-wrapper').find('.custom-select');
        }
        
        if ($customSelect.length > 0) {
            // Обновляем текст триггера
            var selectedText = $select.find('option:selected').text();
            console.log('Обновляем триггер квартир для', $select.attr('id'), 'на текст:', selectedText);
            
            // Если текст пустой, используем значение по умолчанию
            if (!selectedText || selectedText === '') {
                selectedText = 'Выберите...';
                console.log('Текст триггера квартир пустой, используем значение по умолчанию');
            }
            
            $customSelect.find('.custom-select__trigger').text(selectedText);
            
            // Обновляем опции
            var $customOptions = $customSelect.find('.custom-options');
            $customOptions.empty();
            
            $select.find('option').each(function() {
                var $option = $(this);
                var $customOption = $('<div class="custom-option"></div>')
                    .attr('data-value', $option.val())
                    .text($option.text());
                
                if ($option.is(':selected')) {
                    $customOption.addClass('selected');
                }
                
                $customOptions.append($customOption);
            });
            
            // Добавляем обработчики событий для новых опций
            $customOptions.find('.custom-option').off('click').on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                var value = $(this).attr('data-value');
                var text = $(this).text();
                
                // Обновляем стандартный селект с флагом программного обновления
                window.NedvFilterKvartiry.isUpdatingFromProgrammatic = true;
                $select.val(value).trigger('change');
                window.NedvFilterKvartiry.isUpdatingFromProgrammatic = false;
                
                // Обновляем отображение кастомного селекта
                $customSelect.find('.custom-select__trigger').text(text);
                $customOptions.find('.custom-option').removeClass('selected');
                $(this).addClass('selected');
                
                // Закрываем выпадающий список (управляет класс open)
                $customSelect.removeClass('open');
                
                // Обновляем текущие фильтры
                window.NedvFilterKvartiry.updateCurrentFilters();
                
                // Обновляем опции фильтров и применяем фильтр только если это не программное обновление
                if (!window.NedvFilterKvartiry.isUpdatingFromProgrammatic) {
                    window.NedvFilterKvartiry.updateFilterOptionsAndApply();
                }
            });
        }
    }
    
    function updateCustomSelect($select) {
        // Ищем кастомный селект рядом с обычным
        var $customSelect = $select.siblings('.custom-select');
        if ($customSelect.length === 0) {
            $customSelect = $select.closest('.custom-select-wrapper').find('.custom-select');
        }
        
        console.log('Поиск кастомного селекта квартир для:', $select.attr('id'));
        console.log('Найден кастомный селект квартир:', $customSelect.length > 0);
        console.log('Структура кастомного селекта квартир:', $customSelect.html());
        
        if ($customSelect.length > 0) {
            console.log('Обновляем кастомный селект квартир для:', $select.attr('id'));
            
            // Обновляем текст триггера
            var selectedValue = $select.val();
            var selectedText = $select.find('option:selected').text();
            var $trigger = $customSelect.find('.custom-select__trigger');
            console.log('Триггер квартир найден:', $trigger.length > 0);
            console.log('Текущий текст триггера квартир:', $trigger.text());
            console.log('Выбранное значение:', selectedValue);
            console.log('Новый текст триггера квартир:', selectedText);
            
            // Получаем контейнер опций для проверки
            var $customOptions = $customSelect.find('.custom-options');
            
            // Если значение пустое, но есть выбранная опция в кастомном селекте, попробуем восстановить
            // НЕ восстанавливаем во время сброса фильтров
            if (!selectedValue || selectedValue === '') {
                var $selectedCustomOption = $customOptions.find('.custom-option.selected');
                if ($selectedCustomOption.length > 0 && !window.isResettingFilters) {
                    var customValue = $selectedCustomOption.attr('data-value');
                    if (customValue && customValue !== '') {
                        console.log('Восстанавливаем значение из кастомного селекта:', customValue);
                        $select.val(customValue);
                        selectedValue = $select.val();
                        selectedText = $select.find('option:selected').text();
                        console.log('После восстановления - значение:', selectedValue, 'текст:', selectedText);
                    }
                }
            }
            
            // Если есть выбранное значение, используем его текст, иначе "Выберите..."
            if (selectedValue && selectedValue !== '') {
                $trigger.text(selectedText);
            } else {
                $trigger.text('Выберите...');
            }
            
            // Обновляем опции
            var $customOptions = $customSelect.find('.custom-options');
            console.log('Контейнер опций квартир найден:', $customOptions.length > 0);
            $customOptions.empty();
            
            $select.find('option').each(function() {
                var $option = $(this);
                var $customOption = $('<div class="custom-option"></div>')
                    .attr('data-value', $option.val())
                    .text($option.text());
                
                if ($option.is(':selected')) {
                    $customOption.addClass('selected');
                }
                
                $customOptions.append($customOption);
            });
            
            console.log('Кастомный селект квартир обновлен');
            
            // Добавляем обработчики событий для кастомных опций
            $customOptions.find('.custom-option').off('click').on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                var value = $(this).attr('data-value');
                var text = $(this).text();
                
                // Обновляем стандартный селект с флагом программного обновления
                window.NedvFilterKvartiry.isUpdatingFromProgrammatic = true;
                $select.val(value).trigger('change');
                window.NedvFilterKvartiry.isUpdatingFromProgrammatic = false;
                
                // Обновляем отображение кастомного селекта
                $customSelect.find('.custom-select__trigger').text(text);
                $customOptions.find('.custom-option').removeClass('selected');
                $(this).addClass('selected');
                
                // Закрываем выпадающий список (только класс open)
                $customSelect.removeClass('open');
                
                // Обновляем текущие фильтры
                window.NedvFilterKvartiry.updateCurrentFilters();
                
                // Обновляем опции фильтров и применяем фильтр только если это не программное обновление
                if (!window.NedvFilterKvartiry.isUpdatingFromProgrammatic) {
                    window.NedvFilterKvartiry.updateFilterOptionsAndApply();
                }
                
                console.log('Кастомный селект квартир обновлен:', value);
            });
            
            // Добавляем обработчик для открытия/закрытия списка (только класс open)
            $trigger.off('click').on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                console.log('Клик по триггеру кастомного селекта квартир');
                
                // Тогглим только класс open — без inline CSS
                if ($customSelect.hasClass('open')) {
                    $customSelect.removeClass('open');
                } else {
                    $customSelect.addClass('open');
                }
                
                console.log('Новое состояние квартир:', $customSelect.hasClass('open') ? 'открыт' : 'закрыт');
            });
            
            // Закрываем список при клике вне его (только класс open)
            $(document).off('click.filterCustomSelectKvartiry').on('click.filterCustomSelectKvartiry', function(e) {
                if (!$(e.target).closest('.filters.kvartiry-filters .custom-select').length) {
                    $('.filters.kvartiry-filters .custom-select').removeClass('open');
                    console.log('Закрываем кастомные селекты фильтров квартир при клике вне их');
                }
            });
        } else {
            console.warn('Кастомный селект квартир не найден для:', $select.attr('id'));
        }
    }
    
    function initCustomSelects() {
        console.log('Инициализируем обработчики событий для кастомных селектов квартир...');
        
        // Проверяем, что кастомные селекты квартир еще не инициализированы
        if (window.filterCustomSelectsKvartiryInitialized) {
            console.log('Кастомные селекты квартир уже инициализированы, пропускаем');
            return;
        }
        
        // Инициализируем обработчики событий для всех кастомных селектов
        $('.filters.property-filters .custom-select').each(function() {
            var $customSelect = $(this);
            var $trigger = $customSelect.find('.custom-select__trigger');
            
            // Обработчик клика по триггеру
            $trigger.off('click.customSelectKvartiry').on('click.customSelectKvartiry', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                // Закрываем все остальные селекты
                $('.filters.property-filters .custom-select').not($customSelect).removeClass('open');
                
                // Переключаем текущий селект
                if ($customSelect.hasClass('open')) {
                    $customSelect.removeClass('open');
                } else {
                    $customSelect.addClass('open');
                }
                
                console.log('Селект квартир переключен:', $customSelect.hasClass('open') ? 'открыт' : 'закрыт');
            });
        });
        
        // Также обновляем все селекты для корректного отображения
        $('.filters.property-filters #property_type, .filters.property-filters #rooms, .filters.property-filters #finishing').each(function() {
            updateCustomSelect($(this));
        });
        
        // Закрываем все селекты при клике вне их
        $(document).off('click.customSelectKvartiry').on('click.customSelectKvartiry', function(e) {
            if (!$(e.target).closest('.filters.property-filters .custom-select').length) {
                $('.filters.property-filters .custom-select').removeClass('open');
                console.log('Закрываем все кастомные селекты квартир при клике вне их');
            }
        });
        
        // Помечаем как инициализированные
        window.filterCustomSelectsKvartiryInitialized = true;
        console.log('Обработчики событий для кастомных селектов квартир инициализированы');
    }
    
    function updateAllCustomSelects() {
        // Обновляем кастомные селекты недвижимости
        $('.filters.property-filters #property_type, .filters.property-filters #rooms, .filters.property-filters #finishing').each(function() {
            var $select = $(this);
            // Проверяем, что кастомный селект существует
            if ($select.siblings('.custom-select').length > 0 || $select.closest('.custom-select-wrapper').find('.custom-select').length > 0) {
                updateCustomSelectAfterPopulate($select);
            }
        });
    }
    
    function formatNumber(number) {
        if (!number || isNaN(number)) return '';
        return parseInt(number).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }
    
    // Публичные методы
    window.NedvCustomSelectKvartiry.init = initCustomSelects;
    window.NedvCustomSelectKvartiry.createCustomSelect = createCustomSelect;
    window.NedvCustomSelectKvartiry.populateSelect = populateSelect;
    window.NedvCustomSelectKvartiry.updateCustomSelect = updateCustomSelect;
    window.NedvCustomSelectKvartiry.updateAllCustomSelects = updateAllCustomSelects;
    window.NedvCustomSelectKvartiry.populateFilterOptions = populateFilterOptions;
    
})(jQuery);
