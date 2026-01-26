document.addEventListener('DOMContentLoaded', function() {

  function moveNavigation() {
      const nav = document.querySelector('nav');
      const mobileMenuContent = document.querySelector('.mobile-menu-content');
      const headerBlock = document.querySelector('.header-block');

      if (!nav || !mobileMenuContent || !headerBlock) {
          return;
      }

      if (window.innerWidth <= 991) {
          if (headerBlock.contains(nav)) {
              nav.remove();
              mobileMenuContent.appendChild(nav);
          }
      } else {
          if (mobileMenuContent.contains(nav)) {
              nav.remove();
              headerBlock.appendChild(nav);
          }
      }
  }

  moveNavigation();

  window.addEventListener('resize', function() {
      moveNavigation();
  });

  // Скрипт для шапки
  window.addEventListener("scroll", function () {
    const header = document.querySelector("header");
    if (!header) return;
    if (window.scrollY >= 100) {
      header.classList.add("fixed");
    } else {
      header.classList.remove("fixed");
    }
  });

  const menuToggle = document.querySelector('.menu-toggle');
  const mobileMenu = document.getElementById('mobileMenu');
  const body = document.body;

  if (menuToggle && mobileMenu) {
    menuToggle.addEventListener('click', function() {
        mobileMenu.classList.toggle('active');
        menuToggle.classList.toggle('active');
        body.classList.toggle('lock');
    });

    document.addEventListener('click', function(event) {
        if (!mobileMenu.contains(event.target) && !menuToggle.contains(event.target)) {
            mobileMenu.classList.remove('active');
            menuToggle.classList.remove('active');
            body.classList.remove('lock');
        }
    });
  }

  // Инициализация аккордеона при загрузке страницы
  const menuSections = document.querySelectorAll('.menu-section');
    
  menuSections.forEach(section => {
      const span = section.querySelector('span');
      if (!span) return;
      
      span.addEventListener('click', function() {
          // Переключаем класс active для текущей секции
          section.classList.toggle('active');
      });
  });
});


//маска для телефона
function phoneMask(input) {
  let value = input.value.replace(/\D/g, '');
  let formattedValue = '';

  if (value.length > 0) {
    formattedValue = '+' + value.substring(0, 1);
  }
  if (value.length > 1) {
    formattedValue += ' (' + value.substring(1, 4);
  }
  if (value.length > 4) {
    formattedValue += ') ' + value.substring(4, 7);
  }
  if (value.length > 7) {
    formattedValue += '-' + value.substring(7, 9);
  }
  if (value.length > 9) {
    formattedValue += '-' + value.substring(9, 11);
  }

  input.value = formattedValue;
}

// Применяем маску ко всем элементам с классом 'phone'
document.addEventListener('DOMContentLoaded', function() {
  let phoneInputs = document.querySelectorAll('.phone');
  phoneInputs.forEach(function(input) {
    input.addEventListener('input', function() {
      phoneMask(this);
    });
  });
});

//стили для табов
(function() {
	'use strict';
	class Tabsmenu {
		constructor(tabmenu) {
			this.tabmenu = tabmenu;
			this.blocks = this.tabmenu.nextElementSibling.querySelectorAll('.tab-content > div');
			this.tabs = this.tabmenu.querySelectorAll('li');
			this.tabmenu.addEventListener('click', this.swithTab.bind(this));
		}
		swithTab(e) {
			let target = e.target;
			if (target.tagName !== 'LI') return;
			const i = [].indexOf.call(this.tabs, target);
			for (let tab of this.tabs) {
				tab.classList.remove('active');
			}
			this.tabs[i].classList.add('active');
			this.switchBloks(i);
		}
		switchBloks(i) {
			for (let block of this.blocks) {
                block.classList.remove('active');
			}
			this.blocks[i].classList.add('active');
		}
	}
	const tabsmenu = document.querySelectorAll('.tabsmenu');
	if (!tabsmenu) return;
	for (let menu of tabsmenu) {
		const tab = new Tabsmenu(menu);
	}
})();


//слайдер для Партнеров
var swiper1 = new Swiper(".partnersSwiper", {
  breakpoints: {
    1200: {
      slidesPerView: 5,
      loop: false,
      centeredSlides: false,
      spaceBetween: 85,
    },
    768: {
      slidesPerView: 5,
      loop: false,
      centeredSlides: false,
      spaceBetween: 45,
    },
    0: {
      slidesPerView: "auto",
      centeredSlides: true,
      loop: true,
      spaceBetween: 45,
    }
  }
});

//слайдер для Отзывов
var swiper2 = new Swiper(".reviewsSwiper", {
  navigation: {
    nextEl: ".swiper-button-next",
    prevEl: ".swiper-button-prev",
  },
  breakpoints: {
    768: {
      slidesPerView: 3,
      spaceBetween: 20,
      loop: false,
      centeredSlides: false,
    },
    576: {
      slidesPerView: 2,
      spaceBetween: 20,
      loop: false,
      centeredSlides: false,
    },
    0: {
      slidesPerView: "auto",
      spaceBetween: 10,
      loop: true,
      centeredSlides: true,
    }
  }
});

//слайдер для Экспертов
var swiper3 = new Swiper(".expertsSwiper", {
  navigation: {
    nextEl: ".expertsSwiper .swiper-button-next",
    prevEl: ".expertsSwiper .swiper-button-prev",
  },
  centeredSlides: true,
  loop: true,
  // Игнорируем клики и свайпы на кнопки модалок внутри слайдов
  noSwipingSelector: '.btn-modal, .btn, button',
  noSwipingClass: 'swiper-no-swiping',
  preventClicks: true,
  preventClicksPropagation: true,
  breakpoints: {
    1200: {
      slidesPerView: 4,
      spaceBetween: 20,
    },
    768: {
      slidesPerView: 3.5,
      spaceBetween: 20,
    },
    576: {
      slidesPerView: 2,
      spaceBetween: 20,
    },
    0: {
      slidesPerView: "auto",
      spaceBetween: 10,
    }
  },
  // Обработчик для предотвращения свайпа при клике на кнопки
  on: {
    touchStart: function(swiper, event) {
      if (event.target && (event.target.closest('.btn-modal') || event.target.classList.contains('btn-modal'))) {
        swiper.allowTouchMove = false;
        swiper.allowSlideNext = false;
        swiper.allowSlidePrev = false;
      }
    },
    touchEnd: function(swiper) {
      swiper.allowTouchMove = true;
      swiper.allowSlideNext = true;
      swiper.allowSlidePrev = true;
    }
  }
});

//слайдер для Блога
var swiper4 = new Swiper(".blogSwiper", {
  navigation: {
    nextEl: ".swiper-button-next",
    prevEl: ".swiper-button-prev",
  },
  breakpoints: {
    1200: {
      slidesPerView: 4,
      loop: false,
      centeredSlides: false,
      spaceBetween: 20,
    },
    768: {
      slidesPerView: 3,
      loop: false,
      centeredSlides: false,
      spaceBetween: 20,
    },
    576: {
      slidesPerView: 2,
      loop: false,
      centeredSlides: false,
      spaceBetween: 20,
    },
    0: {
      slidesPerView: "auto",
      centeredSlides: true,
      loop: true,
      spaceBetween: 10,
    }
  }
});

// Функция для предотвращения всплытия событий
function preventEventBubbling() {
  const nestedNavButtons = document.querySelectorAll('.specialSwiper .offer-item .swiper-button-next, .specialSwiper .offer-item .swiper-button-prev');
  
  nestedNavButtons.forEach((button) => {
    button.removeEventListener('click', stopPropagation);
    button.removeEventListener('mousedown', stopPropagation);
    button.removeEventListener('touchstart', stopPropagation);
    
    button.addEventListener('click', stopPropagation, true);
    button.addEventListener('mousedown', stopPropagation, true);
    button.addEventListener('touchstart', stopPropagation, true);
  });
  
  const nestedSwipers = document.querySelectorAll('.specialSwiper .offer-item .offerSwiper');
  
  nestedSwipers.forEach((swiper) => {
    swiper.removeEventListener('touchstart', stopPropagation);
    swiper.removeEventListener('touchmove', stopPropagation);
    swiper.removeEventListener('touchend', stopPropagation);
    
    swiper.addEventListener('touchstart', stopPropagation, true);
    swiper.addEventListener('touchmove', stopPropagation, true);
    swiper.addEventListener('touchend', stopPropagation, true);
  });
}

// Функция для остановки всплытия события
function stopPropagation(event) {
  event.stopPropagation();
  event.stopImmediatePropagation();
  
  if (event.type.startsWith('touch')) {
    event.preventDefault();
  }
}

