document.addEventListener("DOMContentLoaded", function() {
    const closeButtons = document.querySelectorAll('.close-modal');

    function openModal(modalId) {
        const modal = document.querySelector(modalId);
        if (modal) {
            modal.classList.remove('hidden');
            document.body.classList.add('lock');
        }
    }

    function closeModal(modal) {
        if (modal) {
            modal.classList.add('hidden');
            document.body.classList.remove('lock');
        }
    }

    function closeAllModals() {
        document.querySelectorAll('.modal:not(.hidden)').forEach(modal => {
            closeModal(modal);
        });
    }

    // Используем делегирование событий для открытия модального окна
    document.body.addEventListener('click', function(event) {
        const button = event.target.closest('.btn-modal');
        if (button) {
            const modalId = button.getAttribute('data-modal');
            const title = button.getAttribute('data-title');
            const modal = document.querySelector(modalId);
            if (modal) {
                modal.classList.remove('hidden');
                document.body.classList.add('lock'); // Добавляем класс lock к body
                const modalTitle = modal.querySelector('.modal-title');
                if (title && modalTitle) {
                    modalTitle.textContent = title;
                }
            }
        }
    });

    // Открытие модального окна
    document.body.addEventListener('click', function(event) {
        const button = event.target.closest('.btn-modal');
        if (button) {
            event.preventDefault();
            const modalId = button.getAttribute('data-modal');
            closeAllModals(); // Закрываем все открытые модальные окна
            openModal(modalId);
        }
    });

    // Закрытие модального окна
    closeButtons.forEach(button => {
        button.addEventListener('click', function() {
            const modal = this.closest('.modal');
            closeModal(modal);
        });
    });

    // Закрытие модального окна при клике вне его
    window.addEventListener('click', function(event) {
        if (event.target.classList.contains('modal') && !event.target.classList.contains('hidden')) {
            closeModal(event.target);
        }
    });
});