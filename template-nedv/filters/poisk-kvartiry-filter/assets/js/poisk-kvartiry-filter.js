/**
 * Фильтр поиска квартир на карте (poisk-kvartiry-filter)
 * Объединенный модуль с префиксом poisk-kvartiry-
 */

jQuery(document).ready(function($) {
    'use strict';
    
    console.log('[poisk-kvartiry-filter] Script loaded');
    console.log('[poisk-kvartiry-filter] jQuery ready state:', document.readyState);
    console.log('[poisk-kvartiry-filter] Leaflet available:', typeof L !== 'undefined');
    console.log('[poisk-kvartiry-filter] AJAX config:', typeof nedv_poisk_kvartiry_ajax !== 'undefined' ? nedv_poisk_kvartiry_ajax : 'NOT DEFINED');
    
    const PoiskKvartiryFilter = {
        filterData: null,
        currentFilters: {},
        map: null,
        markers: [],
        properties: [], // Храним все объекты для списка
        isListViewActive: false,
        formSubmissionInProgress: false,
        
        init: function() {
            console.log('[poisk-kvartiry-filter] init() called');
            const self = this;
            
            // Проверяем наличие Leaflet перед инициализацией
            if (typeof L === 'undefined') {
                console.warn('[poisk-kvartiry-filter] Leaflet not loaded yet, waiting...');
                // Ждем загрузки Leaflet
                let checkCount = 0;
                const checkLeaflet = setInterval(function() {
                    checkCount++;
                    console.log('[poisk-kvartiry-filter] Checking Leaflet, attempt:', checkCount);
                    if (typeof L !== 'undefined') {
                        console.log('[poisk-kvartiry-filter] Leaflet loaded!');
                        clearInterval(checkLeaflet);
                        self.doInit();
                    } else if (checkCount > 20) {
                        console.error('[poisk-kvartiry-filter] Leaflet failed to load after 2 seconds');
                        clearInterval(checkLeaflet);
                        const mapDiv = document.getElementById('poisk-kvartiry-mapDiv');
                        if (mapDiv) {
                            mapDiv.innerHTML = '<div style="display: flex; align-items: center; justify-content: center; height: 100%; color: #666;">❌ Leaflet не загружен</div>';
                        }
                    }
                }, 100);
                return;
            }
            
            console.log('[poisk-kvartiry-filter] Leaflet is available, calling doInit()');
            this.doInit();
        },
        
        doInit: function() {
            console.log('[poisk-kvartiry-filter] doInit() called');
            console.log('[poisk-kvartiry-filter] Map container exists:', !!document.getElementById('poisk-kvartiry-mapDiv'));
            
            this.initCustomSelects();
            this.loadFilterData();
            this.createListContainer();
            this.initEventHandlers();
            // Инициализируем debounced функции
            this.updateCountDebounced = this.debounce(this.updateCount.bind(this), 300);
            this.updateMapDebounced = this.debounce(this.updateMap.bind(this), 500);
            
            // Инициализируем карту с небольшой задержкой для гарантии загрузки Leaflet
            console.log('[poisk-kvartiry-filter] Scheduling map initialization in 300ms');
            setTimeout(() => {
                console.log('[poisk-kvartiry-filter] Calling initMap()');
                this.initMap();
            }, 300);
        },
        
        debounce: function(func, wait) {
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
        
        initCustomSelects: function() {
            $('.filters.poisk-kvartiry-filters select').each(function() {
                const $select = $(this);
                const selectId = $select.attr('id');
                
                // Проверяем, что это селект с префиксом poisk-kvartiry-
                if (!selectId || !selectId.startsWith('poisk-kvartiry-')) {
                    return;
                }
                
                // Инициализируем существующий кастомный селект (он уже есть в HTML)
                if ($select.parent().hasClass('custom-select-wrapper')) {
                    PoiskKvartiryFilter.initExistingCustomSelect($select);
                }
            });
        },
        
        initExistingCustomSelect: function($select) {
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
            $trigger.off('click.poisk-kvartiry').on('click.poisk-kvartiry', function(e) {
                e.stopPropagation();
                const isOpen = $customSelect.hasClass('open');
                $('.custom-select').removeClass('open');
                if (!isOpen) {
                    $customSelect.addClass('open');
                }
            });
            
            // Обработчик клика по опциям (для существующих опций)
            $optionsList.find('.custom-option').off('click.poisk-kvartiry').on('click.poisk-kvartiry', function() {
                const value = $(this).data('value') || $(this).attr('data-value') || '';
                const text = $(this).text().trim();
                
                $select.val(value);
                $trigger.text(text);
                $optionsList.find('.custom-option').removeClass('selected');
                $(this).addClass('selected');
                $customSelect.removeClass('open');
                
                // Обновляем фильтры
                PoiskKvartiryFilter.updateCurrentFilters();
                PoiskKvartiryFilter.updateCountDebounced();
                PoiskKvartiryFilter.updateMap();
            });
            
            // Закрытие при клике вне селекта (глобальный обработчик устанавливается только один раз)
            if (!document.poiskKvartirySelectClickHandler) {
                $(document).on('click.poisk-kvartiry-select-global', function(e) {
                    if (!$(e.target).closest('.custom-select-wrapper').length) {
                        $('.custom-select').removeClass('open');
                    }
                });
                document.poiskKvartirySelectClickHandler = true;
            }
        },
        
        loadFilterData: function() {
            console.log('[poisk-kvartiry-filter] loadFilterData() called');
            const self = this;
            if (typeof nedv_poisk_kvartiry_ajax === 'undefined') {
                console.error('[poisk-kvartiry-filter] nedv_poisk_kvartiry_ajax is not defined. Make sure the script is localized in functions.php');
                return;
            }

            console.log('[poisk-kvartiry-filter] Loading filter data from:', nedv_poisk_kvartiry_ajax.ajax_url);
            $.ajax({
                url: nedv_poisk_kvartiry_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'nedv_poisk_kvartiry_get_filter_data',
                    nonce: nedv_poisk_kvartiry_ajax.nonce
                },
                success: function(response) {
                    console.log('[poisk-kvartiry-filter] Filter data response:', response);
                    if (response.success) {
                        self.filterData = response.data;
                        console.log('[poisk-kvartiry-filter] Filter data loaded:', self.filterData);
                        self.populateFilterOptions();
                        self.updateCount();
                    } else {
                        console.error('[poisk-kvartiry-filter] Failed to load filter data:', response.data);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('[poisk-kvartiry-filter] Error loading filter data:', error);
                    console.error('[poisk-kvartiry-filter] XHR:', xhr);
                    console.error('[poisk-kvartiry-filter] Status:', status);
                }
            });
        },
        
        populateFilterOptions: function() {
            if (!this.filterData) return;
            
            // Заполняем селекты
            this.populateSelect('#poisk-kvartiry-property_type', this.filterData.property_types, 'Тип недвижимости');
            this.populateSelect('#poisk-kvartiry-rooms', this.filterData.rooms, 'Комнаты');
            
            // Применяем параметры из URL после заполнения опций
            // Увеличиваем задержку, чтобы селекты точно обновились
            const self = this;
            setTimeout(function() {
                self.applyUrlParams();
            }, 100);
        },
        
        /**
         * Читает параметры из URL и применяет их к фильтру
         */
        applyUrlParams: function() {
            const urlParams = new URLSearchParams(window.location.search);
            const self = this;
            let hasParams = false;
            
            console.log('[poisk-kvartiry-filter] Applying URL parameters');
            
            // Применяем property_type
            const propertyType = urlParams.get('property_type');
            if (propertyType) {
                const $select = $('#poisk-kvartiry-property_type');
                if ($select.length) {
                    const $wrapper = $select.parent('.custom-select-wrapper');
                    const $customSelect = $wrapper.find('.custom-select');
                    const $optionsList = $customSelect.find('.custom-options');
                    const $selectedOption = $optionsList.find('.custom-option[data-value="' + propertyType + '"]');
                    
                    if ($selectedOption.length) {
                        // Опция найдена в селекте - применяем визуально
                        $select.val(propertyType);
                        const text = $selectedOption.text().trim();
                        $customSelect.find('.custom-select__trigger').text(text);
                        $optionsList.find('.custom-option').removeClass('selected');
                        $selectedOption.addClass('selected');
                        hasParams = true;
                        console.log('[poisk-kvartiry-filter] Applied property_type:', propertyType);
                    } else {
                        // Опция не найдена в селекте (возможно, это родительский термин)
                        // Получаем название термина через AJAX
                        self.getTermName(propertyType, function(termName) {
                            const displayName = termName || propertyType;
                            
                            // Добавляем опцию программно в селект и в custom-options
                            const $newOption = $('<option></option>')
                                .attr('value', propertyType)
                                .text(displayName);
                            $select.append($newOption);
                            $select.val(propertyType);
                            
                            // Добавляем в custom-options
                            const $newCustomOption = $('<div class="custom-option selected" data-value="' + propertyType + '">' + displayName + '</div>');
                            $optionsList.append($newCustomOption);
                            $optionsList.find('.custom-option').removeClass('selected');
                            $newCustomOption.addClass('selected');
                            $customSelect.find('.custom-select__trigger').text(displayName);
                            
                            console.log('[poisk-kvartiry-filter] Applied property_type (added dynamically):', propertyType, '->', displayName);
                        });
                        
                        hasParams = true;
                    }
                }
            }
            
            // Применяем rooms (может быть строка или несколько параметров)
            const roomsParam = urlParams.get('rooms');
            if (roomsParam) {
                // Если rooms передан как строка через запятую, берем первое значение
                const roomsValue = roomsParam.split(',')[0];
                const $select = $('#poisk-kvartiry-rooms');
                if ($select.length && roomsValue) {
                    $select.val(roomsValue);
                    const $wrapper = $select.parent('.custom-select-wrapper');
                    const $customSelect = $wrapper.find('.custom-select');
                    const $optionsList = $customSelect.find('.custom-options');
                    const $selectedOption = $optionsList.find('.custom-option[data-value="' + roomsValue + '"]');
                    if ($selectedOption.length) {
                        const text = $selectedOption.text().trim();
                        $customSelect.find('.custom-select__trigger').text(text);
                        $optionsList.find('.custom-option').removeClass('selected');
                        $selectedOption.addClass('selected');
                        hasParams = true;
                        console.log('[poisk-kvartiry-filter] Applied rooms:', roomsValue);
                    } else {
                        // Опция не найдена, но все равно устанавливаем значение в селект
                        // Оно будет использовано в updateCurrentFilters()
                        hasParams = true;
                        console.log('[poisk-kvartiry-filter] Applied rooms (option not found yet):', roomsValue);
                    }
                }
            }
            
            // Применяем price (в формате "min-max")
            const priceParam = urlParams.get('price');
            if (priceParam && priceParam.includes('-')) {
                const [priceMin, priceMax] = priceParam.split('-');
                // Страница карты использует селект для цены, но мы можем установить значения в скрытые поля
                // или просто обновить фильтры
                hasParams = true;
                console.log('[poisk-kvartiry-filter] Applied price range:', priceMin, '-', priceMax);
            }
            
            // Применяем search
            const searchParam = urlParams.get('search');
            if (searchParam) {
                const $searchInput = $('#poisk-kvartiry-search');
                if ($searchInput.length) {
                    $searchInput.val(searchParam);
                    hasParams = true;
                    console.log('[poisk-kvartiry-filter] Applied search:', searchParam);
                }
            }
            
            // Применяем все остальные GET-параметры (features, developer и т.д.)
            // Они будут сохранены в currentFilters и переданы в AJAX запрос
            urlParams.forEach((value, key) => {
                // Пропускаем уже обработанные параметры
                if (['property_type', 'rooms', 'price', 'price_range', 'search', 'area_from', 'area_to', 'price_from', 'price_to', 'finishing'].indexOf(key) === -1) {
                    if (value && value !== '' && value !== 'default') {
                        hasParams = true;
                        console.log('[poisk-kvartiry-filter] Found additional URL parameter:', key, '=', value);
                    }
                }
            });
            
            // Всегда обновляем фильтры и карту (даже если параметров нет - показываем все объекты)
            // Увеличиваем задержку для гарантии, что все селекты обновлены и опции добавлены
            setTimeout(function() {
                // Повторно применяем property_type из URL, если он не установлен в селекте
                const propertyType = urlParams.get('property_type');
                if (propertyType) {
                    const $select = $('#poisk-kvartiry-property_type');
                    const currentVal = $select.val();
                    if (!currentVal || currentVal !== propertyType) {
                        // Если значение не установлено, устанавливаем его
                        if ($select.find('option[value="' + propertyType + '"]').length === 0) {
                            // Опции нет - получаем название и добавляем её
                            self.getTermName(propertyType, function(termName) {
                                const displayName = termName || propertyType;
                                const $newOption = $('<option></option>')
                                    .attr('value', propertyType)
                                    .text(displayName);
                                $select.append($newOption);
                                $select.val(propertyType);
                                
                                // Обновляем custom-select
                                const $wrapper = $select.parent('.custom-select-wrapper');
                                const $customSelect = $wrapper.find('.custom-select');
                                const $optionsList = $customSelect.find('.custom-options');
                                const $existingOption = $optionsList.find('.custom-option[data-value="' + propertyType + '"]');
                                
                                if ($existingOption.length) {
                                    $existingOption.text(displayName);
                                    $customSelect.find('.custom-select__trigger').text(displayName);
                                } else {
                                    const $newCustomOption = $('<div class="custom-option selected" data-value="' + propertyType + '">' + displayName + '</div>');
                                    $optionsList.append($newCustomOption);
                                    $optionsList.find('.custom-option').removeClass('selected');
                                    $newCustomOption.addClass('selected');
                                    $customSelect.find('.custom-select__trigger').text(displayName);
                                }
                                
                                console.log('[poisk-kvartiry-filter] Re-applied property_type from URL:', propertyType, '->', displayName);
                                
                                // Обновляем фильтры и карту после применения параметров
                                self.updateCurrentFilters();
                                self.updateCount();
                                // Ждем инициализации карты перед обновлением
                                self.waitForMapAndUpdate();
                            });
                        } else {
                            $select.val(propertyType);
                            console.log('[poisk-kvartiry-filter] Re-applied property_type from URL:', propertyType);
                        }
                    }
                }
                
                self.updateCurrentFilters();
                self.updateCount();
                // Ждем инициализации карты перед обновлением
                self.waitForMapAndUpdate();
                if (hasParams) {
                    console.log('[poisk-kvartiry-filter] Filters and map updated from URL parameters');
                } else {
                    console.log('[poisk-kvartiry-filter] No URL parameters, showing all objects');
                }
            }, 500);
        },
        
        populateSelect: function(selector, options, placeholder) {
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
            options.forEach(function(option) {
                const $option = $('<option></option>')
                    .attr('value', option.value)
                    .text(option.label);
                $select.append($option);
            });
            
            // Добавляем опции в custom-options
            options.forEach(function(option) {
                const $customOption = $('<div class="custom-option" data-value="' + option.value + '">' + option.label + '</div>');
                $optionsList.append($customOption);
            });
            
            // Обновляем обработчики для всех опций (включая новые)
            $optionsList.find('.custom-option').off('click.poisk-kvartiry').on('click.poisk-kvartiry', function() {
                const value = $(this).data('value') || $(this).attr('data-value') || '';
                const text = $(this).text().trim();
                
                $select.val(value);
                $customSelect.find('.custom-select__trigger').text(text);
                $optionsList.find('.custom-option').removeClass('selected');
                $(this).addClass('selected');
                $customSelect.removeClass('open');
                
                // Обновляем фильтры
                PoiskKvartiryFilter.updateCurrentFilters();
                PoiskKvartiryFilter.updateCountDebounced();
                PoiskKvartiryFilter.updateMap();
            });
            
            // Устанавливаем первую опцию как выбранную
            const firstText = $select.find('option:first').text();
            $select.val('');
            $customSelect.find('.custom-select__trigger').text(firstText);
            $firstCustomOption.addClass('selected');
        },
        
        initEventHandlers: function() {
            const self = this;
            
            // Обработчик отправки формы
            $('.filters.poisk-kvartiry-filters').on('submit', function(e) {
                e.preventDefault();
                self.formSubmissionInProgress = true;
                self.updateMap();
                self.updateCount();
            });
            
            // Обработчик изменения полей (обновляем счетчик и карту)
            $('.filters.poisk-kvartiry-filters select, .filters.poisk-kvartiry-filters input[type="text"]').on('change input', function() {
                self.updateCurrentFilters();
                self.updateCountDebounced();
                self.updateMapDebounced();
            });
            
            // Обработчик кнопки "Найти"
            $('#poisk-kvartiry-search-button').on('click', function(e) {
                e.preventDefault();
                self.formSubmissionInProgress = true;
                self.updateMap();
                self.updateCount();
            });
            
            // Обработчик кнопки "Еще фильтры"
            $('#poisk-kvartiry-more-filters').on('click', function(e) {
                e.preventDefault();
                // Здесь можно добавить логику для показа дополнительных фильтров
                console.log('More filters clicked');
            });
            
            // Обработчик кнопки "Объектов списком"
            $('#poisk-kvartiry-view-list').on('click', function(e) {
                e.preventDefault();
                self.toggleListView();
            });
            
            // Обработчик кнопки "Near me"
            $('#poisk-kvartiry-near-me').on('click', function(e) {
                e.preventDefault();
                self.findNearMe();
            });
            
            // Обработчики масштабирования карты (Leaflet)
            $('#poisk-kvartiry-zoom-in').on('click', function(e) {
                e.preventDefault();
                if (self.map) {
                    self.map.zoomIn();
                }
            });
            
            $('#poisk-kvartiry-zoom-out').on('click', function(e) {
                e.preventDefault();
                if (self.map) {
                    self.map.zoomOut();
                }
            });
        },
        
        updateCurrentFilters: function() {
            // Проверяем URL параметры, если значение не установлено в селекте
            const urlParams = new URLSearchParams(window.location.search);
            const urlPropertyType = urlParams.get('property_type') || '';
            const urlRooms = urlParams.get('rooms') || '';
            
            // Получаем значение из селекта или из URL
            let propertyType = $('#poisk-kvartiry-property_type').val() || urlPropertyType || '';
            let rooms = $('#poisk-kvartiry-rooms').val() || urlRooms || '';
            
            this.currentFilters = {
                'poisk-kvartiry-metro': $('#poisk-kvartiry-metro').val() || '',
                'poisk-kvartiry-property_type': propertyType,
                'poisk-kvartiry-rooms': rooms,
                'poisk-kvartiry-price': $('#poisk-kvartiry-price').val() || '',
                'poisk-kvartiry-search': $('#poisk-kvartiry-search').val() || ''
            };
            
            // Добавляем все остальные GET-параметры из URL (features, developer и т.д.)
            urlParams.forEach((value, key) => {
                // Пропускаем уже обработанные параметры
                if (!['property_type', 'rooms', 'price', 'price_range', 'search', 'area_from', 'area_to', 'price_from', 'price_to', 'finishing', 'metro'].includes(key)) {
                    if (value && value !== '' && value !== 'default') {
                        // Добавляем как с префиксом, так и без (для совместимости с AJAX)
                        this.currentFilters['poisk-kvartiry-' + key] = value;
                        this.currentFilters[key] = value;
                        console.log('[poisk-kvartiry-filter] Added URL parameter to filters:', key, '=', value);
                    }
                }
            });
            
            console.log('[poisk-kvartiry-filter] Current filters:', this.currentFilters);
        },
        
        /**
         * Ждет инициализации карты и затем обновляет её
         */
        waitForMapAndUpdate: function() {
            const self = this;
            let attempts = 0;
            const maxAttempts = 20; // 2 секунды максимум
            
            const checkMap = setInterval(function() {
                attempts++;
                if (self.map) {
                    clearInterval(checkMap);
                    console.log('[poisk-kvartiry-filter] Map is ready, updating...');
                    self.updateMap();
                } else if (attempts >= maxAttempts) {
                    clearInterval(checkMap);
                    console.warn('[poisk-kvartiry-filter] Map not initialized after timeout, will update when map is ready');
                }
            }, 100);
        },
        
        /**
         * Получает название термина по slug через AJAX
         * @param {string} slug - slug термина
         * @param {function} callback - функция обратного вызова с названием термина
         */
        getTermName: function(slug, callback) {
            if (typeof nedv_poisk_kvartiry_ajax === 'undefined') {
                console.warn('[poisk-kvartiry-filter] nedv_poisk_kvartiry_ajax не определен, используем slug');
                callback(slug);
                return;
            }
            
            $.ajax({
                url: nedv_poisk_kvartiry_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'nedv_poisk_kvartiry_get_term_name',
                    slug: slug,
                    nonce: nedv_poisk_kvartiry_ajax.nonce
                },
                success: function(response) {
                    if (response.success && response.data && response.data.name) {
                        console.log('[poisk-kvartiry-filter] Получено название термина:', response.data.name);
                        callback(response.data.name);
                    } else {
                        console.warn('[poisk-kvartiry-filter] Не удалось получить название термина, используем slug');
                        callback(slug);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('[poisk-kvartiry-filter] Ошибка при получении названия термина:', error);
                    callback(slug);
                }
            });
        },
        
        updateCount: function() {
            const self = this;
            if (self.formSubmissionInProgress) {
                return;
            }
            
            if (typeof nedv_poisk_kvartiry_ajax === 'undefined') {
                console.error('nedv_poisk_kvartiry_ajax is not defined');
                return;
            }
            
            this.updateCurrentFilters();
            const params = Object.assign({}, this.currentFilters);
            params.action = 'nedv_poisk_kvartiry_count_properties';
            params.nonce = nedv_poisk_kvartiry_ajax.nonce;
            
            // Также передаем параметры без префикса для совместимости с AJAX обработчиком
            if (params['poisk-kvartiry-property_type']) {
                params.property_type = params['poisk-kvartiry-property_type'];
            }
            if (params['poisk-kvartiry-rooms']) {
                params.rooms = params['poisk-kvartiry-rooms'];
            }
            if (params['poisk-kvartiry-price']) {
                params.price = params['poisk-kvartiry-price'];
            }
            if (params['poisk-kvartiry-search']) {
                params.search = params['poisk-kvartiry-search'];
            }
            
            $.ajax({
                url: nedv_poisk_kvartiry_ajax.ajax_url,
                type: 'POST',
                data: params,
                success: function(response) {
                    if (response.success) {
                        const total = response.data.total;
                        $('#poisk-kvartiry-view-list').text(total + ' объектов списком');
                    } else {
                        console.error('Failed to get property count:', response.data.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX error counting properties:', status, error);
                }
            });
        },
        
        initMap: function() {
            console.log('[poisk-kvartiry-filter] initMap() called');
            
            // Проверяем наличие Leaflet
            if (typeof L === 'undefined') {
                console.error('[poisk-kvartiry-filter] Leaflet is not loaded');
                const mapDiv = document.getElementById('poisk-kvartiry-mapDiv');
                if (mapDiv) {
                    mapDiv.innerHTML = '<div style="display: flex; align-items: center; justify-content: center; height: 100%; color: #666;">❌ Leaflet не загружен</div>';
                }
                return;
            }
            
            console.log('[poisk-kvartiry-filter] Leaflet is available');
            
            const self = this;
            const mapDiv = document.getElementById('poisk-kvartiry-mapDiv');
            
            if (!mapDiv) {
                console.error('[poisk-kvartiry-filter] Map container poisk-kvartiry-mapDiv not found');
                console.log('[poisk-kvartiry-filter] Available map containers:', document.querySelectorAll('[id*="map"]'));
                return;
            }
            
            console.log('[poisk-kvartiry-filter] Map container found:', mapDiv);
            console.log('[poisk-kvartiry-filter] Container dimensions:', mapDiv.offsetWidth, 'x', mapDiv.offsetHeight);
            
            // Проверяем, что карта еще не инициализирована
            if (self.map) {
                console.warn('[poisk-kvartiry-filter] Map already initialized');
                return;
            }
            
            try {
                console.log('[poisk-kvartiry-filter] Creating Leaflet map...');
                // Создаем карту Leaflet
                self.map = L.map('poisk-kvartiry-mapDiv').setView([55.7539, 37.6208], 12);
                console.log('[poisk-kvartiry-filter] Map created:', self.map);
                
                // Добавляем слой карты
                console.log('[poisk-kvartiry-filter] Adding tile layer...');
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors',
                    maxZoom: 18
                }).addTo(self.map);
                console.log('[poisk-kvartiry-filter] Tile layer added');
                
                // Принудительно обновляем размер карты (иногда нужно для правильной инициализации)
                setTimeout(() => {
                    if (self.map) {
                        console.log('[poisk-kvartiry-filter] Invalidating map size and updating map');
                        self.map.invalidateSize();
                        // Обновляем фильтры из URL перед загрузкой объектов
                        self.updateCurrentFilters();
                        // Загружаем объекты на карту
                        self.updateMap();
                        // Обновляем счетчик
                        self.updateCount();
                    } else {
                        console.error('[poisk-kvartiry-filter] Map is null after timeout');
                    }
                }, 500);
            } catch (error) {
                console.error('[poisk-kvartiry-filter] Error initializing map:', error);
                console.error('[poisk-kvartiry-filter] Error stack:', error.stack);
                if (mapDiv) {
                    mapDiv.innerHTML = '<div style="display: flex; align-items: center; justify-content: center; height: 100%; color: #666; flex-direction: column;"><p>❌ Ошибка загрузки карты</p><p style="font-size: 14px; margin-top: 10px; color: #999;">' + error.message + '</p></div>';
                }
            }
        },
        
        updateMap: function() {
            console.log('[poisk-kvartiry-filter] updateMap() called');
            const self = this;
            
            if (!self.map) {
                console.error('[poisk-kvartiry-filter] Map is not initialized');
                return;
            }
            
            console.log('[poisk-kvartiry-filter] Map is available');
            
            if (typeof nedv_poisk_kvartiry_ajax === 'undefined') {
                console.error('[poisk-kvartiry-filter] nedv_poisk_kvartiry_ajax is not defined');
                return;
            }
            
            console.log('[poisk-kvartiry-filter] AJAX config:', nedv_poisk_kvartiry_ajax);
            
            this.updateCurrentFilters();
            const params = Object.assign({}, this.currentFilters);
            params.action = 'nedv_poisk_kvartiry_get_map_properties';
            params.nonce = nedv_poisk_kvartiry_ajax.nonce;
            
            // Также передаем параметры без префикса для совместимости с AJAX обработчиком
            if (params['poisk-kvartiry-property_type']) {
                params.property_type = params['poisk-kvartiry-property_type'];
            }
            if (params['poisk-kvartiry-rooms']) {
                params.rooms = params['poisk-kvartiry-rooms'];
            }
            if (params['poisk-kvartiry-price']) {
                params.price = params['poisk-kvartiry-price'];
            }
            if (params['poisk-kvartiry-search']) {
                params.search = params['poisk-kvartiry-search'];
            }
            
            console.log('[poisk-kvartiry-filter] Request params:', params);
            
            // Удаляем старые маркеры
            self.clearMarkers();
            
            console.log('[poisk-kvartiry-filter] Sending AJAX request...');
            $.ajax({
                url: nedv_poisk_kvartiry_ajax.ajax_url,
                type: 'POST',
                data: params,
                success: function(response) {
                    console.log('[poisk-kvartiry-filter] AJAX success:', response);
                    if (response.success && response.data.properties) {
                        console.log('[poisk-kvartiry-filter] Properties received:', response.data.properties.length);
                        // Сохраняем объекты для списка
                        self.properties = response.data.properties;
                        
                        self.addMarkersToMap(response.data.properties);
                        
                        // Обновляем счетчик
                        const total = response.data.total;
                        console.log('[poisk-kvartiry-filter] Total properties:', total);
                        $('#poisk-kvartiry-view-list').text(total + ' объектов списком');
                        
                        // Обновляем границы карты, если есть объекты
                        if (response.data.properties.length > 0) {
                            self.fitMapToBounds(response.data.properties);
                        }
                        
                        // Если список активен, обновляем его
                        if (self.isListViewActive) {
                            self.updateObjectsList(self.properties);
                        }
                    } else {
                        console.warn('[poisk-kvartiry-filter] No properties in response or response failed');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('[poisk-kvartiry-filter] AJAX error loading map properties:', status, error);
                    console.error('[poisk-kvartiry-filter] XHR:', xhr);
                    console.error('[poisk-kvartiry-filter] Response text:', xhr.responseText);
                },
                complete: function() {
                    setTimeout(() => {
                        self.formSubmissionInProgress = false;
                    }, 500);
                }
            });
        },
        
        clearMarkers: function() {
            const self = this;
            if (!self.map) return;
            
            // Удаляем все маркеры с карты (Leaflet)
            self.markers.forEach(function(marker) {
                self.map.removeLayer(marker);
            });
            self.markers = [];
        },
        
        addMarkersToMap: function(properties) {
            console.log('[poisk-kvartiry-filter] addMarkersToMap() called with', properties.length, 'properties');
            const self = this;
            if (!self.map) {
                console.error('[poisk-kvartiry-filter] Map not available in addMarkersToMap');
                return;
            }
            
            const bounds = [];
            let addedCount = 0;
            
            properties.forEach(function(property, index) {
                console.log('[poisk-kvartiry-filter] Processing property', index + 1, ':', property.id, property.title);
                
                let coordinates = null;
                
                // Пробуем получить координаты из разных источников
                if (property.coordinates && Array.isArray(property.coordinates) && property.coordinates.length === 2) {
                    // Способ 1: Массив coordinates [lat, lng]
                    coordinates = property.coordinates;
                    console.log('[poisk-kvartiry-filter] Coordinates from array:', coordinates);
                } else if (property.latitude && property.longitude) {
                    // Способ 2: Отдельные поля latitude и longitude
                    const lat = parseFloat(property.latitude);
                    const lng = parseFloat(property.longitude);
                    console.log('[poisk-kvartiry-filter] Coordinates from lat/lng:', lat, lng);
                    
                    if (isNaN(lat) || isNaN(lng)) {
                        console.warn('[poisk-kvartiry-filter] Invalid coordinates for property:', property.id);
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
                    
                    console.log('[poisk-kvartiry-filter] Creating marker for property', property.id);
                    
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
                    console.log('[poisk-kvartiry-filter] Marker added:', addedCount, 'at', coordinates);
                } else {
                    console.warn('[poisk-kvartiry-filter] Property', property.id, 'has no valid coordinates. Available:', {
                        coordinates: property.coordinates,
                        latitude: property.latitude,
                        longitude: property.longitude
                    });
                }
            });
            
            console.log('[poisk-kvartiry-filter] Total markers added:', addedCount);
            console.log('[poisk-kvartiry-filter] Bounds array length:', bounds.length);
            
            // Подгоняем границы карты под все маркеры
            if (bounds.length > 0 && bounds.length > 1) {
                try {
                    console.log('[poisk-kvartiry-filter] Fitting bounds for', bounds.length, 'markers');
                    self.map.fitBounds(bounds, { padding: [20, 20] });
                } catch (error) {
                    console.warn('[poisk-kvartiry-filter] Error fitting bounds:', error);
                    // Если не удалось подогнать границы, просто центрируем на первом объекте
                    self.map.setView(bounds[0], 12);
                }
            } else if (bounds.length === 1) {
                console.log('[poisk-kvartiry-filter] Setting view to single marker');
                // Если один объект, центрируем на нем с зумом
                self.map.setView(bounds[0], 14);
            } else {
                console.warn('[poisk-kvartiry-filter] No valid bounds to set');
            }
        },
        
        generateMarkerContent: function(property) {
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
            if (property.rooms) {
                const roomsText = property.rooms === 'studio' ? 'Студия' : 
                                 property.rooms === 'free' ? 'Свободная планировка' :
                                 property.rooms + '-комнатная';
                content += '<p><strong>Комнат:</strong> ' + roomsText + '</p>';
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
        
        fitMapToBounds: function(properties) {
            // Эта функция больше не нужна, так как fitBounds вызывается в addMarkersToMap
            // Оставляем для обратной совместимости
        },
        
        findNearMe: function() {
            const self = this;
            
            if (!navigator.geolocation) {
                alert('Геолокация не поддерживается вашим браузером');
                return;
            }
            
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    const lat = position.coords.latitude;
                    const lon = position.coords.longitude;
                    
                    if (self.map) {
                        self.map.setView([lat, lon], 15);
                    }
                },
                function(error) {
                    console.error('Geolocation error:', error);
                    alert('Не удалось определить ваше местоположение');
                }
            );
        },
        
        createListContainer: function() {
            const self = this;
            
            // Проверяем, не создан ли уже контейнер
            if (document.querySelector('.poisk-kvartiry-objects-list-container')) {
                return;
            }
            
            const mapSection = document.querySelector('.map-section');
            if (!mapSection) {
                console.warn('[poisk-kvartiry-filter] Map section not found');
                return;
            }
            
            const listContainer = document.createElement('div');
            listContainer.className = 'poisk-kvartiry-objects-list-container';
            listContainer.style.display = 'none';
            listContainer.innerHTML = `
                <div class="objects-list-header">
                    <h3>Найденные объекты</h3>
                    <button class="btn back-to-map" id="poisk-kvartiry-back-to-map">К карте</button>
                </div>
                <div class="objects-list-content">
                    <!-- Здесь будут карточки объектов -->
                </div>
            `;
            
            mapSection.appendChild(listContainer);
            
            // Обработчик кнопки "К карте"
            const backButton = listContainer.querySelector('#poisk-kvartiry-back-to-map');
            if (backButton) {
                backButton.addEventListener('click', function() {
                    self.toggleListView();
                });
            }
            
            console.log('[poisk-kvartiry-filter] List container created');
        },
        
        toggleListView: function() {
            const self = this;
            
            const mapContainer = document.querySelector('.map-container');
            const listContainer = document.querySelector('.poisk-kvartiry-objects-list-container');
            const viewListButton = document.getElementById('poisk-kvartiry-view-list');
            
            if (!mapContainer || !listContainer) {
                console.warn('[poisk-kvartiry-filter] Map or list container not found');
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
            
            console.log('[poisk-kvartiry-filter] View toggled, list view active:', self.isListViewActive);
        },
        
        updateObjectsList: function(properties) {
            const self = this;
            const listContent = document.querySelector('.poisk-kvartiry-objects-list-container .objects-list-content');
            
            if (!listContent) {
                console.warn('[poisk-kvartiry-filter] List content not found');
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
            
            console.log('[poisk-kvartiry-filter] Updating list with', properties.length, 'properties');
            
            // Создаем структуру offers-row для карточек (как в других шаблонах)
            let cardsHTML = '<div class="offers-row">';
            
            // Генерируем карточки объектов
            cardsHTML += properties.map(function(property) {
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
        
        generatePropertyCard: function(property) {
            // Используем точно такую же структуру, как в home-filter/ajax-handler.php
            
            // Форматируем данные
            const priceFormatted = property.price 
                ? (typeof property.price === 'number' 
                    ? property.price.toLocaleString('ru-RU', {minimumFractionDigits: 0, maximumFractionDigits: 0})
                    : String(property.price).replace(/\s/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, ' '))
                : '';
            
            // Используем rooms для комнат
            const roomsText = property.rooms 
                ? (property.rooms === 'studio' || property.rooms === '1' || property.rooms === 1 ? '1-комн.' : 
                       property.rooms === 'free' ? '' :
                       property.rooms + '-комн.')
                : '';
            
            const areaText = property.area ? ', ' + property.area + ' м²' : '';
            const floorText = property.floor ? ', ' + property.floor + ' этаж' : '';
            
            const imageUrl = property.thumbnail || ((typeof nedv_theme_uri !== 'undefined' ? nedv_theme_uri : '') + '/template-nedv/assets/img/property-default.jpg');
            const propertyUrl = property.permalink || '#';
            
            // Формируем изображение
            const imageHTML = property.thumbnail 
                ? `<div class="swiper offerSwiper"><div class="swiper-wrapper"><div class="swiper-slide"><img src="${imageUrl}" alt="${property.title || 'Объект'}" class="swiper-lazy"></div></div></div>`
                : `<img src="${imageUrl}" alt="${property.title || 'Объект'}">`;
            
            // Формируем описание (excerpt)
            const excerpt = property.excerpt || property.title || '';
            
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
                                <span>${roomsText} квартира${areaText}${floorText}</span>
                            </a>
                            <p>${excerpt}</p>
                            <ul class="offer-tag unstyled">
                                ${property.is_action ? '<li class="action">Акция</li>' : ''}
                                ${property.finishing ? '<li>' + property.finishing + '</li>' : ''}
                            </ul>
                        </div>
                        <div class="offer-developer">
                            <ul class="offer-features unstyled">
                                ${property.building ? '<li class="feature building">ЖК «' + property.building + '»</li>' : ''}
                                ${property.delivery ? '<li class="feature delivery">' + property.delivery + '</li>' : ''}
                                ${property.metro ? '<li class="feature metro">' + property.metro + '</li>' : ''}
                                ${property.address ? '<li class="feature place">' + property.address + '</li>' : ''}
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
                                ${property.old_price && parseFloat(property.old_price) > 0 ? '<span class="old-price">' + parseFloat(property.old_price).toLocaleString('ru-RU', {minimumFractionDigits: 0, maximumFractionDigits: 0}) + ' ₽</span>' : ''}
                                ${priceFormatted ? '<span class="current-price">' + priceFormatted + ' ₽<span class="analysis"></span></span>' : ''}
                                ${property.area && priceFormatted ? '<span class="price-meter">' + Math.round(parseFloat(priceFormatted.replace(/\s/g, '')) / parseFloat(property.area)).toLocaleString('ru-RU', {minimumFractionDigits: 0, maximumFractionDigits: 0}) + ' ₽/м²</span>' : ''}
                            </div>
                            <div class="offer-btn">
                                <a href="tel:+76776008808" class="btn btn-outline-green">+7 (677) 600-88-08</a>
                                <button class="btn btn-green btn-modal" data-modal="#modal1">Назначить просмотр</button>
                                <a href="${propertyUrl}" class="btn btn-outline-blue">Подробнее</a>
                            </div>
                        </div>
                        <div class="offer-descrition">
                            <p>${excerpt}</p>
                        </div>
                    </div>
                </div>
            `;
        }
    };
    
    // Инициализация - ждем полной загрузки DOM и Leaflet
    console.log('[poisk-kvartiry-filter] Document ready state:', document.readyState);
    
    if (document.readyState === 'loading') {
        console.log('[poisk-kvartiry-filter] DOM is still loading, waiting for DOMContentLoaded');
        document.addEventListener('DOMContentLoaded', function() {
            console.log('[poisk-kvartiry-filter] DOMContentLoaded fired');
            // Ждем немного, чтобы Leaflet точно загрузился
            setTimeout(() => {
                console.log('[poisk-kvartiry-filter] Calling init() after timeout');
                PoiskKvartiryFilter.init();
            }, 200);
        });
    } else {
        console.log('[poisk-kvartiry-filter] DOM already loaded, scheduling init');
        // DOM уже загружен
        setTimeout(() => {
            console.log('[poisk-kvartiry-filter] Calling init() after timeout');
            PoiskKvartiryFilter.init();
        }, 300);
    }
    
    // Экспортируем для глобального доступа, если нужно
    window.PoiskKvartiryFilter = PoiskKvartiryFilter;
    console.log('[poisk-kvartiry-filter] Module exported to window.PoiskKvartiryFilter');
    
});