function initNestedOfferSwipers() {  
  const specialSwiperContainer = document.querySelector('.specialSwiper');
  
  if (!specialSwiperContainer) {
    return;
  }
  
  // Ищем все offer-item внутри specialSwiper
  const nestedOfferItems = document.querySelectorAll('.specialSwiper .offer-item');
  
  if (nestedOfferItems.length === 0) {
    return;
  }
  
  // Проверяем каждый найденный offer-item
  nestedOfferItems.forEach((item, index) => {
    
    // ИЗМЕНЕНО: ищем только основной слайдер, миниатюры не обязательны
    const mainElement = item.querySelector('.offerSwiper');
        
    if (!mainElement) {
      return;
    }
    
    // Проверяем уже инициализированные слайдеры
    if (mainElement.swiper) {
      return;
    }
    
    const mainSlides = mainElement.querySelectorAll('.swiper-slide');
    
    if (mainSlides.length === 0) {
      return;
    }
    
    // ИЗМЕНЕНО: если только один слайд, не нужен слайдер
    if (mainSlides.length === 1) {
      return;
    }
    
    // Создаем уникальные классы
    const uniqueId = `nested-offer-${index}`;
    
    mainElement.classList.add(`nested-main-${uniqueId}`);
    
    // Находим кнопки навигации
    const nextButton = item.querySelector('.swiper-button-next');
    const prevButton = item.querySelector('.swiper-button-prev');
    const pagination = item.querySelector('.swiper-pagination');
    
    
    if (nextButton) nextButton.classList.add(`next-${uniqueId}`);
    if (prevButton) prevButton.classList.add(`prev-${uniqueId}`);
    
    
    try {
      // Проверяем, что Swiper доступен
      if (typeof Swiper === 'undefined') {
        return;
      }
      
      // ИЗМЕНЕНО: создаем только основной слайдер без миниатюр
      const mainSwiper = new Swiper(`.nested-main-${uniqueId}`, {
        // Базовые настройки
        loop: mainSlides.length > 2, // loop только если слайдов больше 2
        spaceBetween: 10,
        
        // Важные параметры для вложенных слайдеров
        observer: true,
        observeParents: true,
        observeSlideChildren: true,
        nested: true,
        
        // Навигация
        navigation: (nextButton && prevButton) ? {
          nextEl: `.next-${uniqueId}`,
          prevEl: `.prev-${uniqueId}`,
        } : false,
        
        // Пагинация
        pagination: pagination ? {
          el: pagination,
          type: "fraction",
          clickable: true
        } : false,
        
        // Обработчики событий
        on: {
          init: function() {
          },
          error: function(swiper, error) {
          }
        }
      });
      
      // Сохраняем ссылку только на основной слайдер
      item.mainSwiper = mainSwiper;
            
    } catch (error) {
    }
  });
}

function updateNestedOfferSwipers() {
  
  const nestedOfferItems = document.querySelectorAll('.specialSwiper .offer-item');
  
  nestedOfferItems.forEach((item, index) => {
    if (item.mainSwiper) {
      try {
        // Принудительно обновляем размеры и позиции
        item.mainSwiper.update();
        item.mainSwiper.updateSize();
        item.mainSwiper.updateSlides();
        item.mainSwiper.updateProgress();
        item.mainSwiper.updateSlidesClasses();
      } catch (error) {
      }
    }
  });
  
}

function forceReinitNestedSwipers() {
  
  // Сначала уничтожаем существующие слайдеры
  const nestedOfferItems = document.querySelectorAll('.specialSwiper .offer-item');
  
  nestedOfferItems.forEach((item, index) => {
    if (item.mainSwiper) {
      try {
        item.mainSwiper.destroy(true, true);
        item.mainSwiper = null;
      } catch (error) {
      }
    }
  });
  
  // Удаляем добавленные классы
  const allOfferSwipers = document.querySelectorAll('.specialSwiper .offerSwiper');
  allOfferSwipers.forEach(swiper => {
    // Удаляем все классы, начинающиеся с nested-main-
    swiper.className = swiper.className.replace(/nested-main-\S+/g, '').trim();
  });
  
  // Создаем заново
  setTimeout(() => {
    initNestedOfferSwipers();
  }, 100);
}

// ДОБАВЬТЕ этот код в обработчик клика по навигации specialSwiper:
document.addEventListener('click', function(e) {
  if (e.target.closest('.special-next') || e.target.closest('.special-prev')) {
    setTimeout(() => {
      updateNestedOfferSwipers();
    }, 400);
    
    // Дополнительное обновление через 1 секунду для надежности
    setTimeout(() => {
      forceReinitNestedSwipers();
    }, 1000);
  }
});

//слайдер для Спецпредложений
var spec = new Swiper(".specialSwiper", {
  navigation: {
    nextEl: ".special-next",
    prevEl: ".special-prev",
  },
  breakpoints: {
    1200: {
      slidesPerView: 3,
      spaceBetween: 20,
      loop: false,
      centeredSlides: false,
    },
    768: {
      slidesPerView: 2,
      spaceBetween: 20,
      loop: false,
      centeredSlides: false,
    },
    576: {
      slidesPerView: 1,
      spaceBetween: 10,
      loop: true,
      centeredSlides: true,
    },
    0: {
      slidesPerView: "auto",
      spaceBetween: 10,
      loop: true,
      centeredSlides: true,
    }
  },
  on: {
    init: function() {
      setTimeout(() => {
        initNestedOfferSwipers();
      }, 300);
    },
    slideChangeTransitionEnd: function() {
      updateNestedOfferSwipers();
    }
  }
});

window.addEventListener('resize', function() {
  clearTimeout(window.nestedSwiperResize);
  window.nestedSwiperResize = setTimeout(() => {
    updateNestedOfferSwipers();
  }, 200);
});

//слайдер для Яндекс отзывов
var yandex = new Swiper(".yandexSwiper", {
  navigation: {
    nextEl: ".yandex-next",
    prevEl: ".yandex-prev",
  },
  slidesPerView: "auto",
  spaceBetween: 10,
  loop: true,
  breakpoints: {
    768: {
      centeredSlides: false,
    },
    0: {
      centeredSlides: true,
    }
  }
});

document.addEventListener('DOMContentLoaded', function () {
  const ratings = document.querySelectorAll('.rating');

  ratings.forEach(function (rating) {
    const filled = parseInt(rating.dataset.filled, 10);
    const total = parseInt(rating.dataset.total, 10);
    const circles = rating.querySelector('.circles');

    for (let i = 0; i < total; i++) {
      const circle = document.createElement('li');
      if (i < filled) {
        circle.classList.add('filled');
      }
      circles.appendChild(circle);
    }
  });
});


//слайдер для картинок в карточке
function initOfferSliders() {
  const offerItems = document.querySelectorAll('.offer-item:not(.specialSwiper .offer-item)');
  const swipers = [];
  
  if (typeof Swiper === 'undefined') {
    return [];
  }
  
  offerItems.forEach((item, index) => {
    const thumbsElement = item.querySelector('.offerSwiper2');
    const mainElement = item.querySelector('.offerSwiper');
    
    if (!thumbsElement || !mainElement) {
      return;
    }
    
    const thumbsSlides = thumbsElement.querySelectorAll('.swiper-slide');
    const mainSlides = mainElement.querySelectorAll('.swiper-slide');
    
    if (thumbsSlides.length === 0 || mainSlides.length === 0) {
      return;
    }
    
    const uniqueId = `offer-${index}`;
    const thumbsClass = `.offerSwiper2-${uniqueId}`;
    const mainClass = `.offerSwiper-${uniqueId}`;
    
    const nextButton = item.querySelector('.swiper-button-next');
    const prevButton = item.querySelector('.swiper-button-prev');
    const pagination = item.querySelector('.swiper-pagination');
    
    thumbsElement.classList.add(`offerSwiper2-${uniqueId}`);
    mainElement.classList.add(`offerSwiper-${uniqueId}`);
    
    if (nextButton) nextButton.classList.add(`swiper-button-next-${uniqueId}`);
    if (prevButton) prevButton.classList.add(`swiper-button-prev-${uniqueId}`);
    
    try {
      const thumbsSwiper = new Swiper(thumbsClass, {
        loop: false,
        spaceBetween: 8,
        slidesPerView: 4,
        freeMode: true,
        watchSlidesProgress: true,
        observer: true,
        observeParents: true,
        breakpoints: {
          1200: {
            slidesPerView: 4,
            spaceBetween: 8
          },
          992: {
            slidesPerView: 3,
            spaceBetween: 5
          },
          0: {
            slidesPerView: 2,
            spaceBetween: 5
          }
        },
        on: {
          init: function() {
            setTimeout(() => {
              addMorePhotosOverlay(thumbsElement, this);
            }, 100);
          },
          slideChange: function() {
            addMorePhotosOverlay(thumbsElement, this);
          },
          resize: function() {
            setTimeout(() => {
              addMorePhotosOverlay(thumbsElement, this);
            }, 100);
          }
        }
      });
      
      const mainSwiper = new Swiper(mainClass, {
        loop: mainSlides.length > 1,
        observer: true,
        observeParents: true,
        navigation: nextButton && prevButton ? {
          nextEl: `.swiper-button-next-${uniqueId}`,
          prevEl: `.swiper-button-prev-${uniqueId}`,
        } : false,
        pagination: pagination ? {
          el: pagination,
          type: "fraction",
        } : false,
        thumbs: {
          swiper: thumbsSwiper,
        }
      });
      
      swipers.push({
        thumbs: thumbsSwiper,
        main: mainSwiper,
        id: uniqueId,
        element: item,
        isNested: false
      });
      
    } catch (error) {
    }
  });
  
  return swipers;
}

