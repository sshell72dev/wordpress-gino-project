/**
 * JavaScript для функционала избранного
 * 
 * @package nedv
 */

(function($) {
    'use strict';
    
    /**
     * Объект для управления избранным
     */
    const NedvFavorite = {
        
        /**
         * Инициализация модуля
         */
        init: function() {
            this.initEventListeners();
            this.ensureSinglePropertyId();
            this.loadFavoritesFromStorage();
            this.updateCounter();
        },
        
        /**
         * Инициализация обработчиков событий
         */
        initEventListeners: function() {
            // Делегирование событий для динамически добавляемых карточек
            $(document).on('click', '.favorite-btn', this.handleClick.bind(this));
            
            // Инициализация существующих кнопок при загрузке
            $(document).ready(() => {
                this.initializeExistingButtons();
            });
        },
        
        /**
         * Инициализация существующих кнопок избранного
         */
        initializeExistingButtons: function() {
            $('.favorite-btn').each((index, button) => {
                if (!$(button).data('initialized')) {
                    $(button).data('initialized', true);
                }
            });
            this.updateCounter();
        },

        /**
         * Если на single-property кнопка без data-property-id, проставляем из body/nedvFavorite
         */
        ensureSinglePropertyId: function() {
            var $btns = $('.favorite-btn');
            if (!$btns.length) return;
            var currentId = null;
            if (typeof nedvFavorite !== 'undefined' && nedvFavorite.currentId) {
                currentId = parseInt(nedvFavorite.currentId, 10);
            } else {
                var bodyClass = document.body && document.body.className ? document.body.className : '';
                var m = bodyClass.match(/postid-(\d+)/);
                if (m && m[1]) currentId = parseInt(m[1], 10);
            }
            if (currentId) {
                $btns.each(function() {
                    var $b = jQuery(this);
                    if (!$b.attr('data-property-id')) {
                        $b.attr('data-property-id', String(currentId));
                    }
                });
            }
        },
        
        /**
         * Обработка клика по кнопке избранного
         */
        handleClick: function(event) {
            event.preventDefault();
            event.stopPropagation();
            
            const $button = $(event.target).closest('.favorite-btn');
            if (!$button.length) {
                return;
            }
            
            // Получаем ID напрямую из атрибута кнопки (приоритетный способ для single-property)
            let propertyId = null;
            const directAttr = $button.attr('data-property-id') || $button.data('property-id');
            if (directAttr) {
                propertyId = parseInt(directAttr, 10);
            }

            // Если не нашли напрямую — используем универсальные способы
            if (!propertyId) {
                propertyId = this.getPropertyId($button);
            }
            if (!propertyId) {
                console.warn('NedvFavorite: Property ID not found');
                return;
            }
            
            // Переключаем состояние
            const isActive = $button.hasClass('active');
            this.toggleFavorite(propertyId, !isActive, $button);
        },
        
        /**
         * Получение ID объекта недвижимости из карточки
         */
        getPropertyId: function($button) {
            // 1) Сначала проверяем data-property-id на самой кнопке (поддержка single-property)
            const selfId = $button.data('property-id') || $button.attr('data-property-id') || (typeof nedvFavorite !== 'undefined' ? nedvFavorite.currentId : null);
            if (selfId) {
                return parseInt(selfId, 10);
            }

            // 2) Ищем ближайший контейнер карточки
            const $offerItem = $button.closest('.offer-item');

            // 2.1) Из текста .offer-id
            if ($offerItem.length) {
                const $offerId = $offerItem.find('.offer-id');
                if ($offerId.length) {
                    const idText = $offerId.text().trim();
                    const match = idText.match(/ID\s*(\d+)/);
                    if (match && match[1]) {
                        return parseInt(match[1], 10);
                    }
                }

                // 2.2) Из data-атрибута карточки
                const dataId = $offerItem.data('property-id');
                if (dataId) {
                    return parseInt(dataId, 10);
                }

                // 2.3) Из ссылки на объект
                const $link = $offerItem.find('a[href*="/property/"], a[href*="?post_type=property"]');
                if ($link.length) {
                    const href = $link.attr('href');
                    const urlMatch = href.match(/(\d+)/);
                    if (urlMatch && urlMatch[1]) {
                        return parseInt(urlMatch[1], 10);
                    }
                }
            }

            // 3) Последний fallback: пытаемся взять ID из body классов WP (single-property)
            const bodyClass = document.body && document.body.className ? document.body.className : '';
            const bodyMatch = bodyClass.match(/postid-(\d+)/);
            if (bodyMatch && bodyMatch[1]) {
                return parseInt(bodyMatch[1], 10);
            }

            return null;
        },
        
        /**
         * Переключение избранного
         */
        toggleFavorite: function(propertyId, addToFavorites, $button) {
            if (!propertyId) {
                return;
            }
            
            // Получаем список избранного из localStorage
            let favorites = this.getFavoritesFromStorage();
            
            if (addToFavorites) {
                // Добавляем в избранное
                if (favorites.indexOf(propertyId) === -1) {
                    favorites.push(propertyId);
                }
                $button.addClass('active');
            } else {
                // Удаляем из избранного
                favorites = favorites.filter(id => id !== propertyId);
                $button.removeClass('active');
            }
            
            // Сохраняем в localStorage
            this.saveFavoritesToStorage(favorites);
            
            // Обновляем счетчик
            this.updateCounter();
            
            // Отправляем на сервер (опционально)
            this.syncWithServer(propertyId, addToFavorites);
        },
        
        /**
         * Получение избранного из localStorage
         */
        getFavoritesFromStorage: function() {
            try {
                const stored = localStorage.getItem('nedv_favorites');
                if (stored) {
                    return JSON.parse(stored);
                }
            } catch (e) {
                console.error('NedvFavorite: Error reading from localStorage', e);
            }
            return [];
        },
        
        /**
         * Сохранение избранного в localStorage
         */
        saveFavoritesToStorage: function(favorites) {
            try {
                localStorage.setItem('nedv_favorites', JSON.stringify(favorites));
            } catch (e) {
                console.error('NedvFavorite: Error saving to localStorage', e);
            }
        },
        
        /**
         * Загрузка избранного из localStorage и применение к кнопкам
         */
        loadFavoritesFromStorage: function() {
            const favorites = this.getFavoritesFromStorage();
            const favoritesSet = new Set(favorites);
            
            // Применяем состояние ко всем кнопкам
            $('.favorite-btn').each((index, button) => {
                const $button = $(button);
                const propertyId = this.getPropertyId($button);
                
                if (propertyId && favoritesSet.has(propertyId)) {
                    $button.addClass('active');
                } else {
                    $button.removeClass('active');
                }
            });
        },
        
        /**
         * Обновление счетчика избранного в шапке
         */
        updateCounter: function() {
            const favorites = this.getFavoritesFromStorage();
            const counter = favorites.length;
            
            const $favoritesLink = $('.favorites');
            if (!$favoritesLink.length) {
                return;
            }
            
            // Удаляем существующий счетчик
            $favoritesLink.find('.favorites-counter').remove();
            
            // Добавляем новый счетчик, если есть избранные
            if (counter > 0) {
                const $counter = $('<span>', {
                    class: 'favorites-counter',
                    text: counter
                });
                $favoritesLink.append($counter);
            }
        },
        
        /**
         * Синхронизация с сервером (опционально)
         */
        syncWithServer: function(propertyId, addToFavorites) {
            if (!nedvFavorite || !nedvFavorite.ajax_url) {
                return;
            }
            
            $.ajax({
                url: nedvFavorite.ajax_url,
                type: 'POST',
                data: {
                    action: 'nedv_toggle_favorite',
                    property_id: propertyId,
                    add: addToFavorites ? 1 : 0,
                    nonce: nedvFavorite.nonce
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        console.log('NedvFavorite: Synced with server');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('NedvFavorite: Server sync error', error);
                }
            });
        },
        
        /**
         * Инициализация кнопок в новых динамически добавленных карточках
         */
        initializeNewCards: function() {
            // Загружаем состояние избранного для новых карточек
            this.loadFavoritesFromStorage();
            this.updateCounter();
        },
        
        /**
         * Получение списка всех ID избранных объектов
         */
        getAllFavorites: function() {
            return this.getFavoritesFromStorage();
        },
        
        /**
         * Проверка, является ли объект избранным
         */
        isFavorite: function(propertyId) {
            const favorites = this.getFavoritesFromStorage();
            return favorites.indexOf(propertyId) !== -1;
        },
        
        /**
         * Очистка всего избранного
         */
        clearAll: function() {
            this.saveFavoritesToStorage([]);
            $('.favorite-btn').removeClass('active');
            this.updateCounter();
        }
    };
    
    // Инициализация при загрузке DOM
    $(document).ready(function() {
        NedvFavorite.init();
    });
    
    // Экспорт в глобальную область для использования в других скриптах
    window.NedvFavorite = NedvFavorite;
    
    // Обратная совместимость с функцией initializeFavoriteButton из index.js
    window.initializeFavoriteButton = function(button) {
        if (button && typeof NedvFavorite !== 'undefined') {
            $(button).data('initialized', true);
            const propertyId = NedvFavorite.getPropertyId($(button));
            if (propertyId && NedvFavorite.isFavorite(propertyId)) {
                $(button).addClass('active');
            }
        }
    };
    
    // Функция для инициализации новых карточек (вызывается после AJAX загрузки)
    window.initializeFavoriteButtonsInNewCards = function() {
        if (typeof NedvFavorite !== 'undefined') {
            NedvFavorite.initializeNewCards();
        }
    };
    
})(jQuery);

