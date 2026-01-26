// ДИНАМИЧЕСКИЙ скрипт карты - загружает данные через AJAX
let mapInstance = null;
let propertyObjects = [];
let currentDeveloperId = null;

// Получаем ID застройщика из URL или другого источника
function getDeveloperId() {
    if (currentDeveloperId) {
        return currentDeveloperId;
    }
    
    // Пытаемся получить из глобальной переменной WordPress
    if (typeof nedv_ajax !== 'undefined' && nedv_ajax.developer_id) {
        currentDeveloperId = nedv_ajax.developer_id;
        return currentDeveloperId;
    }
    
    // Пытаемся получить из URL
    const path = window.location.pathname;
    const matches = path.match(/\/zastroyschiki\/([^\/]+)/);
    if (matches) {
        // Здесь нужно получить ID по slug, но для простоты используем 1
        currentDeveloperId = 1;
        return currentDeveloperId;
    }
    
    return 1; // Fallback
}

// Загружаем объекты застройщика через AJAX
function loadDeveloperObjects() {
    const developerId = getDeveloperId();
    
    if (!developerId) {
        console.error('Не удалось получить ID застройщика');
        return Promise.reject('No developer ID');
    }
    
    return new Promise((resolve, reject) => {
        if (typeof jQuery === 'undefined') {
            reject('jQuery не загружен');
            return;
        }
        
        jQuery.ajax({
            url: nedv_ajax.ajaxurl,
            type: 'POST',
            data: {
                action: 'nedv_get_developer_map_objects',
                developer_id: developerId,
                nonce: nedv_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                    propertyObjects = response.data.objects;
                    console.log(`Загружено ${propertyObjects.length} объектов застройщика`);
                    resolve(propertyObjects);
                } else {
                    console.error('Ошибка загрузки объектов:', response.data);
                    reject(response.data);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX ошибка:', error);
                reject(error);
            }
        });
    });
}

// Определяем режим страницы
function determinePageMode() {
    // Для страниц застройщика всегда показываем все объекты
    if (window.location.pathname.includes('/zastroyschiki/')) {
        return 'multiple';
    }
    
    // Для других страниц определяем по наличию элементов
    const singleObjectElements = document.querySelectorAll('.single-object-info');
    if (singleObjectElements.length > 0) {
        return 'single';
    }
    
    return 'multiple';
}

// Главная функция инициализации
async function initializeMap() {
    try {
        // Проверяем, что Leaflet загружен
        if (typeof L === 'undefined') {
            throw new Error('Leaflet не загружен');
        }
        
        // Загружаем объекты застройщика
        await loadDeveloperObjects();
        
        const pageMode = determinePageMode();
        
        if (pageMode === 'single') {
            // === РЕЖИМ: ОДИН ОБЪЕКТ ===
            const singleObject = findObjectByAddressInHtml();
            
            if (!singleObject) {
                // Если не нашли по адресу, берем первый объект для демо
                console.log('Объект не найден, показываем первый из списка');
                if (propertyObjects.length > 0) {
                    const demoObject = propertyObjects[0];
                    initializeSingleObjectMap(demoObject);
                } else {
                    initializeEmptyMap();
                }
                return;
            }
            
            initializeSingleObjectMap(singleObject);
            
        } else {
            // === РЕЖИМ: ВСЕ ОБЪЕКТЫ ===
            initializeMultipleObjectsMap();
        }

        console.log('Карта инициализирована успешно');

    } catch (error) {
        console.error('Ошибка инициализации карты:', error);
        showMapError(error.message);
    }
}

// Показываем ошибку на карте
function showMapError(message) {
    const mapDiv = document.getElementById('mapDiv');
    if (mapDiv) {
        mapDiv.innerHTML = `
            <div style="display: flex; align-items: center; justify-content: center; height: 100%; color: #666; flex-direction: column;">
                <p>❌ Ошибка загрузки карты</p>
                <p style="font-size: 14px; margin-top: 10px; color: #999;">${message}</p>
            </div>
        `;
    }
}

// Инициализация пустой карты
function initializeEmptyMap() {
    mapInstance = L.map('mapDiv').setView([55.7539, 37.6208], 12);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 18
    }).addTo(mapInstance);
    
    // Обновляем счетчик
    updateObjectCount(0);
}

// Инициализация карты для одного объекта
function initializeSingleObjectMap(obj) {
    console.log('Показываем один объект:', obj.complex);
    
    // Создаем карту с крупным зумом
    mapInstance = L.map('mapDiv').setView(obj.coordinates, 16);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 18
    }).addTo(mapInstance);
    
    // Используем оригинальную иконку из верстки
    const customIcon = L.divIcon({
        className: 'custom-marker',
        iconSize: [37, 46],
        iconAnchor: [20, 20]
    });
    
    // Добавляем маркер
    const marker = L.marker(obj.coordinates, { icon: customIcon })
        .addTo(mapInstance)
        .bindPopup(`
            <div class="map-popup">
                <h3>${obj.title}</h3>
                <p><strong>ЖК:</strong> ${obj.complex}</p>
                <p><strong>Цена:</strong> ${obj.price}</p>
                <p><strong>Адрес:</strong> ${obj.address}</p>
                ${obj.metro ? `<p><strong>Метро:</strong> ${obj.metro}</p>` : ''}
                ${obj.delivery ? `<p><strong>Сдача:</strong> ${obj.delivery}</p>` : ''}
                <a href="${obj.url}" class="btn btn-blue">Подробнее</a>
            </div>
        `);
    
    // Обновляем счетчик
    updateObjectCount(1);
}

