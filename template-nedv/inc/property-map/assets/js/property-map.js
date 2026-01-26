/**
 * Карта для страницы объекта недвижимости (property-map)
 * Поддерживает геокодирование адресов
 */

jQuery(document).ready(function($) {
    'use strict';
    
    console.log('[property-map] Script loaded');
    
    const PropertyMap = {
        map: null,
        marker: null,
        address: '',
        latitude: null,
        longitude: null,
        geocodingInProgress: false,
        
        init: function() {
            console.log('[property-map] Initializing property map');
            
            // Проверяем наличие Leaflet
            if (typeof L === 'undefined') {
                console.warn('[property-map] Leaflet not loaded yet, waiting...');
                this.waitForLeaflet();
                return;
            }
            
            const mapContainer = document.getElementById('property-map-container');
            if (!mapContainer) {
                console.warn('[property-map] Map container not found');
                return;
            }
            
            // Получаем данные из data-атрибутов
            this.address = mapContainer.getAttribute('data-address') || '';
            const latAttr = mapContainer.getAttribute('data-latitude');
            const lngAttr = mapContainer.getAttribute('data-longitude');
            
            console.log('[property-map] Raw attributes - address:', this.address, 'lat:', latAttr, 'lng:', lngAttr);
            
            // Проверяем координаты более строго
            if (latAttr && lngAttr && 
                latAttr !== 'null' && lngAttr !== 'null' && 
                latAttr !== '' && lngAttr !== '' &&
                !isNaN(parseFloat(latAttr)) && !isNaN(parseFloat(lngAttr))) {
                this.latitude = parseFloat(latAttr);
                this.longitude = parseFloat(lngAttr);
                console.log('[property-map] Coordinates from attributes:', this.latitude, this.longitude);
            } else {
                this.latitude = null;
                this.longitude = null;
                console.log('[property-map] No valid coordinates in attributes');
            }
            
            // Инициализируем карту (с небольшой задержкой для корректной загрузки Leaflet)
            const self = this;
            setTimeout(function() {
                self.initMap();
                
                // Ждем полной инициализации карты перед добавлением маркеров или геокодированием
                setTimeout(function() {
                    // Проверяем, что карта полностью готова
                    if (!self.map || !self.map.getContainer || !self.map.getContainer()) {
                        console.warn('[property-map] Map not ready, retrying...');
                        setTimeout(function() {
                            if (self.map && self.map.getContainer && self.map.getContainer()) {
                                self.processMapData();
                            }
                        }, 500);
                        return;
                    }
                    
                    self.processMapData();
                }, 300);
            }, 100);
        },
        
        processMapData: function() {
            // Проверяем готовность карты еще раз
            if (!this.map || !this.map.getContainer || !this.map.getContainer()) {
                console.warn('[property-map] Map still not ready in processMapData, retrying...');
                const self = this;
                setTimeout(function() {
                    self.processMapData();
                }, 300);
                return;
            }
            
            // После инициализации карты добавляем маркер или геокодируем
            if (this.latitude && this.longitude) {
                console.log('[property-map] Adding marker with existing coordinates');
                this.addMarker(this.latitude, this.longitude);
            } else if (this.address && this.address.trim() !== '') {
                console.log('[property-map] No coordinates, geocoding address:', this.address);
                // Увеличиваем задержку и добавляем более строгие проверки
                const self = this;
                setTimeout(function() {
                    // Многократная проверка готовности карты
                    let attempts = 0;
                    const maxAttempts = 15;
                    
                    const checkReady = function() {
                        attempts++;
                        
                        // Проверяем все необходимые условия
                        if (self.map && 
                            typeof self.map.getContainer === 'function' && 
                            typeof self.map.addLayer === 'function') {
                            
                            const container = self.map.getContainer();
                            if (container && container.parentNode && container.offsetHeight > 0) {
                                console.log('[property-map] Map ready for geocoding, attempts:', attempts);
                                self.geocodeAddress(self.address);
                                return;
                            }
                        }
                        
                        if (attempts < maxAttempts) {
                            setTimeout(checkReady, 200);
                        } else {
                            console.error('[property-map] Map not ready for geocoding after', maxAttempts, 'attempts');
                        }
                    };
                    
                    checkReady();
                }, 800);
            } else {
                console.warn('[property-map] No coordinates and no address available');
            }
        },
        
        waitForLeaflet: function() {
            const self = this;
            let attempts = 0;
            const maxAttempts = 20;
            
            const checkInterval = setInterval(function() {
                attempts++;
                console.log('[property-map] Checking for Leaflet, attempt:', attempts);
                
                if (typeof L !== 'undefined') {
                    clearInterval(checkInterval);
                    console.log('[property-map] Leaflet loaded, initializing map');
                    self.init();
                } else if (attempts >= maxAttempts) {
                    clearInterval(checkInterval);
                    console.error('[property-map] Leaflet failed to load after', maxAttempts, 'attempts');
                    const mapContainer = document.getElementById('property-map-container');
                    if (mapContainer) {
                        mapContainer.innerHTML = '<div style="display: flex; align-items: center; justify-content: center; height: 100%; color: #666;">❌ Ошибка загрузки карты</div>';
                    }
                }
            }, 200);
        },
        
        initMap: function() {
            console.log('[property-map] Initializing Leaflet map');
            
            const mapContainer = document.getElementById('property-map-container');
            if (!mapContainer) {
                console.error('[property-map] Map container not found');
                return;
            }
            
            // Координаты по умолчанию (Москва)
            let defaultLat = 55.7539;
            let defaultLng = 37.6208;
            let defaultZoom = 12;
            
            // Если координаты уже есть, используем их
            if (this.latitude && this.longitude) {
                defaultLat = this.latitude;
                defaultLng = this.longitude;
                defaultZoom = 15;
            }
            
            try {
                // Создаем карту
                this.map = L.map('property-map-container').setView([defaultLat, defaultLng], defaultZoom);
                
                // Добавляем тайлы OpenStreetMap
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors',
                    maxZoom: 19
                }).addTo(this.map);
                
                console.log('[property-map] Map initialized successfully');
                
                // Небольшая задержка для корректного отображения
                setTimeout(() => {
                    if (this.map) {
                        this.map.invalidateSize();
                        console.log('[property-map] Map size invalidated, container ready:', this.map.getContainer() ? 'yes' : 'no');
                    }
                }, 300);
                
            } catch (error) {
                console.error('[property-map] Error initializing map:', error);
                if (mapContainer) {
                    mapContainer.innerHTML = '<div style="display: flex; align-items: center; justify-content: center; height: 100%; color: #666;">❌ Ошибка инициализации карты</div>';
                }
            }
        },
        
        addMarker: function(lat, lng, title) {
            console.log('[property-map] Adding marker at:', lat, lng);
            
            if (!this.map) {
                console.error('[property-map] Map not initialized, waiting...');
                const self = this;
                setTimeout(function() {
                    if (self.map) {
                        self.addMarker(lat, lng, title);
                    } else {
                        console.error('[property-map] Map still not initialized after timeout');
                    }
                }, 500);
                return;
            }
            
            // Проверяем валидность координат
            if (!lat || !lng || isNaN(lat) || isNaN(lng)) {
                console.error('[property-map] Invalid coordinates:', lat, lng);
                return;
            }
            
            // Удаляем существующий маркер
            if (this.marker) {
                this.map.removeLayer(this.marker);
                this.marker = null;
            }
            
            const markerTitle = title || this.address || 'Объект недвижимости';
            
            // Проверяем, что карта действительно готова
            if (!this.map) {
                console.error('[property-map] Map not initialized');
                return;
            }
            
            // Проверяем, что карта полностью загружена и имеет контейнер
            const mapContainer = this.map.getContainer ? this.map.getContainer() : null;
            if (!mapContainer) {
                console.warn('[property-map] Map container not ready, retrying...');
                const self = this;
                setTimeout(function() {
                    if (self.map && self.map.getContainer && self.map.getContainer()) {
                        self.addMarker(lat, lng, title);
                    } else {
                        console.error('[property-map] Map container still not ready after retry');
                    }
                }, 500);
                return;
            }
            
            // Создаем маркер с явным указанием иконки (на случай проблем с загрузкой)
            const markerOptions = {
                title: markerTitle,
                riseOnHover: true
            };
            
            // Проверяем, что карта имеет метод getContainer и все слои готовы
            if (!this.map.getContainer || typeof this.map.getContainer !== 'function') {
                console.error('[property-map] Map getContainer method not available');
                return;
            }
            
            // Дополнительная проверка: убеждаемся, что карта имеет все необходимые методы
            if (!this.map.addLayer || typeof this.map.addLayer !== 'function') {
                console.error('[property-map] Map addLayer method not available');
                return;
            }
            
            // Проверяем, что контейнер карты существует в DOM
            const container = this.map.getContainer();
            if (!container || !container.parentNode) {
                console.error('[property-map] Map container not in DOM');
                return;
            }
            
            try {
                // Создаем маркер без немедленного добавления
                this.marker = L.marker([lat, lng], markerOptions);
                
                // Используем addLayer вместо addTo для большего контроля
                if (this.map && this.map.addLayer) {
                    this.map.addLayer(this.marker);
                    console.log('[property-map] Marker created and added to map at', lat, lng);
                } else {
                    console.error('[property-map] Cannot add marker: map.addLayer not available');
                    return;
                }
                
                // Добавляем popup
                if (this.address && this.address.trim() !== '') {
                    this.marker.bindPopup('<strong>' + markerTitle + '</strong><br>' + this.address);
                } else {
                    this.marker.bindPopup('<strong>' + markerTitle + '</strong>');
                }
                
                // Центрируем карту на маркере
                this.map.setView([lat, lng], 15);
                
                // Обновляем координаты
                this.latitude = lat;
                this.longitude = lng;
                
                console.log('[property-map] Marker added successfully, map centered at:', lat, lng);
            } catch (error) {
                console.error('[property-map] Error adding marker:', error);
            }
        },
        
        geocodeAddress: function(address) {
            const self = this;
            
            if (this.geocodingInProgress) {
                console.log('[property-map] Geocoding already in progress');
                return;
            }
            
            if (!address) {
                console.error('[property-map] Address is empty');
                return;
            }
            
            // Проверяем, что карта полностью готова
            if (!this.map || !this.map.getContainer) {
                console.error('[property-map] Map not ready for geocoding');
                return;
            }
            
            const mapContainer = this.map.getContainer();
            if (!mapContainer) {
                console.error('[property-map] Map container not available for geocoding');
                return;
            }
            
            // Финальная проверка готовности карты перед геокодированием
            if (!this.map || typeof this.map.getContainer !== 'function') {
                console.error('[property-map] Map not ready, cannot geocode');
                return;
            }
            
            const finalCheckContainer = this.map.getContainer();
            if (!finalCheckContainer || !finalCheckContainer.parentNode || finalCheckContainer.offsetHeight === 0) {
                console.error('[property-map] Map container not ready, retrying in 500ms');
                const self = this;
                setTimeout(function() {
                    self.geocodeAddress(address);
                }, 500);
                return;
            }
            
            this.geocodingInProgress = true;
            
            // Показываем индикатор загрузки (используем простое DOM сообщение, НЕ Leaflet Control)
            try {
                // Убеждаемся, что контейнер карты существует и в DOM
                if (!mapContainer || !mapContainer.parentNode) {
                    console.error('[property-map] Map container not available or not in DOM');
                    this.geocodingInProgress = false;
                    return;
                }
                
                // Создаем простое сообщение поверх карты
                let loadingDiv = document.getElementById('property-map-loading');
                if (!loadingDiv) {
                    loadingDiv = document.createElement('div');
                    loadingDiv.id = 'property-map-loading';
                    loadingDiv.style.cssText = 'position: absolute; top: 10px; left: 50%; transform: translateX(-50%); z-index: 1000; background: white; padding: 10px 20px; border-radius: 5px; box-shadow: 0 2px 10px rgba(0,0,0,0.3); font-size: 14px;';
                    loadingDiv.innerHTML = '📍 Определение координат...';
                    
                    // Устанавливаем position для контейнера только если нужно
                    const currentPosition = window.getComputedStyle(mapContainer).position;
                    if (currentPosition === 'static') {
                        mapContainer.style.position = 'relative';
                    }
                    
                    mapContainer.appendChild(loadingDiv);
                }
                this.loadingDiv = loadingDiv;
            } catch (error) {
                console.error('[property-map] Could not add loading indicator:', error);
                this.geocodingInProgress = false;
                return;
            }
            
            console.log('[property-map] Starting geocoding for:', address);
            
            // Улучшаем формат адреса для геокодирования
            let searchAddress = address.trim();
            const originalAddress = address;
            
            // Добавляем "Москва" если его нет в адресе
            if (searchAddress.toLowerCase().indexOf('москва') === -1 && 
                searchAddress.toLowerCase().indexOf('moscow') === -1) {
                searchAddress = 'Москва, ' + searchAddress;
            }
            
            console.log('[property-map] Geocoding search address:', searchAddress);
            
            // Используем Nominatim (OpenStreetMap) для геокодирования
            // Это бесплатный сервис и не требует API ключа
            // Примечание: браузер не позволяет устанавливать User-Agent заголовок, но Nominatim может работать без него
            const encodedAddress = encodeURIComponent(searchAddress);
            // Добавляем параметры для лучшего поиска в России
            const nominatimUrl = `https://nominatim.openstreetmap.org/search?format=json&q=${encodedAddress}&limit=5&addressdetails=1&countrycodes=ru&accept-language=ru`;
            
            $.ajax({
                url: nominatimUrl,
                type: 'GET',
                dataType: 'json',
                timeout: 10000,
                success: function(data) {
                    self.geocodingInProgress = false;
                    
                    // Убираем индикатор загрузки
                    if (self.loadingDiv && self.loadingDiv.parentNode) {
                        self.loadingDiv.parentNode.removeChild(self.loadingDiv);
                        self.loadingDiv = null;
                    }
                    
                    if (data && Array.isArray(data) && data.length > 0) {
                        const result = data[0];
                        const lat = parseFloat(result.lat);
                        const lng = parseFloat(result.lon);
                        
                        console.log('[property-map] Geocoding success:', lat, lng);
                        console.log('[property-map] Geocoding result:', result);
                        
                        // Проверяем валидность координат
                        if (!isNaN(lat) && !isNaN(lng) && lat !== 0 && lng !== 0) {
                            // Добавляем маркер на карту
                            self.addMarker(lat, lng);
                            
                            // Сохраняем координаты в ACF поле через AJAX
                            self.saveCoordinates(lat, lng);
                        } else {
                            console.error('[property-map] Invalid coordinates from geocoding:', lat, lng);
                            self.showGeocodingError('Не удалось определить корректные координаты');
                        }
                        
                    } else {
                        console.error('[property-map] Geocoding: no results found for address:', originalAddress);
                        console.log('[property-map] Geocoding response:', data);
                        console.log('[property-map] Tried search address:', searchAddress);
                        
                        // Пробуем упрощенный вариант адреса - берем только улицу и номер дома
                        const addressParts = originalAddress.split(',');
                        if (addressParts.length > 2) {
                            // Берем последние 2 части (обычно это улица и дом)
                            const simplifiedAddress = addressParts.slice(-2).join(',').trim();
                            if (simplifiedAddress !== searchAddress && simplifiedAddress !== originalAddress) {
                                console.log('[property-map] Trying simplified address:', simplifiedAddress);
                                const simplifiedSearch = 'Москва, ' + simplifiedAddress;
                                // Проверяем, что не зациклились
                                if (self.geocodingInProgress === false || !self.retryAttempts) {
                                    self.retryAttempts = 1;
                                    setTimeout(function() {
                                        self.geocodeAddress(simplifiedSearch);
                                    }, 500);
                                    return;
                                }
                            }
                        }
                        
                        // Если и упрощенный вариант не сработал
                        self.retryAttempts = 0;
                        self.showGeocodingError('Адрес не найден на карте. Попробуйте указать более точный адрес (например: "Москва, ул. Савёловская, д. 20").');
                    }
                },
                error: function(xhr, status, error) {
                    self.geocodingInProgress = false;
                    
                    // Убираем индикатор загрузки
                    if (self.loadingDiv && self.loadingDiv.parentNode) {
                        self.loadingDiv.parentNode.removeChild(self.loadingDiv);
                        self.loadingDiv = null;
                    }
                    
                    console.error('[property-map] Geocoding error:', status, error);
                    self.showGeocodingError('Ошибка определения координат');
                }
            });
        },
        
        showGeocodingError: function(message) {
            if (!this.map || !this.map.getContainer) return;
            
            try {
                const mapContainer = this.map.getContainer();
                if (!mapContainer) return;
                
                // Убираем предыдущее сообщение об ошибке
                const existingError = document.getElementById('property-map-error');
                if (existingError && existingError.parentNode) {
                    existingError.parentNode.removeChild(existingError);
                }
                
                // Создаем новое сообщение об ошибке
                const errorDiv = document.createElement('div');
                errorDiv.id = 'property-map-error';
                errorDiv.style.cssText = 'position: absolute; top: 10px; left: 50%; transform: translateX(-50%); z-index: 1000; background: #ff6b6b; color: white; padding: 10px 20px; border-radius: 5px; box-shadow: 0 2px 10px rgba(0,0,0,0.3); font-size: 14px;';
                errorDiv.innerHTML = `❌ ${message}`;
                
                mapContainer.style.position = 'relative';
                mapContainer.appendChild(errorDiv);
                
                this.errorDiv = errorDiv;
                
                // Убираем сообщение через 5 секунд
                const self = this;
                setTimeout(() => {
                    if (self.errorDiv && self.errorDiv.parentNode) {
                        self.errorDiv.parentNode.removeChild(self.errorDiv);
                        self.errorDiv = null;
                    }
                }, 5000);
            } catch (error) {
                console.error('[property-map] Error showing error message:', error);
            }
        },
        
        saveCoordinates: function(lat, lng) {
            // Опционально: сохранить координаты в ACF через AJAX
            if (typeof nedv_property_map_ajax === 'undefined') {
                console.warn('[property-map] AJAX config not available, skipping coordinate save');
                return;
            }
            
            $.ajax({
                url: nedv_property_map_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'nedv_save_property_coordinates',
                    nonce: nedv_property_map_ajax.nonce,
                    post_id: (function(){
                        var el = document.getElementById('property-map-container');
                        if (el && el.getAttribute('data-post-id')) { return parseInt(el.getAttribute('data-post-id'), 10); }
                        var m = (document.body.className||'').match(/postid-(\d+)/); if (m&&m[1]) return parseInt(m[1],10);
                        return null;
                    })(),
                    latitude: lat,
                    longitude: lng
                },
                success: function(response) {
                    if (response.success) {
                        console.log('[property-map] Coordinates saved successfully');
                    }
                },
                error: function() {
                    console.warn('[property-map] Failed to save coordinates');
                }
            });
        }
    };
    
    // Инициализация после загрузки DOM
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            PropertyMap.init();
        });
    } else {
        PropertyMap.init();
    }
    
    // Экспорт для глобального доступа
    window.PropertyMap = PropertyMap;
});

