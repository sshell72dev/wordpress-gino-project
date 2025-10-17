/**
 * Property Filter JavaScript
 * Handles AJAX filtering of properties with dynamic filter data
 */

jQuery(document).ready(function($) {
    'use strict';
    
    // Глобальные переменные для хранения данных фильтров (с пространством имен)
    window.NedvFilter = window.NedvFilter || {};
    window.NedvFilter.filterData = null;
    window.NedvFilter.currentFilters = {};
    window.NedvFilter.isLoadingData = false; // Флаг для предотвращения цикла
    window.NedvFilter.isUpdatingFromProgrammatic = false; // Флаг для предотвращения цикла при программном обновлении
    
    // Локальные ссылки для удобства
    var filterData = window.NedvFilter.filterData;
    var currentFilters = window.NedvFilter.currentFilters;
    var isLoadingData = window.NedvFilter.isLoadingData;
    
    // Инициализация при загрузке страницы
    initDynamicFilters();
    
    // Создаем кастомные селекты сразу при загрузке (даже без данных)
    // Используем более специфичный селектор для фильтров
    $('.filters #property_type, .filters #rooms, .filters #finishing').each(function() {
        var $select = $(this);
        createCustomSelect($select);
    });
    
    // Инициализируем кастомные селекты при загрузке
    setTimeout(function() {
        initCustomSelects();
    }, 1000);
    
    // Обработчик отправки формы фильтрации
    $('.filters').on('submit', function(e) {
        e.preventDefault();
        filterProperties();
    });
    
    // Обработчик изменения полей фильтрации (только для селектов фильтров)
    $('.filters #property_type, .filters #rooms, .filters #finishing, .filters input[type="text"]').on('change input', function() {
        updateCurrentFilters();
        
        // Не обновляем опции, если изменение идет от программного обновления
        if (window.NedvFilter.isUpdatingFromProgrammatic) {
            console.log('Изменение от программного обновления, пропускаем обновление опций');
            return;
        }
        
        // Обновляем опции фильтров и применяем фильтр автоматически
        // Debounce для текстовых полей
        if ($(this).is('input[type="text"]')) {
            clearTimeout(window.filterTimeout);
            window.filterTimeout = setTimeout(function() {
                updateFilterOptionsAndApply();
            }, 500);
        } else {
            updateFilterOptionsAndApply();
        }
    });
    
    // Обработчик изменения полей площади и цены с форматированием
    $('.filters input[name="area_from"], .filters input[name="area_to"]').on('input', function() {
        var value = $(this).val().replace(/\D/g, ''); // Убираем все нецифровые символы
        $(this).val(value);
        updateCurrentFilters();
        
        if (!window.NedvFilter.isUpdatingFromProgrammatic) {
            clearTimeout(window.filterTimeout);
            window.filterTimeout = setTimeout(function() {
                updateFilterOptionsAndApply();
            }, 500);
        }
    });
    
    $('.filters input[name="price_from"], .filters input[name="price_to"]').on('input', function() {
        var value = $(this).val().replace(/\D/g, ''); // Убираем все нецифровые символы
        $(this).val(value);
        updateCurrentFilters();
        
        if (!window.NedvFilter.isUpdatingFromProgrammatic) {
            clearTimeout(window.filterTimeout);
            window.filterTimeout = setTimeout(function() {
                updateFilterOptionsAndApply();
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
    
    // Обработчик кнопки "Показать"
    $('.filtr-btn-view').on('click', function(e) {
        e.preventDefault();
        filterProperties();
    });
    
    // Обработчик сброса фильтров
    $('.filtr-btn-reset').on('click', function(e) {
        e.preventDefault();
        resetFilters();
    });
    
    function initDynamicFilters() {
        // Проверяем наличие nedv_ajax объекта
        if (typeof nedv_ajax === 'undefined') {
            console.error('nedv_ajax объект не найден. Проверьте локализацию скрипта.');
            return;
        }
        
        // Парсим URL параметры для установки значений по умолчанию
        parseUrlParameters();
        
        // Получаем данные фильтров при загрузке страницы
        loadFilterData();
        
        // НЕ применяем фильтр автоматически при загрузке страницы
        // Пользователь должен сам нажать кнопку "Показать"
    }
    
    function loadFilterData() {
        if (window.NedvFilter.isLoadingData) {
            console.log('Данные уже загружаются, пропускаем...');
            return;
        }
        
        window.NedvFilter.isLoadingData = true;
        console.log('Загружаем данные фильтров...');
        
        $.ajax({
            url: nedv_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'get_filter_data',
                nonce: nedv_ajax.nonce,
                current_filters: JSON.stringify(window.NedvFilter.currentFilters)
            },
            success: function(response) {
                console.log('Ответ сервера:', response);
                if (response.success) {
                    window.NedvFilter.filterData = response;
                    filterData = response; // Обновляем локальную ссылку
                    populateFilterOptions();
                    
                    // Обновляем только счетчик "Найдено предложений" с количеством объектов для текущего типа
                    var currentType = $('.filters #property_type').val();
                    var totalCount = 0;
                    
                    if (currentType && response.property_types && response.property_types.length > 0) {
                        // Ищем количество для текущего типа недвижимости
                        response.property_types.forEach(function(type) {
                            if (type.value === currentType) {
                                totalCount = type.count;
                            }
                        });
                    } else {
                        // Если тип не выбран, считаем общее количество
                        response.property_types.forEach(function(type) {
                            totalCount += type.count;
                        });
                    }
                    
                    // Обновляем счетчик "Найдено предложений" и кнопку "Показать"
                    $('.count').text(totalCount);
                    
                    // Обновляем кнопку "Показать" с количеством объектов для текущего типа
                    var declension = getDeclension(totalCount);
                    $('.filtr-btn-view').text('Показать ' + totalCount + ' ' + declension);
                    
                    console.log('Данные фильтров загружены успешно');
                } else {
                    console.error('Ошибка в ответе сервера:', response);
                }
            },
            error: function(xhr, status, error) {
                console.error('Ошибка загрузки данных фильтров:', error);
                console.error('Статус:', status);
                console.error('Ответ сервера:', xhr.responseText);
            },
            complete: function() {
                window.NedvFilter.isLoadingData = false;
            }
        });
    }
    
    function populateFilterOptions() {
        if (!filterData) {
            console.log('filterData не загружен');
            return;
        }
        
        console.log('Заполняем опции фильтров...', filterData);
        
        // Заполняем типы недвижимости
        if (filterData.property_types && filterData.property_types.length > 0) {
            populateSelect('#property_type', filterData.property_types);
        }
        
        // Заполняем комнаты
        if (filterData.rooms_options && filterData.rooms_options.length > 0) {
            populateSelect('#rooms', filterData.rooms_options);
        }
        
        // Заполняем отделку
        if (filterData.finishing_options && filterData.finishing_options.length > 0) {
            populateSelect('#finishing', filterData.finishing_options);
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
    
    function createCustomSelect($select) {
        // Проверяем, что кастомный селект еще не создан
        if ($select.parent().hasClass('custom-select-wrapper')) {
            return;
        }
        
        // Проверяем, что это селект фильтров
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
                .text(option.label + ' (' + option.count + ')');
            
            if (option.value === savedValue) {
                $option.prop('selected', true);
                console.log('Выбрана опция:', option.label, 'со значением:', option.value);
            }
            
            $select.append($option);
        });
        
        // Принудительно обновляем отображение с флагом программного обновления
        window.NedvFilter.isUpdatingFromProgrammatic = true;
        $select.trigger('change');
        window.NedvFilter.isUpdatingFromProgrammatic = false;
        
        // Обновляем кастомный селект после заполнения опций (только если он существует)
        if ($select.siblings('.custom-select').length > 0 || $select.closest('.custom-select-wrapper').find('.custom-select').length > 0) {
            updateCustomSelectAfterPopulate($select);
        }
        
        console.log('Селект заполнен:', selector);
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
                window.NedvFilter.isUpdatingFromProgrammatic = true;
                $select.val(value).trigger('change');
                window.NedvFilter.isUpdatingFromProgrammatic = false;
                
                // Обновляем отображение кастомного селекта
                $customSelect.find('.custom-select__trigger').text(text);
                $customOptions.find('.custom-option').removeClass('selected');
                $(this).addClass('selected');
                
                // Закрываем выпадающий список
                $customSelect.removeClass('open');
                $customOptions.hide();
                
                // Обновляем текущие фильтры
                updateCurrentFilters();
                
                // Обновляем опции фильтров и применяем фильтр только если это не программное обновление
                if (!window.NedvFilter.isUpdatingFromProgrammatic) {
                    updateFilterOptionsAndApply();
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
                window.NedvFilter.isUpdatingFromProgrammatic = true;
                $select.val(value).trigger('change');
                window.NedvFilter.isUpdatingFromProgrammatic = false;
                
                // Обновляем отображение кастомного селекта
                $customSelect.find('.custom-select__trigger').text(text);
                $customOptions.find('.custom-option').removeClass('selected');
                $(this).addClass('selected');
                
                // Закрываем выпадающий список
                $customSelect.removeClass('open');
                $customSelect.find('.custom-options').hide();
                
                // Обновляем текущие фильтры
                updateCurrentFilters();
                
                // Обновляем опции фильтров и применяем фильтр только если это не программное обновление
                if (!window.NedvFilter.isUpdatingFromProgrammatic) {
                    updateFilterOptionsAndApply();
                }
                
                console.log('Кастомный селект обновлен:', value);
            });
            
            // Добавляем обработчик для открытия/закрытия списка
            $trigger.off('click').on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                console.log('Клик по триггеру кастомного селекта');
                
                // Проверяем текущее состояние по видимости опций
                var $options = $customSelect.find('.custom-options');
                var isVisible = $options.is(':visible') && $options.css('display') !== 'none';
                console.log('Опции видимы:', isVisible);
                console.log('Display опций:', $options.css('display'));
                console.log('Класс open:', $customSelect.hasClass('open'));
                
                // Принудительно управляем состоянием по видимости
                if (isVisible) {
                    // Закрываем
                    $customSelect.removeClass('open');
                    $options.hide().css({
                        'display': 'none !important',
                        'visibility': 'hidden',
                        'opacity': '0'
                    });
                    console.log('Закрываем список');
                } else {
                    // Открываем
                    $customSelect.addClass('open');
                    $options.show().css({
                        'display': 'block !important',
                        'visibility': 'visible',
                        'opacity': '1',
                        'z-index': '9999'
                    });
                    console.log('Открываем список');
                    console.log('Стили опций:', $options.css(['display', 'visibility', 'opacity']));
                }
                
                console.log('Новое состояние:', $customSelect.hasClass('open') ? 'открыт' : 'закрыт');
            });
            
            // Закрываем список при клике вне его (только для селектов фильтров)
            $(document).off('click.filterCustomSelect').on('click.filterCustomSelect', function(e) {
                if (!$(e.target).closest('.filters .custom-select').length) {
                    $('.filters .custom-select').removeClass('open');
                    $('.filters .custom-select .custom-options').hide();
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
        
        // Принудительно закрываем все кастомные селекты фильтров
        $('.filters .custom-select').each(function() {
            var $customSelect = $(this);
            $customSelect.removeClass('open');
            $customSelect.find('.custom-options').hide().css({
                'display': 'none !important',
                'visibility': 'hidden',
                'opacity': '0'
            });
            console.log('Закрываем селект:', $customSelect.find('.custom-select__trigger').text());
            console.log('Класс open удален:', !$customSelect.hasClass('open'));
        });
        
        // Инициализируем только селекты фильтров
        $('.filters #property_type, .filters #rooms, .filters #finishing').each(function() {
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
    
    function updateCurrentFilters() {
        window.NedvFilter.currentFilters = {
            property_type: $('.filters #property_type').val(),
            rooms: $('.filters #rooms').val(),
            area_from: $('.filters input[name="area_from"]').val(),
            area_to: $('.filters input[name="area_to"]').val(),
            price_from: $('.filters input[name="price_from"]').val().replace(/\D/g, ''), // Убираем форматирование для отправки
            price_to: $('.filters input[name="price_to"]').val().replace(/\D/g, ''), // Убираем форматирование для отправки
            finishing: $('.filters #finishing').val(),
            search: $('.filters input[name="search"]').val()
        };
        currentFilters = window.NedvFilter.currentFilters; // Обновляем локальную ссылку
    }
    
    function updateFilterOptions() {
        // Обновляем данные фильтров с защитой от цикла
        if (window.NedvFilter.isLoadingData) {
            console.log('Данные уже загружаются, пропускаем обновление');
            return;
        }
        
        console.log('Обновляем опции фильтров...');
        loadFilterData();
    }
    
    function updateFilterOptionsAndApply() {
        // Обновляем данные фильтров с защитой от цикла
        if (window.NedvFilter.isLoadingData) {
            console.log('Данные уже загружаются, пропускаем обновление');
            return;
        }
        
        console.log('Обновляем опции фильтров и применяем фильтр...');
        
        // Сохраняем текущие значения фильтров перед обновлением
        var savedFilters = {
            property_type: $('.filters #property_type').val(),
            rooms: $('.filters #rooms').val(),
            finishing: $('.filters #finishing').val(),
            area_from: $('.filters input[name="area_from"]').val(),
            area_to: $('.filters input[name="area_to"]').val(),
            price_from: $('.filters input[name="price_from"]').val().replace(/\D/g, ''), // Сохраняем только цифры
            price_to: $('.filters input[name="price_to"]').val().replace(/\D/g, ''), // Сохраняем только цифры
            search: $('.filters input[name="search"]').val()
        };
        
        console.log('Сохраняем текущие значения фильтров:', savedFilters);
        
        // Сначала обновляем опции фильтров
        loadFilterData();
        
        // Восстанавливаем сохраненные значения после обновления опций
        setTimeout(function() {
            console.log('Восстанавливаем сохраненные значения фильтров:', savedFilters);
            
            // Восстанавливаем значения с флагом программного обновления
            window.NedvFilter.isUpdatingFromProgrammatic = true;
            
            if (savedFilters.property_type) {
                $('.filters #property_type').val(savedFilters.property_type);
                console.log('Восстановлен property_type:', savedFilters.property_type, 'найден в опциях:', $('.filters #property_type option[value="' + savedFilters.property_type + '"]').length > 0);
            }
            if (savedFilters.rooms) {
                $('.filters #rooms').val(savedFilters.rooms);
                console.log('Восстановлен rooms:', savedFilters.rooms, 'найден в опциях:', $('.filters #rooms option[value="' + savedFilters.rooms + '"]').length > 0);
            }
            if (savedFilters.finishing) {
                $('.filters #finishing').val(savedFilters.finishing);
                console.log('Восстановлен finishing:', savedFilters.finishing, 'найден в опциях:', $('.filters #finishing option[value="' + savedFilters.finishing + '"]').length > 0);
            }
            if (savedFilters.area_from) $('.filters input[name="area_from"]').val(savedFilters.area_from);
            if (savedFilters.area_to) $('.filters input[name="area_to"]').val(savedFilters.area_to);
            if (savedFilters.price_from) $('.filters input[name="price_from"]').val(formatNumber(savedFilters.price_from));
            if (savedFilters.price_to) $('.filters input[name="price_to"]').val(formatNumber(savedFilters.price_to));
            if (savedFilters.search) $('.filters input[name="search"]').val(savedFilters.search);
            
            // Сбрасываем флаг ПОСЛЕ восстановления значений
            window.NedvFilter.isUpdatingFromProgrammatic = false;
            
            // Небольшая задержка для обновления кастомных селектов
            setTimeout(function() {
                // Обновляем кастомные селекты ПОСЛЕ сброса флага
                $('.filters #property_type, .filters #rooms, .filters #finishing').each(function() {
                    var $select = $(this);
                    // Проверяем, что кастомный селект существует
                    if ($select.siblings('.custom-select').length > 0 || $select.closest('.custom-select-wrapper').find('.custom-select').length > 0) {
                        updateCustomSelectAfterPopulate($select);
                    }
                });
                
                // Затем применяем фильтр
                filterProperties();
            }, 50);
        }, 500);
    }
    
    function parseUrlParameters() {
        console.log('Парсим URL параметры...');
        
        // Устанавливаем значения из скрытых полей (переданных из PHP)
        if ($('#default_property_type').val()) {
            $('#property_type').val($('#default_property_type').val());
            console.log('Установлен property_type:', $('#default_property_type').val());
        }
        if ($('#default_rooms').val()) {
            $('#rooms').val($('#default_rooms').val());
            console.log('Установлен rooms:', $('#default_rooms').val());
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
            console.log('Установлен finishing:', $('#default_finishing').val());
        }
        if ($('#default_search').val()) {
            $('input[name="search"]').val($('#default_search').val());
        }
        
        // Обновляем текущие фильтры
        updateCurrentFilters();
        console.log('URL параметры обработаны');
    }
    
    function filterProperties() {
        updateCurrentFilters();
        
        var formData = {
            action: 'filter_properties',
            nonce: nedv_ajax.nonce,
            property_type: window.NedvFilter.currentFilters.property_type,
            rooms: window.NedvFilter.currentFilters.rooms,
            area_from: window.NedvFilter.currentFilters.area_from,
            area_to: window.NedvFilter.currentFilters.area_to,
            price_from: window.NedvFilter.currentFilters.price_from,
            price_to: window.NedvFilter.currentFilters.price_to,
            finishing: window.NedvFilter.currentFilters.finishing,
            search: window.NedvFilter.currentFilters.search
        };
        
        // Показываем индикатор загрузки
        showLoading();
        
        $.ajax({
            url: nedv_ajax.ajax_url,
            type: 'POST',
            data: formData,
            success: function(response) {
                console.log('response', response);
                if (response.success) {
                    updateResults(response);
                    // Обновляем URL только при ручном применении фильтра
                    updateUrlParameters();
                } else {
                    showError('Ошибка при загрузке данных');
                }
            },
            error: function() {
                showError('Ошибка соединения с сервером');
            },
            complete: function() {
                hideLoading();
            }
        });
    }
    
    function updateUrlParameters() {
        // Обновляем URL с текущими параметрами фильтрации
        var url = new URL(window.location);
        
        // Очищаем существующие параметры фильтрации
        url.searchParams.delete('property_type');
        url.searchParams.delete('rooms');
        url.searchParams.delete('area_from');
        url.searchParams.delete('area_to');
        url.searchParams.delete('price_from');
        url.searchParams.delete('price_to');
        url.searchParams.delete('finishing');
        url.searchParams.delete('search');
        
        // Добавляем новые параметры
        Object.keys(window.NedvFilter.currentFilters).forEach(function(key) {
            if (window.NedvFilter.currentFilters[key] && window.NedvFilter.currentFilters[key] !== '') {
                url.searchParams.set(key, window.NedvFilter.currentFilters[key]);
            }
        });
        
        // Обновляем URL без перезагрузки страницы
        window.history.replaceState({}, '', url);
    }
    
    function updateResults(response) {
        var resultsContainer = $('.offers-row.offers-table.apartment-row');
        
        if (resultsContainer.length === 0) {
            // Если контейнера нет, создаем его
            resultsContainer = $('<div class="offers-row offers-table apartment-row"></div>');
            $('.filters').after(resultsContainer);
        }
        
        // Обновляем только кнопку "Показать" с реальным количеством результатов
        var declension = getDeclension(response.found_posts);
        $('.filtr-btn-view').text('Показать ' + response.found_posts + ' ' + declension);
        
        if (response.posts.length === 0) {
            resultsContainer.html('<div class="no-content"><h2>Квартиры не найдены</h2><p>По вашему запросу ничего не найдено</p></div>');
            return;
        }
        
        // Генерируем HTML для результатов
        var html = '';
        
        response.posts.forEach(function(property) {
            html += generatePropertyCard(property);
        });
        
        resultsContainer.html(html);
        
        // Инициализируем слайдеры для новых карточек
        initPropertySliders();
    }
    
    function generatePropertyCard(property) {
        var priceFormatted = property.price ? formatPrice(property.price) : 'Цена не указана';
        var pricePerM2 = property.price_per_m2 ? formatPrice(property.price_per_m2) + '/м²' : '';
        var roomsText = getRoomsText(property.rooms);
        var finishingText = property.finishing ? property.finishing : '';
        var oldPrice = property.price ? formatPrice(Math.round(property.price * 1.2)) : '';
        
        return `
            <div class="offer-item">
                <a href="${property.permalink}">
                    <div class="offer-image">
                        ${property.image ? `
                            <div class="swiper offerSwiper">
                                <div class="swiper-wrapper">
                                    <div class="swiper-slide">
                                        <img src="${property.image}" alt="${property.title}">
                                    </div>
                                </div>
                                <div class="swiper-btn">
                                    <div class="swiper-button-prev"></div>
                                    <div class="swiper-button-next"></div>
                                </div>
                                <div class="swiper-pagination"></div>
                            </div>
                        ` : '<div class="no-image">Нет фото</div>'}
                        <div class="offer-info flex">
                            <span class="offer-id">ID ${property.id}</span>
                            <span class="favorite-btn"></span>
                        </div>
                    </div>
                </a>
                
                <div class="offer-content">
                    <div class="offer-title">
                        <a href="${property.permalink}">
                            <span>
                                ${roomsText ? roomsText + ' квартира' : 'квартира'}
                                ${property.area ? ', ' + property.area + ' м²' : ''}
                                ${property.floor ? ', ' + property.floor + ' этаж' : ''}
                            </span>
                        </a>
                        <p>${property.excerpt || ''}</p>
                        <ul class="offer-tag unstyled">
                            <li class="action">Акция</li>
                            <li>С отделкой</li>
                            <li>С мебелью</li>
                        </ul>
                    </div>
                    
                    <div class="offer-developer">
                        <ul class="offer-features unstyled">
                            <li class="feature building">ЖК «${property.title}»</li>
                            <li class="feature delivery">Сдача корпуса 4 кв. 2025</li>
                            <li class="feature metro">Маяковская - 10 мин пешком</li>
                            <li class="feature place">${property.address || 'Москва'}</li>
                        </ul>
                        <a href="#" class="offer-developer-block">
                            <p>Застройщик <span>VESNA</span></p>
                            <img src="${nedv_ajax.theme_url}/template-nedv/assets/img/developer1.svg" alt="VESNA">
                        </a>
                    </div>
                    
                    <div class="offer-price flex">
                        <div class="price-block">
                            ${oldPrice ? `<span class="old-price">${oldPrice} ₽</span>` : ''}
                            <span class="current-price">${priceFormatted} ₽ <span class="analysis"></span></span>
                            ${pricePerM2 ? `<span class="price-meter">${pricePerM2}</span>` : ''}
                        </div>
                        <div class="offer-btn">
                            <a href="tel:+76776008808" class="btn btn-outline-green">+7 (677) 600-88-08</a>
                            <button class="btn btn-green btn-modal" data-modal="#modal1" data-title="Назначить просмотр">Назначить просмотр</button>
                            <a href="${property.permalink}" class="btn btn-outline-blue">Подробнее</a>
                        </div>
                    </div>
                    
                    <div class="offer-descrition">
                        <p>${property.excerpt || ''}</p>
                    </div>
                </div>
            </div>
        `;
    }
    
    function getRoomsText(rooms) {
        if (!rooms) return '';
        if (rooms === 0) return 'Свободная планировка';
        if (rooms === 1) return 'Студия';
        return rooms + '-комнатная';
    }
    
    function formatPrice(price) {
        return price.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }
    
    function formatNumber(number) {
        if (!number || isNaN(number)) return '';
        return parseInt(number).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }
    
    function getDeclension(count) {
        // Склонение слова "предложений" в зависимости от числа
        var lastDigit = count % 10;
        var lastTwoDigits = count % 100;
        
        if (lastTwoDigits >= 11 && lastTwoDigits <= 19) {
            return 'предложений';
        } else if (lastDigit === 1) {
            return 'предложение';
        } else if (lastDigit >= 2 && lastDigit <= 4) {
            return 'предложения';
        } else {
            return 'предложений';
        }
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
        if (!$('input[name="price_from"]').val() && window.NedvFilter.filterData && window.NedvFilter.filterData.price_range && window.NedvFilter.filterData.price_range.min > 0) {
            $('input[name="price_from"]').val(formatNumber(window.NedvFilter.filterData.price_range.min));
        }
        if (!$('input[name="price_to"]').val() && window.NedvFilter.filterData && window.NedvFilter.filterData.price_range && window.NedvFilter.filterData.price_range.max > 0) {
            $('input[name="price_to"]').val(formatNumber(window.NedvFilter.filterData.price_range.max));
        }
        
        // Если нет значений для площади, устанавливаем из данных фильтров (только если они больше 0)
        if (!$('input[name="area_from"]').val() && window.NedvFilter.filterData && window.NedvFilter.filterData.area_range && window.NedvFilter.filterData.area_range.min > 0) {
            $('input[name="area_from"]').val(window.NedvFilter.filterData.area_range.min);
        }
        if (!$('input[name="area_to"]').val() && window.NedvFilter.filterData && window.NedvFilter.filterData.area_range && window.NedvFilter.filterData.area_range.max > 0) {
            $('input[name="area_to"]').val(window.NedvFilter.filterData.area_range.max);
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
        updateCurrentFilters();
        
        // Сбрасываем флаг программного обновления
        window.NedvFilter.isUpdatingFromProgrammatic = false;
        
        // Перезагружаем данные фильтров (это обновит селекты и кнопку)
        loadFilterData();
        
        // Небольшая задержка для обновления кастомных селектов
        setTimeout(function() {
            // Обновляем кастомные селекты
            $('.filters #property_type, .filters #rooms, .filters #finishing').each(function() {
                var $select = $(this);
                // Проверяем, что кастомный селект существует
                if ($select.siblings('.custom-select').length > 0 || $select.closest('.custom-select-wrapper').find('.custom-select').length > 0) {
                    updateCustomSelectAfterPopulate($select);
                }
            });
            
            console.log('Фильтры сброшены и обновлены');
        }, 100);
    }
    
    function showLoading() {
        $('.filtr-btn-view').prop('disabled', true).text('Загрузка...');
    }
    
    function hideLoading() {
        $('.filtr-btn-view').prop('disabled', false);
    }
    
    function showError(message) {
        var errorDiv = $('<div class="filter-error">' + message + '</div>');
        $('.filters').after(errorDiv);
        setTimeout(function() {
            errorDiv.fadeOut(function() {
                errorDiv.remove();
            });
        }, 3000);
    }
    
    function initPropertySliders() {
        // Инициализация слайдеров для карточек недвижимости
        if (typeof Swiper !== 'undefined') {
            $('.offerSwiper').each(function() {
                // Проверяем, что слайдер еще не инициализирован
                if (this.swiper) {
                    console.log('Swiper уже инициализирован для элемента:', this);
                    return;
                }
                
                // Проверяем, что это не вложенный слайдер в specialSwiper
                if ($(this).closest('.specialSwiper').length > 0) {
                    console.log('Пропускаем вложенный слайдер в specialSwiper');
                    return;
                }
                
                new Swiper(this, {
                    slidesPerView: 1,
                    spaceBetween: 0,
                    loop: true,
                    pagination: {
                        el: $(this).find('.swiper-pagination')[0],
                        clickable: true,
                    },
                    navigation: {
                        nextEl: $(this).find('.swiper-button-next')[0],
                        prevEl: $(this).find('.swiper-button-prev')[0],
                    },
                });
            });
        }
    }
    
    // Инициализация при загрузке страницы
    initPropertySliders();
});
