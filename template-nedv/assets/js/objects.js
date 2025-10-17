// ПРОСТОЙ скрипт карты - берет данные прямо из HTML
const propertyObjects = [
    {
        id: 13726,
        title: "2-комн. апартаменты, 84,91 м², 4/6 этаж",
        complex: "ЖК «Лайн»",
        developer: "ЛидЭстейт",
        location: "Парк Фонте, Новорижское шоссе 28км от МКАД",
        metro: "Кутузовская, Парк Победы",
        delivery: "Сдача корпуса 4 кв. 2025",
        price: "62 000 000 ₽",
        coordinates: [55.7539, 37.6208],
        tags: ["С отделкой", "С мебелью"],
        description: "Продаются апартаменты общей площадью 84,91 м² с двумя спальнями и кухней-гостиной.",
        address: "ЦАО, Тверской район, Красная площадь, д. 1",
        url: "card.html"
    },
    {
        id: 13825,
        title: "1-комн. квартира, 45,2 м², 12/25 этаж",
        complex: "ЖК «Северная башня»",
        developer: "ЛидЭстейт",
        location: "Северное Тушино",
        metro: "Планерная, Сходненская",
        delivery: "Сдача корпуса 2 кв. 2026",
        price: "18 500 000 ₽",
        coordinates: [55.7548, 37.6195],
        tags: ["Без отделки", "Панорамные окна"],
        description: "Современная однокомнатная квартира с панорамными окнами и видом на парк.",
        address: "ЦАО, Тверской район, ул. Никольская, д. 15",
        url: "card.html"
    },
    {
        id: 14102,
        title: "3-комн. квартира, 126,5 м², 8/15 этаж",
        complex: "ЖК «Центральный парк»",
        developer: "ЛидЭстейт",
        location: "Хамовники, ул. Льва Толстого",
        metro: "Парк Культуры, Кропоткинская",
        delivery: "Сдача корпуса 1 кв. 2025",
        price: "89 000 000 ₽",
        coordinates: [55.7545, 37.6235],
        tags: ["С отделкой", "Премиум класс"],
        description: "Эксклюзивная трехкомнатная квартира в центре Москвы с авторским дизайном.",
        address: "ЦАО, Басманный район, Китайгородский проезд, д. 7",
        url: "card.html"
    },
    {
        id: 14203,
        title: "2-комн. квартира, 67,8 м², 15/20 этаж",
        complex: "ЖК «Восточные сады»",
        developer: "ЛидЭстейт",
        location: "Измайлово, Щелковское шоссе",
        metro: "Измайловская, Первомайская",
        delivery: "Сдача корпуса 3 кв. 2025",
        price: "25 800 000 ₽",
        coordinates: [55.7525, 37.6185],
        tags: ["С отделкой", "Рядом с парком"],
        description: "Комфортная двухкомнатная квартира рядом с Измайловским парком.",
        address: "ЦАО, Басманный район, Васильевский спуск, д. 3",
        url: "card.html"
    },
    {
        id: 14354,
        title: "Студия, 28,4 м², 5/12 этаж",
        complex: "ЖК «Молодежный»",
        developer: "ЛидЭстейт",
        location: "Коньково, Профсоюзная ул.",
        metro: "Беляево, Коньково",
        delivery: "Сдача корпуса 4 кв. 2024",
        price: "12 900 000 ₽",
        coordinates: [55.7535, 37.6175],
        tags: ["Готова к заселению", "Для молодых семей"],
        description: "Современная студия для молодых специалистов с продуманной планировкой.",
        address: "ЦАО, Басманный, Потаповский пер., д. 5, стр. 4",
        url: "card.html"
    }
];

let mapInstance;
let markersGroup = [];
let currentSearchResults = propertyObjects;

// Поиск объекта по адресу из HTML
function findObjectByAddressInHtml() {
    // Ищем адрес в .content p
    const contentParagraphs = document.querySelectorAll('.content p');
    
    for (let p of contentParagraphs) {
        const htmlAddress = p.textContent.trim();
        
        // Ищем объект с таким же адресом
        const foundObject = propertyObjects.find(obj => 
            obj.address === htmlAddress || 
            htmlAddress.includes(obj.address) ||
            obj.address.includes(htmlAddress)
        );
        
        if (foundObject) {
            console.log('Найден объект по адресу:', foundObject.complex);
            return foundObject;
        }
    }
    
    console.log('Объект по адресу не найден');
    return null;
}

// Определение режима работы
function determinePageMode() {
    // Проверяем есть ли элементы для поиска
    const hasSearch = document.getElementById('searchInput') !== null;
    const hasCounter = document.getElementById('objectCount') !== null;
    
    if (hasSearch && hasCounter) {
        console.log('Режим: ВСЕ объекты (есть поиск и счетчик)');
        return 'multiple';
    } else {
        console.log('Режим: ОДИН объект (нет поиска и счетчика)');
        return 'single';
    }
}

// Главная функция инициализации
function initializeMap() {
    try {
        const pageMode = determinePageMode();
        
        if (pageMode === 'single') {
            // === РЕЖИМ: ОДИН ОБЪЕКТ ===
            const singleObject = findObjectByAddressInHtml();
            
            if (!singleObject) {
                // Если не нашли по адресу, берем первый объект для демо
                console.log('Объект не найден, показываем первый из списка');
                const demoObject = propertyObjects[0];
                initializeSingleObjectMap(demoObject);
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
        document.getElementById('mapDiv').innerHTML = `
            <div style="display: flex; align-items: center; justify-content: center; height: 100%; color: #666; flex-direction: column;">
                <p>❌ Ошибка загрузки карты</p>
                <p style="font-size: 14px; margin-top: 10px; color: #999;">${error.message}</p>
            </div>
        `;
    }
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
    
    // Отображаем объект
    displaySingleObject(obj);
}

// Инициализация карты для множественных объектов
function initializeMultipleObjectsMap() {
    console.log('Показываем все объекты:', propertyObjects.length);
    
    // Создаем карту с обычным зумом
    mapInstance = L.map('mapDiv').setView([55.7539, 37.6208], 15);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 18
    }).addTo(mapInstance);
    
    // Отображаем все объекты
    displayMultipleObjects(propertyObjects);
    updateObjectCount(propertyObjects.length);
}

