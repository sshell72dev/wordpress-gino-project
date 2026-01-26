/**
 * Фильтр для страницы квартир
 * Работает только с терминами из gorodskaya-nedvizhimost
 */

jQuery(document).ready(function ($) {
  "use strict";

  const KvartiryFilter = {
    updateCountTimeout: null,
    
    init: function () {
      // Ранняя защита: предотвращаем отправку формы до инициализации
      this.preventFormSubmission();
      
      // ОТКЛЮЧЕНО: initCustomSelects - обработчики устанавливаются в custom-select-kvartiry.js
      // this.initCustomSelects();
      this.initEventHandlers();
      this.applyUrlParams();
      
      // Проверяем, есть ли параметры в URL - если есть, НЕ применяем фильтр автоматически
      // Данные уже загружены в PHP, не нужно вызывать AJAX при загрузке страницы
      const urlParams = new URLSearchParams(window.location.search);
      const hasParams = urlParams.has('property_type') || 
                       urlParams.has('rooms') || 
                       urlParams.has('finishing') || 
                       urlParams.has('area_min') || 
                       urlParams.has('area_max') || 
                       urlParams.has('price_min') || 
                       urlParams.has('price_max') || 
                       urlParams.has('search');
      
      // Небольшая задержка для применения параметров URL перед обновлением счетчика
      // ОТКЛЮЧЕНО: Не обновляем счетчик при загрузке страницы с параметрами
      // Счетчик уже установлен в PHP, не нужно вызывать AJAX
      setTimeout(() => {
        // this.updateCount(); // Отключено - счетчик уже установлен в PHP
        // ОТКЛЮЧЕНО: Не вызываем filterProperties() при загрузке страницы с параметрами
        // Данные уже загружены в PHP, не нужно вызывать AJAX
        // if (hasParams) {
        //   setTimeout(() => {
        //     this.filterProperties();
        //   }, 500);
        // }
      }, 300);
    },
    
    /**
     * Ранняя защита от отправки формы
     */
    preventFormSubmission: function () {
      const self = this;
      
      // Убеждаемся, что кнопка имеет type="button" (не submit)
      $(".kvartiry-filters .filtr-btn-view").each(function() {
        const $btn = $(this);
        if ($btn.attr("type") !== "button") {
          $btn.attr("type", "button");
          console.log('[kvartiry-filter] Изменен тип кнопки на "button"');
        }
      });
      
      // Ранний обработчик на уровне документа (срабатывает первым)
      $(document).off("click.kvartiry-filter", ".kvartiry-filters .filtr-btn-view")
                 .on("click.kvartiry-filter", ".kvartiry-filters .filtr-btn-view", function (e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        console.log('[kvartiry-filter] Ранний обработчик: предотвращена перезагрузка');
        if (self.filterProperties) {
          self.filterProperties();
        }
        return false;
      });
      
      // Ранний обработчик submit формы
      $(document).off("submit.kvartiry-filter", ".kvartiry-filters")
                 .on("submit.kvartiry-filter", ".kvartiry-filters", function (e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        console.log('[kvartiry-filter] Ранний обработчик submit: предотвращена отправка формы');
        if (self.filterProperties) {
          self.filterProperties();
        }
        return false;
      });
    },

    initCustomSelects: function () {
      $(".kvartiry-filters .custom-select-wrapper").each(function () {
        const $wrapper = $(this);
        const $select = $wrapper.find("select");
        const $customSelect = $wrapper.find(".custom-select");
        const $trigger = $customSelect.find(".custom-select__trigger");
        const $options = $customSelect.find(".custom-options");

        // Клик по триггеру
        $trigger.on("click", function (e) {
          e.stopPropagation();
          const isOpen = $customSelect.hasClass("open");
          $(".custom-select").removeClass("open");
          if (!isOpen) {
            $customSelect.addClass("open");
          }
        });

        // Клик по опции
        $options.find(".custom-option").on("click", function () {
          const value = $(this).data("value") || "";
          const text = $(this).text().trim();

          $select.val(value);
          $trigger.text(text);
          $options.find(".custom-option").removeClass("selected");
          $(this).addClass("selected");
          $customSelect.removeClass("open");

          KvartiryFilter.updateCountDebounced();
        });
        
        // Обработчик изменения обычного select (на случай прямого изменения)
        $select.on("change", function() {
          const value = $(this).val() || "";
          const $selectedOption = $options.find('.custom-option[data-value="' + value + '"]');
          if ($selectedOption.length) {
            const text = $selectedOption.text().trim();
            $trigger.text(text);
            $options.find(".custom-option").removeClass("selected");
            $selectedOption.addClass("selected");
          }
          KvartiryFilter.updateCountDebounced();
        });
      });

      // Закрытие при клике вне
      $(document).on("click", function (e) {
        if (!$(e.target).closest(".custom-select-wrapper").length) {
          $(".custom-select").removeClass("open");
        }
      });
    },

    initEventHandlers: function () {
      const self = this;

      // Удаляем все существующие обработчики для кнопки, чтобы избежать конфликтов
      $(".kvartiry-filters .filtr-btn-view").off("click");
      $(".kvartiry-filters").off("submit");

      // Отправка формы - предотвращаем перезагрузку
      $(".kvartiry-filters").on("submit", function (e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        self.filterProperties();
        return false;
      });

      // Изменение полей
      $('.kvartiry-filters input[type="text"]').on("input", function () {
        // Не обновляем счетчик, если изменение идет от программного обновления
        if (window.NedvFilterKvartiry && window.NedvFilterKvartiry.isUpdatingFromProgrammatic) {
          return;
        }
        self.updateCountDebounced();
      });
      
      // Изменение обычных select (на случай, если они изменяются программно)
      $('.kvartiry-filters select').on("change", function () {
        // Не обновляем счетчик, если изменение идет от программного обновления
        if (window.NedvFilterKvartiry && window.NedvFilterKvartiry.isUpdatingFromProgrammatic) {
          return;
        }
        self.updateCountDebounced();
      });

      // Кнопка "Показать предложения" - предотвращаем перезагрузку страницы
      // Используем прямое привязывание с высоким приоритетом
      $(".kvartiry-filters .filtr-btn-view").on("click", function (e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        console.log('[kvartiry-filter] Кнопка нажата, предотвращаем перезагрузку');
        self.filterProperties();
        return false;
      });
      
      // Дополнительная защита через делегирование (срабатывает раньше)
      $(document).off("click", ".kvartiry-filters .filtr-btn-view").on("click", ".kvartiry-filters .filtr-btn-view", function (e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        console.log('[kvartiry-filter] Кнопка нажата (делегирование), предотвращаем перезагрузку');
        self.filterProperties();
        return false;
      });
      
      // Дополнительная защита: предотвращаем отправку формы при нажатии Enter в полях
      $('.kvartiry-filters input').on('keydown', function(e) {
        if (e.key === 'Enter' || e.keyCode === 13) {
          e.preventDefault();
          e.stopPropagation();
          self.filterProperties();
          return false;
        }
      });
      
      // Защита на уровне формы - предотвращаем отправку формы любым способом
      $(".kvartiry-filters").on("submit", function (e) {
        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();
        console.log('[kvartiry-filter] Попытка отправки формы предотвращена');
        self.filterProperties();
        return false;
      });

      // Сброс фильтров - перезагрузка страницы без GET параметров
      $(".kvartiry-filters .filtr-btn-reset").on("click", function (e) {
        e.preventDefault();
        // Получаем базовый URL без параметров
        const baseUrl = window.location.protocol + '//' + window.location.host + window.location.pathname;
        // Перезагружаем страницу без GET параметров
        window.location.href = baseUrl;
      });

      // Форматирование чисел
      $(
        "#kvartiry-price_min, #kvartiry-price_max, #kvartiry-area_min, #kvartiry-area_max"
      ).on("input", function () {
        let value = $(this).val().replace(/\s/g, "");
        if (value) {
          value = parseInt(value).toLocaleString("ru-RU");
          $(this).val(value);
        }
      });
    },

    getFormData: function () {
      return {
        property_type: $("#kvartiry-property_type").val() || "",
        rooms: $("#kvartiry-rooms").val() || "",
        finishing: $("#kvartiry-finishing").val() || "",
        area_min: ($("#kvartiry-area_min").val() || "").replace(/\s/g, ""),
        area_max: ($("#kvartiry-area_max").val() || "").replace(/\s/g, ""),
        price_min: ($("#kvartiry-price_min").val() || "").replace(/\s/g, ""),
        price_max: ($("#kvartiry-price_max").val() || "").replace(/\s/g, ""),
        search: $("#kvartiry-search").val() || "",
      };
    },

    updateCountDebounced: function () {
      const self = this;
      if (self.updateCountTimeout) {
        clearTimeout(self.updateCountTimeout);
      }
      self.updateCountTimeout = setTimeout(function() {
        self.updateCount();
      }, 500);
    },
    
    updateCount: function () {
      if (typeof kvartiryFilter === "undefined") {
        return;
      }

      const formData = this.getFormData();
      formData.action = "nedv_kvartiry_count_properties";
      formData.nonce = kvartiryFilter.nonce;

      $.post(
        kvartiryFilter.ajax_url,
        formData,
        function (response) {
          if (response.success) {
            const total = response.data.count;
            const declension = KvartiryFilter.getDeclension(total);
            $(".kvartiry-filters .filtr-btn-view").text(
              `Показать ${total} ${declension}`
            );
          }
        },
        "json"
      ).fail(function() {
        console.warn('[kvartiry-filter] Ошибка при обновлении счетчика');
      });
    },
    
    /**
     * Применяет параметры из URL к фильтру
     */
    applyUrlParams: function () {
      const urlParams = new URLSearchParams(window.location.search);
      const self = this;
      
      console.log('[kvartiry-filter] Применение параметров URL');
      
      // Применяем property_type
      const propertyType = urlParams.get('property_type');
      if (propertyType) {
        const $select = $('#kvartiry-property_type');
        if ($select.length) {
          // Устанавливаем флаг, чтобы не вызывать AJAX при программной установке
          if (window.NedvFilterKvartiry) {
            window.NedvFilterKvartiry.isUpdatingFromProgrammatic = true;
          }
          $select.val(propertyType);
          const $wrapper = $select.parent('.custom-select-wrapper');
          const $customSelect = $wrapper.find('.custom-select');
          const $trigger = $customSelect.find('.custom-select__trigger');
          const $options = $customSelect.find('.custom-options');
          const $selectedOption = $options.find('.custom-option[data-value="' + propertyType + '"]');
          if ($selectedOption.length) {
            const text = $selectedOption.text().trim();
            $trigger.text(text);
            $options.find('.custom-option').removeClass('selected');
            $selectedOption.addClass('selected');
            console.log('[kvartiry-filter] Применен property_type:', propertyType);
          }
        }
      }
      
      // Применяем rooms
      const rooms = urlParams.get('rooms');
      if (rooms) {
        const $select = $('#kvartiry-rooms');
        if ($select.length) {
          // Устанавливаем флаг, чтобы не вызывать AJAX при программной установке
          if (window.NedvFilterKvartiry) {
            window.NedvFilterKvartiry.isUpdatingFromProgrammatic = true;
          }
          
          // Для множественного селекта нужно передавать массив
          // Обрабатываем rooms как строку с запятыми или как одно значение
          var roomsArray = [];
          if (rooms.includes(',')) {
            roomsArray = rooms.split(',').map(function(r) { return r.trim(); });
          } else {
            roomsArray = [rooms];
          }
          
          console.log('[kvartiry-filter] Устанавливаем rooms как массив:', roomsArray);
          
          // Устанавливаем значения в select
          $select.val(roomsArray);
          
          // Проверяем, что значения установлены
          const currentValues = $select.val();
          console.log('[kvartiry-filter] Значения установлены, проверяем:', currentValues);
          console.log('[kvartiry-filter] Тип значений:', Array.isArray(currentValues) ? 'Array' : typeof currentValues);
          
          // Также устанавливаем selected на опциях напрямую
          $select.find('option').each(function() {
            const $option = $(this);
            const optionValue = $option.val();
            if (roomsArray.indexOf(optionValue) !== -1 || roomsArray.indexOf(String(optionValue)) !== -1) {
              $option.prop('selected', true);
              console.log('[kvartiry-filter] Опция выбрана:', optionValue);
            } else {
              $option.prop('selected', false);
            }
          });
          
          // Проверяем еще раз после установки selected
          const valuesAfterSelect = $select.val();
          console.log('[kvartiry-filter] Значения после установки selected:', valuesAfterSelect);
          
          // Для множественного выбора обновляем кастомный селект
          const $wrapper = $select.parent('.custom-select-wrapper');
          const isMultiple = $select.prop('multiple') || $wrapper.hasClass('custom-select-multiple');
          
          if (isMultiple) {
            // Для множественного выбора обновляем через updateCustomSelectAfterPopulate
            console.log('[kvartiry-filter] Множественный выбор, обновляем кастомный селект');
            // Небольшая задержка, чтобы убедиться, что значения установлены
            setTimeout(() => {
              if (window.NedvCustomSelectKvartiry && window.NedvCustomSelectKvartiry.updateCustomSelect) {
                console.log('[kvartiry-filter] Вызываем updateCustomSelect для rooms');
                window.NedvCustomSelectKvartiry.updateCustomSelect($select);
              }
            }, 50);
          } else {
            // Только для обычного селекта обновляем триггер вручную
            const $customSelect = $wrapper.find('.custom-select');
            const $trigger = $customSelect.find('.custom-select__trigger');
            const $options = $customSelect.find('.custom-options');
            const $selectedOption = $options.find('.custom-option[data-value="' + rooms + '"]');
            if ($selectedOption.length) {
              const text = $selectedOption.text().trim();
              $trigger.text(text);
              $options.find('.custom-option').removeClass('selected');
              $selectedOption.addClass('selected');
            }
          }
          
          console.log('[kvartiry-filter] Применен rooms:', rooms, 'как массив:', roomsArray);
        }
      }
      
      // Применяем finishing
      const finishing = urlParams.get('finishing');
      if (finishing) {
        const $select = $('#kvartiry-finishing');
        if ($select.length) {
          // Устанавливаем флаг, чтобы не вызывать AJAX при программной установке
          if (window.NedvFilterKvartiry) {
            window.NedvFilterKvartiry.isUpdatingFromProgrammatic = true;
          }
          $select.val(finishing);
          const $wrapper = $select.parent('.custom-select-wrapper');
          const $customSelect = $wrapper.find('.custom-select');
          const $trigger = $customSelect.find('.custom-select__trigger');
          const $options = $customSelect.find('.custom-options');
          const $selectedOption = $options.find('.custom-option[data-value="' + finishing + '"]');
          if ($selectedOption.length) {
            const text = $selectedOption.text().trim();
            $trigger.text(text);
            $options.find('.custom-option').removeClass('selected');
            $selectedOption.addClass('selected');
            console.log('[kvartiry-filter] Применен finishing:', finishing);
          }
        }
      }
      
      // Применяем area_min и area_max
      const areaMin = urlParams.get('area_min');
      if (areaMin) {
        const $input = $('#kvartiry-area_min');
        if ($input.length) {
          $input.val(areaMin);
          console.log('[kvartiry-filter] Применен area_min:', areaMin);
        }
      }
      
      const areaMax = urlParams.get('area_max');
      if (areaMax) {
        const $input = $('#kvartiry-area_max');
        if ($input.length) {
          $input.val(areaMax);
          console.log('[kvartiry-filter] Применен area_max:', areaMax);
        }
      }
      
      // Применяем price_min и price_max
      const priceMin = urlParams.get('price_min');
      if (priceMin) {
        const $input = $('#kvartiry-price_min');
        if ($input.length) {
          $input.val(priceMin);
          console.log('[kvartiry-filter] Применен price_min:', priceMin);
        }
      }
      
      const priceMax = urlParams.get('price_max');
      if (priceMax) {
        const $input = $('#kvartiry-price_max');
        if ($input.length) {
          $input.val(priceMax);
          console.log('[kvartiry-filter] Применен price_max:', priceMax);
        }
      }
      
      // Применяем search
      const search = urlParams.get('search');
      if (search) {
        const $input = $('#kvartiry-search');
        if ($input.length) {
          // Устанавливаем флаг, чтобы не вызывать AJAX при программной установке
          if (window.NedvFilterKvartiry) {
            window.NedvFilterKvartiry.isUpdatingFromProgrammatic = true;
          }
          $input.val(search);
          console.log('[kvartiry-filter] Применен search:', search);
        }
      }
      
      // Обновляем кастомные селекты после применения всех параметров
      setTimeout(() => {
        // Обновляем кастомные селекты, чтобы отобразить выбранные значения
        if (window.NedvCustomSelectKvartiry && window.NedvCustomSelectKvartiry.updateAllCustomSelects) {
          console.log('[kvartiry-filter] Обновляем кастомные селекты после применения параметров URL');
          window.NedvCustomSelectKvartiry.updateAllCustomSelects();
        }
        
        // Сбрасываем флаг после применения всех параметров
        if (window.NedvFilterKvartiry) {
          console.log('[kvartiry-filter] Сбрасываем флаг isUpdatingFromProgrammatic после применения параметров URL');
          window.NedvFilterKvartiry.isUpdatingFromProgrammatic = false;
        }
      }, 500);
    },

    filterProperties: function () {
      if (typeof kvartiryFilter === "undefined") {
        console.error("kvartiryFilter не определен");
        return;
      }

      const formData = this.getFormData();
      formData.action = "nedv_kvartiry_filter_properties";
      formData.nonce = kvartiryFilter.nonce;
      formData.per_page = 12;
      formData.page = 1;

      const $resultsContainer = $(".offers-row, .apartment-row");
      if (!$resultsContainer.length) {
        console.error("Контейнер результатов не найден");
        return;
      }

      $resultsContainer.addClass("loading");

      $.post(
        kvartiryFilter.ajax_url,
        formData,
        function (response) {
          $resultsContainer.removeClass("loading");

          if (response.success) {
            if (response.data && response.data.html !== undefined) {
              $resultsContainer.html(
                response.data.html ||
                  '<div class="no-content"><p>По заданным критериям ничего не найдено.</p></div>'
              );

              // Инициализируем Swiper для новых карточек
              setTimeout(function () {
                KvartiryFilter.initSwipers();
              }, 100);

              // Обновляем URL без перезагрузки страницы
              KvartiryFilter.updateURL(formData);
            } else {
              $resultsContainer.html(
                '<div class="no-content"><p>Ошибка загрузки результатов.</p></div>'
              );
            }

            if (response.data && response.data.total !== undefined) {
              const total = response.data.total;
              const declension = KvartiryFilter.getDeclension(total);
              $(".kvartiry-filters .filtr-btn-view").text(
                `Показать ${total} ${declension}`
              );
            }
          } else {
            console.error("Ошибка в ответе:", response.data);
          }
        },
        "json"
      ).fail(function (xhr, status, error) {
        console.error("Ошибка AJAX запроса:", status, error, xhr);
        $resultsContainer.removeClass("loading");
      });
    },

    initSwipers: function () {
      // Уничтожаем все существующие экземпляры Swiper
      $(".offers-row .offerSwiper, .apartment-row .offerSwiper").each(
        function () {
          if (this.swiper) {
            this.swiper.destroy(true, true);
          }
        }
      );
      $(".offers-row .offerSwiper2, .apartment-row .offerSwiper2").each(
        function () {
          if (this.swiper) {
            this.swiper.destroy(true, true);
          }
        }
      );

      // Инициализация Swiper для карточек недвижимости
      $(".offers-row .offer-item, .apartment-row .offer-item").each(function (
        index
      ) {
        const $item = $(this);
        const $mainSwiperContainer = $item.find(".offerSwiper");
        const $thumbsSwiperContainer = $item.find(".offerSwiper2");

        if (
          $mainSwiperContainer.length === 0 ||
          $thumbsSwiperContainer.length === 0
        ) {
          return;
        }

        const uniqueId = `offer-${index}`;
        $mainSwiperContainer.attr("id", `offerSwiper-${uniqueId}`);
        $thumbsSwiperContainer.attr("id", `offerSwiper2-${uniqueId}`);

        const mainSwiperSelector = `#offerSwiper-${uniqueId}`;
        const thumbsSwiperSelector = `#offerSwiper2-${uniqueId}`;

        // Инициализация Swiper для миниатюр
        const thumbsSwiper = new Swiper(thumbsSwiperSelector, {
          loop: false,
          spaceBetween: 8,
          slidesPerView: 4,
          freeMode: true,
          watchSlidesProgress: true,
          observer: true,
          observeParents: true,
          breakpoints: {
            1200: { slidesPerView: 4, spaceBetween: 8 },
            992: { slidesPerView: 3, spaceBetween: 8 },
            768: { slidesPerView: 3, spaceBetween: 8 },
            576: { slidesPerView: 2, spaceBetween: 8 },
            0: { slidesPerView: 2, spaceBetween: 8 },
          },
        });

        // Инициализация основного Swiper
        new Swiper(mainSwiperSelector, {
          slidesPerView: 1,
          spaceBetween: 0,
          loop: true,
          pagination: {
            el: $mainSwiperContainer.find(".swiper-pagination")[0],
            clickable: true,
            type: "fraction",
          },
          navigation: {
            nextEl: $mainSwiperContainer.find(".swiper-button-next")[0],
            prevEl: $mainSwiperContainer.find(".swiper-button-prev")[0],
          },
          thumbs: {
            swiper: thumbsSwiper,
          },
          observer: true,
          observeParents: true,
        });
      });
    },

    updateURL: function (formData) {
      const url = new URL(window.location.href);

      Object.keys(formData).forEach((key) => {
        if (
          key !== "action" &&
          key !== "nonce" &&
          key !== "per_page" &&
          key !== "page"
        ) {
          if (formData[key]) {
            url.searchParams.set(key, formData[key]);
          } else {
            url.searchParams.delete(key);
          }
        }
      });

      window.history.pushState({}, "", url.toString());
    },

    getDeclension: function (count) {
      const cases = [2, 0, 1, 1, 1, 2];
      const titles = ["предложение", "предложения", "предложений"];
      return titles[
        count % 100 > 4 && count % 100 < 20 ? 2 : cases[Math.min(count % 10, 5)]
      ];
    },
  };

  // Ранняя защита: устанавливаем обработчики до полной инициализации
  // Это гарантирует, что форма не будет отправлена даже если другие скрипты загружаются позже
  $(document).ready(function() {
    // Убеждаемся, что кнопка имеет правильный тип
    $(".kvartiry-filters .filtr-btn-view").each(function() {
      const $btn = $(this);
      $btn.attr("type", "button");
      // Убираем любые атрибуты, которые могут вызвать отправку формы
      $btn.removeAttr("form");
      $btn.removeAttr("formaction");
    });
    
    // Ранний обработчик на случай, если другие скрипты пытаются перехватить событие
    // Используем capture phase для перехвата события до того, как оно достигнет цели
    document.addEventListener("click", function(e) {
      const target = e.target;
      if (target && target.classList && target.classList.contains("filtr-btn-view")) {
        const $target = $(target);
        if ($target.closest(".kvartiry-filters").length) {
          e.preventDefault();
          e.stopPropagation();
          e.stopImmediatePropagation();
          console.log('[kvartiry-filter] Capture phase обработчик: предотвращена перезагрузка');
          // Вызываем filterProperties если он доступен
          if (typeof KvartiryFilter !== 'undefined' && KvartiryFilter.filterProperties) {
            KvartiryFilter.filterProperties();
          }
          return false;
        }
      }
    }, true); // true = capture phase
    
    // Также добавляем обычный обработчик для совместимости
    $(document).on("click.kvartiry-filter-early", ".kvartiry-filters .filtr-btn-view", function(e) {
      e.preventDefault();
      e.stopPropagation();
      e.stopImmediatePropagation();
      console.log('[kvartiry-filter] Ранний обработчик: предотвращена перезагрузка');
      if (typeof KvartiryFilter !== 'undefined' && KvartiryFilter.filterProperties) {
        KvartiryFilter.filterProperties();
      }
      return false;
    });
  });
  
  // Инициализация
  KvartiryFilter.init();
});
