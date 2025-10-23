/**
 * Custom Select Module
 * Handles custom dropdown functionality for filters
 */

window.NedvCustomSelect = window.NedvCustomSelect || {};

(function($) {
    'use strict';
    
    // Инициализация
    window.NedvCustomSelect.init = function() {
        // Создаем кастомные селекты сразу при загрузке (даже без данных)
        $('.filters #property_type, .filters #rooms, .filters #finishing, .filters #floors').each(function() {
            var $select = $(this);
            createCustomSelect($select);
        });
        
        // Инициализируем кастомные селекты при загрузке
        setTimeout(function() {
            initCustomSelects();
        }, 1000);
        
        // Слушаем события обновления от других модулей
        $(document).on('updateCustomSelects', function() {
            updateAllCustomSelects();
        });
        
        $(document).on('filterDataLoaded', function(event, filterData) {
            populateFilterOptions(filterData);
        });
    };
    
    function createCustomSelect($select) {
        // Проверяем, что кастомный селект еще не создан
        if ($select.parent().hasClass('custom-select-wrapper')) {
            return;
        }
        
        // Проверяем, что это селект фильтров (квартиры или дома)
        if (!$select.closest('.filters').length) {
            console.log('Пропускаем создание кастомного селекта - не в фильтрах:', $select.attr('id'));
            return;
        }
        
        console.log('Создаем кастомный селект для:', $select.attr('id'));
        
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
        
        console.log('Кастомный селект создан для:', $select.attr('id'));
    }
    
    function populateSelect(selector, options) {
        console.log('Заполняем селект:', selector, 'с опциями:', options);
        
        var $select = $(selector);
        if ($select.length === 0) {
            console.error('Селект не найден:', selector);
            return;
        }
        
        // Проверяем, что это селект фильтров
        if (!$select.closest('.filters').length) {
            console.log('Пропускаем заполнение селекта - не в фильтрах:', selector);
            return;
        }
        
        // Создаем кастомный селект, если его еще нет
        createCustomSelect($select);
        
        var currentValue = $select.val();
        
        // Если нет текущего значения, берем из скрытого поля
        if (!currentValue) {
            var defaultFieldId = 'default_' + selector.replace('#', '');
            currentValue = $('#' + defaultFieldId).val();
            console.log('Берем значение по умолчанию из поля:', defaultFieldId, '=', currentValue);
        }
        
        // Сохраняем текущее значение перед очисткой
        var savedValue = currentValue;
        console.log('Сохраняем текущее значение:', savedValue);
        
        // Сохраняем текущее значение
        $select.empty();
        
        // Добавляем первую опцию "Выберите..."
        $select.append('<option value="">Выберите...</option>');
        
        // Добавляем опции
        options.forEach(function(option) {
            var $option = $('<option></option>')
                .attr('value', option.value)
                .text(option.label);
            
            if (option.value === savedValue) {
                $option.prop('selected', true);
                console.log('Выбрана опция:', option.label, 'со значением:', option.value);
            }
            
            $select.append($option);
        });
        
        // Принудительно обновляем отображение с флагом программного обновления
        window.NedvFilterKvartiry.isUpdatingFromProgrammatic = true;
        $select.trigger('change');
        window.NedvFilterKvartiry.isUpdatingFromProgrammatic = false;
        
        // Обновляем кастомный селект после заполнения опций (только если он существует)
        if ($select.siblings('.custom-select').length > 0 || $select.closest('.custom-select-wrapper').find('.custom-select').length > 0) {
            updateCustomSelectAfterPopulate($select);
        }
        
        console.log('Селект заполнен:', selector);
    }
    
    function populateFilterOptions(filterData) {
        if (!filterData) {
            console.log('filterData не загружен');
            return;
        }
        
        console.log('Заполняем опции фильтров...', filterData);
        
        // Заполняем типы недвижимости
        if (filterData.property_types && filterData.property_types.length > 0) {
            populateSelect('#property_type', filterData.property_types);
        }
        
        // Заполняем комнаты (для квартир)
        if (filterData.rooms_options && filterData.rooms_options.length > 0) {
            populateSelect('#rooms', filterData.rooms_options);
        }
        
        // Заполняем комнаты (для домов)
        if (filterData.rooms && filterData.rooms.length > 0) {
            populateSelect('#rooms', filterData.rooms);
        }
        
        // Заполняем отделку (для квартир)
        if (filterData.finishing_options && filterData.finishing_options.length > 0) {
            populateSelect('#finishing', filterData.finishing_options);
        }
        
        // Заполняем отделку (для домов)
        if (filterData.finishing && filterData.finishing.length > 0) {
            populateSelect('#finishing', filterData.finishing);
        }
        
        // Заполняем этажи (для домов)
        if (filterData.floors && filterData.floors.length > 0) {
            populateSelect('#floors', filterData.floors);
        }
        
        // Устанавливаем плейсхолдеры для диапазонов площади (но не значения, если они не заданы)
        if (filterData.area_range) {
            $('input[name="area_from"]').attr('placeholder', filterData.area_range.min);
            $('input[name="area_to"]').attr('placeholder', filterData.area_range.max);
            
            // Устанавливаем значения только если поля пустые
            if (!$('input[name="area_from"]').val()) {
                $('input[name="area_from"]').val(filterData.area_range.min);
            }
            if (!$('input[name="area_to"]').val()) {
                $('input[name="area_to"]').val(filterData.area_range.max);
            }
        }
        
        // Устанавливаем плейсхолдеры для диапазонов цены (но не значения, если они не заданы)
        if (filterData.price_range) {
            $('input[name="price_from"]').attr('placeholder', formatNumber(filterData.price_range.min));
            $('input[name="price_to"]').attr('placeholder', formatNumber(filterData.price_range.max));
            
            // Устанавливаем значения только если поля пустые
            if (!$('input[name="price_from"]').val()) {
                $('input[name="price_from"]').val(filterData.price_range.min);
            }
            if (!$('input[name="price_to"]').val()) {
                $('input[name="price_to"]').val(filterData.price_range.max);
            }
        }
        
        console.log('Опции фильтров заполнены');
        
        // Проверяем содержимое селектов через небольшую задержку
        setTimeout(function() {
            console.log('Проверка селектов:');
            console.log('#property_type содержит опций:', $('#property_type option').length);
            console.log('#rooms содержит опций:', $('#rooms option').length);
            console.log('#finishing содержит опций:', $('#finishing option').length);
            
            // Если селекты пустые, попробуем заполнить их еще раз
            if ($('#property_type option').length <= 1) {
                console.warn('Селект #property_type пустой, заполняем повторно');
                populateSelect('#property_type', filterData.property_types);
            }
            if ($('#rooms option').length <= 1) {
                console.warn('Селект #rooms пустой, заполняем повторно');
                populateSelect('#rooms', filterData.rooms_options);
            }
            if ($('#finishing option').length <= 1) {
                console.warn('Селект #finishing пустой, заполняем повторно');
                populateSelect('#finishing', filterData.finishing_options);
            }
        }, 500);
    }
    
    function updateCustomSelectAfterPopulate($select) {
        console.log('Обновляем кастомный селект после заполнения для:', $select.attr('id'));
        
        // Обновляем кастомный селект после заполнения опций
        var $customSelect = $select.siblings('.custom-select');
        if ($customSelect.length === 0) {
            $customSelect = $select.closest('.custom-select-wrapper').find('.custom-select');
        }
        
        if ($customSelect.length > 0) {
            // Обновляем текст триггера
            var selectedText = $select.find('option:selected').text();
            console.log('Обновляем триггер для', $select.attr('id'), 'на текст:', selectedText);
            
            // Если текст пустой, используем значение по умолчанию
            if (!selectedText || selectedText === '') {
                selectedText = 'Выберите...';
                console.log('Текст триггера пустой, используем значение по умолчанию');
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
        
        console.log('Поиск кастомного селекта для:', $select.attr('id'));
        console.log('Найден кастомный селект:', $customSelect.length > 0);
        console.log('Структура кастомного селекта:', $customSelect.html());
        
        if ($customSelect.length > 0) {
            console.log('Обновляем кастомный селект для:', $select.attr('id'));
            
            // Обновляем текст триггера
            var selectedText = $select.find('option:selected').text();
            var $trigger = $customSelect.find('.custom-select__trigger');
            console.log('Триггер найден:', $trigger.length > 0);
            console.log('Текущий текст триггера:', $trigger.text());
            console.log('Новый текст триггера:', selectedText);
            
            $trigger.text(selectedText);
            
            // Обновляем опции
            var $customOptions = $customSelect.find('.custom-options');
            console.log('Контейнер опций найден:', $customOptions.length > 0);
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
            
            console.log('Кастомный селект обновлен');
            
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
                
                console.log('Кастомный селект обновлен:', value);
            });
            
            // Добавляем обработчик для открытия/закрытия списка (только класс open)
            $trigger.off('click').on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                console.log('Клик по триггеру кастомного селекта');
                
                // Тогглим только класс open — без inline CSS
                if ($customSelect.hasClass('open')) {
                    $customSelect.removeClass('open');
                } else {
                    $customSelect.addClass('open');
                }
                
                console.log('Новое состояние:', $customSelect.hasClass('open') ? 'открыт' : 'закрыт');
            });
            
            // Закрываем список при клике вне его (только класс open)
            $(document).off('click.filterCustomSelect').on('click.filterCustomSelect', function(e) {
                if (!$(e.target).closest('.filters .custom-select').length) {
                    $('.filters .custom-select').removeClass('open');
                    console.log('Закрываем кастомные селекты фильтров при клике вне их');
                }
            });
        } else {
            console.warn('Кастомный селект не найден для:', $select.attr('id'));
        }
    }
    
    function initCustomSelects() {
        console.log('Инициализируем кастомные селекты...');
        
        // Проверяем, что кастомные селекты еще не инициализированы
        if (window.filterCustomSelectsInitialized) {
            console.log('Кастомные селекты уже инициализированы, пропускаем');
            return;
        }
        
        // Принудительно закрываем все кастомные селекты фильтров (только класс open)
        $('.filters .custom-select').each(function() {
            var $customSelect = $(this);
            $customSelect.removeClass('open');
            console.log('Закрываем селект:', $customSelect.find('.custom-select__trigger').text());
            console.log('Класс open удален:', !$customSelect.hasClass('open'));
        });
        
        // Инициализируем только селекты фильтров
        $('.filters #property_type, .filters #rooms, .filters #finishing, .filters #floors').each(function() {
            var $select = $(this);
            // Создаем кастомный селект, если его еще нет
            createCustomSelect($select);
            // Затем обновляем его
            updateCustomSelect($select);
        });
        
        // Помечаем как инициализированные
        window.filterCustomSelectsInitialized = true;
        console.log('Кастомные селекты инициализированы');
    }
    
    function updateAllCustomSelects() {
        // Обновляем кастомные селекты
        $('.filters #property_type, .filters #rooms, .filters #finishing, .filters #floors').each(function() {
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
    window.NedvCustomSelect.createCustomSelect = createCustomSelect;
    window.NedvCustomSelect.populateSelect = populateSelect;
    window.NedvCustomSelect.updateCustomSelect = updateCustomSelect;
    window.NedvCustomSelect.updateAllCustomSelects = updateAllCustomSelects;
    
})(jQuery);
