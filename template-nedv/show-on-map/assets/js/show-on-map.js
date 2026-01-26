/**
 * Модуль "Показать на карте"
 * Обрабатывает клики по кнопке "Показать на карте" и перенаправляет на страницы с картой
 *
 * @package nedv
 */

(function ($) {
    'use strict';

    /**
     * Определяет тип недвижимости на основе текущей страницы
     * @returns {string} 'kvartiry' или 'doma'
     */
    function detectPropertyType() {
        // Проверяем наличие фильтра домов (самый надежный способ)
        if ($('.doma-filters, form.doma-filters').length > 0 || $('#doma-property_type, #doma-rooms, #doma-floors').length > 0) {
            console.log('[show-on-map] Определен тип: doma (по наличию doma-filters)');
            return 'doma';
        }

        // Проверяем URL
        const url = window.location.href.toLowerCase();
        const pathname = window.location.pathname.toLowerCase();

        // Страницы домов - проверяем различные варианты URL
        if (
            url.includes('/doma/') ||
            url.includes('/domov/') ||
            url.includes('taunhausy') ||
            url.includes('poselki') ||
            url.includes('usadby') ||
            url.includes('zagorodnaya-nedvizhimost') ||
            pathname.includes('/doma/') ||
            pathname.includes('/domov/') ||
            pathname.includes('taunhausy') ||
            pathname.includes('poselki') ||
            pathname.includes('usadby') ||
            document.body.classList.contains('page-dom') ||
            document.body.classList.contains('taxonomy-property_type-doma') ||
            document.body.classList.contains('taxonomy-property_type-taunhausy') ||
            document.body.classList.contains('taxonomy-property_type-poselki') ||
            document.body.classList.contains('taxonomy-property_type-usadby') ||
            document.body.classList.contains('taxonomy-property_type-zagorodnaya-nedvizhimost')
        ) {
            console.log('[show-on-map] Определен тип: doma (по URL или классам body)');
            return 'doma';
        }

        // Страницы квартир
        if (
            url.includes('/kvartiry/') ||
            url.includes('/kvartir/') ||
            pathname.includes('/kvartiry/') ||
            pathname.includes('/kvartir/') ||
            document.body.classList.contains('page-kvartiry') ||
            document.body.classList.contains('taxonomy-property_type-kvartiry')
        ) {
            console.log('[show-on-map] Определен тип: kvartiry (по URL или классам body)');
            return 'kvartiry';
        }

        // Проверяем селекторы на странице для определения типа
        if ($('.apartment-row, .kvartiry-row').length > 0) {
            console.log('[show-on-map] Определен тип: kvartiry (по селекторам)');
            return 'kvartiry';
        }
        if ($('.doma-row, .house-row').length > 0) {
            console.log('[show-on-map] Определен тип: doma (по селекторам)');
            return 'doma';
        }

        // По умолчанию квартиры
        console.log('[show-on-map] Определен тип: kvartiry (по умолчанию)');
        return nedvShowOnMap?.default_map_type || 'kvartiry';
    }

    /**
     * Получает URL страницы карты на основе типа недвижимости
     * @param {string} propertyType - тип недвижимости ('kvartiry' или 'doma')
     * @returns {string} URL страницы карты
     */
    function getMapUrl(propertyType) {
        if (!nedvShowOnMap) {
            console.error('[show-on-map] nedvShowOnMap не инициализирован');
            return '#';
        }

        if (propertyType === 'doma') {
            return nedvShowOnMap.map_doma_url || '/poisk-doma/';
        }

        // По умолчанию квартиры
        return nedvShowOnMap.map_kvartiry_url || '/poisk-kvartiry/';
    }

    /**
     * Собирает текущие фильтры из формы и GET-параметров URL
     * @returns {Object} Объект с параметрами фильтра
     */
    function getCurrentFilters() {
        let filters = {};

        // Сначала собираем все GET-параметры из текущего URL
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.forEach((value, key) => {
            if (value && value !== '' && value !== 'default') {
                filters[key] = value;
            }
        });
        console.log('[show-on-map] GET-параметры из URL:', filters);

        // Пытаемся использовать DomaFilter.getFormData() если доступен (для фильтра домов)
        if (typeof DomaFilter !== 'undefined' && typeof DomaFilter.getFormData === 'function') {
            try {
                const domaFilters = DomaFilter.getFormData();
                // Объединяем с GET-параметрами (GET-параметры имеют приоритет)
                filters = Object.assign({}, domaFilters, filters);
                console.log('[show-on-map] Фильтры получены через DomaFilter.getFormData():', filters);
            } catch (e) {
                console.warn('[show-on-map] Ошибка при получении фильтров через DomaFilter:', e);
            }
        }

        // Очистка имени поля от массива и префиксов
        function cleanFieldName(name) {
            if (!name) return '';
            // Убираем префикс doma- если есть
            if (name.startsWith('doma-')) {
                name = name.replace('doma-', '');
            }
            // Убираем [] из имени (для массивов)
            name = name.replace(/\[\]$/, '');
            return name;
        }

        // Собираем значения из всех селектов фильтров
        $('.filter-form select, .filters select, form.doma-filters select, .doma-filters select').each(function () {
            const $select = $(this);
            const rawName = $select.attr('name') || $select.attr('id') || '';
            const name = cleanFieldName(rawName);
            let value = $select.val();
            
            if (!name) return;
            
            // Обработка массивов (multiple select)
            if (rawName.includes('[]') || Array.isArray(value)) {
                const roomsArray = Array.isArray(value) ? value : (value ? [value] : []);
                if (roomsArray.length > 0) {
                    // Для массива rooms сохраняем как строку через запятую или как массив
                    filters[name] = roomsArray;
                }
            } else if (value && value !== '' && value !== 'default') {
                filters[name] = value;
            }
        });

        // Собираем значения из input полей
        $('.filter-form input[type="text"], .filter-form input[type="number"], .filters input[type="text"], .filters input[type="number"], form.doma-filters input[type="text"], form.doma-filters input[type="number"], .doma-filters input[type="text"], .doma-filters input[type="number"]').each(function () {
            const $input = $(this);
            const rawName = $input.attr('name') || $input.attr('id') || '';
            const name = cleanFieldName(rawName);
            let value = $input.val();
            
            if (!name || !value) return;
            
            // Убираем пробелы из числовых значений
            if (name.includes('min') || name.includes('max') || name.includes('price') || name.includes('area') || name.includes('from') || name.includes('to')) {
                value = String(value || '').replace(/\s/g, '');
            }
            
                if (value && value !== '') {
                filters[name] = value;
            }
        });

        // Определяем текущий термин таксономии из URL (если это страница таксономии)
        // Проверяем URL на наличие /tip/термин/
        const currentUrl = window.location.pathname;
        const taxonomyMatch = currentUrl.match(/\/tip\/([^\/]+)/);
        if (taxonomyMatch && taxonomyMatch[1]) {
            const taxonomyTerm = taxonomyMatch[1];
            // Если property_type еще не установлен в фильтрах, добавляем его из URL
            if (!filters.property_type || filters.property_type === '') {
                filters.property_type = taxonomyTerm;
                console.log('[show-on-map] Добавлен property_type из URL таксономии:', taxonomyTerm);
            }
        }

        // GET-параметры уже собраны в начале функции, поэтому просто возвращаем фильтры
        return filters;
    }

    /**
     * Сохраняет текущие фильтры в localStorage для передачи на страницу карты
     */
    function saveCurrentFilters() {
        const filters = getCurrentFilters();

        // Сохраняем в localStorage
        if (Object.keys(filters).length > 0) {
            localStorage.setItem('nedv_map_filters', JSON.stringify(filters));
            console.log('[show-on-map] Фильтры сохранены в localStorage:', filters);
        } else {
            // Очищаем старые фильтры, если новых нет
            localStorage.removeItem('nedv_map_filters');
        }
    }

    /**
     * Формирует URL с параметрами фильтра
     * @param {string} baseUrl - Базовый URL страницы карты
     * @param {Object} filters - Объект с параметрами фильтра
     * @returns {string} URL с параметрами
     */
    function buildMapUrlWithFilters(baseUrl, filters) {
        const url = new URL(baseUrl, window.location.origin);
        
        // Преобразуем параметры из формата home-filter в формат страницы карты
        const transformedFilters = {};
        
        // Сначала добавляем все GET-параметры из текущего URL (features, developer и т.д.)
        const currentUrlParams = new URLSearchParams(window.location.search);
        currentUrlParams.forEach((value, key) => {
            if (value && value !== '' && value !== 'default') {
                transformedFilters[key] = value;
            }
        });
        
        // property_type - передаем как есть
        if (filters.property_type && filters.property_type !== '' && filters.property_type !== 'default') {
            transformedFilters.property_type = filters.property_type;
        }
        
        // rooms - преобразуем массив в строку (берем первое значение или объединяем через запятую)
        if (filters.rooms) {
            if (Array.isArray(filters.rooms) && filters.rooms.length > 0) {
                // Для страницы карты передаем первое значение или все через запятую
                transformedFilters.rooms = filters.rooms.join(',');
            } else if (filters.rooms !== '' && filters.rooms !== 'default') {
                transformedFilters.rooms = filters.rooms;
            }
        }
        
        // price_from и price_to - преобразуем в price_range в формате "min-max"
        // Передаем только если указаны оба параметра или хотя бы один с валидным значением
        const priceFrom = filters.price_from ? String(filters.price_from).replace(/\s/g, '') : '';
        const priceTo = filters.price_to ? String(filters.price_to).replace(/\s/g, '') : '';
        if (priceFrom && priceTo) {
            // Оба параметра указаны - формируем диапазон
            transformedFilters.price = priceFrom + '-' + priceTo;
        } else if (priceFrom && !priceTo) {
            // Только price_from - не передаем (чтобы показать все до бесконечности)
            // Или можно передать как priceFrom-999999999, но лучше не передавать вообще
        } else if (!priceFrom && priceTo) {
            // Только price_to - не передаем (чтобы показать все от 0)
            // Или можно передать как 0-priceTo, но лучше не передавать вообще
        }
        // Если оба пустые - не передаем price вообще
        
        // search - передаем как есть
        if (filters.search && filters.search !== '') {
            transformedFilters.search = filters.search;
        }
        
        // area_from и area_to - передаем как есть (если страница карты их поддерживает)
        if (filters.area_from && filters.area_from !== '') {
            transformedFilters.area_from = String(filters.area_from).replace(/\s/g, '');
        }
        if (filters.area_to && filters.area_to !== '') {
            transformedFilters.area_to = String(filters.area_to).replace(/\s/g, '');
        }
        
        // finishing - передаем как есть (если страница карты его поддерживает)
        if (filters.finishing && filters.finishing !== '' && filters.finishing !== 'default') {
            transformedFilters.finishing = filters.finishing;
        }
        
        // features и другие параметры - передаем как есть
        if (filters.features && filters.features !== '' && filters.features !== 'default') {
            transformedFilters.features = filters.features;
        }
        
        // developer и другие параметры - передаем как есть
        if (filters.developer && filters.developer !== '' && filters.developer !== 'default') {
            transformedFilters.developer = filters.developer;
        }
        
        // Добавляем преобразованные параметры в URL
        Object.keys(transformedFilters).forEach(key => {
            const value = transformedFilters[key];
            if (value && value !== '' && value !== 'default') {
                url.searchParams.set(key, value);
            }
        });

        return url.toString();
    }

    /**
     * Обработчик перехода на карту с фильтрами
     */
    function handleMapClick(e) {
        e.preventDefault();
        e.stopPropagation(); // Предотвращаем всплытие события

        const $button = $(this);
        console.log('[show-on-map] Клик по кнопке "Показать на карте"', $button);

        // Проверяем, находится ли кнопка в контексте фильтра домов
        const isInDomaFilter = $button.closest('.doma-filters, form.doma-filters').length > 0 || 
                               $button.closest('.filter-more, .filter-btn-group').siblings('.doma-filters').length > 0 ||
                               $('.doma-filters').length > 0;

        // Определяем тип недвижимости
        let propertyType = detectPropertyType();
        
        // Если кнопка в контексте фильтра домов, принудительно устанавливаем тип
        if (isInDomaFilter) {
            propertyType = 'doma';
            console.log('[show-on-map] Кнопка в контексте фильтра домов, принудительно устанавливаем тип: doma');
        }
        
        console.log('[show-on-map] Определен тип недвижимости:', propertyType);

        // Получаем текущие фильтры
        const filters = getCurrentFilters();
        console.log('[show-on-map] Собранные фильтры:', filters);

        // Сохраняем текущие фильтры в localStorage
        saveCurrentFilters();

        // Получаем базовый URL страницы карты
        const baseMapUrl = getMapUrl(propertyType);
        console.log('[show-on-map] Базовый URL страницы карты:', baseMapUrl);

        if (!baseMapUrl || baseMapUrl === '#') {
            console.error('[show-on-map] Не удалось определить URL страницы карты');
            return;
        }

        // Формируем URL с параметрами фильтра
        const mapUrlWithFilters = buildMapUrlWithFilters(baseMapUrl, filters);
        console.log('[show-on-map] Переход на страницу карты с фильтрами:', mapUrlWithFilters);

        // Переход на страницу карты
        window.location.href = mapUrlWithFilters;
    }

    /**
     * Инициализация модуля
     */
    function init() {
        console.log('[show-on-map] Модуль инициализирован');

        // Обработчик клика по кнопке "Показать на карте" (иконка 3)
        $(document).on('click', '.filter-btn.icon3, .filter-btn[data-action="map"]', function(e) {
            console.log('[show-on-map] Клик по .filter-btn.icon3');
            handleMapClick.call(this, e);
        });

        // Обработчик клика по ссылке "Смотреть на карте"
        $(document).on('click', '.filtr-view', function(e) {
            console.log('[show-on-map] Клик по .filtr-view');
            handleMapClick.call(this, e);
        });

        // Дополнительная проверка: если кнопки уже есть на странице, привязываем обработчики напрямую
        $(document).ready(function() {
            $('.filtr-view').each(function() {
                const $btn = $(this);
                if (!$btn.data('show-on-map-handler')) {
                    $btn.data('show-on-map-handler', true);
                    console.log('[show-on-map] Найдена кнопка .filtr-view, обработчик привязан');
                }
            });
            
            $('.filter-btn.icon3').each(function() {
                const $btn = $(this);
                if (!$btn.data('show-on-map-handler')) {
                    $btn.data('show-on-map-handler', true);
                    console.log('[show-on-map] Найдена кнопка .filter-btn.icon3, обработчик привязан');
                }
            });
        });
    }

    // Инициализация при готовности DOM
    $(document).ready(function () {
        init();
    });

    // Также инициализация для динамически добавленных элементов
    $(document).ready(function () {
        // Повторная инициализация для AJAX-контента (если нужно)
        if (typeof $(document.body).on === 'function') {
            // Обработчик уже установлен через делегирование событий выше
        }
    });
})(jQuery);