// Функция для инициализации offer слайдеров внутри specialSwiper
function initOfferSlidersInSpecial() {
  const specialSlides = document.querySelectorAll('.specialSwiper .swiper-slide');
  
  specialSlides.forEach((slide, slideIndex) => {
    const offerItems = slide.querySelectorAll('.offer-item');
    
    offerItems.forEach((item, itemIndex) => {
      const thumbsElement = item.querySelector('.offerSwiper2');
      const mainElement = item.querySelector('.offerSwiper');
      
      if (!thumbsElement || !mainElement) {
        return;
      }
      
      const thumbsSlides = thumbsElement.querySelectorAll('.swiper-slide');
      const mainSlides = mainElement.querySelectorAll('.swiper-slide');
      
      if (thumbsSlides.length === 0 || mainSlides.length === 0) {
        return;
      }
      
      const uniqueId = `special-offer-${slideIndex}-${itemIndex}`;
      const thumbsClass = `.offerSwiper2-${uniqueId}`;
      const mainClass = `.offerSwiper-${uniqueId}`;
      
      const nextButton = item.querySelector('.swiper-button-next');
      const prevButton = item.querySelector('.swiper-button-prev');
      const pagination = item.querySelector('.swiper-pagination');
      
      thumbsElement.classList.add(`offerSwiper2-${uniqueId}`);
      mainElement.classList.add(`offerSwiper-${uniqueId}`);
      
      if (nextButton) nextButton.classList.add(`swiper-button-next-${uniqueId}`);
      if (prevButton) prevButton.classList.add(`swiper-button-prev-${uniqueId}`);
      
      try {
        const thumbsSwiper = new Swiper(thumbsClass, {
          loop: false,
          spaceBetween: 8,
          slidesPerView: 4,
          freeMode: true,
          watchSlidesProgress: true,
          observer: true,
          observeParents: true,
          observeSlideChildren: true, // ВАЖНО для вложенных слайдеров
          nested: true, // ВАЖНО для вложенных слайдеров
          breakpoints: {
            1200: {
              slidesPerView: 4,
              spaceBetween: 8
            },
            992: {
              slidesPerView: 3,
              spaceBetween: 5
            },
            0: {
              slidesPerView: 2,
              spaceBetween: 5
            }
          },
          on: {
            init: function() {
              setTimeout(() => {
                addMorePhotosOverlay(thumbsElement, this);
              }, 200);
            },
            slideChange: function() {
              addMorePhotosOverlay(thumbsElement, this);
            }
          }
        });
        
        const mainSwiper = new Swiper(mainClass, {
          loop: mainSlides.length > 1,
          observer: true,
          observeParents: true,
          observeSlideChildren: true, // ВАЖНО для вложенных слайдеров
          nested: true, // ВАЖНО для вложенных слайдеров
          navigation: nextButton && prevButton ? {
            nextEl: `.swiper-button-next-${uniqueId}`,
            prevEl: `.swiper-button-prev-${uniqueId}`,
          } : false,
          pagination: pagination ? {
            el: pagination,
            type: "fraction",
          } : false,
          thumbs: {
            swiper: thumbsSwiper,
          },
          on: {
            init: function() {
            }
          }
        });
        
        // Сохраняем в глобальный массив
        if (typeof allOfferSwipers === 'undefined') {
          window.allOfferSwipers = [];
        }
        
        allOfferSwipers.push({
          thumbs: thumbsSwiper,
          main: mainSwiper,
          id: uniqueId,
          element: item,
          isNested: true,
          parentSlideIndex: slideIndex
        });
                
      } catch (error) {
      }
    });
  });
}

// Функция для обновления вложенных слайдеров в активном слайде
function updateOfferSlidersInActiveSlide() {
  if (!spec || typeof allOfferSwipers === 'undefined') {
    return;
  }
  
  const activeSlideIndex = spec.activeIndex;
  
  // Находим вложенные слайдеры в активном слайде
  const activeNestedSwipers = allOfferSwipers.filter(swiper => 
    swiper.isNested && swiper.parentSlideIndex === activeSlideIndex
  );
  
  // Обновляем их
  activeNestedSwipers.forEach(({ thumbs, main, element }) => {
    try {
      if (thumbs && thumbs.update) {
        thumbs.update();
        thumbs.updateSize();
        thumbs.updateSlides();
      }
      
      if (main && main.update) {
        main.update();
        main.updateSize();
        main.updateSlides();
      }
      
      // Обновляем overlay
      const thumbsElement = element.querySelector('.offerSwiper2');
      if (thumbsElement && thumbs) {
        setTimeout(() => {
          addMorePhotosOverlay(thumbsElement, thumbs);
        }, 100);
      }
      
    } catch (error) {
    }
  });
}

// Функция для добавления overlay "Ещё фото"
function addMorePhotosOverlay(thumbsElement, swiper) {
  if (!thumbsElement || !swiper) return;
  
  const slides = thumbsElement.querySelectorAll('.swiper-slide');
  const totalSlides = slides.length;
  
  // Получаем количество видимых слайдов
  const visibleSlides = getCurrentSlidesPerView(swiper);
  const activeIndex = swiper.activeIndex || 0;
  
  // Удаляем все существующие overlay
  slides.forEach(slide => {
    const existingOverlay = slide.querySelector('.more-photos-overlay');
    if (existingOverlay) {
      existingOverlay.remove();
    }
  });
  
  // Проверяем, есть ли скрытые слайды
  const hasHiddenSlides = (activeIndex + visibleSlides) < totalSlides;
  
  if (hasHiddenSlides) {
    // Находим последний видимый слайд
    const lastVisibleIndex = Math.min(activeIndex + visibleSlides - 1, totalSlides - 1);
    const lastVisibleSlide = slides[lastVisibleIndex];
    
    if (lastVisibleSlide) {
      // Создаем overlay
      const overlay = document.createElement('div');
      overlay.className = 'more-photos-overlay';
      overlay.textContent = 'Ещё фото';
      
      // Добавляем обработчик клика
      overlay.addEventListener('click', function(e) {
        e.stopPropagation();
        swiper.slideNext();
      });
      
      lastVisibleSlide.appendChild(overlay);
    }
  }
}

// Функция для получения текущего количества видимых слайдов
function getCurrentSlidesPerView(swiper) {
  const windowWidth = window.innerWidth;
  
  if (windowWidth >= 1200) {
    return 4;
  } else if (windowWidth >= 992) {
    return 3;
  } else {
    return 2;
  }
}

// глобальная функция для обновления всех overlay
function updateAllOverlays() {
  if (allOfferSwipers && allOfferSwipers.length > 0) {
    allOfferSwipers.forEach(({ thumbs, element }) => {
      if (thumbs && element) {
        const thumbsElement = element.querySelector('.offerSwiper2');
        if (thumbsElement) {
          addMorePhotosOverlay(thumbsElement, thumbs);
        }
      }
    });
  }
}

// Вызов функции инициализации
let allOfferSwipers = [];
document.addEventListener('DOMContentLoaded', function() {
  // Проверяем, что слайдеры еще не инициализированы
  if (window.offerSwipersInitialized) {
    return;
  }
  
  // Инициализируем обычные offer слайдеры
  if (typeof allOfferSwipers === 'undefined') {
    window.allOfferSwipers = [];
  }
  
  setTimeout(() => {
    allOfferSwipers = initOfferSliders();
    window.offerSwipersInitialized = true;
  }, 200);
});

window.addEventListener('resize', function() {
  // Используем debounce для оптимизации
  clearTimeout(window.swiperResizeTimeout);
  window.swiperResizeTimeout = setTimeout(function() {
    updateAllOverlays();
  }, 200);
});

window.addEventListener('orientationchange', function() {
  // Задержка больше, так как изменение ориентации требует времени
  setTimeout(function() {
    updateAllOverlays();
  }, 500);
});

// Функция для переинициализации слайдеров (если нужно)
function reinitOfferSliders() {
  // Уничтожаем старые слайдеры
  allOfferSwipers.forEach(({ thumbs, main }) => {
    if (thumbs) thumbs.destroy(true, true);
    if (main) main.destroy(true, true);
  });
  
  // Создаем новые
  allOfferSwipers = initOfferSliders();
}

//анимация чисел в блоке - О компании (отключена - сразу показываем финальные значения)
// Анимация полностью отключена - значения показываются сразу в HTML
/*
document.addEventListener('DOMContentLoaded', function() {
  const setNumbers = () => {
      const digitElements = document.querySelectorAll('.numbers-digit');
      digitElements.forEach(element => {
          const target = parseInt(element.getAttribute('data-target'));
          element.textContent = target;
          element.style.opacity = 1;
      });
  };
  
  const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
          if (entry.isIntersecting) {
              setNumbers();
              observer.disconnect();
          }
      });
  }, { threshold: 0.2 });
  
  const plansBlock = document.querySelector('.company');
  if (plansBlock) {
      observer.observe(plansBlock);
  }
});
*/

//скрипт для select
// Проверяем, что кастомные селекты еще не инициализированы
if (!window.customSelectsInitialized) {
  // Находим все select на странице, исключая селекты фильтров и фильтры застройщика
  // Исключаем также селекты с префиксом doma- и те, что уже обернуты в custom-select-wrapper
  const selects = document.querySelectorAll('select:not(#property_type):not(#rooms):not(#finishing):not(.developer-filters select):not([id^="doma-"])');

  selects.forEach(select => {
    // Пропускаем селекты, которые уже обернуты в custom-select-wrapper
    if (select.parentElement && select.parentElement.classList.contains('custom-select-wrapper')) {
      return;
    }
    
    // Создаем обертку
    const wrapper = document.createElement('div');
    wrapper.classList.add('custom-select-wrapper');
    select.parentNode.insertBefore(wrapper, select);
    wrapper.appendChild(select);

    // Создаем кастомный селект
    const customSelect = document.createElement('div');
    customSelect.classList.add('custom-select');

    // Создаем триггер
    const trigger = document.createElement('div');
    trigger.classList.add('custom-select__trigger');
    trigger.textContent = select.options[select.selectedIndex].textContent;

    // Создаем список опций
    const optionsList = document.createElement('div');
    optionsList.classList.add('custom-options');

    // Добавляем опции
    Array.from(select.options).forEach(option => {
        const customOption = document.createElement('div');
        customOption.classList.add('custom-option');
        customOption.textContent = option.textContent;
        if (option.selected) {
            customOption.classList.add('selected');
        }

        customOption.addEventListener('click', (e) => {
            // Обновляем нативный select
            select.value = option.value;
            select.dispatchEvent(new Event('change'));
            
            // Обновляем кастомный select
            trigger.textContent = option.textContent;
            optionsList.querySelector('.selected')?.classList.remove('selected');
            customOption.classList.add('selected');
            customSelect.classList.remove('open');
        });

        optionsList.appendChild(customOption);
    });

    // Собираем структуру
    customSelect.appendChild(trigger);
    customSelect.appendChild(optionsList);
    wrapper.appendChild(customSelect);

    // Обработчик клика по триггеру
    trigger.addEventListener('click', () => {
        customSelect.classList.toggle('open');
    });

    // Закрываем при клике вне селекта
    document.addEventListener('click', (e) => {
        if (!wrapper.contains(e.target)) {
            customSelect.classList.remove('open');
        }
    });

    // Обновляем кастомный селект при изменении нативного
    select.addEventListener('change', () => {
        trigger.textContent = select.options[select.selectedIndex].textContent;
    });
  });
  
  // Помечаем как инициализированные
  window.customSelectsInitialized = true;
}