// Инициализация карты для множественных объектов
function initializeMultipleObjectsMap() {
    console.log('Показываем все объекты застройщика');
    
    if (propertyObjects.length === 0) {
        initializeEmptyMap();
        return;
    }
    
    // Создаем карту
    mapInstance = L.map('mapDiv').setView([55.7539, 37.6208], 15);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 18
    }).addTo(mapInstance);
    
    // Добавляем маркеры для всех объектов
    propertyObjects.forEach(obj => {
        const customIcon = L.divIcon({
            className: 'custom-marker',
            iconSize: [37, 46],
            iconAnchor: [15, 15]
        });
        
        const marker = L.marker(obj.coordinates, { icon: customIcon })
            .addTo(mapInstance)
            .bindPopup(`
                <div class="map-popup">
                    <h3>${obj.title}</h3>
                    <p><strong>ЖК:</strong> ${obj.complex}</p>
                    <p><strong>Цена:</strong> ${obj.price}</p>
                    <p><strong>Адрес:</strong> ${obj.address}</p>
                    ${obj.metro ? `<p><strong>Метро:</strong> ${obj.metro}</p>` : ''}
                    ${obj.delivery ? `<p><strong>Сдача:</strong> ${obj.delivery}</p>` : ''}
                    <a href="${obj.url}" class="btn btn-blue">Подробнее</a>
                </div>
            `);
    });
    
    // Обновляем счетчик
    updateObjectCount(propertyObjects.length);
}

// Обновляем счетчик объектов
function updateObjectCount(count) {
    const countElement = document.getElementById('objectCount');
    if (countElement) {
        countElement.textContent = count;
    }
}

// Функции поиска (только для множественных объектов)
function searchObjects() {
    const searchElement = document.getElementById('searchInput');
    if (!searchElement || !mapInstance) return;
    
    const searchTerm = searchElement.value.toLowerCase().trim();
    
    if (!searchTerm) {
        // Если поиск пустой, показываем все объекты
        resetView();
        return;
    }
    
    // Фильтруем объекты по поисковому запросу
    const filteredObjects = propertyObjects.filter(obj => 
        obj.title.toLowerCase().includes(searchTerm) ||
        obj.complex.toLowerCase().includes(searchTerm) ||
        obj.address.toLowerCase().includes(searchTerm) ||
        obj.metro.toLowerCase().includes(searchTerm)
    );
    
    // Очищаем карту
    mapInstance.eachLayer(layer => {
        if (layer instanceof L.Marker) {
            mapInstance.removeLayer(layer);
        }
    });
    
    // Добавляем отфильтрованные объекты
    filteredObjects.forEach(obj => {
        const customIcon = L.divIcon({
            className: 'custom-marker',
            iconSize: [37, 46],
            iconAnchor: [15, 15]
        });
        
        const marker = L.marker(obj.coordinates, { icon: customIcon })
            .addTo(mapInstance)
            .bindPopup(`
                <div class="map-popup">
                    <h3>${obj.title}</h3>
                    <p><strong>ЖК:</strong> ${obj.complex}</p>
                    <p><strong>Цена:</strong> ${obj.price}</p>
                    <p><strong>Адрес:</strong> ${obj.address}</p>
                    ${obj.metro ? `<p><strong>Метро:</strong> ${obj.metro}</p>` : ''}
                    ${obj.delivery ? `<p><strong>Сдача:</strong> ${obj.delivery}</p>` : ''}
                    <a href="${obj.url}" class="btn btn-blue">Подробнее</a>
                </div>
            `);
    });
    
    // Обновляем счетчик
    updateObjectCount(filteredObjects.length);
    
    // Если есть результаты, фокусируемся на них
    if (filteredObjects.length > 0) {
        const bounds = L.latLngBounds(filteredObjects.map(obj => obj.coordinates));
        mapInstance.fitBounds(bounds);
    }
}

// Управление картой
function zoomIn() {
    if (!mapInstance) return;
    mapInstance.zoomIn();
}

function zoomOut() {
    if (!mapInstance) return;
    mapInstance.zoomOut();
}

function resetView() {
    if (!mapInstance) return;
    
    const pageMode = determinePageMode();
    
    if (pageMode === 'single' && propertyObjects.length > 0) {
        // Для одного объекта возвращаемся к нему
        const singleObject = findObjectByAddressInHtml() || propertyObjects[0];
        mapInstance.setView(singleObject.coordinates, 16);
    } else {
        // Для множественных объектов показываем все
        if (propertyObjects.length > 0) {
            const bounds = L.latLngBounds(propertyObjects.map(obj => obj.coordinates));
            mapInstance.fitBounds(bounds);
        } else {
            mapInstance.setView([55.7539, 37.6208], 12);
        }
    }
}

// Поиск объекта по адресу в HTML (для режима одного объекта)
function findObjectByAddressInHtml() {
    // Эта функция может быть реализована для поиска объекта по адресу из HTML
    // Пока возвращаем null
    return null;
}

// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', function() {
    // Проверяем, что мы на странице с картой
    if (document.getElementById('mapDiv')) {
        // Ждем загрузки всех скриптов
        setTimeout(() => {
            initializeMap();
        }, 500);
    }
    
    // Обработчики для поиска
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchObjects();
            }
        });

        let searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(searchObjects, 500);
        });
    }
});
