/**
 * Apartment Filter Core Module
 * Handles AJAX filtering of apartment properties
 */

window.NedvFilterKvartiry = window.NedvFilterKvartiry || {};

(function($) {
    'use strict';
    
    // Глобальные переменные для хранения данных фильтров
    window.NedvFilterKvartiry.filterData = null;
    window.NedvFilterKvartiry.currentFilters = {};
    window.NedvFilterKvartiry.isLoadingData = false;
    window.NedvFilterKvartiry.isUpdatingFromProgrammatic = false;
    
    // Локальные ссылки для удобства
    var filterData = window.NedvFilterKvartiry.filterData;
    var currentFilters = window.NedvFilterKvartiry.currentFilters;
    var isLoadingData = window.NedvFilterKvartiry.isLoadingData;
    
    // Инициализация
    window.NedvFilterKvartiry.init = function() {
        initDynamicFilters();
        // parseUrlParameters(); // Отключено - значения установлены в PHP
        // loadFilterData(); // Отключено - данные загружаются в PHP
    };
    
    function initDynamicFilters() {
        // Проверяем наличие nedv_ajax объекта
        if (typeof nedv_ajax === 'undefined') {
            console.error('nedv_ajax объект не найден. Проверьте локализацию скрипта.');
            return;
        }
        
        console.log('Инициализация фильтров квартир...');
        
        // Добавляем обработчики для динамического обновления
        initDynamicUpdateHandlers();
        
        // Инициализируем кнопку "Показать еще"
        initLoadMoreButton();
    }
    
    function initDynamicUpdateHandlers() {
        console.log('Инициализируем обработчики динамического обновления...');
        
        // Обработчик изменения типа недвижимости
        $('.filters.property-filters #property_type').on('change', function() {
            console.log('=== ИЗМЕНЕН ТИП НЕДВИЖИМОСТИ ===');
            console.log('Новое значение:', $(this).val());
            console.log('Селект:', $(this));
            updateFilterDataAndOptions();
        });
        
        // Обработчик изменения комнатности
        $('.filters.property-filters #rooms').on('change', function() {
            console.log('=== ИЗМЕНЕНА КОМНАТНОСТЬ ===');
            console.log('Новое значение:', $(this).val());
            console.log('Селект:', $(this));
            updateFilterDataAndOptions();
        });
        
        // Обработчик изменения отделки
        $('.filters.property-filters #finishing').on('change', function() {
            console.log('=== ИЗМЕНЕНА ОТДЕЛКА ===');
            console.log('Новое значение:', $(this).val());
            console.log('Селект:', $(this));
            updateFilterDataAndOptions();
        });
        
        // Обработчики изменения площади (с задержкой для избежания частых запросов)
        var areaTimeout;
        $('.filters.property-filters input[name="area_from"], .filters.property-filters input[name="area_to"]').on('input', function() {
            // Отмечаем, что пользователь изменил это поле
            $(this).data('user-modified', true);
            
            clearTimeout(areaTimeout);
            areaTimeout = setTimeout(function() {
                console.log('Изменена площадь');
                updateFilterDataAndOptions();
            }, 500);
        });
        
        // Обработчики изменения цены (с задержкой для избежания частых запросов)
        var priceTimeout;
        $('.filters.property-filters input[name="price_from"], .filters.property-filters input[name="price_to"]').on('input', function() {
            // Отмечаем, что пользователь изменил это поле
            $(this).data('user-modified', true);
            
            clearTimeout(priceTimeout);
            priceTimeout = setTimeout(function() {
                console.log('Изменена цена');
                updateFilterDataAndOptions();
            }, 500);
        });
        
        // Обработчик для форматирования чисел при вводе в поля цены
        $('.filters.property-filters input[name="price_from"], .filters.property-filters input[name="price_to"]').on('input', function() {
            var $input = $(this);
            var value = $input.val().replace(/\D/g, ''); // Убираем все нецифровые символы
            
            if (value) {
                var formattedValue = formatNumber(value);
                $input.val(formattedValue);
            }
        });
        
        // Обработчик кнопки "Сбросить фильтры"
        $('.filters.property-filters .filtr-btn-reset').on('click', function(e) {
            e.preventDefault();
            console.log('Сбрасываем фильтры...');
            resetFilters();
        });
    }
    
    function resetFilters() {
        console.log('Сбрасываем все фильтры...');
        
        // Устанавливаем флаг сброса фильтров
        window.isResettingFilters = true;
        
        // Сбрасываем селекты
        $('.filters.property-filters #property_type').val('');
        $('.filters.property-filters #rooms').val('');
        $('.filters.property-filters #finishing').val('');
        
        // Сбрасываем поля ввода
        $('.filters.property-filters input[name="area_from"]').val('');
        $('.filters.property-filters input[name="area_to"]').val('');
        $('.filters.property-filters input[name="price_from"]').val('');
        $('.filters.property-filters input[name="price_to"]').val('');
        $('.filters.property-filters input[name="search"]').val('');
        
        // Сбрасываем флаги пользовательских изменений
        $('.filters.property-filters input[name="area_from"], .filters.property-filters input[name="area_to"]').removeData('user-modified');
        $('.filters.property-filters input[name="price_from"], .filters.property-filters input[name="price_to"]').removeData('user-modified');
        
        // Очищаем кастомные селекты - убираем selected класс и устанавливаем "Выберите..."
        $('.filters.property-filters .custom-select').each(function() {
            var $customSelect = $(this);
            var $trigger = $customSelect.find('.custom-select__trigger');
            var $options = $customSelect.find('.custom-option');
            
            // Убираем selected класс со всех опций
            $options.removeClass('selected');
            
            // Добавляем selected класс к первой опции (обычно "Выберите...")
            $options.first().addClass('selected');
            
            // Устанавливаем текст триггера
            $trigger.text('Выберите...');
        });
        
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
        url.searchParams.delete('sorting');
        window.history.replaceState({}, '', url);
        
        // Сбрасываем состояние кнопки "Показать еще"
        var $loadMoreContainer = $('.load-more');
        $loadMoreContainer.data('current-page', 1);
        $loadMoreContainer.hide(); // Скрываем кнопку до загрузки данных
        
        // Загружаем данные с пустыми фильтрами
        var emptyFilters = {
            property_type: '',
            rooms: '',
            finishing: '',
            area_from: '',
            area_to: '',
            price_from: '',
            price_to: '',
            search: ''
        };
        
        console.log('Загружаем данные с пустыми фильтрами...');
        loadFilterData(emptyFilters);
        
        // Сбрасываем флаг сброса фильтров
        setTimeout(function() {
            window.isResettingFilters = false;
        }, 100);
        
        console.log('Фильтры сброшены');
    }
    
    function updateFilterDataAndOptions() {
        console.log('=== ОБНОВЛЯЕМ ДАННЫЕ ФИЛЬТРОВ ===');
        
        // Получаем текущие значения фильтров
        var currentFilters = {
            property_type: $('.filters.property-filters #property_type').val(),
            rooms: $('.filters.property-filters #rooms').val(),
            finishing: $('.filters.property-filters #finishing').val(),
            area_from: $('.filters.property-filters input[name="area_from"]').val(),
            area_to: $('.filters.property-filters input[name="area_to"]').val(),
            price_from: $('.filters.property-filters input[name="price_from"]').val().replace(/\D/g, ''),
            price_to: $('.filters.property-filters input[name="price_to"]').val().replace(/\D/g, ''),
            search: $('.filters.property-filters input[name="search"]').val()
        };
        
        console.log('Текущие фильтры:', currentFilters);
        console.log('Проверяем селекты:');
        console.log('- property_type:', $('.filters.property-filters #property_type').length, 'элементов');
        console.log('- rooms:', $('.filters.property-filters #rooms').length, 'элементов');
        console.log('- finishing:', $('.filters.property-filters #finishing').length, 'элементов');
        
        // Загружаем обновленные данные
        console.log('Вызываем loadFilterData с параметрами:', currentFilters);
        loadFilterData(currentFilters);
    }
    
    function loadFilterData(currentFilters) {
        if (window.NedvFilterKvartiry.isLoadingData) {
            console.log('Данные уже загружаются, пропускаем...');
            return;
        }
        
        window.NedvFilterKvartiry.isLoadingData = true;
        console.log('Загружаем данные фильтров...');
        
        // Подготавливаем данные для отправки
        var data = {
            action: 'get_filter_data',
            nonce: nedv_ajax.nonce
        };
        
        // Добавляем текущие фильтры, если они переданы
        if (currentFilters) {
            // Отправляем как JSON в current_filters (как ожидает сервер)
            data.current_filters = JSON.stringify(currentFilters);
            console.log('Отправляем current_filters как JSON:', data.current_filters);
        } else {
            // Используем сохраненные фильтры
            data.current_filters = JSON.stringify(window.NedvFilterKvartiry.currentFilters);
        }
        
        console.log('Отправляем данные:', data);
        
        $.ajax({
            url: nedv_ajax.ajax_url,
            type: 'POST',
            data: data,
            success: function(response) {
                console.log('Ответ сервера:', response);
                if (response.success) {
                    window.NedvFilterKvartiry.filterData = response;
                    filterData = response; // Обновляем локальную ссылку
                    
                    // Уведомляем другие модули о загрузке данных
                    $(document).trigger('filterDataLoaded', [response]);
                    
                    // Обновляем опции селектов
                    updateSelectOptions(response);
                    
                    // Обновляем диапазоны площади и цены
                    updateRangeFields(response);
                    
                    // Обновляем счетчики и результаты
                    updateCountersAndResults(response);
                    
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
                window.NedvFilterKvartiry.isLoadingData = false;
            }
        });
    }
    
    function updateSelectOptions(response) {
        console.log('Обновляем опции селектов...');
        
        // Обновляем опции комнатности
        if (response.rooms_options && response.rooms_options.length > 0) {
            updateSelectOptionsForField('#rooms', response.rooms_options);
        }
        
        // Обновляем опции отделки
        if (response.finishing_options && response.finishing_options.length > 0) {
            updateSelectOptionsForField('#finishing', response.finishing_options);
        }
    }
    
    function updateSelectOptionsForField(selector, options) {
        var $select = $(selector);
        var currentValue = $select.val();
        
        console.log('Обновляем опции для', selector, 'текущее значение:', currentValue);
        console.log('Доступные опции:', options);
        
        // Очищаем селект
        $select.empty();
        $select.append('<option value="">Выберите...</option>');
        
        // Добавляем новые опции
        options.forEach(function(option) {
            var $option = $('<option></option>')
                .attr('value', option.value)
                .text(option.label);
            
            // Приводим к строкам для сравнения
            var optionValueStr = String(option.value);
            var currentValueStr = String(currentValue);
            
            if (optionValueStr === currentValueStr) {
                $option.prop('selected', true);
                console.log('Устанавливаем selected для опции:', option.label, 'со значением:', option.value, '(сравниваем:', optionValueStr, '===', currentValueStr, ')');
            }
            
            $select.append($option);
        });
        
        // Проверяем, что значение действительно установлено
        var finalValue = $select.val();
        console.log('Финальное значение селекта:', finalValue);
        console.log('Выбранная опция:', $select.find('option:selected').text());
        
        // Если значение не установлено, попробуем установить его принудительно
        if (!finalValue && currentValue) {
            console.log('Принудительно устанавливаем значение:', currentValue);
            $select.val(currentValue);
            finalValue = $select.val();
            console.log('После принудительной установки:', finalValue);
        }
        
        // Обновляем кастомный селект
        if (window.NedvCustomSelectKvartiry && window.NedvCustomSelectKvartiry.updateCustomSelect) {
            window.NedvCustomSelectKvartiry.updateCustomSelect($select);
        }
        
        console.log('Опции обновлены для', selector);
    }
    
    function updateRangeFields(response) {
        console.log('Обновляем диапазоны площади и цены...');
        
        // Обновляем плейсхолдеры и значения для площади
        if (response.area_range) {
            var $areaFrom = $('.filters.property-filters input[name="area_from"]');
            var $areaTo = $('.filters.property-filters input[name="area_to"]');
            
            // Обновляем плейсхолдеры
            $areaFrom.attr('placeholder', response.area_range.min);
            $areaTo.attr('placeholder', response.area_range.max);
            
            // Обновляем значения только если поля пустые или содержат значения по умолчанию
            var currentAreaFrom = $areaFrom.val();
            var currentAreaTo = $areaTo.val();
            
            // Если поля пустые или содержат старые значения по умолчанию, и пользователь их не изменял, обновляем их
            // НЕ обновляем во время сброса фильтров
            if ((!currentAreaFrom || currentAreaFrom === '' || currentAreaFrom === '0') && !$areaFrom.data('user-modified') && !window.isResettingFilters) {
                $areaFrom.val(response.area_range.min);
                console.log('Обновлено поле area_from:', response.area_range.min);
            } else {
                console.log('Поле area_from не обновлено, пользователь уже ввел значение:', currentAreaFrom);
            }
            
            if ((!currentAreaTo || currentAreaTo === '' || currentAreaTo === '0') && !$areaTo.data('user-modified') && !window.isResettingFilters) {
                $areaTo.val(response.area_range.max);
                console.log('Обновлено поле area_to:', response.area_range.max);
            } else {
                console.log('Поле area_to не обновлено, пользователь уже ввел значение:', currentAreaTo);
            }
        }
        
        // Обновляем плейсхолдеры и значения для цены
        if (response.price_range) {
            var $priceFrom = $('.filters.property-filters input[name="price_from"]');
            var $priceTo = $('.filters.property-filters input[name="price_to"]');
            
            // Обновляем плейсхолдеры
            $priceFrom.attr('placeholder', formatNumber(response.price_range.min));
            $priceTo.attr('placeholder', formatNumber(response.price_range.max));
            
            // Обновляем значения только если поля пустые или содержат значения по умолчанию
            var currentPriceFrom = $priceFrom.val();
            var currentPriceTo = $priceTo.val();
            
            // Если поля пустые или содержат старые значения по умолчанию, и пользователь их не изменял, обновляем их
            // НЕ обновляем во время сброса фильтров
            if ((!currentPriceFrom || currentPriceFrom === '' || currentPriceFrom === '0') && !$priceFrom.data('user-modified') && !window.isResettingFilters) {
                $priceFrom.val(formatNumber(response.price_range.min));
                console.log('Обновлено поле price_from:', formatNumber(response.price_range.min));
            } else {
                console.log('Поле price_from не обновлено, пользователь уже ввел значение:', currentPriceFrom);
            }
            
            if ((!currentPriceTo || currentPriceTo === '' || currentPriceTo === '0') && !$priceTo.data('user-modified') && !window.isResettingFilters) {
                $priceTo.val(formatNumber(response.price_range.max));
                console.log('Обновлено поле price_to:', formatNumber(response.price_range.max));
            } else {
                console.log('Поле price_to не обновлено, пользователь уже ввел значение:', currentPriceTo);
            }
        }
        
        console.log('Диапазоны обновлены');
    }
    
    function updateCountersAndResults(response) {
        console.log('Обновляем счетчики и результаты...');
        
        // Обновляем кнопку "Показать X предложений"
        if (response.found_posts !== undefined) {
            var count = response.found_posts;
            var declension = getDeclension(count);
            var buttonText = 'Показать ' + count + ' ' + declension;
            
            $('.filtr-btn-view').text(buttonText);
            console.log('Обновлена кнопка:', buttonText);
        }
        
        // Обновляем счетчик "Найдено предложений"
        if (response.found_posts !== undefined) {
            $('.filter-item .count').text(response.found_posts);
            console.log('Обновлен счетчик:', response.found_posts);
        }
        
        // Обновляем результаты поиска
        if (response.posts && response.posts.length > 0) {
            updateResults(response);
            console.log('Обновлены результаты поиска:', response.posts.length, 'предложений');
        } else {
            // Если нет постов, но есть счетчик, показываем сообщение "не найдено"
            var resultsContainer = $('.offers-row.offers-table.apartment-row');
            if (resultsContainer.length === 0) {
                resultsContainer = $('<div class="offers-row offers-table apartment-row"></div>');
                $('.filters').after(resultsContainer);
            }
            resultsContainer.html('<div class="no-content"><h2>Квартиры не найдены</h2><p>По вашему запросу ничего не найдено</p></div>');
            console.log('Показано сообщение "не найдено"');
        }
        
        console.log('Счетчики и результаты обновлены');
    }
    
    function formatNumber(number) {
        if (!number || isNaN(number)) return '';
        return parseInt(number).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }
    
    function updateFoundCount(response) {
        // Используем found_posts из ответа сервера для точного подсчета
        var totalCount = response.found_posts || 0;
        
        // Обновляем счетчик "Найдено предложений" и кнопку "Показать"
        $('.count').text(totalCount);
        
        // Обновляем кнопку "Показать" с количеством объектов
        var declension = getDeclension(totalCount);
        $('.filtr-btn-view').text('Показать ' + totalCount + ' ' + declension);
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
        
        // Обновляем кастомные селекты после установки значений
        setTimeout(function() {
            if (window.NedvCustomSelectKvartiry && window.NedvCustomSelectKvartiry.updateCustomSelect) {
                $('#property_type').each(function() {
                    window.NedvCustomSelectKvartiry.updateCustomSelect($(this));
                });
                $('#rooms').each(function() {
                    window.NedvCustomSelectKvartiry.updateCustomSelect($(this));
                });
                $('#finishing').each(function() {
                    window.NedvCustomSelectKvartiry.updateCustomSelect($(this));
                });
            }
        }, 100);
        
        // Обновляем текущие фильтры
        updateCurrentFilters();
        
        // Обновляем опции фильтров и применяем фильтр
        if (window.NedvFilterKvartiry.updateFilterOptionsAndApply) {
            window.NedvFilterKvartiry.updateFilterOptionsAndApply();
        }
        
        console.log('URL параметры обработаны');
    }
    
    function updateCurrentFilters() {
        window.NedvFilterKvartiry.currentFilters = {
            property_type: $('.filters #property_type').val(),
            rooms: $('.filters #rooms').val(),
            area_from: $('.filters input[name="area_from"]').val(),
            area_to: $('.filters input[name="area_to"]').val(),
            price_from: $('.filters input[name="price_from"]').val().replace(/\D/g, ''), // Убираем форматирование для отправки
            price_to: $('.filters input[name="price_to"]').val().replace(/\D/g, ''), // Убираем форматирование для отправки
            finishing: $('.filters #finishing').val(),
            search: $('.filters input[name="search"]').val(),
            sorting: $('.filters #sorting').val()
        };
        currentFilters = window.NedvFilterKvartiry.currentFilters; // Обновляем локальную ссылку
    }
    
    function filterProperties() {
        updateCurrentFilters();
        
        var formData = {
            action: 'filter_properties',
            nonce: nedv_ajax.nonce,
            property_type: window.NedvFilterKvartiry.currentFilters.property_type,
            rooms: window.NedvFilterKvartiry.currentFilters.rooms,
            area_from: window.NedvFilterKvartiry.currentFilters.area_from,
            area_to: window.NedvFilterKvartiry.currentFilters.area_to,
            price_from: window.NedvFilterKvartiry.currentFilters.price_from,
            price_to: window.NedvFilterKvartiry.currentFilters.price_to,
            finishing: window.NedvFilterKvartiry.currentFilters.finishing,
            search: window.NedvFilterKvartiry.currentFilters.search,
            sorting: window.NedvFilterKvartiry.currentFilters.sorting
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
        url.searchParams.delete('sorting');
        
        // Добавляем новые параметры
        Object.keys(window.NedvFilterKvartiry.currentFilters).forEach(function(key) {
            if (window.NedvFilterKvartiry.currentFilters[key] && window.NedvFilterKvartiry.currentFilters[key] !== '') {
                url.searchParams.set(key, window.NedvFilterKvartiry.currentFilters[key]);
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
        
        if (response.posts.length === 0) {
            resultsContainer.html('<div class="no-content"><h2>Квартиры не найдены</h2><p>По вашему запросу ничего не найдено</p></div>');
            return;
        }
        
        // Генерируем HTML для результатов
        var html = '';
        
        response.posts.forEach(function(property) {
            console.log('Генерируем карточку для:', property.title, 'URL:', property.url, 'URL type:', typeof property.url);
            
            // Проверяем, что URL не undefined
            if (property.url === undefined) {
                console.error('ОШИБКА: property.url is undefined для поста:', property.title);
                property.url = '#'; // Устанавливаем fallback
            }
            
            html += generatePropertyCard(property);
        });
        
        resultsContainer.html(html);
        
        // Инициализируем слайдеры для новых карточек
        initPropertySliders();
        
        // Показываем/скрываем кнопку "Показать еще"
        updateLoadMoreButton(response);
    }
    
    function generatePropertyCard(property) {
        var priceFormatted = property.price ? formatPrice(property.price) : 'Цена не указана';
        var pricePerM2 = property.price_per_m2 ? formatPrice(property.price_per_m2) + '/м²' : '';
        var roomsText = getRoomsText(property.rooms);
        var finishingText = property.finishing ? property.finishing : '';
        var oldPrice = property.price ? formatPrice(Math.round(property.price * 1.2)) : '';
        
        var propertyUrl = '#';
        if (property.url && 
            property.url !== 'undefined' && 
            property.url !== null && 
            property.url !== '' && 
            property.url !== false &&
            typeof property.url === 'string') {
            propertyUrl = property.url;
        }
        
        // Дополнительная проверка на undefined
        if (propertyUrl === undefined || propertyUrl === null) {
            console.error('ОШИБКА: propertyUrl is undefined для поста:', property.title);
            propertyUrl = '#';
        }
        
        return `
            <div class="offer-item">
                <a href="${propertyUrl}">
                    <div class="offer-image">
                        ${window.generateImageHTML(property)}
                        <div class="offer-info flex">
                            <span class="offer-id">ID ${property.ID || property.id}</span>
                            <span class="favorite-btn"></span>
                        </div>
                    </div>
                </a>
                
                <div class="offer-content">
                    <div class="offer-title">
                        <a href="${propertyUrl}">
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
                            <a href="${propertyUrl}" class="btn btn-outline-blue">Подробнее</a>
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
        
        // Преобразуем в строку для сравнения
        var roomsStr = String(rooms);
        
        if (roomsStr === '0') return 'Свободная планировка';
        if (roomsStr === '1' || roomsStr === 'studio') return '1-комнатная';
        if (roomsStr === '2') return '2-комнатная';
        if (roomsStr === '3') return '3-комнатная';
        if (roomsStr === '4') return '4-комнатная';
        if (roomsStr === '5') return '5-комнатная';
        
        // Если это число, возвращаем стандартный формат
        var roomsNum = parseInt(roomsStr);
        if (!isNaN(roomsNum)) {
            return roomsNum + '-комнатная';
        }
        
        return roomsStr + '-комнатная';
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
    
    // Публичные методы
    window.NedvFilterKvartiry.updateCurrentFilters = updateCurrentFilters;
    window.NedvFilterKvartiry.filterProperties = filterProperties;
    window.NedvFilterKvartiry.loadFilterData = loadFilterData;
    window.NedvFilterKvartiry.updateFilterOptionsAndApply = function() {
        console.log('Обновление фильтров отключено - данные загружаются в PHP');
        // Ничего не делаем - данные загружаются в PHP
    };
    
    // Инициализация слайдеров при загрузке страницы
    initPropertySliders();
    
    // Функция для генерации HTML изображений
    window.generateImageHTML = function(property) {
        var hasImage = property.image && property.image !== '' && property.image !== undefined;
        var hasGallery = property.gallery && property.gallery.length > 0;
        
        if (!hasImage && !hasGallery) {
            return '<div class="no-image">Нет фото</div>';
        }
        
        var html = '<div class="swiper offerSwiper"><div class="swiper-wrapper">';
        
        if (hasImage) {
            var imageUrl = property.image && property.image !== undefined ? property.image : '';
            html += '<div class="swiper-slide"><img src="' + imageUrl + '" alt="' + (property.title || '') + '"></div>';
        }
        
        if (hasGallery) {
            property.gallery.forEach(function(image) {
                var imageUrl = image.sizes && image.sizes.large ? image.sizes.large : (image.url || '');
                if (imageUrl && imageUrl !== undefined) {
                    html += '<div class="swiper-slide"><img src="' + imageUrl + '" alt="' + (image.alt || property.title || '') + '"></div>';
                }
            });
        }
        
        html += '</div><div class="swiper-btn"><div class="swiper-button-prev"></div><div class="swiper-button-next"></div></div><div class="swiper-pagination"></div></div>';
        
        return html;
    };
    
    // Функция для обновления кнопки "Показать еще"
    function updateLoadMoreButton(response) {
        var $loadMoreContainer = $('.load-more');
        var $loadMoreBtn = $('.load-more-btn');
        
        console.log('Обновляем кнопку "Показать еще" - found_posts:', response.found_posts, 'has_more:', response.has_more);
        
        if (response.found_posts > 6) {
            // Показываем кнопку, если есть больше 6 постов
            $loadMoreContainer.show();
            $loadMoreBtn.prop('disabled', false).text('Показать еще');
            $loadMoreContainer.data('current-page', 1); // Сбрасываем на первую страницу
            console.log('Показываем кнопку "Показать еще" - найдено постов:', response.found_posts);
        } else {
            // Скрываем кнопку, если постов 6 или меньше
            $loadMoreContainer.hide();
            console.log('Скрываем кнопку "Показать еще" - найдено постов:', response.found_posts);
        }
    }
    
    // Функция для инициализации кнопки "Показать еще"
    function initLoadMoreButton() {
        console.log('Инициализируем кнопку "Показать еще"...');
        
        // Обработчик клика на кнопку "Показать еще"
        $(document).on('click', '.load-more-btn', function(e) {
            e.preventDefault();
            console.log('Клик на кнопку "Показать еще"');
            
            var $button = $(this);
            var $loadMoreContainer = $button.closest('.load-more');
            
            // Показываем индикатор загрузки
            $button.prop('disabled', true).text('Загрузка...');
            
            // Получаем текущие фильтры
            var areaFromVal = $('.filters.property-filters input[name="area_from"]').val();
            var areaToVal = $('.filters.property-filters input[name="area_to"]').val();
            var priceFromVal = $('.filters.property-filters input[name="price_from"]').val();
            var priceToVal = $('.filters.property-filters input[name="price_to"]').val();
            
            // Проверяем, являются ли значения по умолчанию (из placeholder или min/max значений)
            var areaFromPlaceholder = $('.filters.property-filters input[name="area_from"]').attr('placeholder');
            var areaToPlaceholder = $('.filters.property-filters input[name="area_to"]').attr('placeholder');
            
            var currentFilters = {
                property_type: $('.filters.property-filters #property_type').val() || '',
                rooms: $('.filters.property-filters #rooms').val() || '',
                finishing: $('.filters.property-filters #finishing').val() || '',
                area_from: (areaFromVal && areaFromVal !== areaFromPlaceholder && areaFromVal !== '57') ? areaFromVal : '',
                area_to: (areaToVal && areaToVal !== areaToPlaceholder && areaToVal !== '194') ? areaToVal : '',
                price_from: (priceFromVal && priceFromVal !== '6 944 413') ? priceFromVal : '',
                price_to: (priceToVal && priceToVal !== '105 182 805') ? priceToVal : '',
                search: $('.filters.property-filters input[name="search"]').val() || ''
            };
            
            console.log('Текущие фильтры для загрузки дополнительных постов:', currentFilters);
            console.log('areaFromVal:', areaFromVal, 'areaFromPlaceholder:', areaFromPlaceholder);
            console.log('areaToVal:', areaToVal, 'areaToPlaceholder:', areaToPlaceholder);
            console.log('priceFromVal:', priceFromVal, 'priceToVal:', priceToVal);
            console.log('area_from будет:', currentFilters.area_from);
            console.log('area_to будет:', currentFilters.area_to);
            console.log('price_from будет:', currentFilters.price_from);
            console.log('price_to будет:', currentFilters.price_to);
            
            // Получаем текущую страницу
            var currentPage = parseInt($loadMoreContainer.data('current-page')) || 1;
            var nextPage = currentPage + 1;
            
            console.log('Загружаем страницу:', nextPage);
            
            // Отправляем AJAX запрос
            $.ajax({
                url: nedv_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'load_more_posts',
                    nonce: nedv_ajax.nonce,
                    page: nextPage,
                    current_filters: JSON.stringify(currentFilters)
                },
                success: function(response) {
                    console.log('Ответ сервера для загрузки дополнительных постов:', response);
                    console.log('response.success:', response.success);
                    console.log('response.posts:', response.posts);
                    console.log('response.posts.length:', response.posts ? response.posts.length : 'undefined');
                    
                    if (response.success && response.posts && response.posts.length > 0) {
                        // Добавляем новые посты к существующим
                        var $resultsContainer = $('.offers-grid');
                        var html = '';
                        
                        response.posts.forEach(function(property) {
                            console.log('Добавляем пост:', property.title);
                            html += generatePropertyCard(property);
                        });
                        
                        $resultsContainer.append(html);
                        
                        // Обновляем информацию о пагинации
                        $loadMoreContainer.data('current-page', nextPage);
                        
                        // Проверяем, есть ли еще посты
                        if (response.has_more) {
                            $button.prop('disabled', false).text('Показать еще');
                            console.log('Есть еще посты, оставляем кнопку активной');
                        } else {
                            $loadMoreContainer.hide();
                            console.log('Больше постов нет, скрываем кнопку');
                        }
                        
                        // Инициализируем слайдеры для новых карточек
                        initPropertySliders();
                        
                        console.log('Дополнительные посты загружены:', response.posts.length);
                    } else {
                        console.log('Нет дополнительных постов для загрузки');
                        console.log('response.success:', response.success);
                        console.log('response.posts:', response.posts);
                        $loadMoreContainer.hide();
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Ошибка при загрузке дополнительных постов:', error);
                    console.error('xhr.responseText:', xhr.responseText);
                    $button.prop('disabled', false).text('Показать еще');
                }
            });
        });
    }
    
})(jQuery);