// Функция для извлечения числового значения из строки цены
function extractPrice(priceText) {
  // Удаляем все символы кроме цифр
  return parseInt(priceText.replace(/[^\d]/g, ''));
}

// Функция для анализа изменения цены
function analyzePriceChange() {
  // Находим все блоки с ценами
  const priceBlocks = document.querySelectorAll('.price-block');
  
  priceBlocks.forEach(block => {
      const oldPriceElement = block.querySelector('.old-price');
      const currentPriceElement = block.querySelector('.current-price');
      const analysisElement = block.querySelector('.analysis');
      
      if (oldPriceElement && currentPriceElement && analysisElement) {
          const oldPrice = extractPrice(oldPriceElement.textContent);
          const currentPrice = extractPrice(currentPriceElement.textContent);
          
          // Удаляем существующие классы
          analysisElement.classList.remove('up', 'down');
          
          // Добавляем соответствующий класс
          if (currentPrice < oldPrice) {
              analysisElement.classList.add('down');
          } else if (currentPrice > oldPrice) {
              analysisElement.classList.add('up');
          }
          // Если цены равны, не добавляем никакой класс
      }
  });
}

// Запускаем анализ при загрузке страницы
document.addEventListener('DOMContentLoaded', analyzePriceChange);

// Скрытие пустых old-price элементов
function hideEmptyOldPrices() {
  const oldPriceElements = document.querySelectorAll('.old-price');
  
  oldPriceElements.forEach(element => {
    const text = element.textContent.trim();
    
    // Проверяем, если элемент пустой или содержит только "Старая цена:" или "Старая цена:  ₽" или подобное
    if (!text || 
        text === 'Старая цена:' || 
        text === 'Старая цена:  ₽' || 
        text === 'Старая цена: ₽' ||
        /^Старая цена:\s*₽?\s*$/.test(text) ||
        /^₽?\s*$/.test(text)) {
      element.style.display = 'none';
    } else {
      element.style.display = '';
    }
  });
}

// Запускаем при загрузке страницы
document.addEventListener('DOMContentLoaded', hideEmptyOldPrices);

// Запускаем после динамической загрузки контента (например, через MutationObserver)
const observer = new MutationObserver(function(mutations) {
  let shouldCheck = false;
  
  mutations.forEach(function(mutation) {
    if (mutation.addedNodes.length > 0) {
      // Проверяем, были ли добавлены элементы с old-price
      mutation.addedNodes.forEach(function(node) {
        if (node.nodeType === 1) { // Element node
          if (node.classList && node.classList.contains('old-price')) {
            shouldCheck = true;
          } else if (node.querySelector && node.querySelector('.old-price')) {
            shouldCheck = true;
          }
        }
      });
    }
  });
  
  if (shouldCheck) {
    setTimeout(hideEmptyOldPrices, 100);
  }
});

// Наблюдаем за изменениями в body
observer.observe(document.body, {
  childList: true,
  subtree: true
});

// Экспортируем функцию для использования в других скриптах
window.hideEmptyOldPrices = hideEmptyOldPrices;

//скрипт для избранного
// Код перенесен в отдельный модуль template-nedv/favorite/
// Оставлены функции для обратной совместимости

// Функции-заглушки для обратной совместимости
// Реальная логика находится в template-nedv/favorite/assets/js/favorite.js
function updateFavoritesCounter() {
  if (typeof NedvFavorite !== 'undefined') {
    NedvFavorite.updateCounter();
  }
}

function handleFavoriteClick(event) {
  if (typeof NedvFavorite !== 'undefined') {
    NedvFavorite.handleClick(event);
  }
}

function initializeFavoriteButton(button) {
  if (typeof window.initializeFavoriteButton === 'function') {
    window.initializeFavoriteButton(button);
  }
}

//скрпит для спец предложений - показать ещё
// Функция для определения количества карточек на экран
function getCardsPerPage() {
  const width = window.innerWidth;
  
  if (width >= 1199) {
      return 6; // Десктоп
  } else if (width >= 768) {
      return 4; // Планшет
  } else {
      return 3; // Мобильный
  }
}

// Функция для адаптации отображения карточек при изменении размера экрана
function adaptCardsToScreenSize() {
  const offersRow = document.querySelector('.offers-row');
  if (!offersRow) return;
  
  const allCards = offersRow.querySelectorAll('.offer-item');
  const currentCardsPerPage = getCardsPerPage();
  const visibleCards = offersRow.querySelectorAll('.offer-item:not(.hidden)');
  const currentVisible = visibleCards.length;
  
  // Если нужно показать больше карточек (экран стал больше)
  if (currentVisible < currentCardsPerPage) {
      const cardsToShow = Math.min(currentCardsPerPage - currentVisible, allCards.length - currentVisible);
      
      // Показываем дополнительные карточки
      for (let i = currentVisible; i < currentVisible + cardsToShow; i++) {
          if (allCards[i]) {
              allCards[i].classList.remove('hidden');
          }
      }
  }
  // Если нужно скрыть лишние карточки (экран стал меньше) 
  else if (currentVisible > currentCardsPerPage) {
      // Скрываем лишние карточки
      for (let i = currentCardsPerPage; i < currentVisible; i++) {
          if (visibleCards[i]) {
              visibleCards[i].classList.add('hidden');
          }
      }
  }
  
  // Обновляем видимость кнопки "Показать ещё"
  updateLoadMoreButton();
}

// Функция для обновления состояния кнопки "Показать ещё"
function updateLoadMoreButton() {
  const offersRow = document.querySelector('.offers-row');
  const hiddenCards = offersRow.querySelectorAll('.offer-item.hidden');
  const loadMoreBtn = document.querySelector('.load-more');
  
  if (loadMoreBtn) {
      if (hiddenCards.length > 0) {
          loadMoreBtn.style.display = 'flex';
      } else {
          loadMoreBtn.style.display = 'none';
      }
  }
}

// Функция для показа карточек
function showCards() {
  const offersRow = document.querySelector('.offers-row');
  const allCards = offersRow.querySelectorAll('.offer-item');
  const cardsPerPage = getCardsPerPage();
  const visibleCards = offersRow.querySelectorAll('.offer-item:not(.hidden)');
  const currentVisible = visibleCards.length;
  
  // Показываем следующую порцию карточек
  for (let i = currentVisible; i < Math.min(currentVisible + cardsPerPage, allCards.length); i++) {
      allCards[i].classList.remove('hidden');
  }
  
  // Обновляем кнопку
  updateLoadMoreButton();
}

// Функция для скрытия лишних карточек при изменении размера экрана
function hideExcessCards() {
  const offersRow = document.querySelector('.offers-row');
  const allCards = offersRow.querySelectorAll('.offer-item');
  const cardsPerPage = getCardsPerPage();
  const visibleCards = offersRow.querySelectorAll('.offer-item:not(.hidden)');
  
  // Если видимых карточек больше чем нужно на текущем экране
  if (visibleCards.length > cardsPerPage) {
      // Скрываем лишние карточки
      for (let i = cardsPerPage; i < visibleCards.length; i++) {
          visibleCards[i].classList.add('hidden');
      }
  }
  
  // Показываем кнопку load-more если есть скрытые карточки
  const hiddenCards = offersRow.querySelectorAll('.offer-item.hidden');
  const loadMoreBtn = document.querySelector('.load-more');
  
  if (hiddenCards.length > 0) {
      loadMoreBtn.style.display = 'flex';
  }
}

// Функция для инициализации отображения карточек
function initializeCards() {
  const offersRow = document.querySelector('.offers-row');
  if (!offersRow) return;
  
  const allCards = offersRow.querySelectorAll('.offer-item');
  const cardsPerPage = getCardsPerPage();
  
  // Проверяем, есть ли уже скрытые карточки
  const hiddenCards = offersRow.querySelectorAll('.offer-item.hidden');
  const visibleCards = offersRow.querySelectorAll('.offer-item:not(.hidden)');
  
  // Если карточек меньше или равно cardsPerPage, показываем все
  if (allCards.length <= cardsPerPage) {
      allCards.forEach(card => card.classList.remove('hidden'));
      updateLoadMoreButton();
      return;
  }
  
  // Если карточки уже инициализированы (есть скрытые), не трогаем их
  if (hiddenCards.length > 0) {
      updateLoadMoreButton();
      return;
  }
  
  // Если все карточки видны при загрузке (posts_per_page = -1), 
  // скрываем только те, что больше cardsPerPage, чтобы работала кнопка "Показать еще"
  if (visibleCards.length === allCards.length && visibleCards.length > cardsPerPage) {
      for (let i = cardsPerPage; i < visibleCards.length; i++) {
          visibleCards[i].classList.add('hidden');
      }
      updateLoadMoreButton();
      return;
  }
  
  // Иначе скрываем все и показываем первую порцию (стандартное поведение)
  allCards.forEach(card => card.classList.add('hidden'));
  
  // Показываем первую порцию
  for (let i = 0; i < Math.min(cardsPerPage, allCards.length); i++) {
      allCards[i].classList.remove('hidden');
  }
  
  // Обновляем кнопку
  updateLoadMoreButton();
}

// Обработчик клика на кнопку load-more
function handleLoadMore(event) {
  event.preventDefault();
  showCards();
}

// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', function() {
  initializeCards();
  
  // Добавляем обработчик на кнопку load-more
  const loadMoreBtn = document.querySelector('.load-more');
  if (loadMoreBtn) {
      loadMoreBtn.addEventListener('click', handleLoadMore);
  }
});

// Обработчик изменения размера окна
window.addEventListener('resize', function() {
  // Используем debounce для оптимизации
  clearTimeout(window.resizeTimeout);
  window.resizeTimeout = setTimeout(function() {
      adaptCardsToScreenSize(); // Заменили hideExcessCards на adaptCardsToScreenSize
  }, 150);
});

//скрипт для отображения карточек таблицей/списком
// Функция для перемещения кнопок избранного
function moveFavoriteButtons() {
  const offersRow = document.querySelector('.offers-row');
  if (!offersRow) return;
  
  const offerItems = offersRow.querySelectorAll('.offer-item');
  
  offerItems.forEach(item => {
    const favoriteBtn = item.querySelector('.favorite-btn');
    const offerInfo = item.querySelector('.offer-info');
    const offerContent = item.querySelector('.offer-content');
    
    if (!favoriteBtn || !offerInfo || !offerContent) return;
    
    if (offersRow.classList.contains('offers-list')) {
      // Если вид списком - перемещаем кнопку в начало offer-content
      if (offerInfo.contains(favoriteBtn)) {
        favoriteBtn.remove();
        offerContent.insertBefore(favoriteBtn, offerContent.firstChild);
      }
    } else {
      // Если табличный вид - перемещаем кнопку обратно в offer-info
      if (offerContent.contains(favoriteBtn)) {
        favoriteBtn.remove();
        offerInfo.appendChild(favoriteBtn);
      }
    }
  });
}

// Функция для переключения вида отображения
function toggleView(viewType) {
  const offersRow = document.querySelector('.offers-row');
  
  // Удаляем все классы вида
  offersRow.classList.remove('offers-table', 'offers-list');
  
  // Добавляем нужный класс
  if (viewType === 'table') {
      offersRow.classList.add('offers-table');
  } else if (viewType === 'list') {
      offersRow.classList.add('offers-list');
  }

  moveFavoriteButtons();
}

// Функция для обновления активной кнопки
function updateActiveButton(activeButton) {
  const filterButtons = document.querySelectorAll('.filter-btn');
  
  // Убираем класс active у всех кнопок
  filterButtons.forEach(btn => btn.classList.remove('active'));
  
  // Добавляем класс active к выбранной кнопке
  activeButton.classList.add('active');
}

// Проверка и исправление вида на мобильных устройствах
function checkMobileView() {
  const offersRow = document.querySelector('.offers-row');
  if (!offersRow) return;
  
  const windowWidth = window.innerWidth;
  
  // Если экран меньше 768px и включен вид списком
  if (windowWidth < 768 && offersRow.classList.contains('offers-list')) {
    // Переключаем на табличный вид
    offersRow.classList.remove('offers-list');
    offersRow.classList.add('offers-table');
    
    // Обновляем активную кнопку
    const tableButton = document.querySelector('.filter-btn-table');
    if (tableButton) {
      updateActiveButton(tableButton);
    }
  }

  // Это гарантирует правильное положение кнопок при любых изменениях размера экрана
  moveFavoriteButtons();
}

// Обработчик клика на кнопки фильтра
function handleFilterClick(event) {
  const clickedButton = event.target;
  const windowWidth = window.innerWidth;
  
  // Проверяем, какая кнопка была нажата
  if (clickedButton.classList.contains('filter-btn-table')) {
      toggleView('table');
      updateActiveButton(clickedButton);
  } else if (clickedButton.classList.contains('filter-btn-list')) {
      // На мобильных устройствах не разрешаем переключение на список
      if (windowWidth < 768) {
        return; // Прерываем выполнение
      }
      toggleView('list');
      updateActiveButton(clickedButton);
  }
}

// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', function() {
  const filterButtons = document.querySelectorAll('.filter-btn');
  
  // Добавляем обработчики событий для всех кнопок фильтра
  filterButtons.forEach(button => {
      button.addEventListener('click', handleFilterClick);
  });
  
  // Устанавливаем начальное состояние (плиткой по умолчанию)
  const offersRow = document.querySelector('.offers-row');
  if (!offersRow) {
      return;
  }
  if (!offersRow.classList.contains('offers-list')) {
      offersRow.classList.add('offers-table');
  }

  checkMobileView();
  moveFavoriteButtons();
});

// Обработчик изменения размера окна
window.addEventListener('resize', function() {
  // Используем debounce для оптимизации
  clearTimeout(window.viewResizeTimeout);
  window.viewResizeTimeout = setTimeout(function() {
    checkMobileView();
  }, 150);
});

// Обработчик изменения ориентации для мобильных устройств
window.addEventListener('orientationchange', function() {
  setTimeout(function() {
    checkMobileView();
  }, 300);
});

// Функция для инициализации кнопок избранного в динамически добавленных карточках
function initializeFavoriteButtonsInNewCards() {
  // Перемещаем кнопки в новых карточках согласно текущему виду
  moveFavoriteButtons();
  
  // Инициализируем модуль избранного для новых карточек
  if (typeof NedvFavorite !== 'undefined') {
    NedvFavorite.initializeNewCards();
  } else if (typeof window.initializeFavoriteButtonsInNewCards === 'function') {
    // Fallback на глобальную функцию, если модуль еще не загружен
    window.initializeFavoriteButtonsInNewCards();
  }
}

//скрипт для сортировки карточек
// Функция для извлечения числа из строки с ценой
function extractPrice(priceText) {
  // Удаляем все символы кроме цифр
  const numericPrice = priceText.replace(/[^\d]/g, '');
  return parseInt(numericPrice) || 0;
}

// Функция для извлечения площади из заголовка
function extractArea(titleText) {
  // Ищем число перед "м²"
  const areaMatch = titleText.match(/(\d+(?:,\d+)?)\s*м²/);
  if (areaMatch) {
      return parseFloat(areaMatch[1].replace(',', '.'));
  }
  return 0;
}

// Функция для извлечения даты из строки доставки
function extractDate(deliveryText) {
  // Ищем год в тексте
  const yearMatch = deliveryText.match(/(\d{4})/);
  if (yearMatch) {
      const year = parseInt(yearMatch[1]);
      // Ищем квартал или месяц
      const quarterMatch = deliveryText.match(/(\d+)\s*кв/);
      if (quarterMatch) {
          const quarter = parseInt(quarterMatch[1]);
          // Преобразуем квартал в месяц (примерно)
          const month = quarter * 3;
          return new Date(year, month - 1);
      }
      return new Date(year, 0); // Если только год
  }
  return new Date(0); // Если дата не найдена
}

// Функция для получения ID карточки
function extractId(idText) {
  const idMatch = idText.match(/ID\s*(\d+)/);
  return idMatch ? parseInt(idMatch[1]) : 0;
}

// Основная функция сортировки
function sortCards(sortType) {
  const offersRow = document.querySelector('.offers-row');
  const cards = Array.from(offersRow.querySelectorAll('.offer-item'));
  
  // Сохраняем исходный порядок для сортировки "По умолчанию"
  if (!offersRow.dataset.originalOrder) {
      offersRow.dataset.originalOrder = cards.map(card => card.outerHTML).join('');
  }
  
  let sortedCards;
  
  switch (sortType) {
      case 'Умолчанию':
          // Восстанавливаем исходный порядок
          offersRow.innerHTML = offersRow.dataset.originalOrder;
          return;
          
      case 'По цене (сначала дешевле)':
          sortedCards = cards.sort((a, b) => {
              const priceA = extractPrice(a.querySelector('.current-price').textContent);
              const priceB = extractPrice(b.querySelector('.current-price').textContent);
              return priceA - priceB;
          });
          break;
          
      case 'По цене (сначала дороже)':
          sortedCards = cards.sort((a, b) => {
              const priceA = extractPrice(a.querySelector('.current-price').textContent);
              const priceB = extractPrice(b.querySelector('.current-price').textContent);
              return priceB - priceA;
          });
          break;
          
      case 'По общей площади':
          sortedCards = cards.sort((a, b) => {
              const areaA = extractArea(a.querySelector('.offer-title span').textContent);
              const areaB = extractArea(b.querySelector('.offer-title span').textContent);
              return areaB - areaA; // Сначала большие площади
          });
          break;
          
      case 'Сначала новые':
          sortedCards = cards.sort((a, b) => {
              const idA = extractId(a.querySelector('.offer-id').textContent);
              const idB = extractId(b.querySelector('.offer-id').textContent);
              return idB - idA; // Большие ID первые (новые)
          });
          break;
          
      case 'Сначала старые':
          sortedCards = cards.sort((a, b) => {
              const idA = extractId(a.querySelector('.offer-id').textContent);
              const idB = extractId(b.querySelector('.offer-id').textContent);
              return idA - idB; // Маленькие ID первые (старые)
          });
          break;
          
      default:
          sortedCards = cards;
  }
  
  // Очищаем контейнер и добавляем отсортированные карточки
  offersRow.innerHTML = '';
  sortedCards.forEach(card => {
      offersRow.appendChild(card);
  });
  
  // Если используется пагинация, перезапускаем её
  if (typeof initializeCards === 'function') {
      initializeCards();
  }
}

// Обработчик изменения select
function handleSortChange(event) {
  const sortType = event.target.value;
  sortCards(sortType);
}

// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', function() {
  const sortSelect = document.getElementById('sorting');
  
  if (sortSelect) {
      // Сохраняем исходный порядок карточек
      const offersRow = document.querySelector('.offers-row');
      const cards = Array.from(offersRow.querySelectorAll('.offer-item'));
      offersRow.dataset.originalOrder = cards.map(card => card.outerHTML).join('');
      
      // Добавляем обработчик события
      sortSelect.addEventListener('change', handleSortChange);
  }
});

