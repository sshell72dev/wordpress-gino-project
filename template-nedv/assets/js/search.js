// ДОПОЛНИТЕЛЬНЫЙ скрипт для страниц search-map и search-doma
// Работает совместно с основным скриптом карты

// Проверяем тип секции
function getSearchSectionType() {
    if (document.querySelector('.search-map.search-doma')) {
        return 'doma';
    } else if (document.querySelector('.search-map')) {
        return 'map';
    }
    return null;
}

function isSearchMapSection() {
    return getSearchSectionType() !== null;
}

// Расширенные данные для фильтрации - квартиры
const extendedPropertyData = {
    13726: { metroDistance: "Пешком", propertyType: "Апартаменты", rooms: "1, 2 комнаты", priceNumeric: 62000000 },
    13825: { metroDistance: "Транспортом", propertyType: "Квартиры", rooms: "1, 2 комнаты", priceNumeric: 18500000 },
    14102: { metroDistance: "Пешком", propertyType: "Квартиры", rooms: "3 комнаты", priceNumeric: 89000000 },
    14203: { metroDistance: "Транспортом", propertyType: "Квартиры", rooms: "1, 2 комнаты", priceNumeric: 25800000 },
    14354: { metroDistance: "Пешком", propertyType: "Апартаменты", rooms: "Студия", priceNumeric: 12900000 },
    14455: { metroDistance: "Пешком", propertyType: "Пентхаусы", rooms: "4 комнаты", priceNumeric: 150000000 }
};

// Расширенные данные для домов
const extendedDomaData = {
    15001: { metroDistance: "Пешком", propertyType: "Дома и коттеджи", floors: "1, 2 этажа", territory: "Благоустроенная", priceNumeric: 25000000 },
    15002: { metroDistance: "Транспортом", propertyType: "Таунхаусы", floors: "3 этажа", territory: "Ландшафтный дизайн", priceNumeric: 35000000 },
    15003: { metroDistance: "Пешком", propertyType: "Усадьбы", floors: "1, 2 этажа", territory: "Басейн", priceNumeric: 75000000 },
    15004: { metroDistance: "Транспортом", propertyType: "Коттеджные поселки", floors: "3 этажа", territory: "Газон", priceNumeric: 45000000 },
    15005: { metroDistance: "Пешком", propertyType: "Дома и коттеджи", floors: "4 этажа", territory: "Благоустроенная", priceNumeric: 55000000 },
    15006: { metroDistance: "Транспортом", propertyType: "Таунхаусы", floors: "1, 2 этажа", territory: "Ландшафтный дизайн", priceNumeric: 32000000 }
};

// Состояние фильтров - универсальное для обеих страниц
let searchMapFilters = {};

// Инициализация фильтров в зависимости от типа страницы
function initializeFiltersState() {
    const sectionType = getSearchSectionType();
    
    if (sectionType === 'doma') {
        searchMapFilters = {
            metro: 'Неважно',
            propertyType: 'Дома и коттеджи',
            floors: '1, 2 этажа',
            territory: 'Территория',
            priceRange: 'Цена',
            searchText: ''
        };
    } else {
        searchMapFilters = {
            metro: 'Неважно',
            propertyType: 'Апартаменты', 
            rooms: '1, 2 комнаты',
            priceRange: 'Цена',
            searchText: ''
        };
    }
}

let searchMapTimeout;
let isListViewActive = false;
let infrastructureSelectElement = null;

// Инициализация фильтров для секций search-map
function initializeSearchMapFilters() {
    if (!isSearchMapSection()) return;
    
    const sectionType = getSearchSectionType();
    console.log(`🚀 Инициализация фильтров для секции ${sectionType}...`);
    
    initializeFiltersState();
    
    const selectorPrefix = sectionType === 'doma' ? '.search-doma' : '.search-map';
    infrastructureSelectElement = document.querySelector(`${selectorPrefix} .additionally select`);
    
    createMobileElements();
    handleInfrastructureSelectMovement();
    
    const selects = document.querySelectorAll(`${selectorPrefix} .filters .filter-blk select`);
    const searchInput = document.querySelector(`${selectorPrefix} .filter-search input`);
    const searchButton = document.querySelector(`${selectorPrefix} .filter-search .btn`);
    
    selects.forEach((select, index) => {
        select.addEventListener('change', function() {
            updateSearchMapFilter(index, this.value);
        });
    });
    
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            searchMapFilters.searchText = this.value.trim();
            debounceSearchMapFilter();
        });
        
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                applySearchMapFilters();
            }
        });
    }
    
    if (searchButton) {
        searchButton.addEventListener('click', function(e) {
            e.preventDefault();
            applySearchMapFilters();
        });
    }
    
    const viewListButton = document.querySelector(`${selectorPrefix} .view-list`);
    if (viewListButton) {
        viewListButton.addEventListener('click', function() {
            toggleListView();
        });
    }
    
    showSearchMapEmptyMessage();
    createObjectsListContainer();
    
    window.addEventListener('resize', handleInfrastructureSelectMovement);
}