// Отображение одного объекта
function displaySingleObject(obj) {
    const popupContent = createPopupContent(obj, false);

    const customIcon = L.divIcon({
        className: 'custom-marker',
        iconSize: [37, 46],
        iconAnchor: [20, 20]
    });

    // ИСПРАВЛЕНИЕ: убрана .openPopup() - теперь попап открывается только по клику
    const marker = L.marker(obj.coordinates, { icon: customIcon })
        .addTo(mapInstance)
        .bindPopup(popupContent, {
            maxWidth: 350,
            className: 'custom-popup'
        });

    markersGroup.push(marker);
}

// Отображение множественных объектов
function displayMultipleObjects(objects) {
    if (!mapInstance) return;

    // Очищаем старые метки
    markersGroup.forEach(marker => mapInstance.removeLayer(marker));
    markersGroup = [];

    const bounds = [];

    objects.forEach(function(obj) {
        const popupContent = createPopupContent(obj, true);

        const customIcon = L.divIcon({
            className: 'custom-marker',
            iconSize: [37, 46],
            iconAnchor: [15, 15]
        });

        const marker = L.marker(obj.coordinates, { icon: customIcon })
            .addTo(mapInstance)
            .bindPopup(popupContent, {
                maxWidth: 300,
                className: 'custom-popup'
            });

        markersGroup.push(marker);
        bounds.push(obj.coordinates);
    });

    if (bounds.length > 0) {
        try {
            mapInstance.fitBounds(bounds, { padding: [20, 20] });
        } catch (error) {
            console.log('Ошибка установки границ:', error);
        }
    }
}

// Создание содержимого попапа
function createPopupContent(obj, showDetailsButton = true) {
    const tags = obj.tags.map(tag => `<span class="popup-tag">${tag}</span>`).join('');
    
    const detailsButton = showDetailsButton ? 
        `<button class="popup-btn" onclick="showObjectDetails(${obj.id})">Подробнее</button>` : '';
    
    return `
        <div class="custom-popup">
            <div class="popup-title">${obj.complex}</div>
            <div class="popup-info">
                <strong>ID:</strong> ${obj.id}<br>
                <strong>Тип:</strong> ${obj.title}<br>
                <strong>Адрес:</strong> ${obj.address}<br>
                <strong>Метро:</strong> ${obj.metro}<br>
                <strong>Застройщик:</strong> ${obj.developer}<br>
                <strong>Сдача:</strong> ${obj.delivery}
            </div>
            <div class="popup-price">${obj.price}</div>
            <div class="popup-tags">${tags}</div>
            ${detailsButton}
        </div>
    `;
}

// Функции поиска (только для множественных объектов)
function searchObjects() {
    const searchElement = document.getElementById('searchInput');
    if (!searchElement) return;
    
    const query = searchElement.value.trim().toLowerCase();
    
    if (!query) {
        currentSearchResults = propertyObjects;
        displayMultipleObjects(propertyObjects);
        updateObjectCount(propertyObjects.length);
        return;
    }

    const filteredObjects = propertyObjects.filter(obj => {
        return (
            obj.id.toString().includes(query) ||
            obj.complex.toLowerCase().includes(query) ||
            obj.location.toLowerCase().includes(query) ||
            obj.metro.toLowerCase().includes(query) ||
            obj.developer.toLowerCase().includes(query) ||
            obj.title.toLowerCase().includes(query) ||
            obj.address.toLowerCase().includes(query)
        );
    });

    currentSearchResults = filteredObjects;
    displayMultipleObjects(filteredObjects);
    updateObjectCount(filteredObjects.length);

    if (filteredObjects.length === 0) {
        alert('По вашему запросу ничего не найдено.');
    }
}

function clearSearch() {
    const searchElement = document.getElementById('searchInput');
    if (!searchElement) return;
    
    searchElement.value = '';
    currentSearchResults = propertyObjects;
    displayMultipleObjects(propertyObjects);
    updateObjectCount(propertyObjects.length);
}

function updateObjectCount(count) {
    const countElement = document.getElementById('objectCount');
    if (countElement) {
        countElement.textContent = count;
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
    if (pageMode === 'single') {
        const obj = findObjectByAddressInHtml() || propertyObjects[0];
        mapInstance.setView(obj.coordinates, 16);
    } else {
        displayMultipleObjects(currentSearchResults);
    }
}

function showObjectDetails(id) {
    const obj = propertyObjects.find(o => o.id === id);
    if (obj && obj.url) {
        window.location.href = obj.url;
    }
}

// Инициализация
document.addEventListener('DOMContentLoaded', function() {
    console.log('Простая карта загружается...');
    
    if (typeof L !== 'undefined') {
        setTimeout(initializeMap, 500);
    } else {
        console.error('Leaflet не загружен');
        document.getElementById('mapDiv').innerHTML = `
            <div style="display: flex; align-items: center; justify-content: center; height: 100%; color: #666;">
                ❌ Leaflet не загружен
            </div>
        `;
    }

    // Настройка поиска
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