function calculatePricePerMeter() {
  // Находим все элементы с предложениями
  const offerItems = document.querySelectorAll('.offer-item');
  
  offerItems.forEach(item => {
      // Получаем заголовок с площадью
      const titleElement = item.querySelector('.offer-title span');
      const priceElement = item.querySelector('.current-price');
      const priceMeterElement = item.querySelector('.price-meter');
      
      if (!titleElement || !priceElement || !priceMeterElement) {
          return; // Пропускаем, если не найдены нужные элементы
      }
      
      // Извлекаем площадь из заголовка (ищем число перед "м²")
      const titleText = titleElement.textContent;
      const areaMatch = titleText.match(/(\d+(?:,\d+)?)\s*м²/);
      
      if (!areaMatch) {
          return;
      }
      
      // Преобразуем площадь в число (заменяем запятую на точку)
      const area = parseFloat(areaMatch[1].replace(',', '.'));
      
      // Извлекаем цену (убираем всё после запятой, если есть)
      const priceText = priceElement.textContent;
      const priceMatch = priceText.match(/(\d+(?:\s+\d+)*)/); // Ищем числа с возможными пробелами
      
      if (!priceMatch) {
          return;
      }
      
      // Удаляем пробелы из цены и преобразуем в число
      const price = parseInt(priceMatch[1].replace(/\s/g, ''));
      
      // Вычисляем цену за м²
      const pricePerMeter = Math.round(price / area);
      
      // Форматируем число с пробелами для тысяч
      const formattedPrice = pricePerMeter.toLocaleString('ru-RU');
      
      // Записываем результат
      priceMeterElement.textContent = `${formattedPrice} ₽/м²`;
  });
}

// Запускаем расчет при загрузке страницы
document.addEventListener('DOMContentLoaded', calculatePricePerMeter);

function updateButtonText() {
  const btn = document.querySelector('.filtr-btn-reset');
  if (!btn) return;

  if (window.innerWidth < 576) {
    btn.textContent = 'Сбросить';
  } else {
    btn.textContent = 'Сбросить фильтры';
  }
}

// Запускаем при загрузке страницы
window.addEventListener('DOMContentLoaded', updateButtonText);

// Запускаем при изменении размера окна
window.addEventListener('resize', updateButtonText);


//скрипт для блога
document.addEventListener("DOMContentLoaded", function () {
	const container = document.querySelector(".blog-container");
	if (!container) return;
	const allBlocks = Array.from(container.children);
	const allWrapper = document.querySelector(".all") || document.createElement("div");

	if (!document.querySelector(".all")) {
		allWrapper.className = "all";
		const showMoreBtn = document.createElement("a");
		showMoreBtn.href = "#";
		showMoreBtn.className = "btn btn-outline-blue blog-more";
		showMoreBtn.textContent = "Показать ещё";
		allWrapper.appendChild(showMoreBtn);
		container.after(allWrapper);
	}

	const showMoreBtn = allWrapper.querySelector(".blog-more");

	let currentIndex = 0;
	let blocksPerPage = getBlocksPerPage();

	const originalBlocks = allBlocks.map(block => block.cloneNode(true));

	function getBlocksPerPage() {
		const width = window.innerWidth;
		if (width < 768) return 3;
		if (width < 992) return 4;
		return 6;
	}

	function renderBlocks(reset = false) {
		if (reset) {
			container.innerHTML = '';
			currentIndex = 0;
		}

		blocksPerPage = getBlocksPerPage();
		const nextIndex = Math.min(currentIndex + blocksPerPage, originalBlocks.length);
		const slice = originalBlocks.slice(currentIndex, nextIndex);
		slice.forEach(block => container.appendChild(block.cloneNode(true)));
		currentIndex = nextIndex;

		if (currentIndex >= originalBlocks.length) {
			allWrapper.style.display = "none";
		} else {
			allWrapper.style.display = "flex";
		}
	}

	showMoreBtn.addEventListener("click", function (e) {
		e.preventDefault();
		renderBlocks();
	});

	let resizeTimer;
	window.addEventListener("resize", () => {
		clearTimeout(resizeTimer);
		resizeTimer = setTimeout(() => {
			renderBlocks(true);
		}, 200);
	});

	renderBlocks(true);
});

//скрипт для страницы отзывы
document.addEventListener("DOMContentLoaded", function () {
	const container = document.querySelector(".review-row");
	const allWrapper = document.querySelector(".all");
	if (!container || !allWrapper) return;

	const allBlocks = Array.from(container.children);
	const originalBlocks = allBlocks.map(block => block.cloneNode(true));

	// создаем кнопку "Показать ещё"
	const showMoreBtn = document.createElement("a");
	showMoreBtn.href = "#";
	showMoreBtn.className = "btn btn-outline-green";
	showMoreBtn.textContent = "Показать ещё";
	allWrapper.appendChild(showMoreBtn);

	let currentIndex = 0;
	let blocksPerPage = getBlocksPerPage();

	function getBlocksPerPage() {
		const width = window.innerWidth;
		if (width < 768) return 3;
		if (width < 992) return 4;
		return 6;
	}

	function renderBlocks(reset = false) {
		if (reset) {
			container.innerHTML = '';
			currentIndex = 0;
		}

		blocksPerPage = getBlocksPerPage();
		const nextIndex = Math.min(currentIndex + blocksPerPage, originalBlocks.length);
		const slice = originalBlocks.slice(currentIndex, nextIndex);
		slice.forEach(block => container.appendChild(block.cloneNode(true)));
		currentIndex = nextIndex;

		if (currentIndex >= originalBlocks.length) {
			showMoreBtn.style.display = "none";
		} else {
			showMoreBtn.style.display = "inline-block";
		}
	}

	showMoreBtn.addEventListener("click", function (e) {
		e.preventDefault();
		renderBlocks();
	});

	let resizeTimer;
	window.addEventListener("resize", () => {
		clearTimeout(resizeTimer);
		resizeTimer = setTimeout(() => {
			renderBlocks(true);
		}, 200);
	});

	renderBlocks(true);
});

//скрипт для отзывов яндекса - перенос блоков на мобильном
document.addEventListener("DOMContentLoaded", function () {
	const reviewTitle = document.querySelector(".review-title");
	const reviewYandex = document.querySelector(".review-yandex");

	if (!reviewTitle || !reviewYandex) return;

	let h5 = reviewTitle.querySelector("h5");
	if (!h5) return;

	// сохраняем оригинальный h5 как шаблон
	const originalH5 = h5.cloneNode(true);

	function updateH5() {
		const width = window.innerWidth;

		if (width < 992) {
			// если h5 ещё в .review-title — переносим
			if (reviewTitle.contains(h5)) {
				reviewYandex.prepend(h5);
			}
			h5.innerHTML = `<span>Элитная недвижимость</span> в Москве и МО`;
		} else {
			// если h5 в .review-yandex — возвращаем обратно
			if (reviewYandex.contains(h5)) {
				reviewTitle.prepend(h5);
			}
			h5.innerHTML = `<span>Элитная</span> недвижимость в Москве и МО`;
		}
	}

	// слушаем resize
	window.addEventListener("resize", updateH5);
	updateH5(); // при загрузке
});

document.addEventListener("DOMContentLoaded", function () {
	const aboutImage = document.querySelector(".about-image");
	const columnBlock = document.querySelector(".about-block .column-block");
	const container = document.querySelector(".about-page .container");

	if (!aboutImage || !columnBlock || !container) return;

	let isInColumn = false;

	function moveAboutImage() {
		const width = window.innerWidth;

		if (width < 992 && !isInColumn) {
			columnBlock.appendChild(aboutImage);
			isInColumn = true;
		}

		if (width >= 992 && isInColumn) {
			container.appendChild(aboutImage); // вставим в самый конец обратно
			isInColumn = false;
		}
	}

	window.addEventListener("resize", moveAboutImage);
	moveAboutImage();
});


//скрипт для застройщиков - показать ещё
document.addEventListener("DOMContentLoaded", function () {
	const container = document.querySelector(".developers-block");
	if (!container) return;

	const blocks = Array.from(container.querySelectorAll(".developers-blk"));
	const blocksPerPage = 6;
	let currentIndex = 0;

	// Скрываем все блоки сначала
	blocks.forEach(block => block.style.display = "none");

	// Создаём кнопку и обёртку
	const wrapper = document.createElement("div");
	wrapper.className = "all offer-more";

	const button = document.createElement("button");
	button.className = "btn btn-outline-blue load-more-btn";
	button.textContent = "Показать еще";
	wrapper.appendChild(button);

	// Функция показа следующей порции
	function showNextBlocks() {
		const nextIndex = Math.min(currentIndex + blocksPerPage, blocks.length);
		for (let i = currentIndex; i < nextIndex; i++) {
			blocks[i].style.display = "";
		}
		currentIndex = nextIndex;

		// Скрыть кнопку, если всё показано
		if (currentIndex >= blocks.length) {
			wrapper.remove();
		}
	}

	// Первая порция
	showNextBlocks();

	// Добавляем кнопку, только если блоков больше чем выводим
	if (blocks.length > blocksPerPage) {
		container.insertAdjacentElement("afterend", wrapper);
		button.addEventListener("click", showNextBlocks);
	}
});

//скрипт для переноса кнопки на странице застройщика
document.addEventListener("DOMContentLoaded", function () {
  const button = document.querySelector(".developer-btn");
  const titleBlock = document.querySelector(".developer-info__title");
  const infoBlock = document.querySelector(".developer-info");

  // Переменная для отслеживания текущего положения кнопки
  let isInTitleBlock = true;

  function moveButton() {
    if (window.innerWidth < 992 && isInTitleBlock) {
      if (button && infoBlock) {
        infoBlock.appendChild(button);
        isInTitleBlock = false;
      }
    } else if (window.innerWidth >= 992 && !isInTitleBlock) {
      if (button && titleBlock) {
        titleBlock.appendChild(button);
        isInTitleBlock = true;
      }
    }
  }

  moveButton(); // первый запуск
  window.addEventListener("resize", moveButton); // при изменении окна
});