// ИСПРАВЛЕННОЕ перемещение селекта инфраструктуры
function handleInfrastructureSelectMovement() {
    if (!infrastructureSelectElement) return;
    
    const sectionType = getSearchSectionType();
    const selectorPrefix = sectionType === 'doma' ? '.search-doma' : '.search-map';
    
    const filtersForm = document.querySelector(`${selectorPrefix} .filters`);
    const additionallyBlock = document.querySelector(`${selectorPrefix} .additionally`);
    
    if (!filtersForm || !additionallyBlock) return;
    
    if (window.innerWidth <= 767) {
        if (additionallyBlock.contains(infrastructureSelectElement)) {
            console.log('🔥 ВЫРЕЗАЕМ селект инфраструктуры из additionally в фильтры');
            
            const infrastructureBlock = document.createElement('div');
            infrastructureBlock.className = 'filter-blk infrastructure-moved-mobile';
            
            const infrastructureWrapper = infrastructureSelectElement.closest('.custom-select-wrapper');
            if (infrastructureWrapper) {
                additionallyBlock.removeChild(infrastructureWrapper);
                infrastructureBlock.appendChild(infrastructureWrapper);
                filtersForm.appendChild(infrastructureBlock);
            } else {
                additionallyBlock.removeChild(infrastructureSelectElement);
                infrastructureBlock.appendChild(infrastructureSelectElement);
                filtersForm.appendChild(infrastructureBlock);
            }
            
            console.log('✅ Селект инфраструктуры перемещен в фильтры');
        }
    } else {
        const movedBlock = document.querySelector('.infrastructure-moved-mobile');
        if (movedBlock) {
            console.log('🔄 ВОЗВРАЩАЕМ селект инфраструктуры в additionally');
            
            const infrastructureWrapper = movedBlock.querySelector('.custom-select-wrapper');
            if (infrastructureWrapper) {
                additionallyBlock.appendChild(infrastructureWrapper);
            } else if (infrastructureSelectElement && movedBlock.contains(infrastructureSelectElement)) {
                additionallyBlock.appendChild(infrastructureSelectElement);
            }
            
            movedBlock.remove();
            console.log('✅ Селект инфраструктуры возвращен в additionally');
        }
    }
}

// Создание мобильных элементов
function createMobileElements() {
    const sectionType = getSearchSectionType();
    const selectorPrefix = sectionType === 'doma' ? '.search-doma' : '.search-map';
    
    const additionallyBlock = document.querySelector(`${selectorPrefix} .additionally`);
    if (additionallyBlock && !document.querySelector('.mobile-filters-btn')) {
        const showFiltersBtn = document.createElement('button');
        showFiltersBtn.className = 'btn mobile-filters-btn';
        showFiltersBtn.textContent = 'Показать фильтры';
        showFiltersBtn.type = 'button';
        showFiltersBtn.addEventListener('click', showMobileFilters);
        
        additionallyBlock.insertBefore(showFiltersBtn, additionallyBlock.firstChild);
    }
    
    if (!document.querySelector('.mobile-filters-popup')) {
        const popup = document.createElement('div');
        popup.className = 'mobile-filters-popup';
        popup.innerHTML = `
            <div class="mobile-filters-overlay"></div>
            <div class="mobile-filters-content">
                <div class="mobile-filters-header">
                    <h3>Фильтры</h3>
                    <button class="mobile-filters-close">×</button>
                </div>
                <div class="mobile-filters-body">
                    <!-- Сюда будут скопированы фильтры -->
                </div>
                <div class="mobile-filters-footer">
                    <button class="btn btn-blue" onclick="applyMobileFilters()">Применить</button>
                    <button class="btn btn-outline-blue" onclick="resetMobileFilters()">Сбросить</button>
                </div>
            </div>
        `;
        
        document.body.appendChild(popup);
        
        popup.querySelector('.mobile-filters-close').addEventListener('click', hideMobileFilters);
        popup.querySelector('.mobile-filters-overlay').addEventListener('click', hideMobileFilters);
    }
    
    addMobileStyles();
}

// Показать мобильные фильтры
function showMobileFilters() {
    console.log('Показываем мобильные фильтры...');
    
    const sectionType = getSearchSectionType();
    const selectorPrefix = sectionType === 'doma' ? '.search-doma' : '.search-map';
    
    const popup = document.querySelector('.mobile-filters-popup');
    const filtersBody = popup.querySelector('.mobile-filters-body');
    const originalFilters = document.querySelector(`${selectorPrefix} .filters`);
    
    if (popup && filtersBody && originalFilters) {
        filtersBody.innerHTML = originalFilters.innerHTML;
        
        popup.classList.add('active');
        document.body.style.overflow = 'hidden';
        
        const selects = filtersBody.querySelectorAll('select');
        const searchInput = filtersBody.querySelector('input[type="text"]');
        
        // Устанавливаем значения в зависимости от типа страницы
        if (sectionType === 'doma') {
            if (selects[0]) selects[0].value = searchMapFilters.metro;
            if (selects[1]) selects[1].value = searchMapFilters.propertyType;
            if (selects[2]) selects[2].value = searchMapFilters.floors;
            if (selects[3]) selects[3].value = searchMapFilters.territory;
            if (selects[4]) selects[4].value = searchMapFilters.priceRange;
        } else {
            if (selects[0]) selects[0].value = searchMapFilters.metro;
            if (selects[1]) selects[1].value = searchMapFilters.propertyType;
            if (selects[2]) selects[2].value = searchMapFilters.rooms;
            if (selects[3]) selects[3].value = searchMapFilters.priceRange;
        }
        if (searchInput) searchInput.value = searchMapFilters.searchText;
        
        setTimeout(() => {
            initCustomSelectsForPopup();
        }, 200);
        
        console.log('Мобильные фильтры показаны');
    }
}

