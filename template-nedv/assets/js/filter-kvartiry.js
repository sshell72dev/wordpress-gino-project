/**
 * Apartment Filter Core Module
 * Handles AJAX filtering of apartment properties
 */

window.NedvFilterKvartiry = window.NedvFilterKvartiry || {};

(function ($) {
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
    window.NedvFilterKvartiry.init = function () {
        // Проверяем, есть ли параметры фильтрации в URL
        var urlParams = new URLSearchParams(window.location.search);
        var hasFilterParams = urlParams.has('property_type') || urlParams.has('rooms') ||
            urlParams.has('area_from') || urlParams.has('area_to') ||
            urlParams.has('price_from') || urlParams.has('price_to') ||
            urlParams.has('finishing') || urlParams.has('search');

        // Если есть параметры, устанавливаем флаг, чтобы не вызывать AJAX при установке значений
        if (hasFilterParams) {
            window.NedvFilterKvartiry.isUpdatingFromProgrammatic = true;
        }

        initDynamicFilters();
        initOfferListLinks(); // Инициализируем обработчики кликов на ссылки в offer-list
        checkUrlParamsAndScroll(); // Проверяем URL параметры и скроллим к фильтрам, если они есть
        // parseUrlParameters(); // Отключено - значения установлены в PHP
        // loadFilterData(); // Отключено - данные загружаются в PHP

        // Помечаем, что страница загружена (после задержки, чтобы обработчики успели установить значения)
        // Увеличиваем задержку, чтобы все значения успели установиться
        setTimeout(function () {
            window.NedvFilterKvartiry.pageLoaded = true;
            // Сбрасываем флаг программного обновления после загрузки
            if (hasFilterParams) {
                console.log('[FilterKvartiry] init - Сбрасываем флаг isUpdatingFromProgrammatic после загрузки страницы');
                window.NedvFilterKvartiry.isUpdatingFromProgrammatic = false;
            }
            
            // Инициализируем счетчик при загрузке страницы
            initCountOnPageLoad();
        }, 2000);
    };

    function initDynamicFilters() {
        // Проверяем наличие nedv_ajax объекта
        if (typeof nedv_ajax === 'undefined') {

            return;
        }

        // Добавляем обработчики для динамического обновления
        initDynamicUpdateHandlers();

        // Инициализируем кнопку "Показать еще"
        initLoadMoreButton();
    }

    function initDynamicUpdateHandlers() {

        // Обработчик изменения типа недвижимости
        $('.filters.kvartiry-filters #property_type').on('change', function () {
            // Не вызываем AJAX при программном изменении (например, при установке значений из URL)
            if (window.NedvFilterKvartiry.isUpdatingFromProgrammatic || window.isResettingFilters) {
                return;
            }
            updateFilterDataAndOptions();
        });

        // Обработчик изменения комнатности
        $('.filters.kvartiry-filters #kvartiry-rooms').on('change', function () {
            // Не вызываем AJAX при программном изменении (например, при установке значений из URL)
            if (window.NedvFilterKvartiry.isUpdatingFromProgrammatic || window.isResettingFilters) {
                return;
            }
            updateFilterDataAndOptions();
        });

        // Обработчик изменения отделки
        $('.filters.kvartiry-filters #finishing').on('change', function () {
            // Не вызываем AJAX при программном изменении (например, при установке значений из URL)
            if (window.NedvFilterKvartiry.isUpdatingFromProgrammatic || window.isResettingFilters) {
                return;
            }
            updateFilterDataAndOptions();
        });

        // Обработчики изменения площади (с задержкой для избежания частых запросов)
        var areaTimeout;
        $('.filters.kvartiry-filters input[name="area_from"], .filters.kvartiry-filters input[name="area_to"]').on('input', function () {
            // Не вызываем AJAX при программном изменении (например, при установке значений из URL)
            if (window.NedvFilterKvartiry.isUpdatingFromProgrammatic || window.isResettingFilters) {
                return;
            }
            // Отмечаем, что пользователь изменил это поле
            $(this).data('user-modified', true);

            clearTimeout(areaTimeout);
            areaTimeout = setTimeout(function () {
                updateFilterDataAndOptions();
            }, 500);
        });

        // Обработчики изменения цены (с задержкой для избежания частых запросов)
        var priceTimeout;
        $('.filters.kvartiry-filters input[name="price_from"], .filters.kvartiry-filters input[name="price_to"]').on('input', function () {
            // Не вызываем AJAX при программном изменении (например, при установке значений из URL)
            if (window.NedvFilterKvartiry.isUpdatingFromProgrammatic || window.isResettingFilters) {
                return;
            }
            // Отмечаем, что пользователь изменил это поле
            $(this).data('user-modified', true);

            clearTimeout(priceTimeout);
            priceTimeout = setTimeout(function () {
                updateFilterDataAndOptions();
            }, 500);
        });

        // Обработчик для форматирования чисел при вводе в поля цены
        $('.filters.kvartiry-filters input[name="price_from"], .filters.kvartiry-filters input[name="price_to"]').on('input', function () {
            var $input = $(this);
            var value = $input.val().replace(/\D/g, ''); // Убираем все нецифровые символы

            if (value) {
                var formattedValue = formatNumber(value);
                $input.val(formattedValue);
            }
        });

        // Обработчик кнопки "Сбросить фильтры" - перезагрузка страницы без GET параметров
        $('.filters.kvartiry-filters .filtr-btn-reset').on('click', function (e) {
            e.preventDefault();
            // Получаем базовый URL без параметров
            const baseUrl = window.location.protocol + '//' + window.location.host + window.location.pathname;
            // Перезагружаем страницу без GET параметров
            window.location.href = baseUrl;
        });
    }

    function resetFilters() {

        // Устанавливаем флаг сброса фильтров
        window.isResettingFilters = true;

        // Сбрасываем селекты
        $('.filters.kvartiry-filters #property_type').val('');
        var $roomsSelect = $('.filters.kvartiry-filters #kvartiry-rooms');
        if ($roomsSelect.prop('multiple')) {
            $roomsSelect.val([]);
        } else {
            $roomsSelect.val('');
        }
        $('.filters.kvartiry-filters #finishing').val('');

        // Сбрасываем поля ввода
        $('.filters.kvartiry-filters input[name="area_from"]').val('');
        $('.filters.kvartiry-filters input[name="area_to"]').val('');
        $('.filters.kvartiry-filters input[name="price_from"]').val('');
        $('.filters.kvartiry-filters input[name="price_to"]').val('');
        $('.filters.kvartiry-filters input[name="search"]').val('');

        // Сбрасываем флаги пользовательских изменений
        $('.filters.kvartiry-filters input[name="area_from"], .filters.kvartiry-filters input[name="area_to"]').removeData('user-modified');
        $('.filters.kvartiry-filters input[name="price_from"], .filters.kvartiry-filters input[name="price_to"]').removeData('user-modified');

        // Очищаем кастомные селекты - убираем selected класс и устанавливаем "Выберите..."
        $('.filters.kvartiry-filters .custom-select').each(function () {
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

        loadFilterData(emptyFilters);

        // Сбрасываем флаг сброса фильтров
        setTimeout(function () {
            window.isResettingFilters = false;
        }, 100);

    }

    function updateFilterDataAndOptions() {
        // НЕ вызываем AJAX при загрузке страницы - данные уже загружены в PHP
        // Эта функция вызывается только при изменении фильтров пользователем

        // Проверяем, не является ли это загрузкой страницы с параметрами
        var urlParams = new URLSearchParams(window.location.search);
        var hasFilterParams = urlParams.has('property_type') || urlParams.has('rooms') ||
            urlParams.has('area_from') || urlParams.has('area_to') ||
            urlParams.has('price_from') || urlParams.has('price_to') ||
            urlParams.has('finishing') || urlParams.has('search');

        // Если это загрузка страницы с параметрами, не вызываем AJAX
        if (hasFilterParams && (!window.NedvFilterKvartiry.pageLoaded || window.NedvFilterKvartiry.isUpdatingFromProgrammatic)) {
            console.log('[FilterKvartiry] updateFilterDataAndOptions - Пропускаем AJAX при загрузке страницы с параметрами');
            return;
        }

        // Также проверяем флаги программного обновления и сброса
        if (window.NedvFilterKvartiry.isUpdatingFromProgrammatic || window.isResettingFilters) {
            return;
        }

        // Получаем текущие значения фильтров
        var roomsValue = $('.filters.kvartiry-filters #kvartiry-rooms').val() || '';
        // Обрабатываем rooms как массив для множественного выбора
        var roomsArray = Array.isArray(roomsValue) ? roomsValue : (roomsValue ? [roomsValue] : []);

        var currentFilters = {
            property_type: $('.filters.kvartiry-filters #property_type').val() || '',
            rooms: roomsArray.length > 0 ? roomsArray.join(',') : '',
            finishing: $('.filters.kvartiry-filters #finishing').val() || '',
            area_from: $('.filters.kvartiry-filters input[name="area_from"]').val() || '',
            area_to: $('.filters.kvartiry-filters input[name="area_to"]').val() || '',
            price_from: ($('.filters.kvartiry-filters input[name="price_from"]').val() || '').replace(/\D/g, ''),
            price_to: ($('.filters.kvartiry-filters input[name="price_to"]').val() || '').replace(/\D/g, ''),
            search: $('.filters.kvartiry-filters input[name="search"]').val() || ''
        };

        // Загружаем обновленные данные
        loadFilterData(currentFilters);
    }

    function loadFilterData(currentFilters) {
        // НЕ вызываем AJAX при загрузке страницы - данные уже загружены в PHP
        // Эта функция вызывается только при изменении фильтров пользователем
        if (window.NedvFilterKvartiry.isLoadingData) {
            return;
        }

        // НЕ вызываем AJAX при загрузке страницы - данные уже загружены в PHP
        // Проверяем, не является ли это первой загрузкой страницы
        // Если в URL есть параметры фильтрации, значит данные уже загружены в PHP
        var urlParams = new URLSearchParams(window.location.search);
        var hasFilterParams = urlParams.has('property_type') || urlParams.has('rooms') ||
            urlParams.has('area_from') || urlParams.has('area_to') ||
            urlParams.has('price_from') || urlParams.has('price_to') ||
            urlParams.has('finishing') || urlParams.has('search');

        // Если это первая загрузка страницы с параметрами, не делаем AJAX запрос
        if (hasFilterParams && (!window.NedvFilterKvartiry.pageLoaded || window.NedvFilterKvartiry.isUpdatingFromProgrammatic)) {
            console.log('[FilterKvartiry] loadFilterData - Пропускаем AJAX при первой загрузке страницы с параметрами');
            if (!window.NedvFilterKvartiry.pageLoaded) {
                window.NedvFilterKvartiry.pageLoaded = true;
            }
            return;
        }

        window.NedvFilterKvartiry.isLoadingData = true;

        // Подготавливаем данные для отправки
        var data = {
            action: 'get_filter_data',
            nonce: nedv_ajax.nonce
        };

        // Добавляем текущие фильтры, если они переданы
        if (currentFilters) {
            // Отправляем как JSON в current_filters (как ожидает сервер)
            data.current_filters = JSON.stringify(currentFilters);

        } else {
            // Используем сохраненные фильтры
            data.current_filters = JSON.stringify(window.NedvFilterKvartiry.currentFilters);
        }

        $.ajax({
            url: nedv_ajax.ajax_url,
            type: 'POST',
            data: data,
            success: function (response) {

                if (response.success) {
                    window.NedvFilterKvartiry.filterData = response;
                    filterData = response; // Обновляем локальную ссылку

                    // Уведомляем другие модули о загрузке данных
                    $(document).trigger('filterDataLoaded', [response]);

                    // Обновляем опции селектов
                    updateSelectOptions(response);

                    // Обновляем диапазоны площади и цены
                    updateRangeFields(response);

                    // НЕ обновляем счетчики и результаты при загрузке страницы
                    // Результаты уже отображаются на странице из PHP
                    // updateCountersAndResults(response);

                } else {

                }
            },
            error: function (xhr, status, error) {



            },
            complete: function () {
                window.NedvFilterKvartiry.isLoadingData = false;
            }
        });
    }

    function updateSelectOptions(response) {

        // Обновляем опции комнатности
        if (response.rooms_options && response.rooms_options.length > 0) {
            updateSelectOptionsForField('#kvartiry-rooms', response.rooms_options);
        }

        // Обновляем опции отделки
        if (response.finishing_options && response.finishing_options.length > 0) {
            updateSelectOptionsForField('#kvartiry-finishing', response.finishing_options);
        }
    }

    function updateSelectOptionsForField(selector, options) {
        var $select = $(selector);

        // Проверяем, что селект найден
        if (!$select.length) {
            console.warn('[updateSelectOptionsForField] Селект не найден:', selector);
            return;
        }

        // Проверяем, является ли это множественным выбором
        var isMultiple = $select.prop('multiple');
        var currentValue = $select.val();
        
        // Для множественного выбора нормализуем значения в массив
        if (isMultiple) {
            currentValue = Array.isArray(currentValue) ? currentValue : (currentValue ? [currentValue] : []);
            // Преобразуем все значения в строки для сравнения
            currentValue = currentValue.map(function(v) { return String(v); });
        }

        // Очищаем селект
        $select.empty();
        
        // Добавляем первую опцию только для обычного выбора
        if (!isMultiple) {
            $select.append('<option value="">Выберите...</option>');
        }

        // Добавляем новые опции
        options.forEach(function (option) {
            var $option = $('<option></option>')
                .attr('value', option.value)
                .text(option.label);

            if (isMultiple) {
                // Для множественного выбора проверяем, есть ли значение в массиве
                var optionValueStr = String(option.value);
                if (currentValue.indexOf(optionValueStr) !== -1) {
                    $option.prop('selected', true);
                }
            } else {
                // Для обычного выбора сравниваем строки
                var optionValueStr = String(option.value);
                var currentValueStr = String(currentValue);
                if (optionValueStr === currentValueStr) {
                    $option.prop('selected', true);
                }
            }

            $select.append($option);
        });

        // Проверяем, что значение действительно установлено
        var finalValue = $select.val();

        // Если значение не установлено, попробуем установить его принудительно
        if (isMultiple) {
            // Для множественного выбора проверяем массив
            var finalArray = Array.isArray(finalValue) ? finalValue : (finalValue ? [finalValue] : []);
            // Преобразуем в строки для сравнения
            finalArray = finalArray.map(function(v) { return String(v); });
            
            // Проверяем, что все сохраненные значения присутствуют в финальном массиве
            var allValuesPresent = currentValue.length > 0 && currentValue.every(function(val) {
                return finalArray.indexOf(String(val)) !== -1;
            });
            
            // Если не все значения присутствуют, восстанавливаем сохраненные значения
            if (!allValuesPresent && currentValue.length > 0) {
                console.log('[updateSelectOptionsForField] Восстанавливаем множественные значения:', currentValue, 'было:', finalArray);
                $select.val(currentValue);
                finalValue = $select.val();
                console.log('[updateSelectOptionsForField] Восстановлено:', finalValue);
            }
        } else {
            // Для обычного выбора
            if (!finalValue && currentValue) {
                $select.val(currentValue);
                finalValue = $select.val();
            }
        }

        // Обновляем кастомный селект
        if (window.NedvCustomSelectKvartiry && window.NedvCustomSelectKvartiry.updateCustomSelect) {
            window.NedvCustomSelectKvartiry.updateCustomSelect($select);
        }

    }

    function updateRangeFields(response) {

        // Обновляем плейсхолдеры и значения для площади
        if (response.area_range) {
            var $areaFrom = $('.filters.kvartiry-filters input[name="area_from"]');
            var $areaTo = $('.filters.kvartiry-filters input[name="area_to"]');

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

            } else {

            }

            if ((!currentAreaTo || currentAreaTo === '' || currentAreaTo === '0') && !$areaTo.data('user-modified') && !window.isResettingFilters) {
                $areaTo.val(response.area_range.max);

            } else {

            }
        }

        // Обновляем плейсхолдеры и значения для цены
        if (response.price_range) {
            var $priceFrom = $('.filters.kvartiry-filters input[name="price_from"]');
            var $priceTo = $('.filters.kvartiry-filters input[name="price_to"]');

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
                // logs removed
            } else {

            }

            if ((!currentPriceTo || currentPriceTo === '' || currentPriceTo === '0') && !$priceTo.data('user-modified') && !window.isResettingFilters) {
                $priceTo.val(formatNumber(response.price_range.max));
                // logs removed
            } else {

            }
        }

    }

    function updateCountersAndResults(response) {
        console.log('[FilterKvartiry] updateCountersAndResults - Вызвана с response:', response);
        console.log('[FilterKvartiry] updateCountersAndResults - response.found_posts:', response.found_posts);

        // Обновляем кнопку "Показать X предложений"
        if (response.found_posts !== undefined) {
            var count = response.found_posts;
            var declension = getDeclension(count);
            var buttonText = 'Показать ' + count + ' ' + declension;

            console.log('[FilterKvartiry] updateCountersAndResults - Обновление кнопки:', {
                count: count,
                declension: declension,
                buttonText: buttonText
            });

            var $btn = $('.filtr-btn-view');
            var oldText = $btn.text();
            $btn.text(buttonText).data('original-text', buttonText);
            console.log('[FilterKvartiry] updateCountersAndResults - Текст кнопки изменен с "' + oldText + '" на "' + buttonText + '"');

        }

        // Обновляем счетчик "Найдено предложений"
        if (response.found_posts !== undefined) {
            $('.filter-item .count').text(response.found_posts);

        }

        // Обновляем результаты поиска
        if (response.posts && response.posts.length > 0) {
            updateResults(response);

        } else {
            // Если нет постов, но есть счетчик, показываем сообщение "не найдено"
            var resultsContainer = $('.offers-row.offers-table.apartment-row');
            if (resultsContainer.length === 0) {
                resultsContainer = $('<div class="offers-row offers-table apartment-row"></div>');
                $('.filters').after(resultsContainer);
            }
            resultsContainer.html('<div class="no-content"><h2>Квартиры не найдены</h2><p>По вашему запросу ничего не найдено</p></div>');

        }

    }

    function formatNumber(number) {
        if (!number || isNaN(number)) return '';
        return parseInt(number).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }

    function initCountOnPageLoad() {
        // Получаем текущий счетчик из DOM
        var $countElement = $('.filter-item .count');
        var currentCount = 0;
        
        if ($countElement.length) {
            var countText = $countElement.text().trim();
            currentCount = parseInt(countText) || 0;
        }
        
        // Если счетчик есть, обновляем кнопку
        if (currentCount > 0) {
            var declension = getDeclension(currentCount);
            var buttonText = 'Показать ' + currentCount + ' ' + declension;
            var $btn = $('.filtr-btn-view');
            $btn.text(buttonText).data('original-text', buttonText);
            console.log('[FilterKvartiry] initCountOnPageLoad - Инициализирован счетчик:', currentCount, 'Текст кнопки:', buttonText);
        } else {
            // Если счетчика нет, запрашиваем через AJAX
            updateCurrentFilters();
            var formData = {
                action: 'nedv_kvartiry_count_properties',
                nonce: nedv_ajax.nonce,
                property_type: window.NedvFilterKvartiry.currentFilters.property_type,
                rooms: window.NedvFilterKvartiry.currentFilters.rooms,
                finishing: window.NedvFilterKvartiry.currentFilters.finishing,
                area_min: window.NedvFilterKvartiry.currentFilters.area_from,
                area_max: window.NedvFilterKvartiry.currentFilters.area_to,
                price_min: window.NedvFilterKvartiry.currentFilters.price_from,
                price_max: window.NedvFilterKvartiry.currentFilters.price_to,
                search: window.NedvFilterKvartiry.currentFilters.search
            };
            
            $.ajax({
                url: nedv_ajax.ajax_url,
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    if (response && response.success && response.count !== undefined) {
                        var count = response.count;
                        $('.filter-item .count').text(count);
                        var declension = getDeclension(count);
                        var buttonText = 'Показать ' + count + ' ' + declension;
                        var $btn = $('.filtr-btn-view');
                        $btn.text(buttonText).data('original-text', buttonText);
                        console.log('[FilterKvartiry] initCountOnPageLoad - Счетчик обновлен через AJAX:', count);
                    }
                },
                error: function() {
                    console.warn('[FilterKvartiry] initCountOnPageLoad - Ошибка при получении счетчика');
                }
            });
        }
    }

    function updateFoundCount(response) {
        // Используем found_posts из ответа сервера для точного подсчета
        var totalCount = response.found_posts || 0;

        // Обновляем счетчик "Найдено предложений" и кнопку "Показать"
        $('.count').text(totalCount);

        // Обновляем кнопку "Показать" с количеством объектов
        var declension = getDeclension(totalCount);
        var buttonText = 'Показать ' + totalCount + ' ' + declension;
        var $btn = $('.filtr-btn-view');
        $btn.text(buttonText).data('original-text', buttonText);
    }

    function parseUrlParameters() {

        // Устанавливаем значения из скрытых полей (переданных из PHP)
        if ($('#default_property_type').val()) {
            $('#property_type').val($('#default_property_type').val());
            // logs removed
        }
        if ($('#default_rooms').val()) {
            $('#rooms').val($('#default_rooms').val());
            // logs removed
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
            // logs removed
        }
        if ($('#default_search').val()) {
            $('input[name="search"]').val($('#default_search').val());
        }

        // Обновляем кастомные селекты после установки значений
        setTimeout(function () {
            if (window.NedvCustomSelectKvartiry && window.NedvCustomSelectKvartiry.updateCustomSelect) {
                $('#kvartiry-property_type').each(function () {
                    var $select = $(this);
                    if ($select.length) {
                        window.NedvCustomSelectKvartiry.updateCustomSelect($select);
                    }
                });
                $('#kvartiry-rooms').each(function () {
                    var $select = $(this);
                    if ($select.length) {
                        window.NedvCustomSelectKvartiry.updateCustomSelect($select);
                    }
                });
                $('#kvartiry-finishing').each(function () {
                    var $select = $(this);
                    if ($select.length) {
                        window.NedvCustomSelectKvartiry.updateCustomSelect($select);
                    }
                });
            }
        }, 100);

        // Обновляем текущие фильтры
        updateCurrentFilters();

        // Обновляем опции фильтров и применяем фильтр
        if (window.NedvFilterKvartiry.updateFilterOptionsAndApply) {
            window.NedvFilterKvartiry.updateFilterOptionsAndApply();
        }

    }

    function updateCurrentFilters() {
        // Безопасное получение значений с fallback на пустую строку
        var getValue = function (selector) {
            var $el = $(selector);
            return $el.length ? ($el.val() || '') : '';
        };

        var priceFromVal = getValue('.filters input[name="price_from"], .filters.kvartiry-filters input[name="price_from"]');
        var priceToVal = getValue('.filters input[name="price_to"], .filters.kvartiry-filters input[name="price_to"]');

        // Получаем значение rooms с правильным селектором и обработкой множественного выбора
        var $roomsSelect = $('.filters.kvartiry-filters #kvartiry-rooms');
        var roomsValue = '';
        if ($roomsSelect.length) {
            var roomsVal = $roomsSelect.val();
            if (Array.isArray(roomsVal) && roomsVal.length > 0) {
                roomsValue = roomsVal.join(',');
            } else if (roomsVal) {
                roomsValue = String(roomsVal);
            }
        } else {
            // Fallback для других фильтров
            roomsValue = getValue('.filters #rooms');
        }

        window.NedvFilterKvartiry.currentFilters = {
            property_type: getValue('.filters #property_type, .filters.kvartiry-filters #kvartiry-property_type'),
            rooms: roomsValue,
            area_from: getValue('.filters input[name="area_from"], .filters.kvartiry-filters input[name="area_from"]'),
            area_to: getValue('.filters input[name="area_to"], .filters.kvartiry-filters input[name="area_to"]'),
            price_from: priceFromVal ? String(priceFromVal).replace(/\D/g, '') : '', // Убираем форматирование для отправки
            price_to: priceToVal ? String(priceToVal).replace(/\D/g, '') : '', // Убираем форматирование для отправки
            finishing: getValue('.filters #finishing, .filters.kvartiry-filters #kvartiry-finishing'),
            search: getValue('.filters input[name="search"], .filters.kvartiry-filters input[name="search"]'),
            sorting: getValue('.filters #sorting, .filters.kvartiry-filters #sorting')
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
            sorting: window.NedvFilterKvartiry.currentFilters.sorting,
            current_page_term: nedv_ajax.current_page_term || '', // Передаем текущий термин страницы
            current_page_term_id: nedv_ajax.current_page_term_id || '' // Передаем ID текущего термина
        };

        console.log('[FilterKvartiry] filterProperties - Отправка запроса:', formData);
        console.log('[FilterKvartiry] filterProperties - Текущий текст кнопки:', $('.filtr-btn-view').text());

        // Показываем индикатор загрузки
        showLoading();

        $.ajax({
            url: nedv_ajax.ajax_url,
            type: 'POST',
            data: formData,
            dataType: 'json',
            timeout: 30000, // 30 секунд таймаут
            success: function (response) {
                console.log('[FilterKvartiry] filterProperties - Получен ответ:', response);
                console.log('[FilterKvartiry] filterProperties - response.found_posts:', response.found_posts);
                console.log('[FilterKvartiry] filterProperties - response.posts.length:', response.posts ? response.posts.length : 'N/A');

                if (response && response.success) {
                    updateResults(response);
                    // Обновляем URL только при ручном применении фильтра
                    updateUrlParameters();
                    // Обновляем текст кнопки из ответа ПЕРЕД hideLoading
                    if (response.found_posts !== undefined) {
                        var count = response.found_posts;
                        var declension = getDeclension(count);
                        var buttonText = 'Показать ' + count + ' ' + declension;
                        console.log('[FilterKvartiry] filterProperties - Обновление кнопки:', {
                            count: count,
                            declension: declension,
                            buttonText: buttonText
                        });
                        $('.filtr-btn-view').data('original-text', buttonText);
                    }
                    // Восстанавливаем кнопку после успешного ответа
                    console.log('[FilterKvartiry] filterProperties - Вызов hideLoading()');
                    hideLoading();
                    console.log('[FilterKvartiry] filterProperties - После hideLoading, текст кнопки:', $('.filtr-btn-view').text());

                    // Прокручиваем к фильтрам
                    scrollToFilters();
                } else {
                    console.error('[FilterKvartiry] filterProperties - Ошибка в ответе:', response);
                    showError('Ошибка при загрузке данных');
                    hideLoading();
                }
            },
            error: function (xhr, status, error) {
                console.error('[FilterKvartiry] filterProperties - AJAX Error:', status, error, xhr);
                showError('Ошибка соединения с сервером: ' + (error || status));
                hideLoading();
            },
            complete: function () {
                console.log('[FilterKvartiry] filterProperties - AJAX complete');
                // hideLoading вызывается в success/error, но на всякий случай оставляем здесь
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
        Object.keys(window.NedvFilterKvartiry.currentFilters).forEach(function (key) {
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

        // Обновляем счетчик и кнопку из ответа
        var totalCount = response.total || response.found_posts || 0;
        if (totalCount > 0) {
            // Обновляем счетчик "Найдено предложений"
            $('.filter-item .count').text(totalCount);
            
            // Обновляем кнопку "Показать X предложений"
            var declension = getDeclension(totalCount);
            var buttonText = 'Показать ' + totalCount + ' ' + declension;
            var $btn = $('.filtr-btn-view');
            $btn.text(buttonText).data('original-text', buttonText);
        }

        // Проверяем наличие постов в ответе
        var posts = response.posts || [];
        if (posts.length === 0) {
            resultsContainer.html('<div class="no-content"><h2>Квартиры не найдены</h2><p>По вашему запросу ничего не найдено</p></div>');
            return;
        }

        // Генерируем HTML для результатов
        var html = '';

        posts.forEach(function (property) {
            // Проверяем, что URL не undefined
            if (property.url === undefined) {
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

            propertyUrl = '#';
        }

        return `
            <div class="offer-item">
                <div class="offer-image">
                    <a href="${propertyUrl}">
                        ${window.generateImageHTML(property)}
                    </a>
                    <div class="offer-info flex">
                        <span class="offer-id">ID ${property.ID || property.id}</span>
                        <span class="favorite-btn"></span>
                    </div>
                </div>
                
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
        // Сохраняем текущий текст кнопки перед показом загрузки
        var $btn = $('.filtr-btn-view');
        var currentText = $btn.text();
        console.log('[FilterKvartiry] showLoading - Текущий текст кнопки:', currentText);
        if (!$btn.data('original-text')) {
            $btn.data('original-text', currentText);
            console.log('[FilterKvartiry] showLoading - Сохранен original-text:', currentText);
        } else {
            console.log('[FilterKvartiry] showLoading - Уже есть original-text:', $btn.data('original-text'));
        }
        $btn.prop('disabled', true).text('Загрузка...');
        console.log('[FilterKvartiry] showLoading - Кнопка установлена в disabled, текст: Загрузка...');
    }

    function hideLoading() {
        var $btn = $('.filtr-btn-view');
        var originalText = $btn.data('original-text');
        console.log('[FilterKvartiry] hideLoading - original-text из data:', originalText);
        console.log('[FilterKvartiry] hideLoading - Текущий текст кнопки:', $btn.text());
        console.log('[FilterKvartiry] hideLoading - Кнопка disabled:', $btn.prop('disabled'));

        $btn.prop('disabled', false);
        // Восстанавливаем текст кнопки
        if (originalText) {
            console.log('[FilterKvartiry] hideLoading - Восстанавливаем текст из original-text:', originalText);
            $btn.text(originalText);
        } else {
            // Если оригинального текста нет, обновляем из счетчика
            var count = parseInt($('.count').text()) || 0;
            console.log('[FilterKvartiry] hideLoading - original-text нет, берем из счетчика:', count);
            if (count > 0) {
                var declension = getDeclension(count);
                var buttonText = 'Показать ' + count + ' ' + declension;
                console.log('[FilterKvartiry] hideLoading - Устанавливаем текст из счетчика:', buttonText);
                $btn.text(buttonText);
            } else {
                console.log('[FilterKvartiry] hideLoading - Устанавливаем дефолтный текст');
                $btn.text('Показать предложения');
            }
        }
        console.log('[FilterKvartiry] hideLoading - Финальный текст кнопки:', $btn.text());
        console.log('[FilterKvartiry] hideLoading - Финальный disabled:', $btn.prop('disabled'));
    }

    function scrollToFilters() {
        var $filters = $('.filters.flex.apartment-filters, .filters.apartment-filters');
        if ($filters.length > 0) {
            var offset = $filters.offset();
            if (offset) {
                var scrollTop = offset.top - 150; // Отступ сверху 300px
                $('html, body').animate({
                    scrollTop: scrollTop
                }, 500); // Плавная прокрутка за 500ms
                console.log('[FilterKvartiry] scrollToFilters - Прокрутка к фильтрам выполнена');
            }
        } else {
            console.log('[FilterKvartiry] scrollToFilters - Элемент фильтров не найден');
        }
    }

    // Проверяем URL параметры при загрузке страницы и скроллим к фильтрам, если они есть
    function checkUrlParamsAndScroll() {
        var urlParams = new URLSearchParams(window.location.search);
        var hasFilterParams = false;

        // Проверяем наличие параметров фильтрации
        var filterParams = ['features', 'rooms', 'area_from', 'area_to', 'price_from', 'price_to', 'finishing', 'search', 'property_type'];
        filterParams.forEach(function (param) {
            if (urlParams.has(param)) {
                hasFilterParams = true;
            }
        });

        // Также проверяем специальный параметр scroll_to_filters
        if (urlParams.has('scroll_to_filters')) {
            hasFilterParams = true;
        }

        if (hasFilterParams) {
            console.log('[FilterKvartiry] checkUrlParamsAndScroll - Найдены параметры фильтрации в URL, прокручиваем к фильтрам');
            // Небольшая задержка, чтобы страница успела загрузиться
            setTimeout(function () {
                scrollToFilters();
            }, 500);
        }
    }

    // Обработчик клика на ссылки в offer-list
    function initOfferListLinks() {
        // Не перехватываем клики - позволяем браузеру перейти по ссылке
        // Скролл к фильтрам произойдет при загрузке страницы через checkUrlParamsAndScroll
        // если в URL будут параметры фильтрации
    }

    function showError(message) {
        var errorDiv = $('<div class="filter-error">' + message + '</div>');
        $('.filters').after(errorDiv);
        setTimeout(function () {
            errorDiv.fadeOut(function () {
                errorDiv.remove();
            });
        }, 3000);
    }

    function initPropertySliders() {
        // Инициализация слайдеров для карточек недвижимости
        if (typeof Swiper !== 'undefined') {
            $('.offerSwiper').each(function () {
                // Проверяем, что слайдер еще не инициализирован
                if (this.swiper) {

                    return;
                }

                // Проверяем, что это не вложенный слайдер в specialSwiper
                if ($(this).closest('.specialSwiper').length > 0) {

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
    window.NedvFilterKvartiry.updateFilterOptionsAndApply = function () {

        // Ничего не делаем - данные загружаются в PHP
    };

    // Инициализация слайдеров при загрузке страницы
    initPropertySliders();

    // Функция для генерации HTML изображений
    window.generateImageHTML = function (property) {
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
            property.gallery.forEach(function (image) {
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

        if (response.found_posts > 6) {
            // Показываем кнопку, если есть больше 6 постов
            $loadMoreContainer.show();
            $loadMoreBtn.prop('disabled', false).text('Показать еще');
            $loadMoreContainer.data('current-page', 1); // Сбрасываем на первую страницу

        } else {
            // Скрываем кнопку, если постов 6 или меньше
            $loadMoreContainer.hide();

        }
    }

    // Функция для инициализации кнопки "Показать еще"
    function initLoadMoreButton() {

        // Обработчик клика на кнопку "Показать еще"
        $(document).on('click', '.load-more-btn', function (e) {
            e.preventDefault();

            var $button = $(this);
            var $loadMoreContainer = $button.closest('.load-more');

            // Проверяем, есть ли скрытые карточки на странице (posts_per_page = -1)
            var $hiddenCards = $('.offers-row .offer-item.hidden, .apartment-row .offer-item.hidden');
            if ($hiddenCards.length > 0) {
                // Показываем скрытые карточки (используем функцию из index.js, если она есть)
                if (typeof showCards === 'function') {
                    showCards();
                } else {
                    // Если функции нет, показываем карточки вручную
                    var cardsPerPage = 6; // Дефолтное значение для десктопа
                    if (window.innerWidth < 768) {
                        cardsPerPage = 3; // Мобильный
                    } else if (window.innerWidth < 1199) {
                        cardsPerPage = 4; // Планшет
                    }

                    var $visibleCards = $('.offers-row .offer-item:not(.hidden), .apartment-row .offer-item:not(.hidden)');
                    var currentVisible = $visibleCards.length;
                    var cardsToShow = Math.min(cardsPerPage, $hiddenCards.length);

                    $hiddenCards.slice(0, cardsToShow).removeClass('hidden');

                    // Обновляем кнопку
                    var remainingHidden = $('.offers-row .offer-item.hidden, .apartment-row .offer-item.hidden').length;
                    if (remainingHidden === 0) {
                        $loadMoreContainer.hide();
                    } else {
                        $button.prop('disabled', false).text('Показать еще');
                    }
                }
                return;
            }

            // Показываем индикатор загрузки
            $button.prop('disabled', true).text('Загрузка...');

            // Получаем текущие фильтры
            var areaFromVal = $('.filters.kvartiry-filters input[name="area_from"]').val();
            var areaToVal = $('.filters.kvartiry-filters input[name="area_to"]').val();
            var priceFromVal = $('.filters.kvartiry-filters input[name="price_from"]').val();
            var priceToVal = $('.filters.kvartiry-filters input[name="price_to"]').val();

            // Проверяем, являются ли значения по умолчанию (из placeholder или min/max значений)
            var areaFromPlaceholder = $('.filters.kvartiry-filters input[name="area_from"]').attr('placeholder');
            var areaToPlaceholder = $('.filters.kvartiry-filters input[name="area_to"]').attr('placeholder');

            var currentFilters = {
                property_type: $('.filters.kvartiry-filters #property_type').val() || '',
                rooms: (function () {
                    var roomsVal = $('.filters.kvartiry-filters #kvartiry-rooms').val() || '';
                    var roomsArray = Array.isArray(roomsVal) ? roomsVal : (roomsVal ? [roomsVal] : []);
                    return roomsArray.length > 0 ? roomsArray.join(',') : '';
                })(),
                finishing: $('.filters.kvartiry-filters #finishing').val() || '',
                area_from: (areaFromVal && areaFromVal !== areaFromPlaceholder && areaFromVal !== '57') ? areaFromVal : '',
                area_to: (areaToVal && areaToVal !== areaToPlaceholder && areaToVal !== '194') ? areaToVal : '',
                price_from: (priceFromVal && priceFromVal !== '6 944 413') ? priceFromVal : '',
                price_to: (priceToVal && priceToVal !== '105 182 805') ? priceToVal : '',
                search: $('.filters.kvartiry-filters input[name="search"]').val() || ''
            };








            // Получаем текущую страницу
            var currentPage = parseInt($loadMoreContainer.data('current-page')) || 1;
            var nextPage = currentPage + 1;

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
                success: function (response) {




                    if (response.success && response.posts && response.posts.length > 0) {
                        // Добавляем новые посты к существующим
                        var $resultsContainer = $('.offers-grid');
                        var html = '';

                        response.posts.forEach(function (property) {

                            html += generatePropertyCard(property);
                        });

                        $resultsContainer.append(html);

                        // Обновляем информацию о пагинации
                        $loadMoreContainer.data('current-page', nextPage);

                        // Проверяем, есть ли еще посты
                        if (response.has_more) {
                            $button.prop('disabled', false).text('Показать еще');

                        } else {
                            $loadMoreContainer.hide();

                        }

                        // Инициализируем слайдеры для новых карточек
                        initPropertySliders();

                    } else {



                        $loadMoreContainer.hide();
                    }
                },
                error: function (xhr, status, error) {


                    $button.prop('disabled', false).text('Показать еще');
                }
            });
        });
    }

})(jQuery);
