/**
 * Фильтр для страницы домов
 */

jQuery(document).ready(function($) {
    'use strict';
    
    const DEBUG = !!window.DOMA_FILTER_DEBUG;
    const debugLog = function(message, data) {
        if (!DEBUG) return;
        try {
            const line = data === undefined ? String(message) : (String(message) + ' ' + JSON.stringify(data));
            // console
            // eslint-disable-next-line no-console
            console.log('[DomaFilter debug]', message, data || '');
            // panel (if exists)
            const $out = $('#doma-debug-log');
            if ($out.length) {
                const prev = $out.text();
                $out.text((prev ? (prev + "\n") : '') + line);
            }
        } catch (e) {
            // ignore
        }
    };
    
    const DomaFilter = {
        init: function() {
            // Если на странице нет формы домов — не инициализируемся (защита от подключения скрипта на чужих шаблонах)
            if (!$('.doma-filters').length) {
                return;
            }

            // На всякий случай убираем старый оверлей логов (мог остаться из кеша/старой версии скрипта)
            const removeOldLogsOverlay = function() {
                $('#doma-filter-logs').remove();
            };
            removeOldLogsOverlay();
            // Если какой-то старый скрипт попытается снова вставить оверлей — удаляем сразу же
            if (window.MutationObserver && document.body) {
                const observer = new MutationObserver(function() {
                    removeOldLogsOverlay();
                });
                observer.observe(document.body, { childList: true, subtree: true });
            }

            this.initCustomSelects();
            // Запоминаем дефолтное значение типа недвижимости (важно для родительской страницы:
            // по умолчанию показываем ВСЁ из zagorodnaya-nedvizhimost, не сужая до "doma")
            this.initialPropertyType = $('#doma-property_type').val() || '';
            debugLog('init: initialPropertyType=', this.initialPropertyType);
            this.initEventHandlers();
            
            // Проверяем URL параметры при загрузке страницы и скроллим к фильтрам, если они есть
            this.checkUrlParamsAndScroll();
            // Обновляем счетчик после небольшой задержки, чтобы форма успела инициализироваться
            const self = this;
            setTimeout(function() {
                self.updateCount();
            }, 100);
        },
        
        initCustomSelects: function() {
            $('.doma-filters .custom-select-wrapper').each(function() {
                const $wrapper = $(this);
                const $select = $wrapper.find('select');
                const $customSelect = $wrapper.find('.custom-select');
            const $trigger = $customSelect.find('.custom-select__trigger');
                const $options = $customSelect.find('.custom-options');
            
                // Клик по триггеру
                $trigger.on('click', function(e) {
                e.stopPropagation();
                const isOpen = $customSelect.hasClass('open');
                $('.custom-select').removeClass('open');
                if (!isOpen) {
                    $customSelect.addClass('open');
                }
            });
            
                // Клик по опции
                $options.find('.custom-option').on('click', function() {
                    const value = $(this).data('value') || '';
                const text = $(this).text().trim();
                
                // Меняем нативный select и триггерим change, чтобы срабатывала фильтрация/подсчет
                $select.val(value).trigger('change');
                debugLog('custom-option click -> select change', { selectId: $select.attr('id'), value: value, text: text });
                $trigger.text(text);
                    $options.find('.custom-option').removeClass('selected');
                $(this).addClass('selected');
                $customSelect.removeClass('open');
                });
            });
            
            // Закрытие при клике вне
            $(document).on('click', function(e) {
                    if (!$(e.target).closest('.custom-select-wrapper').length) {
                $('.custom-select').removeClass('open');
                }
            });
        },
        
        initEventHandlers: function() {
            const self = this;
            
            // Отправка формы
            $('.doma-filters').on('submit', function(e) {
                e.preventDefault();
                self.filterProperties();
            });
            
            // Изменение полей
            $('.doma-filters input[type="text"]').on('input', function() {
                self.updateCount();
            });
            
            // Изменение селектов (в т.ч. скрытых под кастомным UI)
            // Для property_type сразу применяем фильтр (пользователь ожидает мгновенного переключения списка),
            // для остальных — только обновляем счетчик.
            $('.doma-filters').on('change', 'select', function() {
                if (this && this.id === 'doma-property_type') {
                    debugLog('select change: doma-property_type', { value: $(this).val() });
                    self.filterProperties();
                    return;
                }
                self.updateCount();
            });
            
            // Кнопка "Показать предложения"
            $('.doma-filters').on('click', '.filtr-btn-view', function(e) {
                e.preventDefault();
                e.stopPropagation();
                self.filterProperties();
            });
            
            // Сброс фильтров - перезагрузка страницы без GET параметров
            $('.doma-filters .filtr-btn-reset').on('click', function(e) {
                e.preventDefault();
                // Получаем базовый URL без параметров
                const baseUrl = window.location.protocol + '//' + window.location.host + window.location.pathname;
                // Перезагружаем страницу без GET параметров
                window.location.href = baseUrl;
            });
            
            // Форматирование чисел
            $('#doma-price_min, #doma-price_max, #doma-land_area_min, #doma-land_area_max').on('input', function() {
                let value = $(this).val().replace(/\s/g, '');
                if (value) {
                    value = parseInt(value).toLocaleString('ru-RU');
                    $(this).val(value);
                }
            });
        },
        
        getFormData: function() {
            // Получаем параметр features из URL
            const urlParams = new URLSearchParams(window.location.search);
            const features = urlParams.get('features') || '';
            
            // Определяем, находимся ли мы на странице родительского термина zagorodnaya-nedvizhimost
            const isParentTerm = this.isParentTermPage();
            
            const formData = {
                rooms: $('#doma-rooms').val() || '',
                floors: $('#doma-floors').val() || '',
                finishing: $('#doma-finishing').val() || '',
                land_area_min: String($('#doma-land_area_min').val() || '').replace(/\s/g, ''),
                land_area_max: String($('#doma-land_area_max').val() || '').replace(/\s/g, ''),
                price_min: String($('#doma-price_min').val() || '').replace(/\s/g, ''),
                price_max: String($('#doma-price_max').val() || '').replace(/\s/g, ''),
                search: $('#doma-search').val() || '',
                features: features,
            };
            
            const propertyType = $('#doma-property_type').val() || '';

            // На родительской странице НЕ отправляем дефолтный property_type (чтобы показывать всё),
            // но если пользователь выбрал другой тип — отправляем (чтобы фильтр сработал).
            if (isParentTerm) {
                const initial = this.initialPropertyType || '';
                if (propertyType && propertyType !== initial) {
                    formData.property_type = propertyType;
                }
            } else {
                if (propertyType) {
                    formData.property_type = propertyType;
                }
            }
            
            return formData;
        },
        
        isParentTermPage: function() {
            // Проверяем, находимся ли мы на странице родительского термина zagorodnaya-nedvizhimost
            // Это можно определить по URL или по данным, переданным через wp_localize_script
            const url = window.location.href;
            const urlPath = window.location.pathname;
            
            // Проверяем URL на наличие /tip/zagorodnaya-nedvizhimost
            if (urlPath.includes('/tip/zagorodnaya-nedvizhimost') || urlPath.includes('/zagorodnaya-nedvizhimost')) {
                return true;
            }
            
            // Также проверяем через данные, переданные из PHP (если они есть)
            if (typeof nedv_doma_ajax !== 'undefined' && nedv_doma_ajax.is_parent_term) {
                return nedv_doma_ajax.is_parent_term === true || nedv_doma_ajax.is_parent_term === '1';
            }
            
            return false;
        },
        
        updateCount: function() {
            if (typeof nedv_doma_ajax === 'undefined') {
                return;
            }
            
            const formData = this.getFormData();
            formData.action = 'nedv_doma_count_properties';
            formData.nonce = nedv_doma_ajax.nonce;
            debugLog('updateCount request', formData);

            $.post(nedv_doma_ajax.ajax_url, formData, function(response) {
                debugLog('updateCount response', response);
                if (response.success && response.data && response.data.total !== undefined) {
                    const total = parseInt(response.data.total) || 0;
                    const declension = DomaFilter.getDeclension(total);
                    // Обновляем кнопку "Показать X предложений"
                    $('.doma-filters .filtr-btn-view').text(`Показать ${total} ${declension}`);
                    // Обновляем счетчик "Найдено предложений" и subtitle
                    DomaFilter.updateCountDisplay(total);
                    }
            }, 'json');
        },
        
        filterProperties: function() {
            if (typeof nedv_doma_ajax === 'undefined') {
                return;
            }

            const formData = this.getFormData();
            formData.action = 'nedv_doma_filter_properties';
            formData.nonce = nedv_doma_ajax.nonce;
            formData.per_page = 12;
            formData.page = 1;
            debugLog('filterProperties request', formData);

            const $resultsContainer = $('.offers-row, .apartment-row');
            if (!$resultsContainer.length) {
                return;
                }

            $resultsContainer.addClass('loading');

            $.post(nedv_doma_ajax.ajax_url, formData, function(response) {
                debugLog('filterProperties response', response);
                $resultsContainer.removeClass('loading');
            
                if (response.success) {
                    if (response.data && response.data.html !== undefined) {
                        $resultsContainer.html(response.data.html || '<div class="no-content"><p>По заданным критериям ничего не найдено.</p></div>');
                
                // Инициализируем Swiper для новых карточек
                        setTimeout(function() {
                            DomaFilter.initSwipers();
                        }, 100);
                
                        // Инициализируем другие компоненты, если нужно
                        if (typeof initOfferSliders === 'function') {
                            setTimeout(function() {
                                initOfferSliders();
                            }, 100);
                }
                
                        // Обновляем URL без перезагрузки страницы
                        DomaFilter.updateURL(formData);
                    } else {
                        $resultsContainer.html('<div class="no-content"><p>Ошибка загрузки результатов.</p></div>');
                    }
                    
                    if (response.data && response.data.total !== undefined) {
                        const total = parseInt(response.data.total) || 0;
                        const declension = DomaFilter.getDeclension(total);
                        // Обновляем кнопку "Показать X предложений"
                        $('.doma-filters .filtr-btn-view').text(`Показать ${total} ${declension}`);
                        // Обновляем счетчик "Найдено предложений"
                        DomaFilter.updateCountDisplay(total);
                        
                        // Прокручиваем к фильтрам после успешной фильтрации
                        DomaFilter.scrollToFilters();
                        
                        // Сохраняем исходный порядок для сортировки
                        const $offersRow = $('.offers-row, .apartment-row');
                        if ($offersRow.length && !$offersRow.data('originalOrder')) {
                            const originalHTML = $offersRow.html();
                            $offersRow.data('originalOrder', originalHTML);
                        }
                    }
                    
                    // Обновляем опции фильтров после фильтрации
                    DomaFilter.updateFilterOptions();
                }
            }, 'json').fail(function() {
                $resultsContainer.removeClass('loading');
            });
        },
        
        updateFilterOptions: function() {
            if (typeof nedv_doma_ajax === 'undefined') {
                return;
            }
            
            const formData = this.getFormData();
            formData.action = 'nedv_doma_get_filter_options';
            formData.nonce = nedv_doma_ajax.nonce;
            
            $.post(nedv_doma_ajax.ajax_url, formData, function(response) {
                    if (response.success && response.data) {
                        const data = response.data;
                        
                    // Обновляем опции селектов
                    if (data.rooms_options && data.rooms_options.length > 0) {
                        DomaFilter.updateSelectOptions('#doma-rooms', data.rooms_options, 'Комнатность');
                    }
                    
                    if (data.floors_options && data.floors_options.length > 0) {
                        DomaFilter.updateSelectOptions('#doma-floors', data.floors_options, 'Этажей');
                        }
                        
                    if (data.finishing_options && data.finishing_options.length > 0) {
                        DomaFilter.updateSelectOptions('#doma-finishing', data.finishing_options, 'С отделкой, Под отделку');
                        }
                        
                    // Обновляем диапазоны
                    if (data.land_area_range) {
                        const $landMin = $('#doma-land_area_min');
                        const $landMax = $('#doma-land_area_max');
                        if (!$landMin.val()) {
                            $landMin.attr('placeholder', data.land_area_range.min || '0');
                        }
                        if (!$landMax.val()) {
                            $landMax.attr('placeholder', data.land_area_range.max || '0');
                        }
                    }
                    
                    if (data.price_range) {
                        const $priceMin = $('#doma-price_min');
                        const $priceMax = $('#doma-price_max');
                        if (!$priceMin.val()) {
                            $priceMin.attr('placeholder', data.price_range.min ? data.price_range.min.toLocaleString('ru-RU') : '0');
                        }
                        if (!$priceMax.val()) {
                            $priceMax.attr('placeholder', data.price_range.max ? data.price_range.max.toLocaleString('ru-RU') : '0');
                }
                    }
                }
            }, 'json');
        },
        
        updateSelectOptions: function(selectId, options, defaultText) {
            const $select = $(selectId);
            if (!$select.length) return;
            
            const $wrapper = $select.closest('.custom-select-wrapper');
            const $customSelect = $wrapper.find('.custom-select');
            const $trigger = $customSelect.find('.custom-select__trigger');
            const $optionsList = $customSelect.find('.custom-options');
            
            if (!$wrapper.length || !$customSelect.length || !$optionsList.length) {
                return;
            }
            
            const currentValue = $select.val();
            
            // Очищаем опции
                $select.find('option').remove();
                $optionsList.find('.custom-option').remove();
                
                // Добавляем дефолтную опцию
                $select.append($('<option>', {
                    value: '',
                    text: defaultText
                }));
                
                $optionsList.append($('<div>', {
                class: 'custom-option' + (currentValue === '' ? ' selected' : ''),
                    'data-value': '',
                    text: defaultText
                }));
            
            // Добавляем новые опции
            options.forEach(function(option) {
                const optionValue = option.value || '';
                const optionText = option.label || '';
                
                $select.append($('<option>', {
                    value: optionValue,
                    text: optionText,
                    selected: optionValue === currentValue
                }));
                
                $optionsList.append($('<div>', {
                    class: 'custom-option' + (optionValue === currentValue ? ' selected' : ''),
                    'data-value': optionValue,
                    text: optionText
                }));
            });
            
            // Обновляем триггер
                if (currentValue) {
                    const selectedOption = options.find(function(opt) { return opt.value === currentValue; });
                    if (selectedOption) {
                    $trigger.text(selectedOption.label);
                }
            } else {
                $trigger.text(defaultText);
            }
            
            // Переинициализируем обработчики
            $optionsList.find('.custom-option').off('click').on('click', function() {
                const value = $(this).data('value') || '';
                const text = $(this).text().trim();
                
                // Меняем нативный select и триггерим change, чтобы срабатывала фильтрация/подсчет
                $select.val(value).trigger('change');
                $trigger.text(text);
                $optionsList.find('.custom-option').removeClass('selected');
                $(this).addClass('selected');
                $customSelect.removeClass('open');
            });
        },

        initSwipers: function() {
            // Инициализация Swiper для карточек недвижимости
            $('.offers-row .offer-item, .apartment-row .offer-item').each(function(index) {
                const $item = $(this);
                const $mainSwiper = $item.find('.offerSwiper');
                const $thumbsSwiper = $item.find('.offerSwiper2');
                
                if (!$mainSwiper.length) return;
                
                // Проверяем, не инициализирован ли уже
                if ($mainSwiper.hasClass('swiper-initialized')) {
                    return;
                }
                
                // Уникальный ID для каждого слайдера
                const uniqueId = index;
                const mainSwiperId = `offerSwiper-offer-${uniqueId}`;
                const thumbsSwiperId = `offerSwiper2-offer-${uniqueId}`;
                
                // Настройки основного слайдера
                const mainSwiperConfig = {
                    slidesPerView: 1,
                    spaceBetween: 0,
                    loop: $mainSwiper.find('.swiper-slide').length > 1,
                    pagination: {
                        el: $mainSwiper.find('.swiper-pagination')[0],
                        type: 'fraction',
                    },
                    navigation: {
                        nextEl: $mainSwiper.find('.swiper-button-next')[0],
                        prevEl: $mainSwiper.find('.swiper-button-prev')[0],
                    },
                };
                
                // Если есть слайдер миниатюр, добавляем связь
                if ($thumbsSwiper.length && $thumbsSwiper.find('.swiper-slide').length > 1) {
                    mainSwiperConfig.thumbs = {
                        swiper: null, // Будет установлен после инициализации thumbs
                    };
                }
                
                // Инициализируем основной слайдер
                const mainSwiper = new Swiper($mainSwiper[0], mainSwiperConfig);
                
                // Инициализируем слайдер миниатюр, если есть
                if ($thumbsSwiper.length && $thumbsSwiper.find('.swiper-slide').length > 1) {
                    const thumbsSwiper = new Swiper($thumbsSwiper[0], {
                        spaceBetween: 8,
                        slidesPerView: 'auto',
                        freeMode: true,
                        watchSlidesProgress: true,
                    });
                    
                    // Связываем слайдеры
                    if (mainSwiper.thumbs) {
                        mainSwiper.thumbs.swiper = thumbsSwiper;
                    }
                }
            });
        },
        
        updateURL: function(formData) {
            // Обновляем URL с параметрами фильтра без перезагрузки страницы
            const url = new URL(window.location.href);
            
            // Удаляем все старые параметры фильтра
            ['property_type', 'rooms', 'floors', 'land_area_min', 'land_area_max', 
             'finishing', 'price_min', 'price_max', 'search', 'features'].forEach(function(param) {
                url.searchParams.delete(param);
            });
            
            // Добавляем новые параметры, если они есть
            Object.keys(formData).forEach(function(key) {
                if (formData[key] && key !== 'action' && key !== 'nonce' && key !== 'per_page' && key !== 'page') {
                    url.searchParams.set(key, formData[key]);
                }
            });
            
            // Обновляем URL без перезагрузки
            window.history.pushState({}, '', url.toString());
        },


        getDeclension: function(count) {
            const cases = [2, 0, 1, 1, 1, 2];
            const titles = ['предложение', 'предложения', 'предложений'];
            return titles[(count % 100 > 4 && count % 100 < 20) ? 2 : cases[Math.min(count % 10, 5)]];
        },
        
        initOfferListToggle: function() {
            const offerList = document.querySelector('.apartments-page .offer-list');
            if (!offerList) return;
            
            const ul = offerList.querySelector('ul');
            const btn = offerList.querySelector('.toggle-offers-btn');
            
            if (!ul || !btn) return;
            
            const self = this;
            
            function updateToggle() {
                if (window.innerWidth <= 767) {
                    ul.classList.add('collapsed');
                    btn.style.display = 'block';
                } else {
                    ul.classList.remove('collapsed');
                    btn.style.display = 'none';
                }
            }
            
            btn.addEventListener('click', function() {
                ul.classList.toggle('collapsed');
                btn.classList.toggle('active');
            });
            
            // Инициализация при загрузке
            updateToggle();
            
            // Обновление при ресайзе
            window.addEventListener('resize', updateToggle);
        },
        
        initViewToggle: function() {
            const self = this;
            
            // Обработчик клика на кнопки переключения вида
            $('.apartment-filters .filter-btn-table, .apartment-filters .filter-btn-list').on('click', function(e) {
                e.preventDefault();
                const $button = $(this);
                const viewType = $button.data('view');
                
                // На мобильных устройствах не разрешаем переключение на список
                if (viewType === 'list' && window.innerWidth < 768) {
                    return;
                }
                
                // Обновляем активную кнопку
                $('.apartment-filters .filter-btn').removeClass('active');
                $button.addClass('active');
                
                // Переключаем вид
                const $offersRow = $('.offers-row, .apartment-row');
                if (viewType === 'table') {
                    $offersRow.removeClass('offers-list').addClass('offers-table');
                } else if (viewType === 'list') {
                    $offersRow.removeClass('offers-table').addClass('offers-list');
                }
            });
            
            // Проверка и исправление вида на мобильных устройствах
            function checkMobileView() {
                const $offersRow = $('.offers-row, .apartment-row');
                if (!$offersRow.length) return;
                
                if (window.innerWidth < 768 && $offersRow.hasClass('offers-list')) {
                    $offersRow.removeClass('offers-list').addClass('offers-table');
                    $('.apartment-filters .filter-btn').removeClass('active');
                    $('.apartment-filters .filter-btn-table').addClass('active');
                }
            }
            
            // Инициализация при загрузке
            checkMobileView();
            window.addEventListener('resize', checkMobileView);
        },
        
        initSorting: function() {
            const self = this;
            
            // Инициализация кастомного селекта для сортировки
            const $sortWrapper = $('.apartment-filters .custom-select-wrapper');
            const $sortSelect = $('#doma-sorting');
            const $customSelect = $sortWrapper.find('.custom-select');
            const $trigger = $customSelect.find('.custom-select__trigger');
            const $options = $customSelect.find('.custom-options');
            
            if (!$sortWrapper.length || !$sortSelect.length) return;
            
            // Клик по триггеру
            $trigger.on('click', function(e) {
                e.stopPropagation();
                const isOpen = $customSelect.hasClass('open');
                $('.custom-select').removeClass('open');
                if (!isOpen) {
                    $customSelect.addClass('open');
                }
            });
            
            // Клик по опции
            $options.find('.custom-option').on('click', function() {
                const value = $(this).data('value') || '';
                const text = $(this).text().trim();
                
                $sortSelect.val(value);
                $trigger.text(text);
                $options.find('.custom-option').removeClass('selected');
                $(this).addClass('selected');
                $customSelect.removeClass('open');
                
                // Применяем сортировку
                self.applySorting(value);
            });
            
            // Закрытие при клике вне
            $(document).on('click', function(e) {
                if (!$(e.target).closest('.custom-select-wrapper').length) {
                    $('.custom-select').removeClass('open');
                }
            });
            
            // Сохраняем исходный порядок карточек
            const $offersRow = $('.offers-row, .apartment-row');
            if ($offersRow.length && !$offersRow.data('originalOrder')) {
                const originalHTML = $offersRow.html();
                $offersRow.data('originalOrder', originalHTML);
            }
        },
        
        applySorting: function(sortType) {
            const $offersRow = $('.offers-row, .apartment-row');
            if (!$offersRow.length) return;
            
            const $cards = $offersRow.find('.offer-item');
            if (!$cards.length) return;
            
            let sortedCards;
            
            switch (sortType) {
                case 'default':
                    // Восстанавливаем исходный порядок
                    const originalHTML = $offersRow.data('originalOrder');
                    if (originalHTML) {
                        $offersRow.html(originalHTML);
                        // Переинициализируем Swiper после восстановления
                        this.initSwipers();
                    }
                    return;
                    
                case 'price_asc':
                    sortedCards = $cards.toArray().sort((a, b) => {
                        const priceA = parseInt($(a).data('price')) || this.extractPrice($(a).find('.current-price').text());
                        const priceB = parseInt($(b).data('price')) || this.extractPrice($(b).find('.current-price').text());
                        return (priceA || 0) - (priceB || 0);
                    });
                    break;
                    
                case 'price_desc':
                    sortedCards = $cards.toArray().sort((a, b) => {
                        const priceA = parseInt($(a).data('price')) || this.extractPrice($(a).find('.current-price').text());
                        const priceB = parseInt($(b).data('price')) || this.extractPrice($(b).find('.current-price').text());
                        return (priceB || 0) - (priceA || 0);
                    });
                    break;
                    
                case 'area':
                    sortedCards = $cards.toArray().sort((a, b) => {
                        const areaA = parseInt($(a).data('area')) || this.extractArea($(a).find('.offer-title p').text());
                        const areaB = parseInt($(b).data('area')) || this.extractArea($(b).find('.offer-title p').text());
                        return (areaB || 0) - (areaA || 0);
                    });
                    break;
                    
                case 'newest':
                    sortedCards = $cards.toArray().sort((a, b) => {
                        const dateA = parseInt($(a).data('date')) || 0;
                        const dateB = parseInt($(b).data('date')) || 0;
                        return dateB - dateA; // Новые первые
                    });
                    break;
                    
                case 'oldest':
                    sortedCards = $cards.toArray().sort((a, b) => {
                        const dateA = parseInt($(a).data('date')) || 0;
                        const dateB = parseInt($(b).data('date')) || 0;
                        return dateA - dateB; // Старые первые
                    });
                    break;
                    
                default:
                    return;
            }
            
            // Применяем отсортированный порядок
            $offersRow.empty();
            sortedCards.forEach(card => {
                $offersRow.append(card);
            });
            
            // Переинициализируем Swiper после сортировки
            setTimeout(() => {
                this.initSwipers();
            }, 100);
        },
        
        extractPrice: function(text) {
            if (!text) return 0;
            // Удаляем все символы кроме цифр
            const price = parseInt(text.replace(/\s/g, '').replace(/[^\d]/g, ''));
            return isNaN(price) ? 0 : price;
        },
        
        extractArea: function(text) {
            if (!text) return 0;
            // Ищем площадь в формате "XX м²"
            const match = text.match(/(\d+)\s*м²/);
            return match ? parseInt(match[1]) : 0;
        },
        
        extractId: function(text) {
            if (!text) return 0;
            // Извлекаем ID из текста "ID 123"
            const match = text.match(/ID\s*(\d+)/);
            return match ? parseInt(match[1]) : 0;
        },
        
        updateCountDisplay: function(count) {
            // Форматируем число так же, как в PHP (без запятых, с пробелами)
            const formatted = count.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
            // Обновляем счетчик в блоке фильтров
            $('.apartment-filters .count').text(formatted);
            // Обновляем счетчик в subtitle
            $('.subtitle .subtitle-count').text(formatted);
        },
        
        scrollToFilters: function() {
            // Приоритет: сначала ищем .filters.flex.apartment-filters, затем .filters.apartment-filters
            const $filters = $('.filters.flex.apartment-filters');
            if (!$filters.length) {
                $filters = $('.filters.apartment-filters');
            }
            if ($filters.length > 0) {
                const offset = $filters.offset();
                if (offset) {
                    const scrollTop = offset.top - 150; // Отступ сверху 300px
                    $('html, body').animate({
                        scrollTop: scrollTop
                    }, 500); // Плавная прокрутка за 500ms
                    debugLog('scrollToFilters - Прокрутка к фильтрам выполнена');
                }
            } else {
                debugLog('scrollToFilters - Элемент фильтров не найден');
            }
        },
        
        // Проверяем URL параметры при загрузке страницы и скроллим к фильтрам, если они есть
        checkUrlParamsAndScroll: function() {
            const urlParams = new URLSearchParams(window.location.search);
            let hasFilterParams = false;
            
            // Проверяем наличие параметров фильтрации
            const filterParams = ['features', 'rooms', 'floors', 'land_area_min', 'land_area_max', 'price_min', 'price_max', 'finishing', 'search', 'property_type'];
            filterParams.forEach(function(param) {
                if (urlParams.has(param)) {
                    hasFilterParams = true;
                }
            });
            
            // Также проверяем специальный параметр scroll_to_filters
            if (urlParams.has('scroll_to_filters')) {
                hasFilterParams = true;
            }
            
            if (hasFilterParams) {
                debugLog('checkUrlParamsAndScroll - Найдены параметры фильтрации в URL, прокручиваем к фильтрам');
                // Небольшая задержка, чтобы страница успела загрузиться
                const self = this;
                setTimeout(function() {
                    self.scrollToFilters();
                }, 500);
            }
        }
    };
    
    // Инициализация
    DomaFilter.init();
    
    // Инициализация toggle для offer-list
    DomaFilter.initOfferListToggle();
    
    // Инициализация переключения вида
    DomaFilter.initViewToggle();
    
    // Инициализация сортировки
    DomaFilter.initSorting();
    
    // Инициализация Swiper при загрузке страницы
    setTimeout(function() {
        DomaFilter.initSwipers();
    }, 300);
    
    // Автоматическая фильтрация при загрузке страницы, если есть параметр features в URL
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('features')) {
        // Небольшая задержка, чтобы убедиться, что все элементы загружены
        setTimeout(function() {
            DomaFilter.filterProperties();
        }, 500);
    }
});