// ИСПРАВЛЕННЫЕ кастомные селекты в попапе
function initCustomSelectsForPopup() {
    console.log('🎯 Инициализируем кастомные селекты в попапе...');
    
    const customSelects = document.querySelectorAll('.mobile-filters-popup .custom-select');
    console.log('Найдено кастомных селектов в попапе:', customSelects.length);
    
    customSelects.forEach((customSelect, index) => {
        const trigger = customSelect.querySelector('.custom-select__trigger');
        const optionsList = customSelect.querySelector('.custom-options');
        const options = customSelect.querySelectorAll('.custom-option');
        const nativeSelect = customSelect.parentNode.querySelector('select');
        
        console.log(`Настраиваем селект ${index + 1}:`, trigger?.textContent);
        
        if (!trigger || !optionsList || !nativeSelect) {
            console.error('Не найдены элементы для селекта', index + 1);
            return;
        }
        
        const newTrigger = trigger.cloneNode(true);
        trigger.parentNode.replaceChild(newTrigger, trigger);
        
        newTrigger.addEventListener('click', (e) => {
            e.stopPropagation();
            console.log('🔥 Клик по триггеру:', newTrigger.textContent);
            
            document.querySelectorAll('.mobile-filters-popup .custom-select.open').forEach(openSelect => {
                if (openSelect !== customSelect) {
                    openSelect.classList.remove('open');
                }
            });
            
            customSelect.classList.toggle('open');
            console.log('Селект открыт:', customSelect.classList.contains('open'));
        });
        
        options.forEach(option => {
            const newOption = option.cloneNode(true);
            option.parentNode.replaceChild(newOption, option);
            
            newOption.addEventListener('click', (e) => {
                e.stopPropagation();
                console.log('✅ Клик по опции:', newOption.textContent);
                
                const nativeOption = Array.from(nativeSelect.options).find(opt => 
                    opt.textContent.trim() === newOption.textContent.trim()
                );
                
                if (nativeOption) {
                    nativeSelect.value = nativeOption.value;
                    nativeSelect.dispatchEvent(new Event('change', { bubbles: true }));
                    
                    newTrigger.textContent = newOption.textContent;
                    
                    optionsList.querySelectorAll('.custom-option').forEach(opt => {
                        opt.classList.remove('selected');
                    });
                    newOption.classList.add('selected');
                    
                    customSelect.classList.remove('open');
                    
                    console.log('Селект обновлен, выбрано:', newOption.textContent);
                } else {
                    console.error('Не найдена соответствующая опция в нативном селекте');
                }
            });
        });
        
        const selectedOption = nativeSelect.options[nativeSelect.selectedIndex];
        if (selectedOption) {
            newTrigger.textContent = selectedOption.textContent;
            
            optionsList.querySelectorAll('.custom-option').forEach(opt => {
                opt.classList.remove('selected');
                if (opt.textContent.trim() === selectedOption.textContent.trim()) {
                    opt.classList.add('selected');
                }
            });
        }
    });
    
    const closeHandler = (e) => {
        if (!e.target.closest('.mobile-filters-popup .custom-select-wrapper')) {
            document.querySelectorAll('.mobile-filters-popup .custom-select.open').forEach(openSelect => {
                openSelect.classList.remove('open');
            });
        }
    };
    
    document.removeEventListener('click', closeHandler);
    document.addEventListener('click', closeHandler);
    
    console.log('🎉 Все кастомные селекты в попапе настроены');
}

// Скрыть мобильные фильтры
function hideMobileFilters() {
    const popup = document.querySelector('.mobile-filters-popup');
    
    if (popup) {
        popup.classList.remove('active');
        document.body.style.overflow = '';
        
        const filtersBody = popup.querySelector('.mobile-filters-body');
        if (filtersBody) {
            filtersBody.querySelectorAll('select[data-custom-processed]').forEach(select => {
                select.removeAttribute('data-custom-processed');
            });
            filtersBody.innerHTML = '';
        }
    }
}

// Применить мобильные фильтры
function applyMobileFilters() {
    const popup = document.querySelector('.mobile-filters-popup');
    const filtersBody = popup.querySelector('.mobile-filters-body');
    const sectionType = getSearchSectionType();
    
    if (filtersBody) {
        const selects = filtersBody.querySelectorAll('select');
        const searchInput = filtersBody.querySelector('input[type="text"]');
        
        if (sectionType === 'doma') {
            if (selects[0]) searchMapFilters.metro = selects[0].value;
            if (selects[1]) searchMapFilters.propertyType = selects[1].value;
            if (selects[2]) searchMapFilters.floors = selects[2].value;
            if (selects[3]) searchMapFilters.territory = selects[3].value;
            if (selects[4]) searchMapFilters.priceRange = selects[4].value;
        } else {
            if (selects[0]) searchMapFilters.metro = selects[0].value;
            if (selects[1]) searchMapFilters.propertyType = selects[1].value;
            if (selects[2]) searchMapFilters.rooms = selects[2].value;
            if (selects[3]) searchMapFilters.priceRange = selects[3].value;
        }
        if (searchInput) searchMapFilters.searchText = searchInput.value.trim();
        
        applySearchMapFilters();
        updateOriginalFilters();
    }
    
    hideMobileFilters();
}

