/**
 * House Filter System - Main Orchestrator
 * Coordinates all house filter modules
 */

// House Filter System
class HouseFilterSystem {
    constructor() {
        this.core = new HouseFilterCore();
        
        this.init();
    }
    
    init() {
        // Initialize custom selects for house filters
        if (window.NedvCustomSelect && window.NedvCustomSelect.init) {
            window.NedvCustomSelect.init();
        }
        
        // Initialize UI interactions
        if (window.NedvFilterUI && window.NedvFilterUI.init) {
            window.NedvFilterUI.init();
        }
        
        // Initialize core filter functionality
        this.core.init();
        
        console.log('House Filter System initialized');
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    new HouseFilterSystem();
});