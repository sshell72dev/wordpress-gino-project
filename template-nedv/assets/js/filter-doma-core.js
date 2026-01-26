/**
 * House Filter Core Module
 * Handles AJAX requests and data management for house filtering
 */

// Ожидаем загрузки jQuery
(function($) {
    'use strict';
    
    window.HouseFilterCore = class HouseFilterCore {
    constructor() {
        this.filterData = null;
        this.currentFilters = {};
        this.isLoading = false;
    }
    
    init() {
        this.loadFilterData();
        
        // Listen for filter reset events
        document.addEventListener('houseFilterReset', () => {
            this.resetFilters();
        });
    }
    
    async loadFilterData() {
        // Проверяем доступность nedv_ajax
        if (typeof nedv_ajax === 'undefined') {
            console.error('nedv_ajax is not defined');
            return;
        }
        
        try {
            const response = await fetch(nedv_ajax.ajax_url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'get_house_filter_data',
                    nonce: nedv_ajax.nonce
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.filterData = data.data;
                this.populateFilterOptions();
                console.log('House filter data loaded:', this.filterData);
                console.log('Floors data:', this.filterData.floors);
            } else {
                console.error('Failed to load house filter data:', data.data);
            }
        } catch (error) {
            console.error('Error loading house filter data:', error);
        }
    }
    
    populateFilterOptions() {
        if (!this.filterData) return;
        
        console.log('Populating filter options with data:', this.filterData);
        
        // Get property type from URL
        const defaultPropertyType = this.getPropertyTypeFromURL();
        console.log('Default property type from URL:', defaultPropertyType);
        
        // Populate property type filter
        this.populateSelect('#property_type', this.filterData.property_types, defaultPropertyType);
        
        // Populate rooms filter
        this.populateSelect('#rooms', this.filterData.rooms);
        
        // Populate floors filter
        this.populateSelect('#floors', this.filterData.floors);
        
        // Populate finishing filter
        this.populateSelect('#finishing', this.filterData.finishing);
        
        // Populate district filter
        this.populateSelect('#district', this.filterData.districts);
    }
    
    getPropertyTypeFromURL() {
        const path = window.location.pathname;
        console.log('Current URL path:', path);
        
        if (path.includes('/doma/')) {
            return 'doma';
        } else if (path.includes('/taunhausy/')) {
            return 'taunhausy';
        } else if (path.includes('/poselki/')) {
            return 'poselki';
        } else if (path.includes('/usadby/')) {
            return 'usadby';
        }
        
        return null;
    }
    
    populateSelect(selector, options, defaultValue = null) {
        console.log('populateSelect called for:', selector, 'with options:', options);
        
        const $select = $(selector);
        if (!$select.length) {
            console.log('Select element not found:', selector);
            return;
        }
        if (!options) {
            console.log('No options provided for:', selector);
            return;
        }
        
        console.log('Found select element, clearing existing options...');
        // Clear existing options except the first one
        $select.find('option:not(:first)').remove();
        
        console.log('Adding new options...');
        // Add new options
        options.forEach(function(option) {
            var $option = $('<option></option>')
                .attr('value', option.value)
                .text(option.label);
            
            $select.append($option);
            console.log('Added option:', option.value, option.label);
        });
        
        // Set default value if provided
        if (defaultValue) {
            console.log('Setting default value:', defaultValue);
            $select.val(defaultValue);
        }
        
        console.log('Triggering custom select update...');
        // Trigger custom select update
        $(document).trigger('customSelectUpdate', [$select[0]]);
        console.log('populateSelect completed for:', selector);
    }
    
    async handleFilterChange(filters) {
        this.currentFilters = { ...this.currentFilters, ...filters };
        
        if (this.isLoading) return;
        
        this.isLoading = true;
        this.showLoading();
        
        try {
            const response = await this.filterHouses(this.currentFilters);
            
            if (response.success) {
                this.updateResults(response.data);
                this.updateURL();
            } else {
                console.error('Filter request failed:', response.data);
            }
        } catch (error) {
            console.error('Error filtering houses:', error);
        } finally {
            this.isLoading = false;
            this.hideLoading();
        }
    }
    
    async filterHouses(filters) {
        // Проверяем доступность nedv_ajax
        if (typeof nedv_ajax === 'undefined') {
            console.error('nedv_ajax is not defined');
            return { success: false, data: 'nedv_ajax is not defined' };
        }
        
        const response = await fetch(nedv_ajax.ajax_url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'filter_houses',
                nonce: nedv_ajax.nonce,
                ...filters
            })
        });
        
        return await response.json();
    }
    
    updateResults(data) {
        // Проверяем доступность jQuery
        if (typeof $ === 'undefined') {
            console.error('jQuery is not defined');
            return;
        }
        
        const $resultsContainer = $('.offers-row, .properties-grid');
        
        if (data.houses && data.houses.length > 0) {
            let html = '';
            
            data.houses.forEach(house => {
                html += this.generateHouseCard(house);
            });
            
            $resultsContainer.html(html);
            
            // Update results count
            this.updateResultsCount(data.total);
            
            // Initialize Swiper for new cards
            this.initializeSwiper();
        } else {
            $resultsContainer.html('<div class="no-results">Нет домов, соответствующих выбранным критериям</div>');
            this.updateResultsCount(0);
        }
    }
    
    generateHouseCard(house) {
        return `
            <div class="offer-item">
                <div class="offer-image">
                    <a href="${house.permalink}">
                        <div class="swiper offerSwiper">
                            <div class="swiper-wrapper">
                                <div class="swiper-slide">
                                    <img src="${house.image || ''}" alt="${house.title}">
                                </div>
                            </div>
                            <div class="swiper-btn">
                                <div class="swiper-button-prev"></div>
                                <div class="swiper-button-next"></div>
                            </div>
                            <div class="swiper-pagination"></div>
                        </div>
                    </a>
                    <div class="offer-info flex">
                        <span class="offer-id">ID ${house.id}</span>
                        <span class="favorite-btn"></span>
                    </div>
                </div>
                <div class="offer-content">
                    <div class="offer-title">
                        <a href="${house.permalink}"><span>${house.title}</span></a>
                        <p>Дом, ${house.area || ''} м², ${house.land_area || ''} сот., ${house.property_type || ''}</p>
                        <ul class="offer-tag unstyled">
                            ${house.finishing ? `<li>${house.finishing}</li>` : ''}
                            ${house.furnished ? '<li>С мебелью</li>' : ''}
                        </ul>
                    </div>
                    <div class="offer-developer">
                        <ul class="offer-features unstyled">
                            <li class="feature place">${house.address || ''}</li>
                            ${house.distance_from_mkad ? `<li class="feature distance">от МКАДА - ${house.distance_from_mkad} км</li>` : ''}
                            ${house.metro ? `<li class="feature metro">${house.metro}</li>` : ''}
                        </ul>
                        ${house.developer ? `
                            <a href="${house.developer.permalink}" class="offer-developer-block">
                                <p>Застройщик <span>${house.developer.title}</span></p>
                                ${house.developer.image ? `<img src="${house.developer.image}" alt="${house.developer.title}">` : ''}
                            </a>
                        ` : ''}
                    </div>
                    <div class="offer-price flex">
                        <div class="price-block">
                            ${house.old_price ? `<span class="old-price">${this.formatPrice(house.old_price)} ₽</span>` : ''}
                            <span class="current-price">${this.formatPrice(house.price)} ₽ <span class="analysis"></span></span>
                            ${house.price && house.area ? `<span class="price-meter">${this.formatPrice(Math.round(house.price / house.area))} ₽/м²</span>` : ''}
                        </div>
                        <div class="offer-btn">
                            <a href="tel:+76776008808" class="btn btn-outline-green">+7 (677) 600-88-08</a>
                            <button class="btn btn-green btn-modal" data-modal="#modal1" data-title="Назначить просмотр">Назначить просмотр</button>
                            <a href="${house.permalink}" class="btn btn-outline-blue">Подробнее</a>
                        </div>
                    </div>
                    <div class="offer-description">
                        <p>${house.excerpt || ''}</p>
                    </div>
                </div>
            </div>
        `;
    }
    
    formatPrice(price) {
        return new Intl.NumberFormat('ru-RU').format(price);
    }
    
    updateResultsCount(count) {
        // Проверяем доступность jQuery
        if (typeof $ === 'undefined') {
            console.error('jQuery is not defined');
            return;
        }
        
        $('.filter-item .count').text(count);
        $('.filtr-btn-view').text(`Показать ${count} предложений`);
    }
    
    initializeSwiper() {
        // Initialize Swiper for house cards
        if (typeof Swiper !== 'undefined') {
            $('.offerSwiper').each(function() {
                if (this.swiper) return; // Already initialized
                
                new Swiper(this, {
                    slidesPerView: 1,
                    spaceBetween: 0,
                    loop: true,
                    pagination: {
                        el: $(this).find('.swiper-pagination')[0],
                        clickable: true,
                    },
                    navigation: {
                        nextEl: $(this).find('.swiper-button-next')[0],
                        prevEl: $(this).find('.swiper-button-prev')[0],
                    },
                });
            });
        }
    }
    
    updateURL() {
        const url = new URL(window.location);
        
        // Clear existing parameters
        ['property_type', 'rooms', 'floors', 'land_area_min', 'land_area_max', 'finishing', 'price_min', 'price_max', 'search'].forEach(param => {
            url.searchParams.delete(param);
        });
        
        // Add current filter parameters
        Object.keys(this.currentFilters).forEach(key => {
            if (this.currentFilters[key]) {
                url.searchParams.set(key, this.currentFilters[key]);
            }
        });
        
        // Update browser URL without page reload
        window.history.pushState({}, '', url);
    }
    
    resetFilters() {
        // Проверяем доступность jQuery
        if (typeof $ === 'undefined') {
            console.error('jQuery is not defined');
            return;
        }
        
        this.currentFilters = {};
        
        // Reset all filter inputs
        $('.doma-filters input, .doma-filters select').val('');
        
        // Update custom selects
        $('.doma-filters select').each(function() {
            $(document).trigger('customSelectUpdate', [this]);
        });
        
        // Reload initial data
        this.loadFilterData();
    }
    
    showLoading() {
        // Проверяем доступность jQuery
        if (typeof $ === 'undefined') {
            console.error('jQuery is not defined');
            return;
        }
        
        $('.offers-row, .properties-grid').addClass('loading');
    }
    
    hideLoading() {
        // Проверяем доступность jQuery
        if (typeof $ === 'undefined') {
            console.error('jQuery is not defined');
            return;
        }
        
        $('.offers-row, .properties-grid').removeClass('loading');
    }
    };
    
})(jQuery);