// ИСПРАВЛЕННАЯ функция сброса мобильных фильтров
function resetMobileFilters() {
    const popup = document.querySelector('.mobile-filters-popup');
    const filtersBody = popup.querySelector('.mobile-filters-body');
    
    if (filtersBody) {
        console.log('🔄 Сбрасываем мобильные фильтры...');
        
        const selects = filtersBody.querySelectorAll('select');
        const searchInput = filtersBody.querySelector('input[type="text"]');
        
        selects.forEach((select, index) => {
            console.log(`Сбрасываем селект ${index + 1}:`, select.name);
            select.selectedIndex = 0;
            select.dispatchEvent(new Event('change', { bubbles: true }));
        });
        
        if (searchInput) {
            searchInput.value = '';
        }
        
        const customSelects = filtersBody.querySelectorAll('.custom-select');
        customSelects.forEach((customSelect, index) => {
            const trigger = customSelect.querySelector('.custom-select__trigger');
            const options = customSelect.querySelectorAll('.custom-option');
            const firstOption = options[0];
            
            if (trigger && firstOption) {
                console.log(`Обновляем кастомный селект ${index + 1}`);
                
                trigger.textContent = firstOption.textContent;
                options.forEach(opt => opt.classList.remove('selected'));
                firstOption.classList.add('selected');
                customSelect.classList.remove('open');
            }
        });
        
        // Сбрасываем глобальные фильтры в зависимости от типа страницы
        initializeFiltersState();
        
        console.log('✅ Фильтры сброшены:', searchMapFilters);
        
        showSearchMapEmptyMessage();
        updateObjectsListCounter(0);
        updateOriginalFilters();
    }
}

// ИСПРАВЛЕННАЯ функция обновления оригинальных фильтров
function updateOriginalFilters() {
    console.log('🔄 Обновляем оригинальные фильтры на странице...');
    
    const sectionType = getSearchSectionType();
    const selectorPrefix = sectionType === 'doma' ? '.search-doma' : '.search-map';
    
    const originalSelects = document.querySelectorAll(`${selectorPrefix} .filters .filter-blk select`);
    const originalSearchInput = document.querySelector(`${selectorPrefix} .filter-search input`);
    
    originalSelects.forEach(select => {
        select.selectedIndex = 0;
    });
    
    if (originalSearchInput) {
        originalSearchInput.value = searchMapFilters.searchText;
    }
    
    const originalCustomSelects = document.querySelectorAll(`${selectorPrefix} .filters .custom-select`);
    originalCustomSelects.forEach((customSelect, index) => {
        const trigger = customSelect.querySelector('.custom-select__trigger');
        const options = customSelect.querySelectorAll('.custom-option');
        const firstOption = options[0];
        
        if (trigger && firstOption) {
            console.log(`Сбрасываем оригинальный кастомный селект ${index + 1}`);
            
            trigger.textContent = firstOption.textContent;
            options.forEach(opt => opt.classList.remove('selected'));
            firstOption.classList.add('selected');
            customSelect.classList.remove('open');
        }
    });
    
    console.log('✅ Оригинальные фильтры обновлены');
}

// Обновление фильтра
function updateSearchMapFilter(filterIndex, value) {
    const sectionType = getSearchSectionType();
    
    if (sectionType === 'doma') {
        switch (filterIndex) {
            case 0: searchMapFilters.metro = value; break;
            case 1: searchMapFilters.propertyType = value; break;
            case 2: searchMapFilters.floors = value; break;
            case 3: searchMapFilters.territory = value; break;
            case 4: searchMapFilters.priceRange = value; break;
        }
    } else {
        switch (filterIndex) {
            case 0: searchMapFilters.metro = value; break;
            case 1: searchMapFilters.propertyType = value; break;
            case 2: searchMapFilters.rooms = value; break;
            case 3: searchMapFilters.priceRange = value; break;
        }
    }
    
    applySearchMapFilters();
}

