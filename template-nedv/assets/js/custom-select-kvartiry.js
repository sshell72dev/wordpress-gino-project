/**
 * Custom Select Module for Apartments
 * Handles custom dropdown functionality for apartment filters
 */

window.NedvCustomSelectKvartiry = window.NedvCustomSelectKvartiry || {};

(function ($) {
    'use strict';
    
    // Инициализация
    window.NedvCustomSelectKvartiry.init = function () {
        console.log('[NedvCustomSelectKvartiry] Инициализация модуля...');

        // СНАЧАЛА закрываем все селекты, чтобы убедиться, что они закрыты
        $('.filters.kvartiry-filters .custom-select').removeClass('open');
        console.log('[NedvCustomSelectKvartiry] Все селекты закрыты при инициализации модуля');

        // Создаем кастомные селекты сразу при загрузке (даже без данных)
        var selectors = '.filters.kvartiry-filters #kvartiry-property_type, .filters.kvartiry-filters #kvartiry-rooms, .filters.kvartiry-filters #kvartiry-finishing';
        console.log('[NedvCustomSelectKvartiry] Ищем селекты по селектору:', selectors);

        var foundSelects = $(selectors);
        console.log('[NedvCustomSelectKvartiry] Найдено селектов:', foundSelects.length);

        foundSelects.each(function (index) {
            var $select = $(this);
            console.log('[NedvCustomSelectKvartiry] Обрабатываем селект', index + 1, 'из', foundSelects.length, ':', $select.attr('id'));
            console.log('[NedvCustomSelectKvartiry] Селект имеет parent с классом custom-select-wrapper:', $select.parent().hasClass('custom-select-wrapper'));

            // Проверяем, не создан ли уже кастомный селект
            if (!$select.parent().hasClass('custom-select-wrapper')) {
                console.log('[NedvCustomSelectKvartiry] Создаем кастомный селект для:', $select.attr('id'));
            createCustomSelect($select);
            } else {
                console.log('[NedvCustomSelectKvartiry] Кастомный селект уже существует для:', $select.attr('id'));
            }
        });
        
        // Инициализируем кастомные селекты при загрузке
        setTimeout(function () {
            initCustomSelects();
        }, 100);
        
        // Слушаем события обновления от других модулей
        $(document).on('updateCustomSelectsKvartiry', function () {
            updateAllCustomSelects();
        });
        
        $(document).on('filterDataLoadedKvartiry', function (event, filterData) {
            populateFilterOptions(filterData);
        });

        console.log('[NedvCustomSelectKvartiry] Модуль инициализирован');
    };
    
    function createCustomSelect($select) {
        console.log('[createCustomSelect] ========== НАЧАЛО СОЗДАНИЯ ==========');
        console.log('[createCustomSelect] Select ID:', $select.attr('id'));
        console.log('[createCustomSelect] Select element:', $select[0]);
        console.log('[createCustomSelect] Select has multiple:', $select.prop('multiple'));
        console.log('[createCustomSelect] Select HTML:', $select[0] ? $select[0].outerHTML.substring(0, 300) : 'N/A');

        // Проверяем, что кастомный селект еще не создан
        if ($select.parent().hasClass('custom-select-wrapper')) {
            console.log('[createCustomSelect] Кастомный селект уже создан, выходим');
            return;
        }
        
        // Проверяем, что это селект фильтров квартир
        if (!$select.closest('.filters.kvartiry-filters').length && !$select.closest('.filters.property-filters').length) {
            console.log('[createCustomSelect] Пропускаем создание кастомного селекта - не в фильтрах квартир:', $select.attr('id'));
            return;
        }
        
        console.log('[createCustomSelect] Создаем кастомный селект квартир для:', $select.attr('id'));
        
        // Создаем обертку
        var $wrapper = $('<div class="custom-select-wrapper"></div>');
        $select.before($wrapper);
        $wrapper.append($select);
        console.log('[createCustomSelect] Обертка создана');
        
        // Создаем кастомный селект
        var $customSelect = $('<div class="custom-select"></div>');

        // Проверяем, является ли это множественным выбором
        var selectMultiple = $select.prop('multiple');
        var wrapperHasClass = $wrapper.hasClass('custom-select-multiple');
        var isMultiple = wrapperHasClass || selectMultiple;
        console.log('[createCustomSelect] Проверка множественного выбора:');
        console.log('  - select.prop("multiple"):', selectMultiple);
        console.log('  - wrapper.hasClass("custom-select-multiple"):', wrapperHasClass);
        console.log('  - isMultiple (результат):', isMultiple);
        
        // Создаем триггер
        var $trigger = $('<div class="custom-select__trigger"></div>');
        if (isMultiple) {
            $trigger.text('Выберите...');
        } else {
            $trigger.text($select.find('option:selected').text() || 'Выберите...');
        }

        // Создаем контейнер для тегов (для множественного выбора)
        var $selectedTags = $('<div class="custom-selected-tags" style="display: none;"></div>');
        console.log('[createCustomSelect] Контейнер для тегов создан, isMultiple:', isMultiple);
        
        // Создаем список опций
        var $optionsList = $('<div class="custom-options"></div>');
        
        // Добавляем опции
        var optionsCount = 0;
        var selectedCount = 0;
        $select.find('option').each(function () {
            var $option = $(this);
            var $customOption = $('<div class="custom-option"></div>')
                .attr('data-value', $option.val());

            var $optionText = $('<span class="custom-option-text"></span>').text($option.text());
            $customOption.append($optionText);
            
            if ($option.is(':selected')) {
                $customOption.addClass('selected');
                selectedCount++;
                console.log('[createCustomSelect] Опция выбрана:', $option.val(), '-', $option.text());
            }
            
            $optionsList.append($customOption);
            optionsCount++;
        });
        console.log('[createCustomSelect] Опций создано:', optionsCount, 'Выбрано:', selectedCount);
        
        // Собираем структуру
        $customSelect.append($trigger);
        if (isMultiple) {
            console.log('[createCustomSelect] Добавляем контейнер тегов (множественный выбор)');
            $customSelect.append($selectedTags);
        } else {
            console.log('[createCustomSelect] НЕ добавляем контейнер тегов (обычный выбор)');
        }
        $customSelect.append($optionsList);
        $wrapper.append($customSelect);
        
        console.log('[createCustomSelect] Кастомный селект квартир создан для:', $select.attr('id'));
        console.log('[createCustomSelect] Структура создана, проверяем наличие элементов:');
        console.log('  - $selectedTags:', $customSelect.find('.custom-selected-tags').length);
        console.log('  - $optionsList:', $customSelect.find('.custom-options').length);
        console.log('[createCustomSelect] ========== КОНЕЦ СОЗДАНИЯ ==========');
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
        // Проверяем, что селект передан и является jQuery объектом
        if (!$select || !$select.length || !$select.jquery) {
            console.warn('[updateCustomSelectAfterPopulate] ОШИБКА: селект не передан или не является jQuery объектом:', $select);
            return;
        }
        
        console.log('[updateCustomSelectAfterPopulate] ========== НАЧАЛО ==========');
        console.log('[updateCustomSelectAfterPopulate] Обновляем кастомный селект квартир для:', $select.attr('id'));
        console.log('[updateCustomSelectAfterPopulate] Select element:', $select[0]);
        console.log('[updateCustomSelectAfterPopulate] Select HTML:', $select[0] ? $select[0].outerHTML.substring(0, 200) : 'N/A');
        
        // Обновляем кастомный селект после заполнения опций
        var $wrapper = $select.closest('.custom-select-wrapper');
        console.log('[updateCustomSelectAfterPopulate] Wrapper found:', $wrapper.length, 'Wrapper classes:', $wrapper.attr('class'));

        var $customSelect = $select.siblings('.custom-select');
        if ($customSelect.length === 0) {
            $customSelect = $wrapper.find('.custom-select');
        }
        console.log('[updateCustomSelectAfterPopulate] Custom select found:', $customSelect.length);

        // Проверяем множественный выбор - сначала проверяем атрибут multiple на select, потом класс на wrapper
        var selectMultiple = $select.prop('multiple');
        var wrapperHasClass = $wrapper.hasClass('custom-select-multiple');
        var isMultiple = selectMultiple || wrapperHasClass;
        console.log('[updateCustomSelectAfterPopulate] Проверка множественного выбора:');
        console.log('  - select.prop("multiple"):', selectMultiple);
        console.log('  - wrapper.hasClass("custom-select-multiple"):', wrapperHasClass);
        console.log('  - isMultiple (результат):', isMultiple);

        var $selectedTags = $customSelect.find('.custom-selected-tags');
        var $customOptions = $customSelect.find('.custom-options');

        console.log('[updateCustomSelectAfterPopulate] Элементы найдены:');
        console.log('  - $selectedTags:', $selectedTags.length);
        console.log('  - $customOptions:', $customOptions.length);

        // Проверяем текущие значения
        var currentValues = $select.val() || [];
        console.log('[updateCustomSelectAfterPopulate] Текущие значения select:', currentValues);
        console.log('[updateCustomSelectAfterPopulate] Тип значений:', Array.isArray(currentValues) ? 'Array' : typeof currentValues);

        // Функция для обновления отображения выбранных элементов (для множественного выбора)
        function updateMultipleDisplay(valuesToUse) {
            console.log('[updateMultipleDisplay] ========== ВЫЗОВ ==========');
            console.log('[updateMultipleDisplay] isMultiple:', isMultiple);
            console.log('[updateMultipleDisplay] valuesToUse:', valuesToUse);

            if (!isMultiple) {
                console.log('[updateMultipleDisplay] НЕ множественный выбор, выходим');
                return;
            }

            var selectedValues = valuesToUse !== undefined ? valuesToUse : ($select.val() || []);
            console.log('[updateMultipleDisplay] selectedValues (до нормализации):', selectedValues);
            console.log('[updateMultipleDisplay] Тип selectedValues:', Array.isArray(selectedValues) ? 'Array' : typeof selectedValues);

            var normalizedValues = Array.isArray(selectedValues) ? selectedValues.map(function (v) { return String(v); }) : [];
            console.log('[updateMultipleDisplay] normalizedValues (после нормализации):', normalizedValues);

            $selectedTags.empty();
            console.log('[updateMultipleDisplay] Контейнер тегов очищен');

            if (normalizedValues.length === 0) {
                console.log('[updateMultipleDisplay] Нет выбранных значений, показываем триггер');
                $customSelect.find('.custom-select__trigger').text('Выберите...').show();
                $selectedTags.hide();
            } else {
                console.log('[updateMultipleDisplay] Есть выбранные значения:', normalizedValues.length);
                $customSelect.find('.custom-select__trigger').hide();
                $selectedTags.show();

                normalizedValues.forEach(function (value, index) {
                    console.log('[updateMultipleDisplay] Обрабатываем значение', index + 1, 'из', normalizedValues.length, ':', value);

                    var $option = $customOptions.find('.custom-option[data-value="' + value + '"]');
                    console.log('[updateMultipleDisplay] Опция найдена (как строка):', $option.length);

                    if ($option.length === 0) {
                        $option = $customOptions.find('.custom-option[data-value="' + parseInt(value) + '"]');
                        console.log('[updateMultipleDisplay] Опция найдена (как число):', $option.length);
                    }

                    var text = $option.length > 0 ? ($option.find('.custom-option-text').text() || $option.text()) : value;
                    console.log('[updateMultipleDisplay] Текст для тега:', text);

                    var $tag = $('<span>', {
                        class: 'custom-selected-tag',
                        'data-value': value,
                        html: '<span class="tag-text">' + text + '</span><span class="tag-remove">×</span>'
                    });

                    console.log('[updateMultipleDisplay] Тег создан:', $tag[0]);
                    $selectedTags.append($tag);
                    console.log('[updateMultipleDisplay] Тег добавлен в контейнер');
                });

                console.log('[updateMultipleDisplay] Всего тегов в контейнере:', $selectedTags.find('.custom-selected-tag').length);
            }
            console.log('[updateMultipleDisplay] ========== КОНЕЦ ==========');
        }

        if ($customSelect.length > 0) {
            // Сохраняем текущие значения перед обновлением опций
            var savedValues = $select.val() || [];
            console.log('[updateCustomSelectAfterPopulate] Сохраняем текущие значения перед обновлением опций:', savedValues);
            
            // Обновляем опции
            $customOptions.empty();
            
            console.log('[updateCustomSelectAfterPopulate] Обновляем опции, всего опций в select:', $select.find('option').length);

            $select.find('option').each(function (index) {
                var $option = $(this);
                var $customOption = $('<div class="custom-option"></div>')
                    .attr('data-value', $option.val());

                var $optionText = $('<span class="custom-option-text"></span>').text($option.text().trim());
                $customOption.append($optionText);
                
                if ($option.is(':selected')) {
                    $customOption.addClass('selected');
                    console.log('[updateCustomSelectAfterPopulate] Опция', index + 1, 'выбрана:', $option.val(), '-', $option.text().trim());
                }
                
                $customOptions.append($customOption);
            });
            
            console.log('[updateCustomSelectAfterPopulate] Опций создано:', $customOptions.find('.custom-option').length);

            // Восстанавливаем значения после обновления опций (на случай, если они были потеряны)
            if (isMultiple && Array.isArray(savedValues) && savedValues.length > 0) {
                console.log('[updateCustomSelectAfterPopulate] Восстанавливаем сохраненные значения:', savedValues);
                $select.val(savedValues);
                console.log('[updateCustomSelectAfterPopulate] Значения восстановлены, проверяем:', $select.val());
            }

            // Обновляем отображение для множественного выбора
            if (isMultiple) {
                console.log('[updateCustomSelectAfterPopulate] Инициализируем множественный выбор для:', $select.attr('id'));
                // Используем сохраненные значения или текущие из select
                var valuesToDisplay = (savedValues.length > 0) ? savedValues : ($select.val() || []);
                console.log('[updateCustomSelectAfterPopulate] Значения для отображения:', valuesToDisplay);
                console.log('[updateCustomSelectAfterPopulate] Вызываем updateMultipleDisplay с сохраненными значениями');
                updateMultipleDisplay(valuesToDisplay);
                console.log('[updateCustomSelectAfterPopulate] updateMultipleDisplay() завершен');
            } else {
                console.log('[updateCustomSelectAfterPopulate] Обычный выбор (не множественный)');
                // Обычный выбор
                var selectedText = $select.find('option:selected').text();
                if (!selectedText || selectedText === '') {
                    selectedText = 'Выберите...';
                }
                $customSelect.find('.custom-select__trigger').text(selectedText);
            }

            // Добавляем обработчики событий для новых опций
            $customOptions.find('.custom-option').off('click.customSelectKvartiry').on('click.customSelectKvartiry', function (e) {
                console.log('[Клик на опцию] ========== НАЧАЛО ==========');
                console.log('[Клик на опцию] Событие клика на опцию');
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation(); // Важно! Предотвращаем всплытие к обработчику закрытия
                
                var value = $(this).attr('data-value');
                var text = $(this).find('.custom-option-text').text() || $(this).text();
                console.log('[Клик на опцию] Значение:', value, 'Текст:', text);

                if (isMultiple) {
                    console.log('[Клик на опцию] Множественный выбор');
                    // Множественный выбор
                    var currentValues = $select.val() || [];
                    console.log('[Клик на опцию] Текущие значения:', currentValues);
                    var valuesArray = Array.isArray(currentValues) ? currentValues : (currentValues ? [currentValues] : []);
                    console.log('[Клик на опцию] valuesArray:', valuesArray);
                    var normalizedValue = String(value);
                    console.log('[Клик на опцию] Кликнутое значение:', normalizedValue);
                    var valueIndex = valuesArray.map(function (v) { return String(v); }).indexOf(normalizedValue);
                    console.log('[Клик на опцию] Индекс значения:', valueIndex);

                    if (valueIndex === -1) {
                        // Добавляем значение
                        console.log('[Клик на опцию] Добавляем значение');
                        valuesArray.push(normalizedValue);
                        $(this).addClass('selected');
                    } else {
                        // Удаляем значение
                        console.log('[Клик на опцию] Удаляем значение');
                        valuesArray.splice(valueIndex, 1);
                        $(this).removeClass('selected');
                    }
                    console.log('[Клик на опцию] Новый массив значений:', valuesArray);

                    // НЕ устанавливаем флаг isUpdatingFromProgrammatic для реального клика пользователя
                    // Это позволит обработчику change в filter-kvartiry.js выполнить фильтрацию
                    console.log('[Клик на опцию] Устанавливаем значения в select');
                    $select.val(valuesArray);
                    console.log('[Клик на опцию] Значения установлены, проверяем:', $select.val());

                    console.log('[Клик на опцию] Вызываем updateMultipleDisplay');
                    updateMultipleDisplay(valuesArray);
                    console.log('[Клик на опцию] updateMultipleDisplay завершен');
                    
                    // Триггерим change событие - это реальный выбор пользователя, нужно применить фильтр
                    console.log('[Клик на опцию] Триггерим change для множественного выбора');
                    $select.trigger('change');
                    
                    console.log('[Клик на опцию] ========== КОНЕЦ ==========');
                } else {
                    // Обычный выбор
                    // НЕ устанавливаем флаг isUpdatingFromProgrammatic для реального клика пользователя
                    // Это позволит обработчику change в filter-kvartiry.js выполнить фильтрацию
                    $select.val(value);
                    
                    // Обновляем отображение
                    $customSelect.find('.custom-select__trigger').text(text);
                    $customOptions.find('.custom-option').removeClass('selected');
                    $(this).addClass('selected');
                    $customSelect.removeClass('open');
                    
                    // Триггерим change событие - это реальный выбор пользователя, нужно применить фильтр
                    console.log('[Клик на опцию] Триггерим change для обычного выбора');
                    $select.trigger('change');
                }
                
                // Обновляем текущие фильтры (change событие уже триггернуто, фильтрация произойдет автоматически)
                if (window.NedvFilterKvartiry && window.NedvFilterKvartiry.updateCurrentFilters) {
                    window.NedvFilterKvartiry.updateCurrentFilters();
                }
            });

            // Обработчик удаления тегов для множественного выбора
            if (isMultiple) {
                // Обработчик удаления тегов (регистрируем ПЕРВЫМ)
                $selectedTags.off('click.removeTag', '.tag-remove').on('click.removeTag', '.tag-remove', function (e) {
                e.preventDefault();
                e.stopPropagation();
                    e.stopImmediatePropagation();

                    var $tag = $(this).closest('.custom-selected-tag');
                    var value = $tag.attr('data-value');

                    var currentValues = $select.val() || [];
                    var valuesArray = Array.isArray(currentValues) ? currentValues : (currentValues ? [currentValues] : []);
                    var normalizedValue = String(value);
                    var valueIndex = valuesArray.map(function (v) { return String(v); }).indexOf(normalizedValue);

                    if (valueIndex !== -1) {
                        valuesArray.splice(valueIndex, 1);
                        // НЕ устанавливаем флаг isUpdatingFromProgrammatic для реального клика пользователя
                        // Это позволит обработчику change в filter-kvartiry.js выполнить фильтрацию
                        $select.val(valuesArray);
                        // Триггерим change событие - это реальный выбор пользователя, нужно применить фильтр
                        $select.trigger('change');

                        // Убираем класс selected с опции
                        $customOptions.find('.custom-option[data-value="' + value + '"]').removeClass('selected');

                        updateMultipleDisplay(valuesArray);

                        // Обновляем текущие фильтры
                        if (window.NedvFilterKvartiry && window.NedvFilterKvartiry.updateCurrentFilters) {
                            window.NedvFilterKvartiry.updateCurrentFilters();
                        }

                        // НЕ вызываем updateFilterOptionsAndApply при загрузке страницы
                        // Только при реальном изменении пользователем
                        if (window.NedvFilterKvartiry && window.NedvFilterKvartiry.pageLoaded && !window.NedvFilterKvartiry.isUpdatingFromProgrammatic) {
                            if (window.NedvFilterKvartiry && window.NedvFilterKvartiry.updateFilterOptionsAndApply) {
                                window.NedvFilterKvartiry.updateFilterOptionsAndApply();
                            }
                        }
                    }

                    return false;
                });

                // Клик по контейнеру тегов (для открытия селекта, но не на кнопку удаления)
                // Регистрируем ПОСЛЕ обработчика удаления, чтобы он не перехватывал события
                $selectedTags.off('click.openSelect').on('click.openSelect', function (e) {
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
                    var isOpen = $customSelect.hasClass('open');

                    // Закрываем все остальные селекты
                    $('.filters.kvartiry-filters .custom-select, .filters.property-filters .custom-select').not($customSelect).removeClass('open');

                    // Открываем текущий только если он был закрыт
                    if (!isOpen) {
                        $customSelect.addClass('open');
                    }
                });
            }
        }
    }

    function updateCustomSelect($select) {
        // Используем ту же логику, что и updateCustomSelectAfterPopulate
        updateCustomSelectAfterPopulate($select);
    }
    
    function initCustomSelects() {
        console.log('[initCustomSelects] ========== НАЧАЛО ИНИЦИАЛИЗАЦИИ ==========');
        console.log('[initCustomSelects] Инициализируем обработчики событий для кастомных селектов квартир...');
        
        // Проверяем, что кастомные селекты квартир еще не инициализированы
        if (window.filterCustomSelectsKvartiryInitialized) {
            console.log('[initCustomSelects] Кастомные селекты квартир уже инициализированы, пропускаем');
            return;
        }

        // СНАЧАЛА закрываем все селекты, чтобы убедиться, что они закрыты
        $('.filters.kvartiry-filters .custom-select').removeClass('open');
        console.log('[initCustomSelects] Все селекты закрыты при инициализации');

        // Ищем все селекты для квартир
        var allSelects = $('.filters.kvartiry-filters select');
        console.log('[initCustomSelects] Найдено селектов:', allSelects.length);
        allSelects.each(function (index) {
            var $s = $(this);
            console.log('[initCustomSelects] Селект', index + 1, ':', $s.attr('id'), 'в wrapper:', $s.closest('.custom-select-wrapper').length > 0);
        });
        
        // Инициализируем обработчики событий для всех кастомных селектов
        var customSelects = $('.filters.kvartiry-filters .custom-select');
        console.log('[initCustomSelects] Найдено кастомных селектов:', customSelects.length);
        customSelects.each(function () {
            var $customSelect = $(this);
            
            // Убеждаемся, что селект закрыт при инициализации
            $customSelect.removeClass('open');
            var hasOpen = $customSelect.hasClass('open');
            console.log('[initCustomSelects] Селект инициализирован, класс open удален. Имеет класс open:', hasOpen, 'Классы:', $customSelect.attr('class'));
            
            var $trigger = $customSelect.find('.custom-select__trigger');
            
            // Обработчик клика по триггеру
            $trigger.off('click.customSelectKvartiry').on('click.customSelectKvartiry', function (e) {
                console.log('[Клик на триггер] Селект:', $customSelect.closest('.custom-select-wrapper').find('select').attr('id'));
                e.stopPropagation(); // Предотвращаем всплытие к обработчику закрытия
                e.stopImmediatePropagation(); // Важно! Предотвращаем срабатывание других обработчиков

                // Проверяем, открыт ли уже этот селект
                var isOpen = $customSelect.hasClass('open');
                console.log('[Клик на триггер] Селект был открыт:', isOpen);
                
                // Закрываем все остальные селекты
                $('.filters.kvartiry-filters .custom-select').not($customSelect).removeClass('open');

                // Открываем текущий только если он был закрыт
                if (!isOpen) {
                    $customSelect.addClass('open');
                    console.log('[Клик на триггер] Селект открыт, класс open добавлен');
                    console.log('[Клик на триггер] Проверка класса open после добавления:', $customSelect.hasClass('open'));
                } else {
                    $customSelect.removeClass('open');
                    console.log('[Клик на триггер] Селект закрыт');
                }
            });
        });
        
        // Также обновляем все селекты для корректного отображения
        // Это важно для множественного выбора - нужно инициализировать теги
        console.log('[initCustomSelects] Ищем селекты для обновления...');

        // Пробуем разные селекторы
        var selectorsToTry = [
            '#kvartiry-rooms',
            '.filters #kvartiry-rooms',
            '.filters.kvartiry-filters #kvartiry-rooms',
            'select#kvartiry-rooms'
        ];

        var selectsFound = null;
        for (var i = 0; i < selectorsToTry.length; i++) {
            selectsFound = $(selectorsToTry[i]);
            if (selectsFound.length > 0) {
                console.log('[initCustomSelects] Найдено селектов по селектору "' + selectorsToTry[i] + '":', selectsFound.length);
                break;
            }
        }

        if (!selectsFound || selectsFound.length === 0) {
            console.warn('[initCustomSelects] Селект #kvartiry-rooms не найден!');
            console.log('[initCustomSelects] Ищем все селекты с id содержащим "rooms":');
            var allRoomsSelects = $('select[id*="rooms"]');
            console.log('[initCustomSelects] Найдено:', allRoomsSelects.length);
            allRoomsSelects.each(function (i) {
                var $s = $(this);
                console.log('[initCustomSelects] Селект', i + 1, ':', $s.attr('id'), 'в контейнере:', $s.closest('.filters').attr('class'));
            });
        } else {
            selectsFound.each(function (index) {
                var $select = $(this);
                console.log('[initCustomSelects] Обновляем селект', index + 1, ':', $select.attr('id'));
                console.log('[initCustomSelects] Селект находится в:', $select.closest('.filters').attr('class'));
                console.log('[initCustomSelects] Селект в wrapper:', $select.closest('.custom-select-wrapper').length > 0);
                
                // Закрываем селект перед обновлением
                var $customSelect = $select.closest('.custom-select-wrapper').find('.custom-select');
                if ($customSelect.length) {
                    $customSelect.removeClass('open');
                    console.log('[initCustomSelects] Селект закрыт перед обновлением');
                }
                
                updateCustomSelectAfterPopulate($select);
                
                // Закрываем селект после обновления
                if ($customSelect.length) {
                    $customSelect.removeClass('open');
                    console.log('[initCustomSelects] Селект закрыт после обновления');
                }
            });
        }

        // Также обновляем другие селекты
        var otherSelectors = '#kvartiry-property_type, #kvartiry-finishing';
        var otherSelects = $(otherSelectors);
        if (otherSelects.length > 0) {
            console.log('[initCustomSelects] Найдено других селектов:', otherSelects.length);
            otherSelects.each(function (index) {
                var $select = $(this);
                console.log('[initCustomSelects] Обновляем селект', index + 1, ':', $select.attr('id'));
                
                // Закрываем селект перед обновлением
                var $customSelect = $select.closest('.custom-select-wrapper').find('.custom-select');
                if ($customSelect.length) {
                    $customSelect.removeClass('open');
                    console.log('[initCustomSelects] Селект закрыт перед обновлением');
                }
                
                updateCustomSelectAfterPopulate($select);
                
                // Закрываем селект после обновления
                if ($customSelect.length) {
                    $customSelect.removeClass('open');
                    console.log('[initCustomSelects] Селект закрыт после обновления');
                }
            });
        }
        
        // ФИНАЛЬНО закрываем все селекты после всех обновлений
        $('.filters.kvartiry-filters .custom-select').removeClass('open');
        console.log('[initCustomSelects] Все селекты закрыты после всех обновлений');

        console.log('[initCustomSelects] ========== КОНЕЦ ИНИЦИАЛИЗАЦИИ ==========');
        
        // Закрываем все селекты при клике вне их
        // Регистрируем обработчик с более низким приоритетом, чтобы обработчики на триггерах срабатывали первыми
        $(document).off('click.closeCustomSelectKvartiry').on('click.closeCustomSelectKvartiry', function (e) {
            var $target = $(e.target);

            // Проверяем, был ли клик на элементе внутри кастомного селекта
            var isInsideCustomSelect = $target.closest('.custom-select').length > 0 ||
                $target.closest('.custom-select-wrapper').length > 0 ||
                $target.hasClass('custom-option') ||
                $target.hasClass('tag-remove') ||
                $target.closest('.tag-remove').length > 0 ||
                $target.closest('.custom-select__trigger').length > 0 ||
                $target.hasClass('custom-select__trigger') ||
                $target.closest('.custom-selected-tag').length > 0 ||
                $target.closest('.custom-selected-tags').length > 0;

            if (isInsideCustomSelect) {
                console.log('[Закрытие селекта] Клик на элемент внутри селекта, не закрываем. Target:', $target[0], 'Classes:', $target.attr('class'));
                return;
            }

            // Используем задержку, чтобы обработчики на триггерах и опциях успели сработать
            setTimeout(function () {
                // Проверяем еще раз, не был ли это клик внутри селекта (на случай, если структура изменилась)
                var $currentTarget = $(e.target);
                var isStillInside = $currentTarget.closest('.filters.kvartiry-filters .custom-select').length > 0 ||
                    $currentTarget.closest('.custom-select-wrapper').length > 0;

                if (!isStillInside) {
                    $('.filters.kvartiry-filters .custom-select').removeClass('open');
                    console.log('[Закрытие селекта] Закрываем все кастомные селекты квартир при клике вне их');
                }
            }, 200);
        });
        
        // Помечаем как инициализированные
        window.filterCustomSelectsKvartiryInitialized = true;
        console.log('Обработчики событий для кастомных селектов квартир инициализированы');
    }
    
    function updateAllCustomSelects() {
        // Обновляем кастомные селекты квартир
        $('.filters.kvartiry-filters #kvartiry-property_type, .filters.kvartiry-filters #kvartiry-rooms, .filters.kvartiry-filters #kvartiry-finishing').each(function () {
            var $select = $(this);
            // Проверяем, что кастомный селект существует
            if ($select.length && ($select.siblings('.custom-select').length > 0 || $select.closest('.custom-select-wrapper').find('.custom-select').length > 0)) {
                updateCustomSelectAfterPopulate($select);
            }
        });
    }
    
    function formatNumber(number) {
        if (!number || isNaN(number)) return '';
        return parseInt(number).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }
    
    // Публичные методы
    // window.NedvCustomSelectKvartiry.init уже определена выше, не перезаписываем
    window.NedvCustomSelectKvartiry.createCustomSelect = createCustomSelect;
    window.NedvCustomSelectKvartiry.populateSelect = populateSelect;
    window.NedvCustomSelectKvartiry.updateCustomSelect = updateCustomSelect;
    window.NedvCustomSelectKvartiry.updateAllCustomSelects = updateAllCustomSelects;
    window.NedvCustomSelectKvartiry.populateFilterOptions = populateFilterOptions;
    
})(jQuery);