//скрипт для разворачивания/сворачивания
document.addEventListener("DOMContentLoaded", function () {
	const offerList = document.querySelector('.apartments-page .offer-list');
	if (!offerList) return;
	const ul = offerList.querySelector('ul');
	const btn = offerList.querySelector('.toggle-offers-btn');

	function updateToggle() {
		if (window.innerWidth <= 767) {
			ul.classList.add('collapsed');
			btn.style.display = 'block';
		} else {
			ul.classList.remove('collapsed');
			btn.style.display = 'none';
		}
	}

	btn.addEventListener('click', function () {
		ul.classList.toggle('collapsed');
    btn.classList.toggle('active');
	});

	// Инициализация при загрузке
	updateToggle();

	// Обновление при ресайзе
	window.addEventListener('resize', updateToggle);
});

let mainSwiper, thumbnailSwiper;
let isInitialized = false;
let lastSlideCount = 0;

// Функция для отслеживания изменений количества слайдов
function observeSlideChanges() {
    const container = document.querySelector('.thumbnail-swiper .swiper-wrapper');
    if (!container) return;

    const observer = new MutationObserver((mutations) => {
        let slidesChanged = false;
        
        mutations.forEach((mutation) => {
            if (mutation.type === 'childList') {
                slidesChanged = true;
            }
        });

        if (slidesChanged) {
            const currentSlideCount = container.querySelectorAll('.swiper-slide').length;
            if (currentSlideCount !== lastSlideCount) {
                lastSlideCount = currentSlideCount;
                // Даем время на рендеринг новых слайдов
                setTimeout(() => {
                    if (thumbnailSwiper) {
                        thumbnailSwiper.update();
                    }
                    if (mainSwiper) {
                        mainSwiper.update();
                    }
                    updateMoreIndicator();
                }, 100);
            }
        }
    });

    observer.observe(container, {
        childList: true,
        subtree: true
    });
}

// Инициализация слайдера миниатюр
thumbnailSwiper = new Swiper('.thumbnail-swiper', {
    slidesPerView: 6,
    freeMode: true,
    watchSlidesProgress: true,
    observer: true,
    observeParents: true,
    breakpoints: {
      1200: {
        spaceBetween: 15,
      },
      0: {
        spaceBetween: 8,
      }
    },
    on: {
        transitionEnd: function() {
            if (isInitialized) {
                setTimeout(updateMoreIndicator, 100);
            }
        },
        init: function() {
            // Обновляем индикатор после полной инициализации
            setTimeout(() => {
                isInitialized = true;
                lastSlideCount = this.slides.length;
                updateMoreIndicator();
                observeSlideChanges();
            }, 200);
        },
        update: function() {
            if (isInitialized) {
                setTimeout(updateMoreIndicator, 50);
            }
        }
    }
});

// Инициализация основного слайдера
mainSwiper = new Swiper('.main-swiper', {
    navigation: {
        nextEl: '.swiper-button-next',
        prevEl: '.swiper-button-prev',
    },
    pagination: {
        el: '.swiper-pagination',
        clickable: true,
    },
    thumbs: {
        swiper: thumbnailSwiper
    },
    keyboard: {
        enabled: true,
    },
    observer: true,
    observeParents: true,
    breakpoints: {
      768: {
        spaceBetween: 15,
      },
      0: {
        spaceBetween: 5,
      }
    },
    on: {
        slideChange: function() {
            updateSlideCounter();
            updateFullscreenCounter();
        },
        init: function() {
            // Обновляем счетчики после полной инициализации
            setTimeout(() => {
                updateSlideCounter();
                updateFullscreenCounter();
                if (!isInitialized) {
                    isInitialized = true;
                    lastSlideCount = this.slides.length;
                    updateMoreIndicator();
                    observeSlideChanges();
                }
            }, 200);
        },
        update: function() {
            if (isInitialized) {
                setTimeout(() => {
                    updateSlideCounter();
                    updateFullscreenCounter();
                }, 50);
            }
        }
    }
});

// Функция debounce для предотвращения частых вызовов
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Debounced версия updateMoreIndicator
const debouncedUpdateMoreIndicator = debounce(updateMoreIndicator, 150);

// Функция для обновления индикатора "+количество"
function updateMoreIndicator() {
    // Проверяем, что инициализация завершена
    if (!isInitialized || !thumbnailSwiper || !thumbnailSwiper.initialized) {
        return;
    }

    const container = document.querySelector('.thumbnail-swiper .swiper-wrapper');
    const slides = container.querySelectorAll('.swiper-slide');
    
    if (slides.length === 0) {
        return;
    }

    // Убираем только overlay, НЕ клонируем слайды
    slides.forEach(slide => {
        slide.classList.remove('has-more-overlay');
        slide.removeAttribute('data-more-count');
        slide.removeEventListener('click', handleMoreClick);
    });

    // Используем requestAnimationFrame для стабильности
    requestAnimationFrame(() => {
        const swiperContainer = document.querySelector('.thumbnail-swiper');
        if (!swiperContainer) return;

        const swiperRect = swiperContainer.getBoundingClientRect();
        const visibleSlideIndices = [];

        slides.forEach((slide, index) => {
            const slideRect = slide.getBoundingClientRect();
            const slideLeft = slideRect.left - swiperRect.left;
            const slideRight = slideRect.right - swiperRect.left;

            // Слайд считается видимым, если он полностью или частично в области видимости
            if (slideRight > 20 && slideLeft < swiperRect.width - 20) {
                visibleSlideIndices.push(index);
            }
        });

        if (visibleSlideIndices.length === 0) return;

        const lastVisibleIndex = visibleSlideIndices[visibleSlideIndices.length - 1];
        const remainingCount = slides.length - lastVisibleIndex - 1;

        if (remainingCount > 0) {
            const lastVisibleSlide = slides[lastVisibleIndex];
            lastVisibleSlide.classList.add('has-more-overlay');
            lastVisibleSlide.setAttribute('data-more-count', `+${remainingCount}`);
            lastVisibleSlide.addEventListener('click', handleMoreClick);
        }
    });
}

// Обработчик клика по индикатору "+N"
function handleMoreClick(e) {
    if (!e.target.closest('.has-more-overlay')) {
        return;
    }
    
    e.preventDefault();
    e.stopPropagation();
    
    // Получаем текущую позицию слайдера
    const currentTranslate = thumbnailSwiper.translate;
    const slideWidth = 120 + 15; // ширина слайда + spaceBetween
    const containerWidth = document.querySelector('.thumbnail-swiper').offsetWidth;
    const visibleSlides = Math.floor(containerWidth / slideWidth);
    
    // Вычисляем следующую позицию
    const currentIndex = Math.abs(Math.round(currentTranslate / slideWidth));
    const nextIndex = Math.min(currentIndex + visibleSlides, thumbnailSwiper.slides.length - visibleSlides);
    
    thumbnailSwiper.slideTo(nextIndex);
    
    setTimeout(() => {
        debouncedUpdateMoreIndicator();
    }, 400);
}

// Обновление счетчиков
function updateSlideCounter() {
    if (!mainSwiper || !mainSwiper.initialized) return;
    
    const currentSlide = mainSwiper.activeIndex + 1;
    const totalSlides = mainSwiper.slides.length;
    
    const currentSlideElement = document.querySelector('.current-slide');
    const totalSlidesElement = document.querySelector('.total-slides');
    
    if (currentSlideElement) {
        currentSlideElement.textContent = currentSlide;
    }
    if (totalSlidesElement) {
        totalSlidesElement.textContent = totalSlides;
    }
}

function updateFullscreenCounter() {
    if (!mainSwiper || !mainSwiper.initialized) return;
    
    const currentSlide = mainSwiper.activeIndex + 1;
    const totalSlides = mainSwiper.slides.length;
    
    const fullscreenCurrentElement = document.querySelector('.fullscreen-current');
    const fullscreenTotalElement = document.querySelector('.fullscreen-total');
    
    if (fullscreenCurrentElement) {
        fullscreenCurrentElement.textContent = currentSlide;
    }
    if (fullscreenTotalElement) {
        fullscreenTotalElement.textContent = totalSlides;
    }
}

// Функция для инициализации счетчиков при загрузке
function initializeCounters() {
    // Ждем, пока Swiper полностью инициализируется
    setTimeout(() => {
        updateSlideCounter();
        updateFullscreenCounter();
        updateMoreIndicator();
    }, 500);
}

// Открытие/закрытие полноэкранного режима - одна функция для кнопки
function toggleFullscreen() {
    const galleryContainer = document.querySelector('.card-image');
    
    if (galleryContainer.classList.contains('fullscreen-mode')) {
        closeFullscreen();
    } else {
        openFullscreen();
    }
}

// Открытие полноэкранного режима - просто добавляем класс
function openFullscreen() {
    const galleryContainer = document.querySelector('.card-image');
    const body = document.body;
    
    // Добавляем класс для полноэкранного режима
    galleryContainer.classList.add('fullscreen-mode');
    body.classList.add('fullscreen-active');
    
    // Отключаем скролл страницы
    body.style.overflow = 'hidden';
    
    // Обновляем Swiper после изменения размеров
    setTimeout(() => {
        if (mainSwiper) mainSwiper.update();
        if (thumbnailSwiper) thumbnailSwiper.update();
        updateMoreIndicator();
    }, 200);
}