// Применение фильтров
function applySearchMapFilters() {
    if (!isSearchMapSection() || !mapInstance) return;
    
    const sectionType = getSearchSectionType();
    let filteredObjects = [];
    let extendedData = {};
    
    // Выбираем данные в зависимости от типа страницы
    if (sectionType === 'doma') {
        // Для домов используем extendedDomaData и создаем фиктивные объекты
        extendedData = extendedDomaData;
        filteredObjects = Object.keys(extendedData).map(id => ({
            id: parseInt(id),
            complex: `Поселок ${id}`,
            location: 'Подмосковье',
            metro: 'Киевская',
            developer: 'Застройщик домов',
            title: `Дом ${id}`,
            address: `Адрес дома ${id}`,
            price: `${(extendedData[id].priceNumeric / 1000000).toFixed(0)} млн ₽`,
            delivery: 'Сдан',
            tags: ['Новый', 'С участком'],
            description: 'Описание дома...',
            url: 'card.html',
            coordinates: [55.7539 + Math.random() * 0.1, 37.6208 + Math.random() * 0.1]
        }));
    } else {
        // Для квартир используем существующие данные
        extendedData = extendedPropertyData;
        filteredObjects = [...propertyObjects];
    }
    
    // Добавляем расширенные данные к объектам
    filteredObjects = filteredObjects.map(obj => ({
        ...obj,
        ...extendedData[obj.id]
    }));
    
    // Применяем фильтры
    if (searchMapFilters.metro !== 'Неважно') {
        filteredObjects = filteredObjects.filter(obj => 
            obj.metroDistance === searchMapFilters.metro
        );
    }
    
    if (sectionType === 'doma') {
        // Фильтры для домов
        if (searchMapFilters.propertyType !== 'Дома и коттеджи') {
            filteredObjects = filteredObjects.filter(obj => 
                obj.propertyType === searchMapFilters.propertyType
            );
        }
        
        if (searchMapFilters.floors !== '1, 2 этажа') {
            filteredObjects = filteredObjects.filter(obj => 
                obj.floors === searchMapFilters.floors
            );
        }
        
        if (searchMapFilters.territory !== 'Территория') {
            filteredObjects = filteredObjects.filter(obj => 
                obj.territory === searchMapFilters.territory
            );
        }
        
        if (searchMapFilters.priceRange !== 'Цена') {
            filteredObjects = filteredObjects.filter(obj => {
                const price = obj.priceNumeric;
                
                switch (searchMapFilters.priceRange) {
                    case 'от 10 млн': return price >= 10000000;
                    case 'от 15 млн': return price >= 15000000;
                    case 'от 50 млн': return price >= 50000000;
                    default: return true;
                }
            });
        }
    } else {
        // Фильтры для квартир
        if (searchMapFilters.propertyType !== 'Апартаменты') {
            filteredObjects = filteredObjects.filter(obj => 
                obj.propertyType === searchMapFilters.propertyType
            );
        }
        
        if (searchMapFilters.rooms !== '1, 2 комнаты') {
            filteredObjects = filteredObjects.filter(obj => 
                obj.rooms === searchMapFilters.rooms
            );
        }
        
        if (searchMapFilters.priceRange !== 'Цена') {
            filteredObjects = filteredObjects.filter(obj => {
                const price = obj.priceNumeric;
                
                switch (searchMapFilters.priceRange) {
                    case 'до 5 млн': return price <= 5000000;
                    case 'до 15 млн': return price <= 15000000;
                    case 'от 15 млн': return price >= 15000000;
                    default: return true;
                }
            });
        }
    }
    
    // Общий фильтр по тексту
    if (searchMapFilters.searchText) {
        const searchQuery = searchMapFilters.searchText.toLowerCase();
        filteredObjects = filteredObjects.filter(obj => {
            return (
                obj.id.toString().includes(searchQuery) ||
                obj.complex.toLowerCase().includes(searchQuery) ||
                obj.location.toLowerCase().includes(searchQuery) ||
                obj.metro.toLowerCase().includes(searchQuery) ||
                obj.developer.toLowerCase().includes(searchQuery) ||
                obj.title.toLowerCase().includes(searchQuery) ||
                obj.address.toLowerCase().includes(searchQuery)
            );
        });
    }
    
    if (filteredObjects.length === 0) {
        showSearchMapNoResults();
    } else {
        displayMultipleObjects(filteredObjects);
        
        if (isListViewActive) {
            updateObjectsList(filteredObjects);
        }
    }
    
    updateObjectsListCounter(filteredObjects.length);
}

// Функция для склонения числительных
function declension(number, forms) {
    const cases = [2, 0, 1, 1, 1, 2];
    return forms[(number % 100 > 4 && number % 100 < 20) ? 2 : cases[(number % 10 < 5) ? number % 10 : 5]];
}

// Функция для обновления счетчика объектов
function updateObjectsListCounter(count) {
    const sectionType = getSearchSectionType();
    const selectorPrefix = sectionType === 'doma' ? '.search-doma' : '.search-map';
    
    const viewListButton = document.querySelector(`${selectorPrefix} .view-list`);
    if (viewListButton) {
        if (isListViewActive) {
            viewListButton.textContent = 'Показать карту';
        } else {
            let objectWord;
            if (sectionType === 'doma') {
                // Склонения для домов: дом, дома, домов
                objectWord = declension(count, ['дом', 'дома', 'домов']);
            } else {
                // Склонения для объектов: объект, объекта, объектов
                objectWord = declension(count, ['объект', 'объекта', 'объектов']);
            }
            viewListButton.textContent = `${count} ${objectWord} списком`;
        }
    }
}

// Показать пустую карту
function showSearchMapEmptyMessage() {
    if (!mapInstance) return;
    
    mapInstance.closePopup();
    
    if (markersGroup) {
        markersGroup.forEach(marker => mapInstance.removeLayer(marker));
        markersGroup = [];
    }
    
    mapInstance.setView([55.7539, 37.6208], 12);
}

