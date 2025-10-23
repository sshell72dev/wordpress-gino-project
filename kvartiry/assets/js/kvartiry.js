/**
 * Main Kvartiry Module
 * Orchestrates all apartment filtering functionality
 */

window.NedvKvartiry = window.NedvKvartiry || {};

(function($) {
    'use strict';
    
    // Инициализация модуля квартир
    window.NedvKvartiry.init = function() {
        console.log('Инициализация модуля квартир...');
        
        // Проверяем наличие необходимых объектов
        if (typeof nedv_ajax === 'undefined') {
            console.error('nedv_ajax объект не найден. Проверьте локализацию скрипта.');
            return;
        }
        
        console.log('nedv_ajax объект:', nedv_ajax);
        
        // Инициализируем подмодули
        if (window.NedvCustomSelectKvartiry && window.NedvCustomSelectKvartiry.init) {
            window.NedvCustomSelectKvartiry.init();
        }
        
        if (window.NedvFilterKvartiry && window.NedvFilterKvartiry.init) {
            window.NedvFilterKvartiry.init();
        }
        
        console.log('Модуль квартир инициализирован');
    };
    
    // Автоматическая инициализация при готовности DOM
    $(document).ready(function() {
        // Проверяем, что мы на странице квартир
        if ($('.filters.property-filters').length > 0) {
            window.NedvKvartiry.init();
        }
    });
    
})(jQuery);
