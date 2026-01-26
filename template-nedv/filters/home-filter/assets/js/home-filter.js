/**
 * JavaScript для фильтра главной страницы
 */

jQuery(document).ready(function($) {
    'use strict';
    
    // Функция для очистки форматированных чисел (убирает пробелы, оставляет только цифры)
    function cleanNumericValue(value) {
        if (!value || value === '') {
            return '';
        }
        // Убираем все нецифровые символы (пробелы, запятые и т.д.)
        return String(value).replace(/\D/g, '');
    }
    
    // Инициализация кастомных селектов
    function initCustomSelects(scope) {
        // Если указан scope, инициализируем только селекты в этом контейнере
        // Иначе инициализируем все селекты
        const $scope = scope ? $(scope) : $('body');
        
        $scope.find('.custom-select-wrapper').each(function() {
            const $wrapper = $(this);
            const $select = $wrapper.find('select');
            const $customSelect = $wrapper.find('.custom-select');
            const $trigger = $customSelect.find('.custom-select__trigger');
            const $options = $customSelect.find('.custom-options');
            const $customOptions = $customSelect.find('.custom-option');
            const isMultiple = $wrapper.hasClass('custom-select-multiple') || $select.prop('multiple');
            const $selectedTags = $customSelect.find('.custom-selected-tags');
            
            // Функция для обновления отображения выбранных элементов
            function updateMultipleDisplay(valuesToUse) {
                if (!isMultiple) return;
                
                // Используем переданные значения или читаем из select
                let selectedValues = valuesToUse !== undefined ? valuesToUse : ($select.val() || []);
                // Нормализуем значения к строкам
                const normalizedValues = selectedValues.map(v => String(v));
                
                console.log('updateMultipleDisplay called with values:', normalizedValues);
                
                // Очищаем контейнер тегов
                $selectedTags.empty();
                
                if (normalizedValues.length === 0) {
                    $trigger.text('Выберите...');
                    $trigger.show();
                    $selectedTags.hide();
                    console.log('No selected values, showing trigger');
                } else {
                    // Скрываем триггер и показываем теги
                    $trigger.hide();
                    $selectedTags.show();
                    
                    console.log('Creating tags for', normalizedValues.length, 'values');
                    
                    // Создаем теги для каждого выбранного элемента
                    normalizedValues.forEach(function(value) {
                        // Ищем опцию по data-value (пробуем и как строку, и как число)
                        let $option = $customOptions.filter('[data-value="' + value + '"]');
                        if ($option.length === 0) {
                            // Пробуем найти как число
                            $option = $customOptions.filter('[data-value="' + parseInt(value) + '"]');
                        }
                        if ($option.length === 0) {
                            // Пробуем найти через сравнение всех опций
                            $customOptions.each(function() {
                                const optValue = String($(this).data('value'));
                                if (optValue === value || optValue === String(parseInt(value))) {
                                    $option = $(this);
                                    return false; // break
                                }
                            });
                        }
                        const text = $option.length > 0 ? ($option.find('.custom-option-text').text() || $option.text()) : value;
                        
                        const $tag = $('<span>', {
                            class: 'custom-selected-tag',
                            'data-value': value,
                            html: '<span class="tag-text">' + text + '</span><span class="tag-remove">×</span>'
                        });
                        
                        // Обработчик удаления уже зарегистрирован на контейнере через делегирование
                        // Не нужно добавлять отдельный обработчик на каждый тег
                        
                        $selectedTags.append($tag);
                        console.log('Tag created for value:', value, 'text:', text);
                    });
                }
            }
            
            // Обработчик удаления тегов на контейнере (делегирование, регистрируем ПЕРВЫМ)
            // Используем делегирование для работы с динамически созданными элементами
            if (isMultiple) {
                $selectedTags.off('click.removeTag', '.tag-remove').on('click.removeTag', '.tag-remove', function(e) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();
                
                const $removeBtn = $(this);
                const $tag = $removeBtn.closest('.custom-selected-tag');
                let tagValue = $tag.data('value');
                
                // Нормализуем значение (может быть строкой или числом)
                tagValue = String(tagValue);
                
                console.log('Container-level handler: Removing tag with value:', tagValue, 'type:', typeof tagValue);
                
                // Убираем из выбранных
                let currentValues = $select.val() || [];
                // Нормализуем все значения к строкам для сравнения
                currentValues = currentValues.map(v => String(v));
                console.log('Current values before removal:', currentValues);
                
                const index = currentValues.indexOf(tagValue);
                console.log('Index of value to remove:', index);
                
                if (index > -1) {
                    currentValues.splice(index, 1);
                    console.log('Values after removal:', currentValues);
                    
                    // Обновляем значение в select (сохраняем оригинальные типы если нужно)
                    // Для множественного select нужно передать массив
                    $select.val(currentValues.length > 0 ? currentValues : []);
                    
                    // Проверяем, что значение обновилось
                    const checkValues = $select.val() || [];
                    console.log('Select values after update:', checkValues);
                    
                    // Убираем класс selected с опции
                    $customOptions.filter('[data-value="' + tagValue + '"]').removeClass('selected');
                    
                    // Обновляем отображение, передавая обновленные значения напрямую
                    updateMultipleDisplay(currentValues);
                    
                    // Проверяем значения после обновления отображения
                    const finalValues = $select.val() || [];
                    console.log('Final select values:', finalValues);
                    
                    // Триггерим событие изменения
                    $select.trigger('change');
                    
                    // Обновляем счетчик
                    updateCount();
                } else {
                    console.warn('Value not found in current values:', tagValue, 'Current:', currentValues);
                }
                
                return false;
                });
            }
            
            // Клик по триггеру (для открытия селекта)
            $trigger.off('click.customSelect').on('click.customSelect', function(e) {
                e.stopPropagation();
                
                // Проверяем, открыт ли уже этот селект
                const isOpen = $customSelect.hasClass('open');
                
                // Закрываем все остальные селекты
                $('.custom-select').removeClass('open');
                
                // Открываем текущий только если он был закрыт
                if (!isOpen) {
                    $customSelect.addClass('open');
                }
            });
            
            // Клик по контейнеру тегов (для открытия селекта, но не на кнопку удаления)
            // Регистрируем ПОСЛЕ обработчика удаления, чтобы он не перехватывал события
            $selectedTags.on('click.openSelect', function(e) {
                // Не открываем селект при клике на кнопку удаления тега
                if ($(e.target).hasClass('tag-remove') || 
                    $(e.target).closest('.tag-remove').length) {
                    // Событие уже обработано обработчиком удаления
                    return false;
                }
                
                // Не открываем селект при клике на сам тег (только на пустое место)
                if ($(e.target).hasClass('custom-selected-tag') ||
                    $(e.target).closest('.custom-selected-tag').length) {
                    return;
                }
                
                e.stopPropagation();
                
                // Проверяем, открыт ли уже этот селект
                const isOpen = $customSelect.hasClass('open');
                
                // Закрываем все остальные селекты
                $('.custom-select').removeClass('open');
                
                // Открываем текущий только если он был закрыт
                if (!isOpen) {
                    $customSelect.addClass('open');
                }
            });
            
            // Клик по опции
            $customOptions.off('click.customSelect').on('click.customSelect', function(e) {
                e.stopPropagation();
                const $option = $(this);
                const value = $option.data('value');
                const text = $option.find('.custom-option-text').text() || $option.text();
                
                if (isMultiple) {
                    // Множественный выбор
                    const selectedValues = $select.val() || [];
                    const index = selectedValues.indexOf(value);
                    
                    if (index > -1) {
                        // Убираем из выбранных
                        selectedValues.splice(index, 1);
                        $option.removeClass('selected');
                    } else {
                        // Добавляем к выбранным
                        selectedValues.push(value);
                        $option.addClass('selected');
                    }
                    
                    // Обновляем оригинальный селект
                    $select.val(selectedValues);
                    
                    // Обновляем отображение выбранных элементов
                    updateMultipleDisplay();
                    
                    // Не закрываем селект при множественном выборе
                    // $customSelect.removeClass('open');
                } else {
                    // Одиночный выбор
                    $select.val(value);
                    $trigger.text(text.trim());
                    
                    // Обновляем выбранную опцию
                    $customOptions.removeClass('selected');
                    $option.addClass('selected');
                    
                    // Скрываем опции
                    $customSelect.removeClass('open');
                }
                
                // Триггерим событие изменения
                $select.trigger('change');
                
                // Обновляем счетчик
                updateCount();
            });
            
            // Инициализация состояния при загрузке
            if (isMultiple) {
                // Для множественного выбора
                const selectedValues = $select.val() || [];
                $customOptions.each(function() {
                    const optionValue = $(this).data('value');
                    if (selectedValues.indexOf(optionValue) > -1) {
                        $(this).addClass('selected');
                    }
                });
                // Обновляем отображение
                updateMultipleDisplay();
            } else {
                // Для одиночного выбора - синхронизируем триггер с выбранным значением
                const selectedValue = $select.val();
                if (selectedValue) {
                    const $selectedOption = $customOptions.filter('[data-value="' + selectedValue + '"]');
                    if ($selectedOption.length > 0) {
                        const text = $selectedOption.text().trim();
                        $trigger.text(text);
                        $customOptions.removeClass('selected');
                        $selectedOption.addClass('selected');
                    }
                } else {
                    // Если ничего не выбрано, используем первую опцию (обычно "Все")
                    const $firstOption = $customOptions.first();
                    if ($firstOption.length > 0) {
                        const text = $firstOption.text().trim();
                        $trigger.text(text);
                        $customOptions.removeClass('selected');
                        $firstOption.addClass('selected');
                    }
                }
            }
        });
    }
    
    // Обработка кнопки "Еще фильтры"
    $('.filtr-more-btn').on('click', function() {
        $(this).toggleClass('active');
        // Здесь можно добавить логику для показа дополнительных фильтров
    });
    
    // Флаг для блокировки обновления счетчика после отправки формы
    let formSubmissionInProgress = false;
    
    // Функция для обновления счетчика на кнопке
    let updateCountTimeout;
    function updateCount() {
        // Если форма только что была отправлена, не обновляем счетчик
        if (formSubmissionInProgress) {
            console.log('updateCount - Skipped, form submission in progress');
            return;
        }
        
        // Очищаем предыдущий таймаут
        clearTimeout(updateCountTimeout);
        
        // Устанавливаем новый таймаут для дебаунса (обновление через 300ms после последнего изменения)
        updateCountTimeout = setTimeout(function() {
            // Проверяем еще раз, если форма была отправлена во время ожидания
            if (formSubmissionInProgress) {
                console.log('updateCount - Skipped, form submission in progress (delayed check)');
                return;
            }
            
            const property_type = $('#property_type').val() || '';
            const rooms = $('#rooms').val() || [];
            const roomsValue = Array.isArray(rooms) ? rooms : (rooms ? [rooms] : []);
            
            const formData = {
                property_type: property_type,
                rooms: roomsValue,
                area_from: cleanNumericValue($('#area_from').val()),
                area_to: cleanNumericValue($('#area_to').val()),
                finishing: $('#finishing').val() || '',
                price_from: cleanNumericValue($('#price_from').val()),
                price_to: cleanNumericValue($('#price_to').val()),
                search: $('input[name="search"]').val() || '',
                action: 'nedv_count_properties',
                nonce: nedv_ajax.nonce
            };
            
            console.log('updateCount - Form data being sent:', formData);
            console.log('updateCount - Property type select value:', property_type);
            console.log('updateCount - Property type select element:', $('#property_type').val());
            console.log('updateCount - Property type select options:', $('#property_type option').map(function() {
                return {value: $(this).val(), text: $(this).text()};
            }).get());
            
            // Проверяем наличие nedv_ajax
            if (!nedv_ajax || !nedv_ajax.ajax_url) {
                return;
            }
            
            // AJAX запрос для подсчета
            $.ajax({
                url: nedv_ajax.ajax_url,
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    console.log('updateCount - Response received:', response);
                    // Проверяем еще раз перед установкой значения
                    if (formSubmissionInProgress) {
                        console.log('updateCount - Skipped setting value, form submission in progress');
                        return;
                    }
                    if (response.success && response.data && response.data.total) {
                        $('.filtr-btn-view').text('Показать ' + response.data.total + ' предложений');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('updateCount - AJAX Error:', error);
                    console.error('updateCount - Response Text:', xhr.responseText);
                }
            });
        }, 300);
    }
    
    // Обработка сброса фильтров - перезагрузка страницы без GET параметров
    $('.filtr-btn-reset').on('click', function(e) {
        e.preventDefault();
        
        // Получаем базовый URL без параметров
        const baseUrl = window.location.protocol + '//' + window.location.host + window.location.pathname;
        
        // Перезагружаем страницу без GET параметров
        window.location.href = baseUrl;
    });
    
    // Обработка поиска
    $('.filters').on('submit', function(e) {
        e.preventDefault();
        
        const rooms = $('#rooms').val() || [];
        const roomsValue = Array.isArray(rooms) ? rooms : (rooms ? [rooms] : []);
        
        const formData = {
            property_type: $('#property_type').val(),
            rooms: roomsValue,
            area_from: cleanNumericValue($('#area_from').val()),
            area_to: cleanNumericValue($('#area_to').val()),
            finishing: $('#finishing').val(),
            price_from: cleanNumericValue($('#price_from').val()),
            price_to: cleanNumericValue($('#price_to').val()),
            search: $('input[name="search"]').val(),
            action: 'nedv_filter_properties',
            nonce: nedv_ajax.nonce,
            per_page: 6,
            page: 1
        };
        
        console.log('Form submitted');
        console.log('Form data:', formData);
        console.log('nedv_ajax object:', nedv_ajax);
        console.log('AJAX URL:', nedv_ajax ? nedv_ajax.ajax_url : 'NOT DEFINED');
        console.log('Nonce:', nedv_ajax ? nedv_ajax.nonce : 'NOT DEFINED');
        
        // Проверяем наличие nedv_ajax
        if (!nedv_ajax || !nedv_ajax.ajax_url) {
            console.error('nedv_ajax не определен!');
            alert('Ошибка конфигурации фильтра. Обновите страницу.');
            return;
        }
        
        // Переменная для хранения общего количества предложений
        let totalCount = null;
        
        // Устанавливаем флаг, что форма отправляется
        formSubmissionInProgress = true;
        
        // AJAX запрос для фильтрации
        $.ajax({
            url: nedv_ajax.ajax_url,
            type: 'POST',
            data: formData,
            dataType: 'json',
            beforeSend: function() {
                console.log('Before send AJAX request');
                $('.filtr-btn-view').text('Поиск...').prop('disabled', true);
            },
            success: function(response) {
                console.log('AJAX Success Response:', response);
                console.log('Response success:', response.success);
                console.log('Response data:', response.data);
                
                if (response.success && response.data) {
                    console.log('Data is valid, proceeding...');
                    
                    // Сохраняем общее количество для восстановления в complete
                    totalCount = response.data.total || '0';
                    
                    // Обновляем количество предложений
                    $('.filtr-btn-view').text('Показать ' + totalCount + ' предложений');
                    
                    // Выводим карточки на страницу
                    if (response.data.html) {
                        console.log('Inserting HTML into page');
                        
                        // Удаляем старые результаты, если они есть
                        $('#filtered-properties-section').remove();
                        
                        // Создаем контейнер для результатов с функциональным блоком
                        let resultsSection = '<section id="filtered-properties-section" class="filtered-properties"><div class="container"><div class="column-block"><h2>Результаты поиска</h2>';
                        
                        // Функциональный блок фильтров
                        resultsSection += '<div class="filters flex">';
                        resultsSection += '<div class="filter-item"><span>Найдено предложений:</span><span class="count" id="home-filter-count">' + response.data.total + '</span></div>';
                        resultsSection += '<div class="filter-btn-group">';
                        resultsSection += '<button class="filter-btn filter-btn-table icon1 active" data-view="grid">Плиткой</button>';
                        resultsSection += '<button class="filter-btn filter-btn-list icon2" data-view="list">Списком</button>';
                        resultsSection += '<button class="filter-btn icon3" data-action="map">Показать на карте</button>';
                        resultsSection += '</div>';
                        resultsSection += '<div class="sort-dropdown flex">';
                        resultsSection += '<span data-original-text="Сортировать по:" style="cursor: default;">Сортировать по:</span>';
                        resultsSection += '<div class="custom-select-wrapper">';
                        resultsSection += '<select id="home-filter-sorting">';
                        resultsSection += '<option value="default">Умолчанию</option>';
                        resultsSection += '<option value="price_asc">По цене (сначала дешевле)</option>';
                        resultsSection += '<option value="price_desc">По цене (сначала дороже)</option>';
                        resultsSection += '<option value="area_desc">По общей площади</option>';
                        resultsSection += '<option value="newest">Сначала новые</option>';
                        resultsSection += '<option value="oldest">Сначала старые</option>';
                        resultsSection += '</select>';
                        resultsSection += '<div class="custom-select">';
                        resultsSection += '<div class="custom-select__trigger">Умолчанию</div>';
                        resultsSection += '<div class="custom-options">';
                        resultsSection += '<div class="custom-option selected" data-value="default">Умолчанию</div>';
                        resultsSection += '<div class="custom-option" data-value="price_asc">По цене (сначала дешевле)</div>';
                        resultsSection += '<div class="custom-option" data-value="price_desc">По цене (сначала дороже)</div>';
                        resultsSection += '<div class="custom-option" data-value="area_desc">По общей площади</div>';
                        resultsSection += '<div class="custom-option" data-value="newest">Сначала новые</div>';
                        resultsSection += '<div class="custom-option" data-value="oldest">Сначала старые</div>';
                        resultsSection += '</div>';
                        resultsSection += '</div>';
                        resultsSection += '</div>';
                        resultsSection += '</div>';
                        resultsSection += '</div>';
                        
                        resultsSection += '<div class="offers-row offers-table apartment-row" id="home-filter-row">' + response.data.html + '</div>';
                        
                        // Кнопка Показать еще
                        if (response.data.page < response.data.max_pages) {
                            resultsSection += '<div class="offers-more"><button id="offers-load-more" class="btn btn-blue" data-page="' + response.data.page + '" data-max="' + response.data.max_pages + '">Показать еще</button></div>';
                        }
                        resultsSection += '</div></div></section>';
                        
                        // Определяем, на какой странице мы находимся
                        const isHomePage = $('.hero').length > 0;
                        const isKvartiryPage = $('.apartment-filters').length > 0 || $('.offers-row.apartment-row').length > 0;
                        
                        if (isKvartiryPage) {
                            // Страница kvartiry - заменяем содержимое существующего контейнера
                            const $offersRow = $('.offers-row.offers-table.apartment-row');
                            if ($offersRow.length > 0) {
                                // Обновляем содержимое
                                $offersRow.html(response.data.html);
                                
                                // Обновляем счетчик, если есть
                                const $countElement = $('.apartment-filters .count, .filter-item .count');
                                if ($countElement.length > 0) {
                                    $countElement.text(response.data.total);
                                }
                                
                                // Добавляем кнопку "Показать еще", если нужно
                                $offersRow.next('.offers-more, .all.load-more').remove();
                                if (response.data.page < response.data.max_pages) {
                                    const $loadMore = $('<div class="offers-more"><button id="offers-load-more" class="btn btn-blue" data-page="' + response.data.page + '" data-max="' + response.data.max_pages + '">Показать еще</button></div>');
                                    $offersRow.after($loadMore);
                                }
                                
                                // Не создаем новую секцию, используем существующую
                                resultsSection = null;
                            } else if (resultsSection) {
                                // Если контейнер не найден, вставляем после формы фильтра
                                $('.filters').closest('.container, .column-block, section').after(resultsSection);
                            }
                        } else if (resultsSection) {
                            // Главная страница или другая - вставляем секцию
                            if (isHomePage) {
                                // Главная страница - вставляем после hero секции
                                $('.hero').after(resultsSection);
                            } else {
                                // Другая страница - вставляем после формы фильтра
                                $('.filters').closest('.container, .column-block, section').after(resultsSection);
                            }
                        }
                        
                        // Инициализируем избранное для новых карточек
                        if (typeof initializeFavoriteButtonsInNewCards === 'function') {
                            initializeFavoriteButtonsInNewCards();
                        }
                        
                        // Скрываем пустые old-price элементы
                        if (typeof hideEmptyOldPrices === 'function') {
                            hideEmptyOldPrices();
                        }
                        
                        // Прокручиваем к фильтрам (приоритет) или результатам
                        let $scrollTarget = null;
                        // Сначала пытаемся найти блок фильтров
                        $scrollTarget = $('.filters.flex.apartment-filters');
                        if (!$scrollTarget.length) {
                            $scrollTarget = $('.filters.apartment-filters');
                        }
                        // Если не найдено, скроллим к результатам
                        if (!$scrollTarget.length) {
                            if (isKvartiryPage) {
                                $scrollTarget = $('.offers-row.offers-table.apartment-row');
                            } else {
                                $scrollTarget = $('#filtered-properties-section');
                            }
                        }
                        
                        if ($scrollTarget.length > 0) {
                            const offset = $scrollTarget.offset();
                            if (offset && offset.top !== undefined) {
                                // Если это фильтры, используем отступ 150px, иначе 100px
                                const isFilters = $scrollTarget.hasClass('filters');
                                const scrollOffset = isFilters ? 150 : 100;
                                $('html, body').animate({
                                    scrollTop: offset.top - scrollOffset
                                }, 500);
                            }
                        }
                        
                        // Инициализируем функциональность фильтров
                        initHomeFilterControls();
                        
                        // Важно: НЕ переинициализируем селекты формы фильтра после AJAX,
                        // так как они не обновляются и их обработчики должны оставаться активными
                        // Переинициализируем только селекты в секции результатов (если они есть)
                        const $resultsSection = $('#filtered-properties-section');
                        if ($resultsSection.length > 0) {
                            // Инициализируем только селекты в секции результатов
                            $resultsSection.find('.custom-select-wrapper').each(function() {
                                // Эти селекты будут инициализированы через initHomeFilterControls
                            });
                        }
                        
                        // Закрываем только селекты в секции результатов после обновления
                        // НЕ закрываем селекты формы фильтра, чтобы они продолжали работать
                        setTimeout(function() {
                            const $resultsSection = $('#filtered-properties-section');
                            if ($resultsSection.length > 0) {
                                // Закрываем только селекты в секции результатов
                                $resultsSection.find('.custom-select').removeClass('open');
                            }
                            // Также закрываем селекты на странице kvartiry, если они в контейнере результатов
                            if (isKvartiryPage) {
                                $('.offers-row.offers-table.apartment-row').closest('.apartments-page, section').find('.custom-select').removeClass('open');
                            }
                        }, 100);
                    }
                } else {
                    console.error('Error in response:', response);
                    const errorMsg = response.data && response.data.message ? response.data.message : 'Неизвестная ошибка';
                    console.error('Error message:', errorMsg);
                    alert('Ошибка поиска: ' + errorMsg);
                    // При ошибке обновляем счетчик
                    updateCount();
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error XHR:', xhr);
                console.error('AJAX Error Status:', status);
                console.error('AJAX Error:', error);
                console.error('Response Text:', xhr.responseText);
                alert('Произошла ошибка при поиске. Попробуйте позже.');
                // При ошибке обновляем счетчик
                updateCount();
            },
            complete: function() {
                // Восстанавливаем количество или обновляем счетчик
                if (totalCount !== null) {
                    $('.filtr-btn-view').text('Показать ' + totalCount + ' предложений').prop('disabled', false);
                    // Сбрасываем флаг через небольшую задержку, чтобы предотвратить случайные обновления
                    setTimeout(function() {
                        formSubmissionInProgress = false;
                        console.log('Form submission flag cleared');
                    }, 1000);
                } else {
                    // Если totalCount не был установлен (ошибка), просто включаем кнопку и обновляем счетчик
                    formSubmissionInProgress = false;
                    $('.filtr-btn-view').prop('disabled', false);
                    updateCount();
                }
            }
        });
    });

    // Обработчик кнопки Показать еще (делегирование)
    $(document).on('click', '#offers-load-more', function() {
        const $btn = $(this);
        const currentPage = parseInt($btn.data('page'), 10) || 1;
        const maxPages = parseInt($btn.data('max'), 10) || 1;
        const nextPage = currentPage + 1;

        if (!nedv_ajax || !nedv_ajax.ajax_url) return;
        if (nextPage > maxPages) return;

        const rooms = $('#rooms').val() || [];
        const roomsValue = Array.isArray(rooms) ? rooms : (rooms ? [rooms] : []);
        
        const formData = {
            property_type: $('#property_type').val() || '',
            rooms: roomsValue,
            area_from: cleanNumericValue($('#area_from').val()),
            area_to: cleanNumericValue($('#area_to').val()),
            finishing: $('#finishing').val() || '',
            price_from: cleanNumericValue($('#price_from').val()),
            price_to: cleanNumericValue($('#price_to').val()),
            search: $('input[name="search"]').val() || '',
            action: 'nedv_filter_properties',
            nonce: nedv_ajax.nonce,
            per_page: 6,
            page: nextPage
        };

        $btn.prop('disabled', true).text('Загрузка...');

        $.ajax({
            url: nedv_ajax.ajax_url,
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success && response.data && response.data.html) {
                    $('#filtered-properties-section .offers-row').append(response.data.html);
                    
                    // Инициализируем избранное для новых карточек
                    if (typeof initializeFavoriteButtonsInNewCards === 'function') {
                        initializeFavoriteButtonsInNewCards();
                    }
                    
                    // Скрываем пустые old-price элементы
                    if (typeof hideEmptyOldPrices === 'function') {
                        hideEmptyOldPrices();
                    }
                    
                    // Обновляем кнопку
                    if (response.data.page < response.data.max_pages) {
                        $btn.data('page', response.data.page);
                        $btn.prop('disabled', false).text('Показать еще');
                    } else {
                        $btn.closest('.offers-more').remove();
                    }
                    
                    // Обновляем счетчик после добавления новых карточек
                    updateHomeFilterCount();
                } else {
                    $btn.closest('.offers-more').remove();
                }
            },
            error: function() {
                $btn.prop('disabled', false).text('Показать еще');
            }
        });
    });
    
    // Обновление счетчика при изменении селектов
    $('.filters select').on('change', function() {
        updateCount();
    });
    
    // Обновление счетчика при изменении полей ввода
    $('.filters input[type="text"]').on('input', function() {
        updateCount();
    });
    
    // Валидация и форматирование чисел в полях ввода (только цифры)
    $('input[name="price_from"], input[name="price_to"], input[name="area_from"], input[name="area_to"]').on('input', function() {
        let value = $(this).val();
        // Удаляем все нецифровые символы (включая пробелы от форматирования)
        let digitsOnly = value.replace(/\D/g, '');
        
        // Если поле пустое, оставляем его пустым
        if (digitsOnly === '') {
            $(this).val('');
            return;
        }
        
        // Форматируем число с пробелами
        const formatted = parseInt(digitsOnly).toLocaleString('ru-RU');
        
        // Если значение изменилось (были буквы или нужно переформатировать), обновляем
        if (value !== formatted) {
            // Сохраняем позицию курсора
            const cursorPos = this.selectionStart;
            const oldLength = value.length;
            
            // Устанавливаем отформатированное значение
            $(this).val(formatted);
            
            // Восстанавливаем позицию курсора (приблизительно)
            const newLength = formatted.length;
            const diff = newLength - oldLength;
            const newCursorPos = Math.max(0, Math.min(cursorPos + diff, newLength));
            this.setSelectionRange(newCursorPos, newCursorPos);
        }
    });
    
    // Дополнительная защита: блокируем ввод нецифровых символов через keypress
    $('input[name="price_from"], input[name="price_to"], input[name="area_from"], input[name="area_to"]').on('keypress', function(e) {
        // Разрешаем: цифры (0-9) и служебные клавиши
        const charCode = e.which || e.keyCode;
        const char = String.fromCharCode(charCode);
        
        // Разрешаем служебные клавиши: Backspace (8), Tab (9), Enter (13), Escape (27), Delete (46), стрелки (37-40)
        const allowedKeys = [8, 9, 13, 27, 37, 38, 39, 40, 46];
        
        // Если это не цифра и не разрешенная служебная клавиша - блокируем
        if (!/[0-9]/.test(char) && allowedKeys.indexOf(charCode) === -1) {
            e.preventDefault();
            return false;
        }
    });
    
    // Блокируем вставку нецифровых символов через paste
    $('input[name="price_from"], input[name="price_to"], input[name="area_from"], input[name="area_to"]').on('paste', function(e) {
        e.preventDefault();
        const pastedText = (e.originalEvent || e).clipboardData.getData('text/plain');
        // Оставляем только цифры из вставленного текста
        const digitsOnly = pastedText.replace(/\D/g, '');
        if (digitsOnly) {
            const formatted = parseInt(digitsOnly).toLocaleString('ru-RU');
            $(this).val(formatted);
            updateCount();
        }
    });
    
    // Предотвращаем стандартную HTML5 валидацию для числовых полей
    $('input[name="price_from"], input[name="price_to"], input[name="area_from"], input[name="area_to"]').on('invalid', function(e) {
        e.preventDefault();
        // Убираем стандартное сообщение валидации
        this.setCustomValidity('');
    });
    
    // Очищаем сообщение валидации при вводе
    $('input[name="price_from"], input[name="price_to"], input[name="area_from"], input[name="area_to"]').on('input', function() {
        this.setCustomValidity('');
    });
    
    // Обработчик удаления тегов (делегирование на уровне документа как резервный вариант)
    // Используем более высокий приоритет через прямое делегирование
    $(document).on('click.removeTag', '.custom-select-multiple .tag-remove', function(e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        
        const $removeBtn = $(this);
        const $tag = $removeBtn.closest('.custom-selected-tag');
        const $wrapper = $tag.closest('.custom-select-wrapper');
        const $select = $wrapper.find('select');
        const $customOptions = $wrapper.find('.custom-option');
        const $customSelect = $wrapper.find('.custom-select');
        const $selectedTags = $customSelect.find('.custom-selected-tags');
        const $trigger = $customSelect.find('.custom-select__trigger');
        const value = $tag.data('value');
        
        console.log('Document-level handler: Removing tag with value:', value);
        
        // Убираем из выбранных
        const selectedValues = $select.val() || [];
        const index = selectedValues.indexOf(value);
        if (index > -1) {
            selectedValues.splice(index, 1);
            $select.val(selectedValues);
            
            // Убираем класс selected с опции
            $customOptions.filter('[data-value="' + value + '"]').removeClass('selected');
            
            // Обновляем отображение - пересоздаем все теги
            $selectedTags.empty();
            
            if (selectedValues.length === 0) {
                $trigger.text('Выберите...').show();
                $selectedTags.hide();
            } else {
                $trigger.hide();
                $selectedTags.show();
                
                // Создаем теги для каждого выбранного элемента
                selectedValues.forEach(function(val) {
                    const $option = $customOptions.filter('[data-value="' + val + '"]');
                    const text = $option.find('.custom-option-text').text() || $option.text();
                    
                    const $newTag = $('<span>', {
                        class: 'custom-selected-tag',
                        'data-value': val,
                        html: '<span class="tag-text">' + text + '</span><span class="tag-remove">×</span>'
                    });
                    
                    // Добавляем обработчик удаления к новому тегу
                    const removeHandler = function(ev) {
                        ev.preventDefault();
                        ev.stopPropagation();
                        ev.stopImmediatePropagation();
                        
                        const $tagEl = $(this).closest('.custom-selected-tag');
                        const tagVal = $tagEl.data('value');
                        const currentVals = $select.val() || [];
                        const idx = currentVals.indexOf(tagVal);
                        if (idx > -1) {
                            currentVals.splice(idx, 1);
                            $select.val(currentVals);
                            $customOptions.filter('[data-value="' + tagVal + '"]').removeClass('selected');
                            
                            // Пересоздаем все теги
                            $selectedTags.empty();
                            if (currentVals.length === 0) {
                                $trigger.text('Выберите...').show();
                                $selectedTags.hide();
                            } else {
                                $trigger.hide();
                                $selectedTags.show();
                                currentVals.forEach(function(v) {
                                    const $opt = $customOptions.filter('[data-value="' + v + '"]');
                                    const txt = $opt.find('.custom-option-text').text() || $opt.text();
                                    const $t = $('<span>', {
                                        class: 'custom-selected-tag',
                                        'data-value': v,
                                        html: '<span class="tag-text">' + txt + '</span><span class="tag-remove">×</span>'
                                    });
                                    $t.find('.tag-remove').on('click.removeTag', removeHandler);
                                    $selectedTags.append($t);
                                });
                            }
                            
                            $select.trigger('change');
                            updateCount();
                        }
                        return false;
                    };
                    $newTag.find('.tag-remove').on('click.removeTag', removeHandler);
                    
                    $selectedTags.append($newTag);
                });
            }
            
            // Триггерим событие изменения
            $select.trigger('change');
            
            // Обновляем счетчик
            updateCount();
        }
        
        return false;
    });
    
    // Клик вне селекта закрывает его
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.custom-select-wrapper').length) {
            $('.custom-select').removeClass('open');
        }
    });
    
    // Закрытие множественного селекта при клике на триггер/теги еще раз (если открыт)
    $(document).on('click', '.custom-select-multiple .custom-select__trigger, .custom-select-multiple .custom-selected-tags', function(e) {
        // Не закрываем при клике на кнопку удаления тега
        if ($(e.target).hasClass('tag-remove') || $(e.target).closest('.tag-remove').length) {
            return;
        }
        
        const $element = $(this);
        const $customSelect = $element.closest('.custom-select');
        if ($customSelect.hasClass('open')) {
            // Если открыт, закрываем при повторном клике
            setTimeout(function() {
                $customSelect.removeClass('open');
            }, 100);
        }
    });
    
    // Обработчик кликов по тегам быстрого поиска
    $(document).on('click', '.quick-search-tag', function(e) {
        e.preventDefault();
        
        const $tag = $(this);
        const filterType = $tag.data('filter-type');
        const filterValue = $tag.data('filter-value');
        const filterField = $tag.data('filter-field');
        
        if (!filterType || !filterValue) {
            console.warn('Quick search tag: missing filter data', {
                filterType: filterType,
                filterValue: filterValue,
                filterField: filterField
            });
            return;
        }
        
        // Применяем фильтр в зависимости от типа
        if (filterType === 'property_type') {
            const $select = $('#property_type');
            const $customSelect = $select.closest('.custom-select-wrapper').find('.custom-select');
            
            // Устанавливаем значение в нативный select
            $select.val(filterValue).trigger('change');
            
            // Обновляем кастомный селект
            const $customOptions = $customSelect.find('.custom-option');
            $customOptions.removeClass('selected');
            $customOptions.filter('[data-value="' + filterValue + '"]').addClass('selected');
            
            // Обновляем текст триггера
            const selectedText = $customOptions.filter('[data-value="' + filterValue + '"]').text();
            if (selectedText) {
                $customSelect.find('.custom-select__trigger').text(selectedText);
            }
            
            // Закрываем селект если открыт
            $customSelect.removeClass('open');
        } else if (filterType === 'rooms') {
            const $select = $('#rooms');
            const $wrapper = $select.closest('.custom-select-wrapper');
            const isMultiple = $wrapper.hasClass('custom-select-multiple') || $select.prop('multiple');
            
            if (isMultiple) {
                // Множественный выбор
                const currentValues = $select.val() || [];
                const valuesArray = Array.isArray(currentValues) ? currentValues : (currentValues ? [currentValues] : []);
                const normalizedValue = String(filterValue);
                
                // Добавляем значение если его еще нет
                if (valuesArray.indexOf(normalizedValue) === -1 && valuesArray.map(v => String(v)).indexOf(normalizedValue) === -1) {
                    valuesArray.push(normalizedValue);
                    $select.val(valuesArray);
                    
                    // Обновляем кастомный селект
                    const $customSelect = $wrapper.find('.custom-select');
                    const $customOptions = $customSelect.find('.custom-option');
                    $customOptions.filter('[data-value="' + normalizedValue + '"]').addClass('selected');
                    
                    // Обновляем отображение тегов для множественного выбора
                    const $selectedTags = $customSelect.find('.custom-selected-tags');
                    const $trigger = $customSelect.find('.custom-select__trigger');
                    
                    $selectedTags.empty();
                    if (valuesArray.length === 0) {
                        $trigger.text('Выберите...').show();
                        $selectedTags.hide();
                    } else {
                        $trigger.hide();
                        $selectedTags.show();
                        
                        valuesArray.forEach(function(val) {
                            const normalizedVal = String(val);
                            const $option = $customOptions.filter('[data-value="' + normalizedVal + '"]');
                            const text = $option.find('.custom-option-text').text() || $option.text();
                            
                            const $tagEl = $('<span>', {
                                class: 'custom-selected-tag',
                                'data-value': normalizedVal,
                                html: '<span class="tag-text">' + text + '</span><span class="tag-remove">×</span>'
                            });
                            
                            $selectedTags.append($tagEl);
                        });
                    }
                }
            } else {
                // Одиночный выбор
                $select.val(filterValue).trigger('change');
                
                const $customSelect = $wrapper.find('.custom-select');
                const $customOptions = $customSelect.find('.custom-option');
                $customOptions.removeClass('selected');
                $customOptions.filter('[data-value="' + filterValue + '"]').addClass('selected');
                
                const selectedText = $customOptions.filter('[data-value="' + filterValue + '"]').text();
                if (selectedText) {
                    $customSelect.find('.custom-select__trigger').text(selectedText);
                }
                $customSelect.removeClass('open');
            }
            
            // Триггерим событие изменения
            $select.trigger('change');
        } else if (filterType === 'finishing') {
            const $select = $('#finishing');
            const $customSelect = $select.closest('.custom-select-wrapper').find('.custom-select');
            
            $select.val(filterValue).trigger('change');
            
            // Обновляем кастомный селект
            const $customOptions = $customSelect.find('.custom-option');
            $customOptions.removeClass('selected');
            $customOptions.filter('[data-value="' + filterValue + '"]').addClass('selected');
            
            const selectedText = $customOptions.filter('[data-value="' + filterValue + '"]').text();
            if (selectedText) {
                $customSelect.find('.custom-select__trigger').text(selectedText);
            }
            
            $customSelect.removeClass('open');
        } else if (filterType === 'search') {
            // Устанавливаем значение в поле поиска
            const $searchInput = $('input[name="search"]');
            if ($searchInput.length) {
                $searchInput.val(filterValue);
            }
        }
        
        // Обновляем счетчик
        updateCount();
        
        // Применяем фильтр и показываем результаты
        applyFilterAndShowResults();
        
        // Добавляем визуальную обратную связь
        $tag.addClass('active');
        setTimeout(function() {
            $tag.removeClass('active');
        }, 300);
    });
    
    // Поддержка клавиатуры для тегов быстрого поиска
    $(document).on('keydown', '.quick-search-tag', function(e) {
        if (e.which === 13 || e.which === 32) { // Enter или Space
            e.preventDefault();
            $(this).trigger('click');
        }
    });
    
    // Функции для работы с видом и сортировкой результатов
    function updateHomeFilterCount() {
        const $row = $('#home-filter-row');
        if (!$row.length) return;
        const count = $row.find('.offer-item').length;
        const $countEl = $('#home-filter-count');
        if ($countEl.length) {
            $countEl.text(count);
        }
    }
    
    function setHomeFilterView(mode) {
        const $row = $('#home-filter-row');
        if (!$row.length) return;
        if (mode === 'list') {
            $row.removeClass('offers-table').addClass('offers-list');
        } else {
            $row.addClass('offers-table').removeClass('offers-list');
        }
    }
    
    function sortHomeFilterCards(mode) {
        const $row = $('#home-filter-row');
        if (!$row.length) return;
        const $cards = $row.find('.offer-item');
        if (!$cards.length) return;
        
        const getNum = function(v) {
            v = Number(v || 0);
            return isNaN(v) ? 0 : v;
        };
        
        const cardsArray = $cards.toArray();
        let sorted = cardsArray.slice();
        
        if (mode === 'price_asc') {
            sorted.sort(function(a, b) {
                return getNum($(a).data('price')) - getNum($(b).data('price'));
            });
        } else if (mode === 'price_desc') {
            sorted.sort(function(a, b) {
                return getNum($(b).data('price')) - getNum($(a).data('price'));
            });
        } else if (mode === 'area_desc') {
            sorted.sort(function(a, b) {
                return getNum($(b).data('area')) - getNum($(a).data('area'));
            });
        } else if (mode === 'newest') {
            sorted.sort(function(a, b) {
                return getNum($(b).data('date')) - getNum($(a).data('date'));
            });
        } else if (mode === 'oldest') {
            sorted.sort(function(a, b) {
                return getNum($(a).data('date')) - getNum($(b).data('date'));
            });
        } else {
            return; // default - не сортируем
        }
        
        // Перемещаем карточки в новом порядке
        sorted.forEach(function(card) {
            $row.append(card);
        });
    }
    
    function initHomeFilterControls() {
        // Обработчик переключения вида (плиткой/списком)
        $(document).off('click', '.filter-btn-group .filter-btn').on('click', '.filter-btn-group .filter-btn', function(e) {
            e.preventDefault();
            const $btn = $(this);
            const $group = $btn.closest('.filter-btn-group');
            
            // Убираем active со всех кнопок
            $group.find('.filter-btn').removeClass('active');
            // Добавляем active к текущей
            $btn.addClass('active');
            
            const view = $btn.data('view');
            const action = $btn.data('action');
            
            if (view) {
                setHomeFilterView(view);
            } else if (action === 'map') {
                // Обработка кнопки "Показать на карте"
                const mapUrl = $('.filtr-view').attr('href') || home_url('/poisk-kvartir/');
                if (mapUrl) {
                    window.location.href = mapUrl;
                }
            }
        });
        
        // Обработчик сортировки через нативный select
        $(document).off('change', '#home-filter-sorting').on('change', '#home-filter-sorting', function() {
            const sortMode = $(this).val();
            sortHomeFilterCards(sortMode);
        });
        
        // Инициализируем кастомный селект для сортировки
        const $sortSelect = $('#home-filter-sorting');
        if ($sortSelect.length) {
            const $sortWrapper = $sortSelect.closest('.custom-select-wrapper');
            if ($sortWrapper.length) {
                // Инициализируем только селект сортировки в секции результатов
                // НЕ переинициализируем селекты формы фильтра
                initCustomSelects('#filtered-properties-section');
            }
        }
        
        // Обновляем счетчик
        updateHomeFilterCount();
    }
    
    // Функция для прокрутки к фильтрам
    function scrollToFilters() {
        // Ищем блок фильтров - приоритет: .filters.flex.apartment-filters, затем .filters.apartment-filters
        let $filters = $('.filters.flex.apartment-filters');
        if (!$filters.length) {
            $filters = $('.filters.apartment-filters');
        }
        // Если не найдено, ищем на странице результатов
        if (!$filters.length) {
            $filters = $('#filtered-properties-section .filters.flex.apartment-filters, #filtered-properties-section .filters.apartment-filters');
        }
        
        if ($filters.length > 0) {
            const offset = $filters.offset();
            if (offset) {
                const scrollTop = offset.top - 150; // Отступ сверху 150px
                $('html, body').animate({
                    scrollTop: scrollTop
                }, 500); // Плавная прокрутка за 500ms
            }
        }
    }
    
    // Функция для применения фильтра и показа результатов
    function applyFilterAndShowResults() {
        // Триггерим submit формы фильтра, чтобы применить фильтр и показать результаты
        const $form = $('.filters');
        if ($form.length) {
            $form.trigger('submit');
        }
    }
    
    // Инициализация при загрузке
    initCustomSelects();
    
    // Обновляем счетчик при загрузке страницы
    updateCount();
    
    // Инициализируем функциональность фильтров, если секция уже есть на странице
    if ($('#filtered-properties-section').length) {
        initHomeFilterControls();
    }
});
