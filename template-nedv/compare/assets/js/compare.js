(function($){
	'use strict';

	var STORAGE_KEY = 'nedv_compare';

	function getList(){
		try{
			var raw = localStorage.getItem(STORAGE_KEY);
			if(!raw) return [];
			var arr = JSON.parse(raw);
			if(Array.isArray(arr)) return arr.map(function(v){return parseInt(v,10);}).filter(Boolean);
		}catch(e){}
		return [];
	}

	function saveList(list){
		try{ localStorage.setItem(STORAGE_KEY, JSON.stringify(list)); }catch(e){}
	}

	function isInList(id){
		var list = getList();
		return list.indexOf(id)!==-1;
	}

	function toggle(id, shouldAdd){
		var list = getList();
		if(shouldAdd){
			if(list.indexOf(id)===-1){ list.push(id); }
		}else{
			list = list.filter(function(v){return v!==id;});
		}
		saveList(list);
		updateCounter();
	}

	function updateCounter(){
		var count = getList().length;
		var $link = $('.compare');
		$link.find('.compare-counter').remove();
		if(count>0){
			$link.append($('<span>',{class:'compare-counter',text:count}));
		}
	}

	function extractId($el){
		var idAttr = $el.attr('data-property-id')||$el.data('property-id');
		if(idAttr) return parseInt(idAttr,10);
		var $offer = $el.closest('.offer-item');
		if($offer.length){
			var $id = $offer.find('.offer-id');
			if($id.length){ var m = ($id.text()||'').match(/ID\s*(\d+)/); if(m&&m[1]) return parseInt(m[1],10);} 
			var d = $offer.data('property-id'); if(d) return parseInt(d,10);
		}
		var bodyCls = document.body && document.body.className ? document.body.className : '';
		var mb = bodyCls.match(/postid-(\d+)/); if(mb&&mb[1]) return parseInt(mb[1],10);
		return null;
	}

	$(document).on('click', '.compare, .compare-btn', function(e){
		e.preventDefault();
		var $btn = $(this);
		var id = extractId($btn);
		if(!id){ return; }
		var active = $btn.hasClass('active');
		toggle(id, !active);
		$btn.toggleClass('active', !active);
	});

	$(function(){ updateCounter(); });

	// Экспорт
	window.NedvCompare = {
		getAll: getList,
		clear: function(){ saveList([]); updateCounter(); $('.compare, .compare-btn').removeClass('active'); }
	};

})(jQuery);