// Показать сообщение об отсутствии результатов
function showSearchMapNoResults() {
    if (!mapInstance) return;
    
    markersGroup.forEach(marker => mapInstance.removeLayer(marker));
    markersGroup = [];
    
    const messagePopup = L.popup()
        .setLatLng([55.7539, 37.6208])
        .setContent(`
            <div style="text-align: center; padding: 15px;">
                <h4>😔 Ничего не найдено</h4>
                <p>Попробуйте изменить параметры поиска</p>
                <button onclick="resetSearchMapFilters()" style="
                    background: #667eea;
                    color: white;
                    border: none;
                    padding: 8px 16px;
                    border-radius: 4px;
                    cursor: pointer;
                    margin-top: 10px;
                ">Сбросить фильтры</button>
            </div>
        `)
        .openOn(mapInstance);
}

// Сброс фильтров
function resetSearchMapFilters() {
    if (!isSearchMapSection()) return;
    
    const sectionType = getSearchSectionType();
    const selectorPrefix = sectionType === 'doma' ? '.search-doma' : '.search-map';
    
    // Сбрасываем фильтры в зависимости от типа страницы
    initializeFiltersState();
    
    const selects = document.querySelectorAll(`${selectorPrefix} .filters .filter-blk select`);
    selects.forEach((select, index) => {
        select.selectedIndex = 0;
    });
    
    const searchInput = document.querySelector(`${selectorPrefix} .filter-search input`);
    if (searchInput) {
        searchInput.value = '';
    }
    
    showSearchMapEmptyMessage();
}

// Создание контейнера для списка объектов
function createObjectsListContainer() {
    if (document.querySelector('.objects-list-container')) return;
    
    const sectionType = getSearchSectionType();
    const selectorPrefix = sectionType === 'doma' ? '.search-doma' : '.search-map';
    
    const mapSection = document.querySelector(`${selectorPrefix} .map-section`);
    if (!mapSection) return;
    
    const listContainer = document.createElement('div');
    listContainer.className = 'objects-list-container';
    listContainer.style.display = 'none';
    listContainer.innerHTML = `
        <div class="objects-list-header">
            <h3>Найденные объекты</h3>
            <button class="btn back-to-map" onclick="toggleListView()">К карте</button>
        </div>
        <div class="objects-list-content">
            <!-- Здесь будут карточки объектов -->
        </div>
    `;
    
    mapSection.appendChild(listContainer);
}

// Переключение между картой и списком
function toggleListView() {
    const sectionType = getSearchSectionType();
    const selectorPrefix = sectionType === 'doma' ? '.search-doma' : '.search-map';
    
    const mapContainer = document.querySelector(`${selectorPrefix} .map-container`);
    const listContainer = document.querySelector('.objects-list-container');
    const viewListButton = document.querySelector(`${selectorPrefix} .view-list`);
    
    if (!mapContainer || !listContainer) return;
    
    isListViewActive = !isListViewActive;
    
    if (isListViewActive) {
        mapContainer.style.display = 'none';
        listContainer.style.display = 'block';
        
        let filteredObjects = getFilteredObjects();
        updateObjectsList(filteredObjects);
        
        if (viewListButton) {
            viewListButton.textContent = 'Показать карту';
        }
    } else {
        mapContainer.style.display = 'block';
        listContainer.style.display = 'none';
        
        let filteredObjects = getFilteredObjects();
        updateObjectsListCounter(filteredObjects.length);
    }
}

