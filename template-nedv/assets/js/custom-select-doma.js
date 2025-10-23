/**
 * Custom Select Module for Houses
 * Handles custom dropdown functionality for house filters
 */

window.NedvCustomSelectDoma = window.NedvCustomSelectDoma || {};

(function($) {
    'use strict';
    
    // Инициализация
    window.NedvCustomSelectDoma.init = function() {
        // Создаем кастомные селекты сразу при загрузке (даже без данных)
        $('.filters.doma-filters #property_type, .filters.doma-filters #rooms, .filters.doma-filters #floors, .filters.doma-filters #finishing').each(function() {
            var $select = $(this);
            createCustomSelect($select);
        });
        
        // Инициализируем кастомные селекты при загрузке
        setTimeout(function() {
            initCustomSelects();
        }, 1000);
        
        // Слушаем события обновления от других модулей
        $(document).on('updateCustomSelectsDoma', function() {
            updateAllCustomSelects();
        });
        
        $(document).on('filterDataLoadedDoma', function(event, filterData) {
            populateFilterOptions(filterData);
        });
    };
    
    function createCustomSelect($select) {
        // Проверяем, что кастомный селект еще не создан
        if ($select.parent().hasClass('custom-select-wrapper')) {
            return;
        }
        
        // Проверяем, что это селект фильтров домов
        if (!$select.closest('.filters.doma-filters').length) {
            console.log('Пропускаем создание кастомного селекта домов - не в фильтрах домов:', $select.attr('id'));
            return;
        }
        
        console.log('Создаем кастомный селект домов для:', $select.attr('id'));
        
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
        
        console.log('Кастомный селект домов создан для:', $select.attr('id'));
    }
    
    function populateSelect(selector, options, defaultValue = null) {
        console.log('Заполняем селект домов:', selector, 'с опциями:', options);
        
        var $select = $(selector);
        if ($select.length === 0) {
            console.error('Селект домов не найден:', selector);
            return;
        }
        
        // Проверяем, что это селект фильтров домов
        if (!$select.closest('.filters.doma-filters').length) {
            console.log('Пропускаем заполнение селекта домов - не в фильтрах домов:', selector);
            return;
        }
        
        // Создаем кастомный селект, если его еще нет
        createCustomSelect($select);
        
        var currentValue = $select.val();
        
        // Если нет текущего значения, берем из скрытого поля
        if (!currentValue) {
            var defaultFieldId = 'default_' + selector.replace('#', '');
            currentValue = $('#' + defaultFieldId).val();
            console.log('Берем значение по умолчанию из поля домов:', defaultFieldId, '=', currentValue);
        }
        
        // Если передан defaultValue, используем его
        if (defaultValue) {
            currentValue = defaultValue;
            console.log('Используем переданное значение по умолчанию для домов:', defaultValue);
        }
        
        // Сохраняем текущее значение перед очисткой
        var savedValue = currentValue;
        console.log('Сохраняем текущее значение домов:', savedValue);
        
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
                console.log('Выбрана опция домов:', option.label, 'со значением:', option.value);
            }
            
            $select.append($option);
        });
        
        // Set default value if provided
        if (defaultValue) {
            console.log('Setting default value for houses:', defaultValue);
            $select.val(defaultValue);
        }
        
        // Обновляем кастомный селект после заполнения опций (только если он существует)
        if ($select.siblings('.custom-select').length > 0 || $select.closest('.custom-select-wrapper').find('.custom-select').length > 0) {
            updateCustomSelectAfterPopulate($select);
        }
        
        console.log('Селект домов заполнен:', selector);
    }
    
    function populateFilterOptions(filterData) {
        if (!filterData) {
            console.log('filterData домов не загружен');
            return;
        }
        
        console.log('Заполняем опции фильтров домов...', filterData);
        
        // Get property type from URL
        const defaultPropertyType = getPropertyTypeFromURL();
        console.log('Default property type from URL for houses:', defaultPropertyType);
        
        // Заполняем типы недвижимости
        if (filterData.property_types && filterData.property_types.length > 0) {
            populateSelect('#property_type', filterData.property_types, defaultPropertyType);
        }
        
        // Заполняем комнаты
        if (filterData.rooms && filterData.rooms.length > 0) {
            populateSelect('#rooms', filterData.rooms);
        }
        
        // Заполняем этажи
        if (filterData.floors && filterData.floors.length > 0) {
            populateSelect('#floors', filterData.floors);
        }
        
        // Заполняем отделку
        if (filterData.finishing && filterData.finishing.length > 0) {
            populateSelect('#finishing', filterData.finishing);
        }
        
        console.log('Опции фильтров домов заполнены');
    }
    
    function getPropertyTypeFromURL() {
        const path = window.location.pathname;
        console.log('Current URL path for houses:', path);
        
        if (path.includes('/doma/')) {
            return 'doma';
        } else if (path.includes('/taunhausy/')) {
            return 'taunhausy';
        } else if (path.includes('/poselki/')) {
            return 'poselki';
        } else if (path.includes('/usadby/')) {
            return 'usadby';
        }
        
        return null;
    }
    
    function updateCustomSelectAfterPopulate($select) {
        console.log('Обновляем кастомный селект домов после заполнения для:', $select.attr('id'));
        
        // Обновляем кастомный селект после заполнения опций
        var $customSelect = $select.siblings('.custom-select');
        if ($customSelect.length === 0) {
            $customSelect = $select.closest('.custom-select-wrapper').find('.custom-select');
        }
        
        if ($customSelect.length > 0) {
            // Обновляем текст триггера
            var selectedText = $select.find('option:selected').text();
            console.log('Обновляем триггер домов для', $select.attr('id'), 'на текст:', selectedText);
            
            // Если текст пустой, используем значение по умолчанию
            if (!selectedText || selectedText === '') {
                selectedText = 'Выберите...';
                console.log('Текст триггера домов пустой, используем значение по умолчанию');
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
                
                // Обновляем стандартный селект
                $select.val(value).trigger('change');
                
                // Обновляем отображение кастомного селекта
                $customSelect.find('.custom-select__trigger').text(text);
                $customOptions.find('.custom-option').removeClass('selected');
                $(this).addClass('selected');
                
                // Закрываем выпадающий список (управляет класс open)
                $customSelect.removeClass('open');
                
                // Обновляем текущие фильтры домов
                if (window.HouseFilterCore) {
                    window.HouseFilterCore.updateCurrentFilters();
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
        
        console.log('Поиск кастомного селекта домов для:', $select.attr('id'));
        console.log('Найден кастомный селект домов:', $customSelect.length > 0);
        
        if ($customSelect.length > 0) {
            console.log('Обновляем кастомный селект домов для:', $select.attr('id'));
            
            // Обновляем текст триггера
            var selectedText = $select.find('option:selected').text();
            var $trigger = $customSelect.find('.custom-select__trigger');
            console.log('Триггер домов найден:', $trigger.length > 0);
            console.log('Текущий текст триггера домов:', $trigger.text());
            console.log('Новый текст триггера домов:', selectedText);
            
            $trigger.text(selectedText);
            
            // Обновляем опции
            var $customOptions = $customSelect.find('.custom-options');
            console.log('Контейнер опций домов найден:', $customOptions.length > 0);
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
            
            console.log('Кастомный селект домов обновлен');
            
            // Добавляем обработчики событий для кастомных опций
            $customOptions.find('.custom-option').off('click').on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                var value = $(this).attr('data-value');
                var text = $(this).text();
                
                // Обновляем стандартный селект
                $select.val(value).trigger('change');
                
                // Обновляем отображение кастомного селекта
                $customSelect.find('.custom-select__trigger').text(text);
                $customOptions.find('.custom-option').removeClass('selected');
                $(this).addClass('selected');
                
                // Закрываем выпадающий список (только класс open)
                $customSelect.removeClass('open');
                
                // Обновляем текущие фильтры домов
                if (window.HouseFilterCore) {
                    window.HouseFilterCore.updateCurrentFilters();
                }
                
                console.log('Кастомный селект домов обновлен:', value);
            });
            
            // Добавляем обработчик для открытия/закрытия списка (только класс open)
            $trigger.off('click').on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                console.log('Клик по триггеру кастомного селекта домов');
                
                // Тогглим только класс open — без inline CSS
                if ($customSelect.hasClass('open')) {
                    $customSelect.removeClass('open');
                } else {
                    $customSelect.addClass('open');
                }
                
                console.log('Новое состояние домов:', $customSelect.hasClass('open') ? 'открыт' : 'закрыт');
            });
            
            // Закрываем список при клике вне его (только класс open)
            $(document).off('click.filterCustomSelectDoma').on('click.filterCustomSelectDoma', function(e) {
                if (!$(e.target).closest('.filters.doma-filters .custom-select').length) {
                    $('.filters.doma-filters .custom-select').removeClass('open');
                    console.log('Закрываем кастомные селекты фильтров домов при клике вне их');
                }
            });
        } else {
            console.warn('Кастомный селект домов не найден для:', $select.attr('id'));
        }
    }
    
    function initCustomSelects() {
        console.log('Инициализируем кастомные селекты домов...');
        
        // Проверяем, что кастомные селекты домов еще не инициализированы
        if (window.filterCustomSelectsDomaInitialized) {
            console.log('Кастомные селекты домов уже инициализированы, пропускаем');
            return;
        }
        
        // Принудительно закрываем все кастомные селекты фильтров домов (только класс open)
        $('.filters.doma-filters .custom-select').each(function() {
            var $customSelect = $(this);
            $customSelect.removeClass('open');
            console.log('Закрываем селект домов:', $customSelect.find('.custom-select__trigger').text());
            console.log('Класс open удален:', !$customSelect.hasClass('open'));
        });
        
        // Инициализируем только селекты фильтров домов
        $('.filters.doma-filters #property_type, .filters.doma-filters #rooms, .filters.doma-filters #floors, .filters.doma-filters #finishing').each(function() {
            var $select = $(this);
            // Создаем кастомный селект, если его еще нет
            createCustomSelect($select);
            // Затем обновляем его
            updateCustomSelect($select);
        });
        
        // Помечаем как инициализированные
        window.filterCustomSelectsDomaInitialized = true;
        console.log('Кастомные селекты домов инициализированы');
    }
    
    function updateAllCustomSelects() {
        // Обновляем кастомные селекты домов
        $('.filters.doma-filters #property_type, .filters.doma-filters #rooms, .filters.doma-filters #floors, .filters.doma-filters #finishing').each(function() {
            var $select = $(this);
            // Проверяем, что кастомный селект существует
            if ($select.siblings('.custom-select').length > 0 || $select.closest('.custom-select-wrapper').find('.custom-select').length > 0) {
                updateCustomSelectAfterPopulate($select);
            }
        });
    }
    
    // Публичные методы
    window.NedvCustomSelectDoma.createCustomSelect = createCustomSelect;
    window.NedvCustomSelectDoma.populateSelect = populateSelect;
    window.NedvCustomSelectDoma.updateCustomSelect = updateCustomSelect;
    window.NedvCustomSelectDoma.updateAllCustomSelects = updateAllCustomSelects;
    
})(jQuery);
