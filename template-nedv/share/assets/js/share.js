(function ($) {
	'use strict';

	function copyToClipboard(text) {
		try {
			navigator.clipboard.writeText(text);
			return true;
		} catch (e) {
			var $tmp = $('<textarea>').css({ position: 'fixed', left: '-9999px', top: '0' }).val(text).appendTo('body');
			$tmp[0].select();
			var ok = false;
			try { ok = document.execCommand('copy'); } catch (e2) {}
			$tmp.remove();
			return ok;
		}
	}

	function getShareData() {
		var url = (typeof nedvShare !== 'undefined' && nedvShare.url) ? nedvShare.url : window.location.href;
		var title = (typeof nedvShare !== 'undefined' && nedvShare.title) ? nedvShare.title : document.title;
		var text = (typeof nedvShare !== 'undefined' && nedvShare.text) ? nedvShare.text : '';
		return { url: url, title: title, text: text };
	}

	function openSharePopup(url) {
		var w = 640, h = 480;
		var left = (screen.width / 2) - (w / 2);
		var top = (screen.height / 2) - (h / 2);
		window.open(url, 'share', 'toolbar=0,status=0,resizable=1,width=' + w + ',height=' + h + ',top=' + top + ',left=' + left);
	}

	$(document).on('click', '.share', function (e) {
		e.preventDefault();
		var data = getShareData();

		// 1) Web Share API (мобильные/современные браузеры)
		if (navigator.share) {
			navigator.share({ title: data.title, text: data.text, url: data.url }).catch(function () {});
			return;
		}

		// 2) Популярные соцсети
		var encodedUrl = encodeURIComponent(data.url);
		var encodedTitle = encodeURIComponent(data.title);
		var shareUrl = 'https://t.me/share/url?url=' + encodedUrl + '&text=' + encodedTitle; // по умолчанию Telegram

		// Если есть data-network на кнопке, используем его
		var network = $(this).data('network');
		switch (network) {
			case 'vk':
				shareUrl = 'https://vk.com/share.php?url=' + encodedUrl + '&title=' + encodedTitle;
				break;
			case 'fb':
				shareUrl = 'https://www.facebook.com/sharer/sharer.php?u=' + encodedUrl;
				break;
			case 'wa':
				shareUrl = 'https://api.whatsapp.com/send?text=' + encodedTitle + '%20' + encodedUrl;
				break;
			case 'tg':
				shareUrl = 'https://t.me/share/url?url=' + encodedUrl + '&text=' + encodedTitle;
				break;
			default:
				break;
		}

		openSharePopup(shareUrl);
	});

	// Долгое нажатие/второй клик — копирование ссылки
	$(document).on('contextmenu', '.share', function (e) {
		var data = getShareData();
		if (copyToClipboard(data.url)) {
			// Можно вывести тост/подсказку
		}
	});

})(jQuery);


