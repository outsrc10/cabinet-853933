/**
 * Прогрессивное улучшение: страница полностью работает без JS.
 * Здесь только мелочи удобства.
 */
(function () {
    'use strict';

    // Тень у «липкой» шапки при прокрутке
    var topbar = document.querySelector('.topbar');
    if (topbar) {
        var onScroll = function () {
            topbar.classList.toggle('is-scrolled', window.scrollY > 4);
        };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    // Панель демо-состояний: закрытие по Esc и по клику вне панели
    var demo = document.getElementById('demo-panel');
    if (demo) {
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && demo.open) {
                demo.open = false;
            }
        });

        document.addEventListener('click', function (event) {
            if (demo.open && !demo.contains(event.target)) {
                demo.open = false;
            }
        });

        // Открыть панель сразу, если в адресе есть ?demo=1
        if (/[?&]demo=1\b/.test(window.location.search)) {
            demo.open = true;
        }

        // После переключения состояния прокручиваем страницу к шапке заявки,
        // чтобы сразу был виден новый статус.
        if (demo.dataset.stateChanged === '1') {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }
})();
