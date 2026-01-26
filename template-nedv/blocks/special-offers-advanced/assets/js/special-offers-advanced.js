(function(){
    function qs(sel, ctx){ return (ctx||document).querySelector(sel); }
    function qsa(sel, ctx){ return Array.from((ctx||document).querySelectorAll(sel)); }

    function updateCount(){
        var row = qs('#so-adv-row');
        if (!row) return;
        var count = qsa('.offer-item', row).length;
        var el = qs('#so-adv-count');
        if (el) el.textContent = String(count);
    }

    function setView(mode){
        var row = qs('#so-adv-row'); if (!row) return;
        if (mode === 'list') {
            row.classList.remove('offers-table');
            row.classList.add('offers-list');
        } else {
            row.classList.add('offers-table');
            row.classList.remove('offers-list');
        }
    }

    function sortCards(mode){
        var row = qs('#so-adv-row'); if (!row) return;
        var cards = qsa('.offer-item', row);
        var getNum = function(v){ v = Number(v||0); return isNaN(v)?0:v; };
        var sorted = cards.slice();

        if (mode === 'price_asc') sorted.sort(function(a,b){return getNum(a.dataset.price)-getNum(b.dataset.price)});
        else if (mode === 'price_desc') sorted.sort(function(a,b){return getNum(b.dataset.price)-getNum(a.dataset.price)});
        else if (mode === 'area_desc') sorted.sort(function(a,b){return getNum(b.dataset.area)-getNum(a.dataset.area)});
        else if (mode === 'newest') sorted.sort(function(a,b){return getNum(b.dataset.date)-getNum(a.dataset.date)});
        else if (mode === 'oldest') sorted.sort(function(a,b){return getNum(a.dataset.date)-getNum(b.dataset.date)});
        else return; // default

        // Re-append
        sorted.forEach(function(card){ row.appendChild(card); });
    }

    function handleLoadMore(){
        var btn = qs('#so-adv-load'); if (!btn) return;
        btn.addEventListener('click', function(){
            // Placeholder: duplicate first N cards to mimic loading
            var row = qs('#so-adv-row'); if (!row) return;
            var sample = qsa('.offer-item', row).slice(0, 3);
            if (!sample.length) return;
            sample.forEach(function(card){ row.appendChild(card.cloneNode(true)); });
            updateCount();
        });
    }

    function handleControls(){
        document.addEventListener('click', function(e){
            var btn = e.target.closest('.filter-btn-group .filter-btn');
            if (btn){
                var group = btn.parentElement;
                qsa('.filter-btn', group).forEach(function(b){ b.classList.remove('active'); });
                btn.classList.add('active');
                var view = btn.getAttribute('data-view');
                if (view) setView(view);
            }
        });

        var sortSelect = qs('#so-adv-sorting');
        if (sortSelect){
            sortSelect.addEventListener('change', function(){
                sortCards(sortSelect.value);
            });
        }
    }

    document.addEventListener('DOMContentLoaded', function(){
        updateCount();
        setView('grid');
        handleControls();
        handleLoadMore();
    });
})();