// Закрытие полноэкранного режима
function closeFullscreen() {
    const galleryContainer = document.querySelector('.card-image');
    const body = document.body;
    
    // Убираем класс полноэкранного режима
    galleryContainer.classList.remove('fullscreen-mode');
    body.classList.remove('fullscreen-active');
    
    // Включаем скролл страницы
    body.style.overflow = 'auto';
    
    // Обновляем Swiper после изменения размеров
    setTimeout(() => {
        if (mainSwiper) mainSwiper.update();
        if (thumbnailSwiper) thumbnailSwiper.update();
        updateMoreIndicator();
    }, 200);
}

// Обработчики событий
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeFullscreen();
    }
});

// Обработчик для кнопки полноэкранного режима
document.addEventListener('DOMContentLoaded', function() {
    const fullscreenBtn = document.querySelector('.fullscreen-btn');
    if (fullscreenBtn) {
        fullscreenBtn.addEventListener('click', toggleFullscreen);
    }
});

// Клик по фону для закрытия
document.addEventListener('click', function(e) {
    if (e.target.closest('.card-image.fullscreen-mode') && 
        !e.target.closest('.main-swiper') && 
        !e.target.closest('.thumbnail-swiper')) {
        closeFullscreen();
    }
});

// Обновление индикатора при изменении размера окна
window.addEventListener('load', function() {
    // Даем время на полную загрузку
    setTimeout(() => {
        if (!isInitialized) {
            isInitialized = true;
        }
        updateMoreIndicator();
        initializeCounters();
    }, 400);
});

window.addEventListener('resize', function() {
    setTimeout(() => {
        if (isInitialized) {
            updateMoreIndicator();
        }
        if (mainSwiper) mainSwiper.update();
        if (thumbnailSwiper) thumbnailSwiper.update();
    }, 100);
});

// Инициализация после полной загрузки DOM
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(() => {
        initializeCounters();
        if (!isInitialized) {
            isInitialized = true;
            updateMoreIndicator();
        }
    }, 300);
});


document.addEventListener("DOMContentLoaded", function () {
  const cardMetro = document.querySelector(".card-metro");

  if (window.innerWidth < 992 && cardMetro) {
    cardMetro.addEventListener("click", function () {
      cardMetro.classList.toggle("expanded");
    });
  }
});

// Делегированный обработчик для кнопок "Все характеристики" внутри карточек
document.addEventListener('click', function (e) {
  const toggleButton = e.target.closest('.offer-list-more');
  if (!toggleButton) return;
  // Если это страница карточки объекта — переключаемся на вкладку "Характеристики"
  if (document.body && /(^|\s)single-property(\s|$)/.test(document.body.className)) {
    const tabsMenu = document.querySelector('.tabsmenu');
    const tabContent = document.querySelector('.tab-content');
    if (tabsMenu && tabContent) {
      const tabs = Array.from(tabsMenu.querySelectorAll('li'));
      const panes = Array.from(tabContent.children);
      if (tabs.length >= 3 && panes.length >= 3) {
        tabs.forEach(t => t.classList.remove('active'));
        panes.forEach(p => p.classList.remove('active'));
        tabs[2].classList.add('active');
        panes[2].classList.add('active');
        // Скроллим к началу табов для UX
        const tabsSection = tabsMenu.closest('.tabs');
        if (tabsSection && typeof window !== 'undefined' && window.scrollTo) {
          const rect = tabsSection.getBoundingClientRect();
          const top = window.pageYOffset + rect.top - 80;
          window.scrollTo({ top, behavior: 'smooth' });
        }
        return;
      }
    }
  }
  // Иначе поведение по умолчанию: разворачиваем список характеристик внутри карточки
  const offerList = toggleButton.closest('.offer-list');
  if (offerList) offerList.classList.toggle('expanded');
});

document.addEventListener('DOMContentLoaded', function () {
  const cardLeft = document.querySelector('.card-left');
  const cardRight = document.querySelector('.card-right');
  const description = document.querySelector('.card-description');

  // Запоминаем родителя по умолчанию
  if (!description || !cardLeft || !cardRight) return;
  let defaultParent = description.parentElement;

  function moveDescription() {
    if (window.innerWidth < 992) {
      if (!cardRight.contains(description)) {
        cardRight.appendChild(description);
      }
    } else {
      if (!cardLeft.contains(description)) {
        cardLeft.appendChild(description);
      }
    }
  }

  // Первый запуск
  moveDescription();

  // При изменении размера экрана
  window.addEventListener('resize', moveDescription);
});

document.addEventListener('DOMContentLoaded', function () {
    const cardRight = document.querySelector('.card-right');
    const cardBtn = document.querySelector('.card-btn');
    const navInfo = document.querySelector('.card-right .navigation-info');

    // Сохраняем исходного родителя
    if (!cardRight || !cardBtn || !navInfo) return;
    const originalParent = navInfo.parentElement;

    function moveNavigation() {
      if (window.innerWidth < 767) {
        if (!cardBtn.contains(navInfo)) {
          cardBtn.appendChild(navInfo);
        }
      } else {
        if (!originalParent.contains(navInfo)) {
          originalParent.appendChild(navInfo);
        }
      }
    }

    // Вызов при загрузке
    moveNavigation();

    // Вызов при изменении размера
    window.addEventListener('resize', moveNavigation);
});

function movePlanBlock() {
  const plan = document.querySelector('.plan');
  const mainSwiper = document.querySelector('.main-swiper');
  const cardImage = document.querySelector('.card-image');

  if (!plan || !mainSwiper || !cardImage) {
    return;
  }

  const isMobile = window.innerWidth < 767;

  if (isMobile) {
    // переносим .plan в конец .card-image, но вне .main-swiper
    if (plan.parentElement !== cardImage) {
      cardImage.appendChild(plan);
    }
  } else {
    // возвращаем .plan в .main-swiper
    if (plan.parentElement !== mainSwiper) {
      mainSwiper.appendChild(plan);
    }
  }
}

window.addEventListener('DOMContentLoaded', movePlanBlock);
window.addEventListener('resize', movePlanBlock);


document.addEventListener("DOMContentLoaded", function () {
  const cardPage = document.querySelector('.card-page');
  const tabs = cardPage?.querySelector('.tabs');
  const tabsmenu = cardPage?.querySelector('.tabsmenu'); // Добавлено

  if (!cardPage || !tabs || !tabsmenu) return;

  function isMobile() {
    return window.innerWidth < 767;
  }

  function closeDropdown(e) {
    if (
      !tabsmenu.contains(e.target) && // <-- теперь проверка по .tabsmenu
      tabs.classList.contains('active')
    ) {
      tabs.classList.remove('active');
      document.removeEventListener('click', closeDropdown);
    }
  }

  if (isMobile()) {
    tabs.addEventListener('click', function (e) {
      if (!tabs.classList.contains('active')) {
        tabs.classList.add('active');
        setTimeout(() => document.addEventListener('click', closeDropdown), 0);
      } else if (e.target.tagName === 'LI') {
        tabs.classList.remove('active');
        document.removeEventListener('click', closeDropdown);
      }
    });
  }

  // Обновление при ресайзе (перезагрузка скрипта)
  window.addEventListener('resize', () => {
    tabs.classList.remove('active');
  });
});

//валидация
document.addEventListener("DOMContentLoaded", function () {
  'use strict';

  const forms = document.querySelectorAll('.needs-validation');
  const sentModalId = '#sent-modal';

  function openModal(modalId) {
    const modal = document.querySelector(modalId);
    if (modal) {
      modal.classList.remove('hidden');
      document.body.classList.add('lock');
    }
  }

  function closeModal(modalElement) {
    if (modalElement) {
      modalElement.classList.add('hidden');
      document.body.classList.remove('lock');
    }
  }

  // ОТКЛЮЧЕНО: Конфликтующий обработчик форм
  // Теперь используется система форм NedvForms
  /*
  forms.forEach(function (form) {
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      event.stopPropagation();

      if (!form.checkValidity()) {
        form.classList.add('was-validated');
        return;
      }

      form.classList.add('was-validated');

      // Закрываем модалку, в которой находится форма (если есть)
      const modalParent = form.closest('.modal');
      if (modalParent) {
        closeModal(modalParent);
      }

      // Показываем модальное окно "Спасибо"
      openModal(sentModalId);

      // Очищаем форму
      form.reset();
    });
  });
  */
});


document.addEventListener("DOMContentLoaded", () => {
  const spans = document.querySelectorAll('.sort-dropdown span');

  function updateSort() {
    spans.forEach(span => {
      const dropdown = span.closest('.sort-dropdown');
      const customSelect = dropdown.querySelector('.custom-select');
      if (!customSelect) return;

      // сохраняем оригинальный текст
      if (!span.dataset.originalText) {
        span.dataset.originalText = span.textContent.trim();
      }

      if (window.innerWidth <= 767) {
        span.textContent = "Сортировать";
        span.style.cursor = "pointer";

        if (!span.dataset.handlerAttached) {
          span.addEventListener('click', e => {
            e.stopPropagation();
            document.querySelectorAll('.custom-select.open').forEach(cs => {
              if (cs !== customSelect) cs.classList.remove('open');
            });
            customSelect.classList.toggle('open');
          });
          span.dataset.handlerAttached = "true";
        }
      } else {
        span.textContent = span.dataset.originalText;
        span.style.cursor = "default";
      }
    });
  }

  // запуск при загрузке
  updateSort();

  // запуск при изменении размера окна
  window.addEventListener('resize', updateSort);

  // клик вне селекта — закрыть
  document.addEventListener('click', e => {
    if (!e.target.closest('.custom-select') && !e.target.closest('.sort-dropdown span')) {
      document.querySelectorAll('.custom-select.open').forEach(cs => cs.classList.remove('open'));
    }
  });
});

Fancybox.bind("[data-fancybox]", {
});