// Получение отфильтрованных объектов
function getFilteredObjects() {
    const sectionType = getSearchSectionType();
    let filteredObjects = [];
    let extendedData = {};
    
    // Выбираем данные в зависимости от типа страницы
    if (sectionType === 'doma') {
        extendedData = extendedDomaData;
        filteredObjects = Object.keys(extendedData).map(id => ({
            id: parseInt(id),
            complex: `Поселок ${id}`,
            location: 'Подмосковье',
            metro: 'Киевская',
            developer: 'Застройщик домов',
            title: `Дом ${id}`,
            address: `Адрес дома ${id}`,
            price: `${(extendedData[id].priceNumeric / 1000000).toFixed(0)} млн ₽`,
            delivery: 'Сдан',
            tags: ['Новый', 'С участком'],
            description: 'Описание дома...',
            url: 'card.html',
            coordinates: [55.7539 + Math.random() * 0.1, 37.6208 + Math.random() * 0.1]
        }));
    } else {
        extendedData = extendedPropertyData;
        filteredObjects = [...propertyObjects];
    }
    
    filteredObjects = filteredObjects.map(obj => ({
        ...obj,
        ...extendedData[obj.id]
    }));
    
    // Применяем все фильтры
    if (searchMapFilters.metro !== 'Неважно') {
        filteredObjects = filteredObjects.filter(obj => 
            obj.metroDistance === searchMapFilters.metro
        );
    }
    
    if (sectionType === 'doma') {
        if (searchMapFilters.propertyType !== 'Дома и коттеджи') {
            filteredObjects = filteredObjects.filter(obj => 
                obj.propertyType === searchMapFilters.propertyType
            );
        }
        
        if (searchMapFilters.floors !== '1, 2 этажа') {
            filteredObjects = filteredObjects.filter(obj => 
                obj.floors === searchMapFilters.floors
            );
        }
        
        if (searchMapFilters.territory !== 'Территория') {
            filteredObjects = filteredObjects.filter(obj => 
                obj.territory === searchMapFilters.territory
            );
        }
        
        if (searchMapFilters.priceRange !== 'Цена') {
            filteredObjects = filteredObjects.filter(obj => {
                const price = obj.priceNumeric;
                
                switch (searchMapFilters.priceRange) {
                    case 'от 10 млн': return price >= 10000000;
                    case 'от 15 млн': return price >= 15000000;
                    case 'от 50 млн': return price >= 50000000;
                    default: return true;
                }
            });
        }
    } else {
        if (searchMapFilters.propertyType !== 'Апартаменты') {
            filteredObjects = filteredObjects.filter(obj => 
                obj.propertyType === searchMapFilters.propertyType
            );
        }
        
        if (searchMapFilters.rooms !== '1, 2 комнаты') {
            filteredObjects = filteredObjects.filter(obj => 
                obj.rooms === searchMapFilters.rooms
            );
        }
        
        if (searchMapFilters.priceRange !== 'Цена') {
            filteredObjects = filteredObjects.filter(obj => {
                const price = obj.priceNumeric;
                
                switch (searchMapFilters.priceRange) {
                    case 'до 5 млн': return price <= 5000000;
                    case 'до 15 млн': return price <= 15000000;
                    case 'от 15 млн': return price >= 15000000;
                    default: return true;
                }
            });
        }
    }
    
    if (searchMapFilters.searchText) {
        const searchQuery = searchMapFilters.searchText.toLowerCase();
        filteredObjects = filteredObjects.filter(obj => {
            return (
                obj.id.toString().includes(searchQuery) ||
                obj.complex.toLowerCase().includes(searchQuery) ||
                obj.location.toLowerCase().includes(searchQuery) ||
                obj.metro.toLowerCase().includes(searchQuery) ||
                obj.developer.toLowerCase().includes(searchQuery) ||
                obj.title.toLowerCase().includes(searchQuery) ||
                obj.address.toLowerCase().includes(searchQuery)
            );
        });
    }
    
    return filteredObjects;
}

// ИСПРАВЛЕННАЯ функция обновления списка объектов
function updateObjectsList(objects) {
    const listContent = document.querySelector('.objects-list-content');
    if (!listContent) return;
    
    if (objects.length === 0) {
        listContent.innerHTML = `
            <div class="no-objects">
                <p>😔 Ничего не найдено</p>
                <p>Попробуйте изменить параметры поиска</p>
            </div>
        `;
        return;
    }
    
    const cardsHTML = objects.map(obj => {
        // Генерируем случайную старую цену (на 10-30% выше текущей)
        const currentPrice = obj.priceNumeric || 0;
        const oldPrice = currentPrice * (1 + (Math.random() * 0.2 + 0.1));
        const priceChange = oldPrice > currentPrice ? 'decreased' : 'increased';
        
        // Определяем класс для analysis на основе изменения цены
        const analysisClass = oldPrice > currentPrice ? 'down' : 'up';
        
        return `
        <div class="offer-item">
            <div class="offer-image">
                <div class="swiper offerSwiper-${obj.id}">
                    <div class="swiper-wrapper">
                        <div class="swiper-slide">
                            <img src="assets/img/offer-image.jpg" alt="${obj.complex}">
                        </div>
                        <div class="swiper-slide">
                            <img src="assets/img/offer-image.jpg" alt="${obj.complex}">
                        </div>
                        <div class="swiper-slide">
                            <img src="assets/img/offer-image.jpg" alt="${obj.complex}">
                        </div>
                    </div>
                    <div class="swiper-btn">
                        <div class="swiper-button-prev"></div>
                        <div class="swiper-button-next"></div>
                    </div>
                    <div class="swiper-pagination-fraction"></div>
                </div>
                <div class="offer-info flex">
                    <span class="offer-id">ID ${obj.id}</span>
                    <span class="favorite-btn"></span>
                </div>
            </div>
            <div class="offer-content">
                <div class="offer-title">
                    <span>${obj.title}</span>
                    <p>${obj.delivery}</p>
                    <ul class="offer-tag unstyled">
                        ${obj.tags.map(tag => `<li${tag === obj.tags[0] ? ' class="action"' : ''}>${tag}</li>`).join('')}
                    </ul>
                </div>
                <div class="offer-developer">
                    <ul class="offer-features unstyled">
                        <li class="feature building">${obj.complex}</li>
                        <li class="feature delivery">${obj.delivery}</li>
                        <li class="feature metro" data-metro="${obj.metro}">${obj.metro} - ${obj.metroDistance === 'Пешком' ? '10 мин пешком' : '15 мин транспортом'}</li>
                        <li class="feature place">${obj.location}</li>
                    </ul>
                    <a href="zastroischiki.html" class="offer-developer-block">
                        <p>Застройщик <span>${obj.developer}</span></p>
                        <img src="assets/img/developer1.svg" alt="${obj.developer}">
                    </a>
                </div>
                <div class="offer-price flex">
                    <div class="price-block">
                        <span class="old-price">${oldPrice.toLocaleString('ru-RU')} ₽</span>
                        <span class="current-price">${obj.price} <span class="analysis"></span></span>
                    </div>
                    <div class="offer-btn">
                        <a href="tel:+76776008808" class="btn btn-outline-green">+7 (677) 600-88-08</a>
                        <button class="btn btn-green btn-modal" data-modal="#modal1" data-title="Назначить просмотр">Назначить просмотр</button>
                        <a href="${obj.url}" class="btn btn-outline-blue">Подробнее</a>
                    </div>
                </div>
                <div class="offer-descrition">
                    <p>${obj.description}</p>
                </div>
            </div>
        </div>
    `}).join('');
    
    listContent.innerHTML = `
        <div class="offers-row offers-table">
            ${cardsHTML}
        </div>
        <div class="all load-more">
            <button class="btn btn-outline-blue load-more-btn">Показать еще</button>
        </div>
    `;
    
    // Инициализируем слайдеры после добавления в DOM
    setTimeout(() => {
        objects.forEach(obj => {
            const swiperElement = document.querySelector(`.offerSwiper-${obj.id}`);
            if (swiperElement && typeof Swiper !== 'undefined') {
                new Swiper(swiperElement, {
                    slidesPerView: 1,
                    spaceBetween: 10,
                    navigation: {
                        nextEl: swiperElement.querySelector('.swiper-button-next'),
                        prevEl: swiperElement.querySelector('.swiper-button-prev'),
                    },
                    pagination: {
                        el: swiperElement.querySelector('.swiper-pagination-fraction'),
                        clickable: true,
                        type: 'fraction'
                    },
                });
            }
        });
        
        // Вызываем существующий скрипт для иконок метро
        if (typeof updateMetroIcons === 'function') {
            updateMetroIcons();
        }
        
        // Вызываем существующую функцию инициализации карточек из основного скрипта
        if (typeof initializeCards === 'function') {
            initializeCards();
        }
        
        // Добавляем обработчик для кнопки "Показать еще" в списке объектов
        const loadMoreBtn = document.querySelector('.objects-list-content .load-more-btn');
        if (loadMoreBtn && typeof handleLoadMore === 'function') {
            // Удаляем старые обработчики
            const newLoadMoreBtn = loadMoreBtn.cloneNode(true);
            loadMoreBtn.parentNode.replaceChild(newLoadMoreBtn, loadMoreBtn);
            
            // Добавляем новый обработчик
            newLoadMoreBtn.addEventListener('click', handleLoadMore);
        }
        
    }, 100);
}

