/**
 * Main Filter JavaScript
 * Orchestrates apartment filter functionality using modular components
 */

jQuery(document).ready(function($) {
    'use strict';
    
    // Инициализация всех модулей фильтрации квартир
    function initApartmentFilters() {
        console.log('Инициализация системы фильтрации квартир...');
        
        // Инициализируем основные модули
        if (window.NedvFilterKvartiry && window.NedvFilterKvartiry.init) {
            window.NedvFilterKvartiry.init();
        } else {
            console.error('Модуль NedvFilterKvartiry не найден');
        }
        
        if (window.NedvCustomSelectKvartiry && window.NedvCustomSelectKvartiry.init) {
            window.NedvCustomSelectKvartiry.init();
        } else {
            console.error('Модуль NedvCustomSelectKvartiry не найден');
        }
        
        if (window.NedvFilterUIKvartiry && window.NedvFilterUIKvartiry.init) {
            window.NedvFilterUIKvartiry.init();
        } else {
            console.error('Модуль NedvFilterUIKvartiry не найден');
        }
        
        console.log('Система фильтрации квартир инициализирована');
    }
    
    // Запускаем инициализацию
    initApartmentFilters();
});