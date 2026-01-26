/**
 * Фильтр поиска домов на карте (poisk-doma-filter)
 * Объединенный модуль с префиксом poisk-doma-
 */

jQuery(document).ready(function ($) {
    'use strict';

    console.log('[poisk-doma-filter] Script loaded');
    console.log('[poisk-doma-filter] jQuery ready state:', document.readyState);
    console.log('[poisk-doma-filter] Leaflet available:', typeof L !== 'undefined');
    console.log('[poisk-doma-filter] AJAX config:', typeof nedv_poisk_doma_ajax !== 'undefined' ? nedv_poisk_doma_ajax : 'NOT DEFINED');

    const PoiskDomaFilter = {
        filterData: null,
        currentFilters: {},
        map: null,
        markers: [],
        properties: [], // Храним все объекты для списка
        isListViewActive: false,
        formSubmissionInProgress: false,
        mapUpdating: false, // Флаг для предотвращения двойных вызовов updateMap

        init: function () {
            console.log('[poisk-doma-filter] init() called');
            const self = this;

            // Проверяем наличие Leaflet перед инициализацией
            if (typeof L === 'undefined') {
                console.warn('[poisk-doma-filter] Leaflet not loaded yet, waiting...');
                // Ждем загрузки Leaflet
                let checkCount = 0;
                const checkLeaflet = setInterval(function () {
                    checkCount++;
                    console.log('[poisk-doma-filter] Checking Leaflet, attempt:', checkCount);
                    if (typeof L !== 'undefined') {
                        console.log('[poisk-doma-filter] Leaflet loaded!');
                        clearInterval(checkLeaflet);
                        self.doInit();
                    } else if (checkCount > 20) {
                        console.error('[poisk-doma-filter] Leaflet failed to load after 2 seconds');
                        clearInterval(checkLeaflet);
                        const mapDiv = document.getElementById('poisk-doma-mapDiv');
                        if (mapDiv) {
                            mapDiv.innerHTML = '<div style="display: flex; align-items: center; justify-content: center; height: 100%; color: #666;">❌ Leaflet не загружен</div>';
                        }
                    }
                }, 100);
                return;
            }

            console.log('[poisk-doma-filter] Leaflet is available, calling doInit()');
            this.doInit();
        },

        doInit: function () {
            console.log('[poisk-doma-filter] doInit() called');
            console.log('[poisk-doma-filter] Map container exists:', !!document.getElementById('poisk-doma-mapDiv'));

            this.initCustomSelects();
            this.loadFilterData();
            this.createListContainer();
            this.initEventHandlers();
            // Инициализируем debounced функции
            this.updateCountDebounced = this.debounce(this.updateCount.bind(this), 300);
            this.updateMapDebounced = this.debounce(this.updateMap.bind(this), 500);

            // Инициализируем карту с небольшой задержкой для гарантии загрузки Leaflet
            console.log('[poisk-doma-filter] Scheduling map initialization in 300ms');
            const self = this;
            setTimeout(() => {
                console.log('[poisk-doma-filter] Calling initMap()');
                self.initMap();

                // После инициализации карты загружаем объекты по умолчанию (все из термина 21 и его дочерних)
                console.log('[poisk-doma-filter] Loading default properties after map init');
                setTimeout(() => {
                    // Проверяем, что карта инициализирована перед загрузкой данных
                    if (self.map) {
                        self.updateMap();
                        self.updateCount();
                    } else {
                        console.warn('[poisk-doma-filter] Map not initialized yet, retrying in 500ms');
                        setTimeout(() => {
                            if (self.map) {
                                self.updateMap();
                                self.updateCount();
                            }
                        }, 500);
                    }
                }, 500); // Небольшая задержка для завершения инициализации карты
            }, 300);
        },

        debounce: function (func, wait) {
            let timeout;
            return function executedFunction(...args) {
                const later = () => {
                    clearTimeout(timeout);
                    func(...args);
                };
                clearTimeout(timeout);
                timeout = setTimeout(later, wait);
            };
        },

        initCustomSelects: function () {
            $('.filters.poisk-doma-filters select').each(function () {
                const $select = $(this);
                const selectId = $select.attr('id');

                // Проверяем, что это селект с префиксом poisk-doma-
                if (!selectId || !selectId.startsWith('poisk-doma-')) {
                    return;
                }

                // Инициализируем существующий кастомный селект (он уже есть в HTML)
                if ($select.parent().hasClass('custom-select-wrapper')) {
                    PoiskDomaFilter.initExistingCustomSelect($select);
                }
            });
        },

        initExistingCustomSelect: function ($select) {
            // Проверяем, что селект находится внутри wrapper
            if (!$select.parent().hasClass('custom-select-wrapper')) {
                console.warn('Select is not inside custom-select-wrapper:', $select.attr('id'));
                return;
            }

            const $wrapper = $select.parent('.custom-select-wrapper');

            // Проверяем, что внутри wrapper только один custom-select
            const $customSelects = $wrapper.find('.custom-select');
            if ($customSelects.length === 0) {
                console.warn('No custom-select found in wrapper:', $select.attr('id'));
                return;
            }

            // Если больше одного custom-select, удаляем лишние
            if ($customSelects.length > 1) {
                console.warn('Multiple custom-select found, removing duplicates:', $select.attr('id'));
                $customSelects.not(':first').remove();
            }

            const $customSelect = $customSelects.first();
            const $trigger = $customSelect.find('.custom-select__trigger');
            const $optionsList = $customSelect.find('.custom-options');

            if (!$trigger.length || !$optionsList.length) {
                console.warn('Custom select structure incomplete:', $select.attr('id'));
                return;
            }

            // Обработчик клика по триггеру
            $trigger.off('click.poisk-doma').on('click.poisk-doma', function (e) {
                e.stopPropagation();
                const isOpen = $customSelect.hasClass('open');
                $('.custom-select').removeClass('open');
                if (!isOpen) {
                    $customSelect.addClass('open');
                }
            });

            // Обработчик клика по опциям (для существующих опций)
            $optionsList.find('.custom-option').off('click.poisk-doma').on('click.poisk-doma', function () {
                const value = $(this).data('value') || $(this).attr('data-value') || '';
                const text = $(this).text().trim();

                $select.val(value);
                $trigger.text(text);
                $optionsList.find('.custom-option').removeClass('selected');
                $(this).addClass('selected');
                $customSelect.removeClass('open');

                // Обновляем фильтры
                PoiskDomaFilter.updateCurrentFilters();
                PoiskDomaFilter.updateCountDebounced();
                PoiskDomaFilter.updateMap();
            });

            // Закрытие при клике вне селекта (глобальный обработчик устанавливается только один раз)
            if (!document.poiskKvartirySelectClickHandler) {
                $(document).on('click.poisk-doma-select-global', function (e) {
                    if (!$(e.target).closest('.custom-select-wrapper').length) {
                        $('.custom-select').removeClass('open');
                    }
                });
                document.poiskKvartirySelectClickHandler = true;
            }
        },

        loadFilterData: function () {
            console.log('[poisk-doma-filter] loadFilterData() called');
            const self = this;
            if (typeof nedv_poisk_doma_ajax === 'undefined') {
                console.error('[poisk-doma-filter] nedv_poisk_doma_ajax is not defined. Make sure the script is localized in functions.php');
                return;
            }

            console.log('[poisk-doma-filter] Loading filter data from:', nedv_poisk_doma_ajax.ajax_url);
            $.ajax({
                url: nedv_poisk_doma_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'nedv_poisk_doma_get_filter_data',
                    nonce: nedv_poisk_doma_ajax.nonce
                },
                success: function (response) {
                    console.log('[poisk-doma-filter] Filter data response:', response);
                    if (response.success) {
                        self.filterData = response.data;
                        console.log('[poisk-doma-filter] Filter data loaded:', self.filterData);
                        self.populateFilterOptions();
                        self.updateCount();
                    } else {
                        console.error('[poisk-doma-filter] Failed to load filter data:', response.data);
                    }
                },
                error: function (xhr, status, error) {
                    console.error('[poisk-doma-filter] Error loading filter data:', error);
                    console.error('[poisk-doma-filter] XHR:', xhr);
                    console.error('[poisk-doma-filter] Status:', status);
                }
            });
        },

        populateFilterOptions: function () {
            if (!this.filterData) return;

            // Заполняем селекты для домов
            this.populateSelect('#poisk-doma-property_type', this.filterData.property_types, 'Тип недвижимости');
            this.populateSelect('#poisk-doma-floors', this.filterData.floors, 'Этажей');

            // Применяем параметры из URL после заполнения опций
            this.applyUrlParams();
        },

        /**
         * Читает параметры из URL и применяет их к фильтру
         */
        applyUrlParams: function () {
            const urlParams = new URLSearchParams(window.location.search);
            const self = this;
            let hasParams = false;

            console.log('[poisk-doma-filter] Applying URL parameters');

            // Преобразуем параметры из формата doma-filter в формат poisk-doma-filter
            const paramMapping = {
                'property_type': 'poisk-doma-property_type',
                'floors': 'poisk-doma-floors',
                'search': 'poisk-doma-search',
                'price_min': 'price_min',
                'price_max': 'price_max',
            };

            // Применяем property_type
            const propertyTypeRaw = urlParams.get('property_type');
            if (propertyTypeRaw) {
                // Нормализуем property_type: если передан составной slug (например, taunhausy-zagorodnaya-nedvizhimost),
                // извлекаем правильный slug термина
                let propertyType = propertyTypeRaw;

                // Получаем возможные slug'и динамически из filterData или из опций селекта
                let possibleSlugs = [];

                // Пытаемся получить из filterData (если уже загружен)
                if (self.filterData && self.filterData.property_types && Array.isArray(self.filterData.property_types)) {
                    possibleSlugs = self.filterData.property_types.map(function (type) {
                        return type.value;
                    });
                    console.log('[poisk-doma-filter] Получены slug\'и из filterData:', possibleSlugs);
                } else {
                    // Если filterData еще не загружен, получаем из опций селекта
                    const $select = $('#poisk-doma-property_type');
                    if ($select.length) {
                        $select.find('option').each(function () {
                            const value = $(this).val();
                            if (value && value !== '') {
                                possibleSlugs.push(value);
                            }
                        });
                        console.log('[poisk-doma-filter] Получены slug\'и из селекта:', possibleSlugs);
                    }
                }

                // Fallback: если не удалось получить динамически, используем статический список
                if (possibleSlugs.length === 0) {
                    possibleSlugs = ['taunhausy', 'doma', 'poselki', 'usadby'];
                    console.log('[poisk-doma-filter] Используется fallback список slug\'ов');
                }

                let foundSlug = false;

                // Проверяем, начинается ли значение с одного из известных slug'ов
                for (let i = 0; i < possibleSlugs.length; i++) {
                    const slug = possibleSlugs[i];
                    if (propertyTypeRaw.indexOf(slug) === 0) {
                        // Проверяем, есть ли такая опция в селекте
                        const $select = $('#poisk-doma-property_type');
                        if ($select.length) {
                            const $option = $select.find('option[value="' + slug + '"]');
                            if ($option.length) {
                                propertyType = slug;
                                foundSlug = true;
                                console.log('[poisk-doma-filter] Нормализован property_type: ' + propertyTypeRaw + ' -> ' + propertyType);
                                break;
                            }
                        }
                    }
                }

                // Если не нашли по началу, пробуем разбить по дефису и взять первую часть
                if (!foundSlug && propertyTypeRaw.indexOf('-') !== -1) {
                    const firstPart = propertyTypeRaw.split('-')[0];
                    const $select = $('#poisk-doma-property_type');
                    if ($select.length) {
                        const $option = $select.find('option[value="' + firstPart + '"]');
                        if ($option.length) {
                            propertyType = firstPart;
                            foundSlug = true;
                            console.log('[poisk-doma-filter] Нормализован property_type (извлечена первая часть): ' + propertyTypeRaw + ' -> ' + propertyType);
                        }
                    }
                }

                // Применяем нормализованное значение
                const $select = $('#poisk-doma-property_type');
                if ($select.length) {
                    // Проверяем, есть ли такая опция в селекте
                    const $option = $select.find('option[value="' + propertyType + '"]');
                    if ($option.length) {
                        $select.val(propertyType);
                        const $wrapper = $select.parent('.custom-select-wrapper');
                        const $customSelect = $wrapper.find('.custom-select');
                        const $trigger = $customSelect.find('.custom-select__trigger');
                        const $customOption = $customSelect.find('.custom-option[data-value="' + propertyType + '"]');
                        if ($customOption.length) {
                            $trigger.text($customOption.text());
                            $customSelect.find('.custom-option').removeClass('selected');
                            $customOption.addClass('selected');
                        }
                        hasParams = true;
                        console.log('[poisk-doma-filter] Applied property_type:', propertyType, '(raw: ' + propertyTypeRaw + ')');
                    } else {
                        console.warn('[poisk-doma-filter] Property type not found in options:', propertyType);
                    }
                }
            }

            // Применяем floors
            const floors = urlParams.get('floors');
            if (floors) {
                const $select = $('#poisk-doma-floors');
                if ($select.length) {
                    $select.val(floors);
                    const $wrapper = $select.parent('.custom-select-wrapper');
                    const $customSelect = $wrapper.find('.custom-select');
                    const $trigger = $customSelect.find('.custom-select__trigger');
                    const $option = $customSelect.find('.custom-option[data-value="' + floors + '"]');
                    if ($option.length) {
                        $trigger.text($option.text());
                        $customSelect.find('.custom-option').removeClass('selected');
                        $option.addClass('selected');
                    }
                    hasParams = true;
                    console.log('[poisk-doma-filter] Applied floors:', floors);
                }
            }

            // Применяем search
            const search = urlParams.get('search');
            if (search) {
                const $input = $('#poisk-doma-search');
                if ($input.length) {
                    $input.val(search);
                    hasParams = true;
                    console.log('[poisk-doma-filter] Applied search:', search);
                }
            }

            // Применяем price_min и price_max (преобразуем в формат price_range)
            const priceMin = urlParams.get('price_min');
            const priceMax = urlParams.get('price_max');
            if (priceMin || priceMax) {
                const min = priceMin ? parseInt(priceMin.replace(/\s/g, '')) : 0;
                const max = priceMax ? parseInt(priceMax.replace(/\s/g, '')) : 999999999;
                const priceRange = min + '-' + max;

                const $select = $('#poisk-doma-price');
                if ($select.length) {
                    // Проверяем, есть ли такая опция
                    const $option = $select.find('option[value="' + priceRange + '"]');
                    if ($option.length) {
                        $select.val(priceRange);
                        const $wrapper = $select.parent('.custom-select-wrapper');
                        const $customSelect = $wrapper.find('.custom-select');
                        const $trigger = $customSelect.find('.custom-select__trigger');
                        const $customOption = $customSelect.find('.custom-option[data-value="' + priceRange + '"]');
                        if ($customOption.length) {
                            $trigger.text($customOption.text());
                            $customSelect.find('.custom-option').removeClass('selected');
                            $customOption.addClass('selected');
                        }
                        hasParams = true;
                        console.log('[poisk-doma-filter] Applied price range:', priceRange);
                    }
                }
            }

            // Применяем все остальные GET-параметры (features, developer и т.д.)
            // Они будут сохранены в currentFilters и переданы в AJAX запрос
            urlParams.forEach((value, key) => {
                // Пропускаем уже обработанные параметры
                if (['property_type', 'floors', 'search', 'price_min', 'price_max', 'price', 'price_range', 'area_from', 'area_to', 'price_from', 'price_to', 'finishing', 'metro'].indexOf(key) === -1) {
                    if (value && value !== '' && value !== 'default') {
                        hasParams = true;
                        console.log('[poisk-doma-filter] Found additional URL parameter:', key, '=', value);
                    }
                }
            });

            // Всегда обновляем фильтры и карту (даже если параметров нет - показываем все объекты)
            setTimeout(() => {
                console.log('[poisk-doma-filter] URL parameters applied, updating filters and map');
                this.updateCurrentFilters();
                // Обновляем карту и счетчик после небольшой задержки, чтобы дать время для инициализации
                this.waitForMapAndUpdate();
                this.updateCount();
            }, 500);
        },

        populateSelect: function (selector, options, placeholder) {
            const $select = $(selector);
            if (!$select.length || !options) return;

            const $wrapper = $select.parent('.custom-select-wrapper');
            const $customSelect = $wrapper.length ? $wrapper.find('.custom-select') : null;
            const $optionsList = $customSelect ? $customSelect.find('.custom-options') : null;

            if (!$wrapper.length || !$customSelect || !$optionsList) {
                console.warn('Custom select structure not found for:', selector);
                return;
            }

            // Очищаем существующие опции в select (кроме первой)
            $select.find('option:not(:first)').remove();

            // Очищаем все custom-option (включая первую - она будет восстановлена из первой option)
            $optionsList.empty();

            // Восстанавливаем первую опцию в custom-options из первой option в select
            const firstOptionText = $select.find('option:first').text();
            const firstOptionValue = $select.find('option:first').val() || '';
            const $firstCustomOption = $('<div class="custom-option selected" data-value="' + firstOptionValue + '">' + firstOptionText + '</div>');
            $optionsList.append($firstCustomOption);

            // Добавляем опции в select
            options.forEach(function (option) {
                const $option = $('<option></option>')
                    .attr('value', option.value)
                    .text(option.label);
                $select.append($option);
            });

            // Добавляем опции в custom-options
            options.forEach(function (option) {
                const $customOption = $('<div class="custom-option" data-value="' + option.value + '">' + option.label + '</div>');
                $optionsList.append($customOption);
            });

            // Обновляем обработчики для всех опций (включая новые)
            $optionsList.find('.custom-option').off('click.poisk-doma').on('click.poisk-doma', function () {
                const value = $(this).data('value') || $(this).attr('data-value') || '';
                const text = $(this).text().trim();

                $select.val(value);
                $customSelect.find('.custom-select__trigger').text(text);
                $optionsList.find('.custom-option').removeClass('selected');
                $(this).addClass('selected');
                $customSelect.removeClass('open');

                // Обновляем фильтры
                PoiskDomaFilter.updateCurrentFilters();
                PoiskDomaFilter.updateCountDebounced();
                PoiskDomaFilter.updateMap();
            });

            // Устанавливаем первую опцию как выбранную
            const firstText = $select.find('option:first').text();
            $select.val('');
            $customSelect.find('.custom-select__trigger').text(firstText);
            $firstCustomOption.addClass('selected');
        },

        initEventHandlers: function () {
            const self = this;

            // Обработчик отправки формы
            $('.filters.poisk-doma-filters').on('submit', function (e) {
                e.preventDefault();
                self.formSubmissionInProgress = true;
                self.updateMap();
                self.updateCount();
            });

            // Обработчик изменения полей (обновляем счетчик и карту)
            $('.filters.poisk-doma-filters select, .filters.poisk-doma-filters input[type="text"]').on('change input', function () {
                self.updateCurrentFilters();
                self.updateCountDebounced();
                self.updateMapDebounced();
            });

            // Обработчик кнопки "Найти"
            $('#poisk-doma-search-button').on('click', function (e) {
                e.preventDefault();
                self.formSubmissionInProgress = true;
                self.updateMap();
                self.updateCount();
            });

            // Обработчик кнопки "Еще фильтры"
            $('#poisk-doma-more-filters').on('click', function (e) {
                e.preventDefault();
                // Здесь можно добавить логику для показа дополнительных фильтров
                console.log('More filters clicked');
            });

            // Обработчик кнопки "Объектов списком"
            $('#poisk-doma-view-list').on('click', function (e) {
                e.preventDefault();
                self.toggleListView();
            });

            // Обработчик кнопки "Near me"
            $('#poisk-doma-near-me').on('click', function (e) {
                e.preventDefault();
                self.findNearMe();
            });

            // Обработчики масштабирования карты (Leaflet)
            $('#poisk-doma-zoom-in').on('click', function (e) {
                e.preventDefault();
                if (self.map) {
                    self.map.zoomIn();
                }
            });

            $('#poisk-doma-zoom-out').on('click', function (e) {
                e.preventDefault();
                if (self.map) {
                    self.map.zoomOut();
                }
            });
        },

        updateCurrentFilters: function () {
            const urlParams = new URLSearchParams(window.location.search);
            const urlPropertyType = urlParams.get('property_type') || '';

            // Получаем значение из селекта или из URL
            let propertyType = $('#poisk-doma-property_type').val() || urlPropertyType || '';

            this.currentFilters = {
                'poisk-doma-metro': $('#poisk-doma-metro').val() || '',
                'poisk-doma-property_type': propertyType,
                'poisk-doma-floors': $('#poisk-doma-floors').val() || '',
                'poisk-doma-territory': $('#poisk-doma-territory').val() || '',
                'poisk-doma-price': $('#poisk-doma-price').val() || '',
                'poisk-doma-search': $('#poisk-doma-search').val() || ''
            };

            // Добавляем price_min и price_max из URL, если они есть
            const priceMin = urlParams.get('price_min');
            const priceMax = urlParams.get('price_max');
            if (priceMin) {
                this.currentFilters['price_min'] = priceMin.replace(/\s/g, '');
            }
            if (priceMax) {
                this.currentFilters['price_max'] = priceMax.replace(/\s/g, '');
            }

            // Добавляем все остальные GET-параметры из URL (features, developer и т.д.)
            urlParams.forEach((value, key) => {
                // Пропускаем уже обработанные параметры
                if (!['property_type', 'floors', 'search', 'price_min', 'price_max', 'price', 'price_range', 'area_from', 'area_to', 'price_from', 'price_to', 'finishing', 'metro'].includes(key)) {
                    if (value && value !== '' && value !== 'default') {
                        // Добавляем как с префиксом, так и без (для совместимости с AJAX)
                        this.currentFilters['poisk-doma-' + key] = value;
                        this.currentFilters[key] = value;
                        console.log('[poisk-doma-filter] Added URL parameter to filters:', key, '=', value);
                    }
                }
            });

            console.log('[poisk-doma-filter] Current filters:', this.currentFilters);
        },

        /**
         * Ждет инициализации карты и затем обновляет её
         */
        waitForMapAndUpdate: function () {
            const self = this;
            let attempts = 0;
            const maxAttempts = 20; // 2 секунды максимум

            const checkMap = setInterval(function () {
                attempts++;
                if (self.map) {
                    clearInterval(checkMap);
                    console.log('[poisk-doma-filter] Map is ready, updating...');
                    self.updateMap();
                } else if (attempts >= maxAttempts) {
                    clearInterval(checkMap);
                    console.warn('[poisk-doma-filter] Map not initialized after timeout, will update when map is ready');
                }
            }, 100);
        },

        updateCount: function () {
            const self = this;
            if (self.formSubmissionInProgress) {
                return;
            }

            if (typeof nedv_poisk_doma_ajax === 'undefined') {
                console.error('nedv_poisk_doma_ajax is not defined');
                return;
            }

            this.updateCurrentFilters();
            const params = Object.assign({}, this.currentFilters);
            params.action = 'nedv_poisk_doma_count_properties';
            params.nonce = nedv_poisk_doma_ajax.nonce;

            // Также передаем параметры без префикса для совместимости с AJAX обработчиком
            if (params['poisk-doma-property_type']) {
                params.property_type = params['poisk-doma-property_type'];
            }
            if (params['poisk-doma-floors']) {
                params.floors = params['poisk-doma-floors'];
            }
            if (params['poisk-doma-price']) {
                params.price = params['poisk-doma-price'];
            }
            if (params['poisk-doma-search']) {
                params.search = params['poisk-doma-search'];
            }

            $.ajax({
                url: nedv_poisk_doma_ajax.ajax_url,
                type: 'POST',
                data: params,
                success: function (response) {
                    if (response.success) {
                        const total = response.data.total;
                        $('#poisk-doma-view-list').text(total + ' объектов списком');
                    } else {
                        console.error('Failed to get property count:', response.data.message);
                    }
                },
                error: function (xhr, status, error) {
                    console.error('AJAX error counting properties:', status, error);
                }
            });
        },

        initMap: function () {
            console.log('[poisk-doma-filter] initMap() called');

            // Проверяем наличие Leaflet
            if (typeof L === 'undefined') {
                console.error('[poisk-doma-filter] Leaflet is not loaded');
                const mapDiv = document.getElementById('poisk-doma-mapDiv');
                if (mapDiv) {
                    mapDiv.innerHTML = '<div style="display: flex; align-items: center; justify-content: center; height: 100%; color: #666;">❌ Leaflet не загружен</div>';
                }
                return;
            }

            console.log('[poisk-doma-filter] Leaflet is available');

            const self = this;
            const mapDiv = document.getElementById('poisk-doma-mapDiv');

            if (!mapDiv) {
                console.error('[poisk-doma-filter] Map container poisk-doma-mapDiv not found');
                console.log('[poisk-doma-filter] Available map containers:', document.querySelectorAll('[id*="map"]'));
                return;
            }

            console.log('[poisk-doma-filter] Map container found:', mapDiv);
            console.log('[poisk-doma-filter] Container dimensions:', mapDiv.offsetWidth, 'x', mapDiv.offsetHeight);

            // Проверяем, что карта еще не инициализирована
            if (self.map) {
                console.warn('[poisk-doma-filter] Map already initialized');
                return;
            }

            try {
                console.log('[poisk-doma-filter] Creating Leaflet map...');
                // Создаем карту Leaflet
                self.map = L.map('poisk-doma-mapDiv').setView([55.7539, 37.6208], 12);
                console.log('[poisk-doma-filter] Map created:', self.map);

                // Добавляем слой карты
                console.log('[poisk-doma-filter] Adding tile layer...');
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors',
                    maxZoom: 18
                }).addTo(self.map);
                console.log('[poisk-doma-filter] Tile layer added');

                // Принудительно обновляем размер карты (иногда нужно для правильной инициализации)
                setTimeout(() => {
                    if (self.map) {
                        console.log('[poisk-doma-filter] Invalidating map size and updating map');
                        self.map.invalidateSize();
                        // Обновляем фильтры из URL перед загрузкой объектов
                        self.updateCurrentFilters();
                        // Загружаем объекты на карту
                        self.updateMap();
                        // Обновляем счетчик
                        self.updateCount();
                    } else {
                        console.error('[poisk-doma-filter] Map is null after timeout');
                    }
                }, 500);
            } catch (error) {
                console.error('[poisk-doma-filter] Error initializing map:', error);
                console.error('[poisk-doma-filter] Error stack:', error.stack);
                if (mapDiv) {
                    mapDiv.innerHTML = '<div style="display: flex; align-items: center; justify-content: center; height: 100%; color: #666; flex-direction: column;"><p>❌ Ошибка загрузки карты</p><p style="font-size: 14px; margin-top: 10px; color: #999;">' + error.message + '</p></div>';
                }
            }
        },

        updateMap: function () {
            console.log('[poisk-doma-filter] updateMap() called');
            const self = this;

            if (!self.map) {
                console.error('[poisk-doma-filter] Map is not initialized');
                return;
            }

            console.log('[poisk-doma-filter] Map is available');

            if (typeof nedv_poisk_doma_ajax === 'undefined') {
                console.error('[poisk-doma-filter] nedv_poisk_doma_ajax is not defined');
                return;
            }

            console.log('[poisk-doma-filter] AJAX config:', nedv_poisk_doma_ajax);

            // Предотвращаем двойные вызовы
            if (self.mapUpdating) {
                console.log('[poisk-doma-filter] Map update already in progress, skipping');
                return;
            }

            self.mapUpdating = true;
            this.updateCurrentFilters();
            const params = Object.assign({}, this.currentFilters);
            params.action = 'nedv_poisk_doma_get_map_properties';
            params.nonce = nedv_poisk_doma_ajax.nonce;

            // Также передаем параметры без префикса для совместимости с AJAX обработчиком
            if (params['poisk-doma-property_type']) {
                params.property_type = params['poisk-doma-property_type'];
            }
            if (params['poisk-doma-floors']) {
                params.floors = params['poisk-doma-floors'];
            }
            if (params['poisk-doma-price']) {
                params.price = params['poisk-doma-price'];
            }
            if (params['poisk-doma-search']) {
                params.search = params['poisk-doma-search'];
            }

            console.log('[poisk-doma-filter] Request params:', params);

            // Удаляем старые маркеры
            self.clearMarkers();

            console.log('[poisk-doma-filter] Sending AJAX request...');
            $.ajax({
                url: nedv_poisk_doma_ajax.ajax_url,
                type: 'POST',
                data: params,
                success: function (response) {
                    console.log('[poisk-doma-filter] AJAX success:', response);
                    if (response.success && response.data.properties) {
                        console.log('[poisk-doma-filter] Properties received:', response.data.properties.length);
                        // Сохраняем объекты для списка
                        self.properties = response.data.properties;

                        self.addMarkersToMap(response.data.properties);

                        // Обновляем счетчик
                        const total = response.data.total;
                        console.log('[poisk-doma-filter] Total properties:', total);
                        $('#poisk-doma-view-list').text(total + ' объектов списком');

                        // Обновляем границы карты, если есть объекты
                        if (response.data.properties.length > 0) {
                            self.fitMapToBounds(response.data.properties);
                        }

                        // Если список активен, обновляем его
                        if (self.isListViewActive) {
                            self.updateObjectsList(self.properties);
                        }
                    } else {
                        console.warn('[poisk-doma-filter] No properties in response or response failed');
                        console.warn('[poisk-doma-filter] Response:', response);
                        if (response.data && response.data.message) {
                            console.error('[poisk-doma-filter] Error message:', response.data.message);
                        }
                        self.mapUpdating = false;
                    }
                },
                error: function (xhr, status, error) {
                    console.error('[poisk-doma-filter] AJAX error loading map properties:', status, error);
                    console.error('[poisk-doma-filter] XHR:', xhr);
                    console.error('[poisk-doma-filter] Response text:', xhr.responseText);
                    self.mapUpdating = false;
                },
                complete: function () {
                    setTimeout(() => {
                        self.formSubmissionInProgress = false;
                        self.mapUpdating = false;
                    }, 500);
                }
            });
        },

        clearMarkers: function () {
            const self = this;
            if (!self.map) return;

            // Удаляем все маркеры с карты (Leaflet)
            self.markers.forEach(function (marker) {
                self.map.removeLayer(marker);
            });
            self.markers = [];
        },

        addMarkersToMap: function (properties) {
            console.log('[poisk-doma-filter] addMarkersToMap() called with', properties.length, 'properties');
            const self = this;
            if (!self.map) {
                console.error('[poisk-doma-filter] Map not available in addMarkersToMap');
                return;
            }

            const bounds = [];
            let addedCount = 0;

            properties.forEach(function (property, index) {
                console.log('[poisk-doma-filter] Processing property', index + 1, ':', property.id, property.title);

                let coordinates = null;

                // Пробуем получить координаты из разных источников
                if (property.coordinates && Array.isArray(property.coordinates) && property.coordinates.length === 2) {
                    // Способ 1: Массив coordinates [lat, lng]
                    coordinates = property.coordinates;
                    console.log('[poisk-doma-filter] Coordinates from array:', coordinates);
                } else if (property.latitude && property.longitude) {
                    // Способ 2: Отдельные поля latitude и longitude
                    const lat = parseFloat(property.latitude);
                    const lng = parseFloat(property.longitude);
                    console.log('[poisk-doma-filter] Coordinates from lat/lng:', lat, lng);

                    if (isNaN(lat) || isNaN(lng)) {
                        console.warn('[poisk-doma-filter] Invalid coordinates for property:', property.id);
                        return;
                    }

                    coordinates = [lat, lng];
                }

                if (coordinates && coordinates.length === 2 && !isNaN(coordinates[0]) && !isNaN(coordinates[1])) {
                    bounds.push(coordinates);

                    // Создаем кастомную иконку маркера
                    const customIcon = L.divIcon({
                        className: 'custom-marker',
                        iconSize: [37, 46],
                        iconAnchor: [18, 23]
                    });

                    console.log('[poisk-doma-filter] Creating marker for property', property.id);

                    // Создаем содержимое попапа
                    const popupContent = self.generateMarkerContent(property);

                    // Создаем маркер
                    const marker = L.marker(coordinates, { icon: customIcon })
                        .addTo(self.map)
                        .bindPopup(popupContent, {
                            maxWidth: 300,
                            className: 'custom-popup'
                        });

                    self.markers.push(marker);
                    addedCount++;
                    console.log('[poisk-doma-filter] Marker added:', addedCount, 'at', coordinates);
                } else {
                    console.warn('[poisk-doma-filter] Property', property.id, 'has no valid coordinates. Available:', {
                        coordinates: property.coordinates,
                        latitude: property.latitude,
                        longitude: property.longitude
                    });
                }
            });

            console.log('[poisk-doma-filter] Total markers added:', addedCount);
            console.log('[poisk-doma-filter] Bounds array length:', bounds.length);

            // Подгоняем границы карты под все маркеры
            if (bounds.length > 0 && bounds.length > 1) {
                try {
                    console.log('[poisk-doma-filter] Fitting bounds for', bounds.length, 'markers');
                    self.map.fitBounds(bounds, { padding: [20, 20] });
                } catch (error) {
                    console.warn('[poisk-doma-filter] Error fitting bounds:', error);
                    // Если не удалось подогнать границы, просто центрируем на первом объекте
                    self.map.setView(bounds[0], 12);
                }
            } else if (bounds.length === 1) {
                console.log('[poisk-doma-filter] Setting view to single marker');
                // Если один объект, центрируем на нем с зумом
                self.map.setView(bounds[0], 14);
            } else {
                console.warn('[poisk-doma-filter] No valid bounds to set');
            }
        },

        generateMarkerContent: function (property) {
            let content = '<div class="map-popup">';
            content += '<div class="popup-title">' + (property.title || 'Объект #' + property.id) + '</div>';
            content += '<div class="popup-info">';

            if (property.price) {
                const priceFormatted = typeof property.price === 'number'
                    ? property.price.toLocaleString('ru-RU')
                    : property.price;
                content += '<p><strong>Цена:</strong> ' + priceFormatted + ' ₽</p>';
            }
            if (property.area) {
                content += '<p><strong>Площадь:</strong> ' + property.area + ' м²</p>';
            }
            if (property.land_area) {
                content += '<p><strong>Участок:</strong> ' + property.land_area + ' сот.</p>';
            }
            if (property.address) {
                content += '<p><strong>Адрес:</strong> ' + property.address + '</p>';
            }

            content += '</div>';

            if (property.permalink) {
                content += '<a href="' + property.permalink + '" class="popup-btn">Подробнее</a>';
            }

            content += '</div>';
            return content;
        },

        fitMapToBounds: function (properties) {
            // Эта функция больше не нужна, так как fitBounds вызывается в addMarkersToMap
            // Оставляем для обратной совместимости
        },

        findNearMe: function () {
            const self = this;

            if (!navigator.geolocation) {
                alert('Геолокация не поддерживается вашим браузером');
                return;
            }

            navigator.geolocation.getCurrentPosition(
                function (position) {
                    const lat = position.coords.latitude;
                    const lon = position.coords.longitude;

                    if (self.map) {
                        self.map.setView([lat, lon], 15);
                    }
                },
                function (error) {
                    console.error('Geolocation error:', error);
                    alert('Не удалось определить ваше местоположение');
                }
            );
        },

        createListContainer: function () {
            const self = this;

            // Проверяем, не создан ли уже контейнер
            if (document.querySelector('.poisk-doma-objects-list-container')) {
                return;
            }

            const mapSection = document.querySelector('.map-section');
            if (!mapSection) {
                console.warn('[poisk-doma-filter] Map section not found');
                return;
            }

            const listContainer = document.createElement('div');
            listContainer.className = 'poisk-doma-objects-list-container';
            listContainer.style.display = 'none';
            listContainer.innerHTML = `
                <div class="objects-list-header">
                    <h3>Найденные объекты</h3>
                    <button class="btn back-to-map" id="poisk-doma-back-to-map">К карте</button>
                </div>
                <div class="objects-list-content">
                    <!-- Здесь будут карточки объектов -->
                </div>
            `;

            mapSection.appendChild(listContainer);

            // Обработчик кнопки "К карте"
            const backButton = listContainer.querySelector('#poisk-doma-back-to-map');
            if (backButton) {
                backButton.addEventListener('click', function () {
                    self.toggleListView();
                });
            }

            console.log('[poisk-doma-filter] List container created');
        },

        toggleListView: function () {
            const self = this;

            const mapContainer = document.querySelector('.map-container');
            const listContainer = document.querySelector('.poisk-doma-objects-list-container');
            const viewListButton = document.getElementById('poisk-doma-view-list');

            if (!mapContainer || !listContainer) {
                console.warn('[poisk-doma-filter] Map or list container not found');
                return;
            }

            self.isListViewActive = !self.isListViewActive;

            if (self.isListViewActive) {
                // Переключаемся на список
                mapContainer.style.display = 'none';
                listContainer.style.display = 'block';

                // Обновляем список объектов
                self.updateObjectsList(self.properties);

                if (viewListButton) {
                    viewListButton.textContent = 'Показать карту';
                }
            } else {
                // Переключаемся на карту
                mapContainer.style.display = 'block';
                listContainer.style.display = 'none';

                if (viewListButton && self.properties.length > 0) {
                    const total = self.properties.length;
                    viewListButton.textContent = total + ' объектов списком';
                }
            }

            console.log('[poisk-doma-filter] View toggled, list view active:', self.isListViewActive);
        },

        updateObjectsList: function (properties) {
            const self = this;
            const listContent = document.querySelector('.poisk-doma-objects-list-container .objects-list-content');

            if (!listContent) {
                console.warn('[poisk-doma-filter] List content not found');
                return;
            }

            if (!properties || properties.length === 0) {
                listContent.innerHTML = `
                    <div class="no-objects">
                        <p>😔 Ничего не найдено</p>
                        <p>Попробуйте изменить параметры поиска</p>
                    </div>
                `;
                return;
            }

            console.log('[poisk-doma-filter] Updating list with', properties.length, 'properties');

            // Создаем структуру offers-row для карточек (как в других шаблонах)
            let cardsHTML = '<div class="offers-row">';

            // Генерируем карточки объектов
            cardsHTML += properties.map(function (property) {
                return self.generatePropertyCard(property);
            }).join('');

            cardsHTML += '</div>';

            listContent.innerHTML = cardsHTML;

            // Инициализируем кнопки избранного для новых карточек
            if (window.NedvFavorite && window.NedvFavorite.initializeNewCards) {
                window.NedvFavorite.initializeNewCards();
            }

            // Инициализируем скрытие пустых старых цен
            if (window.hideEmptyOldPrices) {
                window.hideEmptyOldPrices();
            }
        },

        generatePropertyCard: function (property) {
            // Используем структуру карточки дома (как в doma-filter)

            // Форматируем данные
            const priceFormatted = property.price
                ? (typeof property.price === 'number'
                    ? property.price.toLocaleString('ru-RU', { minimumFractionDigits: 0, maximumFractionDigits: 0 })
                    : String(property.price).replace(/\s/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, ' '))
                : '';

            const imageUrl = property.thumbnail || ((typeof nedv_theme_uri !== 'undefined' ? nedv_theme_uri : '') + '/template-nedv/assets/img/property-default.jpg');
            const propertyUrl = property.permalink || '#';
            const excerpt = property.excerpt || property.title || '';

            // Формируем описание: Дом, площадь, участок, тип
            const descriptionParts = [];
            if (property.area) descriptionParts.push(property.area + ' м²');
            if (property.land_area) descriptionParts.push(property.land_area + ' сот.');
            if (property.property_type) descriptionParts.push(property.property_type);
            const description = descriptionParts.length > 0 ? 'Дом, ' + descriptionParts.join(', ') : 'Дом';

            // Формируем изображение со Swiper
            const imageHTML = property.thumbnail
                ? `<div class="swiper offerSwiper">
                    <div class="swiper-wrapper">
                        <div class="swiper-slide">
                            <img src="${imageUrl}" alt="${property.title || 'Объект'}">
                        </div>
                    </div>
                    <div class="swiper-btn">
                        <div class="swiper-button-prev"></div>
                        <div class="swiper-button-next"></div>
                    </div>
                    <div class="swiper-pagination"></div>
                </div>`
                : `<img src="${imageUrl}" alt="${property.title || 'Объект'}">`;

            return `
                <div class="offer-item">
                    <div class="offer-image">
                        <a href="${propertyUrl}">
                            ${imageHTML}
                        </a>
                        <div class="offer-info flex">
                            <span class="offer-id">ID ${property.id}</span>
                            <span class="favorite-btn" data-property-id="${property.id}"></span>
                        </div>
                    </div>
                    <div class="offer-content">
                        <div class="offer-title">
                            <a href="${propertyUrl}">
                                <span>${property.title || 'Дом'}</span>
                            </a>
                            <p>${description}</p>
                            <ul class="offer-tag unstyled">
                                ${property.finishing ? '<li>' + property.finishing + '</li>' : ''}
                                ${property.furnished ? '<li>С мебелью</li>' : ''}
                            </ul>
                        </div>
                        <div class="offer-developer">
                            <ul class="offer-features unstyled">
                                ${property.address ? '<li class="feature place">' + property.address + '</li>' : ''}
                                ${property.distance_from_mkad ? '<li class="feature distance">от МКАДА - ' + property.distance_from_mkad + ' км</li>' : ''}
                                ${property.metro ? '<li class="feature metro">' + property.metro + '</li>' : ''}
                            </ul>
                            ${property.developer && property.developer_name ? `
                                <a href="${property.developer_url || '#'}" class="offer-developer-block">
                                    <p>Застройщик <span>${property.developer_name}</span></p>
                                    ${property.developer_logo ? '<img src="' + property.developer_logo + '" alt="' + property.developer_name + '">' : ''}
                                </a>
                            ` : ''}
                        </div>
                        <div class="offer-price flex">
                            <div class="price-block">
                                ${property.old_price && parseFloat(property.old_price) > 0 ? '<span class="old-price">' + parseFloat(property.old_price).toLocaleString('ru-RU', { minimumFractionDigits: 0, maximumFractionDigits: 0 }) + ' ₽</span>' : ''}
                                ${priceFormatted ? '<span class="current-price">' + priceFormatted + ' ₽ <span class="analysis"></span></span>' : ''}
                                ${property.area && priceFormatted ? '<span class="price-meter">' + Math.round(parseFloat(priceFormatted.replace(/\s/g, '')) / parseFloat(property.area)).toLocaleString('ru-RU', {minimumFractionDigits: 0, maximumFractionDigits: 0}) + ' ₽/м²</span>' : ''}
                            </div>
                            <div class="offer-btn">
                                <a href="tel:+76776008808" class="btn btn-outline-green">+7 (677) 600-88-08</a>
                                <button class="btn btn-green btn-modal" data-modal="#modal1" data-title="Назначить просмотр">Назначить просмотр</button>
                                <a href="${propertyUrl}" class="btn btn-outline-blue">Подробнее</a>
                            </div>
                        </div>
                        <div class="offer-description">
                            <p>${excerpt}</p>
                        </div>
                    </div>
                </div>
            `;
        }
    };

    // Инициализация - ждем полной загрузки DOM и Leaflet
    console.log('[poisk-doma-filter] Document ready state:', document.readyState);

    if (document.readyState === 'loading') {
        console.log('[poisk-doma-filter] DOM is still loading, waiting for DOMContentLoaded');
        document.addEventListener('DOMContentLoaded', function () {
            console.log('[poisk-doma-filter] DOMContentLoaded fired');
            // Ждем немного, чтобы Leaflet точно загрузился
            setTimeout(() => {
                console.log('[poisk-doma-filter] Calling init() after timeout');
                PoiskDomaFilter.init();
            }, 200);
        });
    } else {
        console.log('[poisk-doma-filter] DOM already loaded, scheduling init');
        // DOM уже загружен
        setTimeout(() => {
            console.log('[poisk-doma-filter] Calling init() after timeout');
            PoiskDomaFilter.init();
        }, 300);
    }

    // Экспортируем для глобального доступа, если нужно
    window.PoiskDomaFilter = PoiskDomaFilter;
    console.log('[poisk-doma-filter] Module exported to window.PoiskDomaFilter');

});