// Добавление CSS стилей
function addMobileStyles() {
    if (document.querySelector('#mobile-filters-styles')) return;
    const style = document.createElement('style');
    style.id = 'mobile-filters-styles';    
    document.head.appendChild(style);
}

// Дебаунс для поиска
function debounceSearchMapFilter() {
    clearTimeout(searchMapTimeout);
    searchMapTimeout = setTimeout(() => {
        applySearchMapFilters();
    }, 300);
}

// Переопределяем функцию resetView для секций search-map
function resetView() {
    if (!mapInstance) return;
    
    if (isSearchMapSection()) {
        showSearchMapEmptyMessage();
    } else {
        const pageMode = determinePageMode();
        if (pageMode === 'single') {
            const obj = findObjectByAddressInHtml() || propertyObjects[0];
            mapInstance.setView(obj.coordinates, 16);
        } else {
            displayMultipleObjects(currentSearchResults);
        }
    }
}

// Функция для кнопки "Еще фильтры"
function showMoreFilters() {
    alert('Дополнительные фильтры пока не реализованы');
}

// Функция для показа инфраструктуры
function showInfrastructure(type) {
    if (type === 'Инфраструктура') return;
    
    console.log(`Показать ${type} на карте`);
    alert(`Показ "${type}" на карте пока не реализован`);
}

// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', function() {
    if (isSearchMapSection()) {
        const sectionType = getSearchSectionType();
        console.log(`🚀 Обнаружена секция ${sectionType}, инициализация дополнительных фильтров...`);
        
        setTimeout(() => {
            initializeSearchMapFilters();
        }, 1000);
    }
});

// Переопределяем функцию initializeMap для search-map
const originalInitializeMap = window.initializeMap;
window.initializeMap = function() {
    if (isSearchMapSection()) {
        try {
            mapInstance = L.map('mapDiv').setView([55.7539, 37.6208], 12);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors',
                maxZoom: 18
            }).addTo(mapInstance);
            
            const sectionType = getSearchSectionType();
            console.log(`✅ Карта ${sectionType} инициализирована без объектов`);
        } catch (error) {
            console.error(`❌ Ошибка инициализации карты ${sectionType}:`, error);
        }
    } else {
        originalInitializeMap();
    }
};

function showObjectDetails(objectId) {
    console.log('Переход к объекту:', objectId);
    
    // Переход на страницу карточки объекта
    window.location.href = 'card.html';
    
    // Программист: настроить переход на конкретную карточку
    // Примеры реализации:
    // window.location.href = `card.html?id=${objectId}`;
    // window.location.href = `card-${objectId}.html`;
    // 
    // Или сохранить ID в localStorage для передачи:
    // localStorage.setItem('selectedObjectId', objectId);
    // window.location.href = 'card.html';
}