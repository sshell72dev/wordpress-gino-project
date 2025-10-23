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
            updateFilterDataAndOptions();
        });
        
        // Обработчик изменения комнат
        $('.filters.property-filters #rooms').on('change', function() {
            console.log('=== ИЗМЕНЕНЫ КОМНАТЫ ===');
            updateFilterDataAndOptions();
        });
        
        // Обработчик изменения отделки
        $('.filters.property-filters #finishing').on('change', function() {
            console.log('=== ИЗМЕНЕНА ОТДЕЛКА ===');
            updateFilterDataAndOptions();
        });
        
        // Обработчики изменения площади
        $('.filters.property-filters input[name="area_from"], .filters.property-filters input[name="area_to"]').on('input', function() {
            console.log('=== ИЗМЕНЕНА ПЛОЩАДЬ ===');
            updateFilterDataAndOptions();
        });
        
        // Обработчики изменения цены
        $('.filters.property-filters input[name="price_from"], .filters.property-filters input[name="price_to"]').on('input', function() {
            console.log('=== ИЗМЕНЕНА ЦЕНА ===');
            updateFilterDataAndOptions();
        });
        
        // Обработчик поиска
        $('.filters.property-filters input[name="search"]').on('input', function() {
            console.log('=== ИЗМЕНЕН ПОИСК ===');
            updateFilterDataAndOptions();
        });
        
        // Обработчик кнопки сброса фильтров
        $('.filters.property-filters .filtr-btn-reset').on('click', function(e) {
            e.preventDefault();
            console.log('=== СБРОС ФИЛЬТРОВ ===');
            resetFilters();
        });
        
        // Обработчик форматирования чисел в полях цены
        $('.filters.property-filters input[name="price_from"], .filters.property-filters input[name="price_to"]').on('input', function() {
            var $this = $(this);
            var value = $this.val();
            
            // Удаляем все символы кроме цифр
            var cleanValue = value.replace(/\D/g, '');
            
            // Форматируем число
            if (cleanValue) {
                var formattedValue = formatNumber(cleanValue);
                $this.val(formattedValue);
            }
        });
    }
    
    function updateFilterDataAndOptions() {
        if (isLoadingData) {
            console.log('Данные уже загружаются, пропускаем обновление');
            return;
        }
        
        console.log('Обновляем данные фильтров и опции...');
        
        // Собираем текущие значения фильтров
        var currentFilters = {
            property_type: $('.filters.property-filters #property_type').val() || '',
            rooms: $('.filters.property-filters #rooms').val() || '',
            finishing: $('.filters.property-filters #finishing').val() || '',
            area_from: $('.filters.property-filters input[name="area_from"]').val() || '',
            area_to: $('.filters.property-filters input[name="area_to"]').val() || '',
            price_from: $('.filters.property-filters input[name="price_from"]').val() || '',
            price_to: $('.filters.property-filters input[name="price_to"]').val() || '',
            search: $('.filters.property-filters input[name="search"]').val() || ''
        };
        
        console.log('Текущие фильтры:', currentFilters);
        
        // Загружаем данные с учетом текущих фильтров
        loadFilterData(currentFilters);
    }
    
    function loadFilterData(currentFilters) {
        if (isLoadingData) {
            console.log('Данные уже загружаются, пропускаем загрузку');
            return;
        }
        
        isLoadingData = true;
        console.log('Загружаем данные фильтров...');
        
        $.ajax({
            url: nedv_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'get_filter_data',
                nonce: nedv_ajax.nonce,
                current_filters: JSON.stringify(currentFilters)
            },
            success: function(response) {
                console.log('Ответ сервера:', response);
                
                if (response.success) {
                    window.NedvFilterKvartiry.filterData = response;
                    
                    // Обновляем опции селектов
                    updateSelectOptions(response);
                    
                    // Обновляем диапазоны полей
                    updateRangeFields(response);
                    
                    // Обновляем результаты
                    updateResults(response);
                    
                    console.log('Данные фильтров загружены успешно');
                } else {
                    console.error('Ошибка загрузки данных фильтров:', response);
                }
            },
            error: function(xhr, status, error) {
                console.error('Ошибка AJAX при загрузке данных фильтров:', error);
                console.error('xhr.responseText:', xhr.responseText);
            },
            complete: function() {
                isLoadingData = false;
            }
        });
    }
    
    function updateSelectOptions(response) {
        console.log('Обновляем опции селектов...');
        
        // Обновляем опции комнат
        if (response.rooms_options) {
            updateSelectOptionsForField('#rooms', response.rooms_options);
        }
        
        // Обновляем опции отделки
        if (response.finishing_options) {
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
        
        // Добавляем опцию по умолчанию
        $select.append('<option value="">Выберите...</option>');
        
        // Добавляем новые опции
        options.forEach(function(option) {
            var selected = (option.value == currentValue) ? ' selected' : '';
            $select.append('<option value="' + option.value + '"' + selected + '>' + option.label + '</option>');
        });
        
        // Устанавливаем значение
        $select.val(currentValue);
        
        console.log('Финальное значение селекта:', $select.val());
        console.log('Выбранная опция:', $select.find('option:selected').text());
        
        // Обновляем кастомный селект
        if (window.NedvCustomSelectKvartiry && window.NedvCustomSelectKvartiry.updateCustomSelect) {
            window.NedvCustomSelectKvartiry.updateCustomSelect($select);
        }
        
        console.log('Опции обновлены для', selector);
    }
    
    function updateRangeFields(response) {
        console.log('Обновляем диапазоны площади и цены...');
        
        // Обновляем поля площади
        if (response.area_range) {
            var $areaFrom = $('.filters.property-filters input[name="area_from"]');
            var $areaTo = $('.filters.property-filters input[name="area_to"]');
            
            // Обновляем только если поле пустое или не было изменено пользователем
            if (!$areaFrom.data('user-modified') && (!$areaFrom.val() || $areaFrom.val() === $areaFrom.attr('placeholder'))) {
                $areaFrom.attr('placeholder', response.area_range.min);
                console.log('Обновлено поле area_from:', response.area_range.min);
            }
            
            if (!$areaTo.data('user-modified') && (!$areaTo.val() || $areaTo.val() === $areaTo.attr('placeholder'))) {
                $areaTo.attr('placeholder', response.area_range.max);
                console.log('Обновлено поле area_to:', response.area_range.max);
            }
        }
        
        // Обновляем поля цены
        if (response.price_range) {
            var $priceFrom = $('.filters.property-filters input[name="price_from"]');
            var $priceTo = $('.filters.property-filters input[name="price_to"]');
            
            // Обновляем только если поле пустое или не было изменено пользователем
            if (!$priceFrom.data('user-modified') && (!$priceFrom.val() || $priceFrom.val() === $priceFrom.attr('placeholder'))) {
                $priceFrom.attr('placeholder', formatNumber(response.price_range.min));
                $priceFrom.val(formatNumber(response.price_range.min));
                console.log('Обновлено поле price_from:', formatNumber(response.price_range.min));
            }
            
            if (!$priceTo.data('user-modified') && (!$priceTo.val() || $priceTo.val() === $priceTo.attr('placeholder'))) {
                $priceTo.attr('placeholder', formatNumber(response.price_range.max));
                $priceTo.val(formatNumber(response.price_range.max));
                console.log('Обновлено поле price_to:', formatNumber(response.price_range.max));
            }
        }
        
        console.log('Диапазоны обновлены');
    }
    
    function updateResults(response) {
        console.log('Обновляем счетчики и результаты...');
        
        // Обновляем кнопку с количеством найденных объектов
        var $button = $('.filters.property-filters .filtr-btn-view');
        if ($button.length) {
            var declension = getPropertyDeclension(response.found_posts);
            $button.html('Показать ' + response.found_posts + ' ' + declension);
            console.log('Обновлена кнопка:', 'Показать ' + response.found_posts + ' ' + declension);
        }
        
        // Обновляем счетчик в фильтрах
        var $countSpan = $('.filters.apartment-filters .count');
        if ($countSpan.length) {
            $countSpan.text(response.found_posts);
            console.log('Обновлен счетчик:', response.found_posts);
        }
        
        // Обновляем результаты поиска
        if (response.posts && response.posts.length > 0) {
            updateResultsGrid(response.posts);
            console.log('Обновлены результаты поиска:', response.posts.length + ' предложений');
        }
        
        console.log('Счетчики и результаты обновлены');
    }
    
    function updateResultsGrid(posts) {
        var $container = $('.offers-row.offers-table.apartment-row');
        
        if ($container.length === 0) {
            console.error('Контейнер результатов не найден');
            return;
        }
        
        var html = '';
        posts.forEach(function(property) {
            html += generatePropertyCard(property);
        });
        
        $container.html(html);
        
        // Инициализируем слайдеры для новых карточек
        initPropertySliders();
        
        // Обновляем кнопку "Показать еще"
        updateLoadMoreButton({found_posts: posts.length, has_more: false});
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
                        ${generateImageHTML(property)}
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
    
    function generateImageHTML(property) {
        if (!property.image && (!property.gallery || property.gallery.length === 0)) {
            return '<div class="swiper offerSwiper"><div class="swiper-wrapper"><div class="swiper-slide"><img src="' + nedv_ajax.theme_url + '/template-nedv/assets/img/no-image.jpg" alt="Нет изображения"></div></div></div>';
        }
        
        var html = '<div class="swiper offerSwiper"><div class="swiper-wrapper">';
        
        // Добавляем основное изображение
        if (property.image) {
            html += '<div class="swiper-slide"><img src="' + property.image + '" alt="' + (property.title || '') + '"></div>';
        }
        
        // Добавляем изображения из галереи
        if (property.gallery && property.gallery.length > 0) {
            property.gallery.forEach(function(image) {
                var imageUrl = image.sizes && image.sizes.large ? image.sizes.large : image.url;
                html += '<div class="swiper-slide"><img src="' + imageUrl + '" alt="' + (image.alt || '') + '"></div>';
            });
        }
        
        html += '</div>';
        html += '<div class="swiper-btn"><div class="swiper-button-prev"></div><div class="swiper-button-next"></div></div>';
        html += '<div class="swiper-pagination"></div>';
        html += '</div>';
        
        return html;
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
        return number.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }
    
    function getPropertyDeclension(count) {
        var lastDigit = count % 10;
        var lastTwoDigits = count % 100;
        
        if (lastTwoDigits >= 11 && lastTwoDigits <= 19) {
            return 'предложений';
        } else if (lastDigit == 1) {
            return 'предложение';
        } else if (lastDigit >= 2 && lastDigit <= 4) {
            return 'предложения';
        } else {
            return 'предложений';
        }
    }
    
    function resetFilters() {
        console.log('Сбрасываем фильтры...');
        
        // Сбрасываем все поля фильтров
        $('.filters.property-filters #property_type').val('').trigger('change');
        $('.filters.property-filters #rooms').val('').trigger('change');
        $('.filters.property-filters #finishing').val('').trigger('change');
        $('.filters.property-filters input[name="area_from"]').val('').removeData('user-modified');
        $('.filters.property-filters input[name="area_to"]').val('').removeData('user-modified');
        $('.filters.property-filters input[name="price_from"]').val('').removeData('user-modified');
        $('.filters.property-filters input[name="price_to"]').val('').removeData('user-modified');
        $('.filters.property-filters input[name="search"]').val('');
        
        // Обновляем кастомные селекты
        if (window.NedvCustomSelectKvartiry && window.NedvCustomSelectKvartiry.updateCustomSelect) {
            $('.filters.property-filters select').each(function() {
                window.NedvCustomSelectKvartiry.updateCustomSelect($(this));
            });
        }
        
        // Очищаем URL параметры
        if (window.history && window.history.replaceState) {
            var url = new URL(window.location);
            url.search = '';
            window.history.replaceState({}, '', url);
        }
        
        // Загружаем данные с пустыми фильтрами
        loadFilterData({});
        
        console.log('Фильтры сброшены');
    }
    
    function initLoadMoreButton() {
        console.log('Инициализируем кнопку "Показать еще"...');
        
        $(document).on('click', '.load-more-btn', function(e) {
            e.preventDefault();
            console.log('Клик на кнопку "Показать еще"');
            
            var $button = $(this);
            var $loadMoreContainer = $button.closest('.load-more');
            
            $button.prop('disabled', true).text('Загрузка...');
            
            // Собираем текущие фильтры
            var areaFromVal = $('.filters.property-filters input[name="area_from"]').val();
            var areaToVal = $('.filters.property-filters input[name="area_to"]').val();
            var priceFromVal = $('.filters.property-filters input[name="price_from"]').val();
            var priceToVal = $('.filters.property-filters input[name="price_to"]').val();
            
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
            
            var currentPage = parseInt($loadMoreContainer.data('current-page')) || 1;
            var nextPage = currentPage + 1;
            
            console.log('Загружаем страницу:', nextPage);
            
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
                        var $resultsContainer = $('.offers-row.offers-table.apartment-row');
                        var html = '';
                        
                        response.posts.forEach(function(property) {
                            console.log('Добавляем пост:', property.title);
                            html += generatePropertyCard(property);
                        });
                        
                        $resultsContainer.append(html);
                        
                        $loadMoreContainer.data('current-page', nextPage);
                        
                        if (response.has_more) {
                            $button.prop('disabled', false).text('Показать еще');
                            console.log('Есть еще посты, оставляем кнопку активной');
                        } else {
                            $loadMoreContainer.hide();
                            console.log('Больше постов нет, скрываем кнопку');
                        }
                        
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
    
    function updateLoadMoreButton(response) {
        var $loadMoreContainer = $('.load-more');
        var $loadMoreBtn = $('.load-more-btn');
        
        console.log('Обновляем кнопку "Показать еще" - found_posts:', response.found_posts, 'has_more:', response.has_more);
        
        if (response.found_posts > 6) {
            $loadMoreContainer.show();
            $loadMoreBtn.prop('disabled', false).text('Показать еще');
            $loadMoreContainer.data('current-page', 1); // Сбрасываем на первую страницу
            console.log('Показываем кнопку "Показать еще" - найдено постов:', response.found_posts);
        } else {
            $loadMoreContainer.hide();
            console.log('Скрываем кнопку "Показать еще" - найдено постов:', response.found_posts);
        }
    }
    
    function initPropertySliders() {
        // Инициализируем слайдеры для новых карточек
        $('.offerSwiper').each(function() {
            var $swiper = $(this);
            
            // Проверяем, не инициализирован ли уже слайдер
            if ($swiper.hasClass('swiper-initialized')) {
                console.log('Swiper уже инициализирован для элемента:', this);
                return;
            }
            
            new Swiper(this, {
                slidesPerView: 1,
                spaceBetween: 0,
                loop: true,
                pagination: {
                    el: $swiper.find('.swiper-pagination')[0],
                    clickable: true,
                },
                navigation: {
                    nextEl: $swiper.find('.swiper-button-next')[0],
                    prevEl: $swiper.find('.swiper-button-prev')[0],
                },
            });
        });
    }
    
    // Экспортируем функции для внешнего использования
    window.NedvFilterKvartiry.updateFilterDataAndOptions = updateFilterDataAndOptions;
    window.NedvFilterKvartiry.resetFilters = resetFilters;
    window.NedvFilterKvartiry.loadFilterData = loadFilterData;
    
})(jQuery);