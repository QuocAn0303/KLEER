/** Progressive storefront motion. Commerce and filtering stay in their own modules. */
(() => {
    'use strict';

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const header = document.getElementById('kleer-header');
    const menuToggle = header?.querySelector('.header__menu-toggle');
    const navigation = document.getElementById('kleer-navigation');
    const mobile = window.matchMedia('(max-width: 767px)');

    const scene = document.querySelector('.store-motion-scene');
    const motionToggle = scene?.querySelector('.store-motion-toggle');
    let userPaused = false;
    let sceneVisible = true;
    const syncScene = () => {
        if (!scene) return;
        const paused = userPaused || reducedMotion.matches;
        scene.classList.toggle('is-motion-active', !paused && sceneVisible && !document.hidden);
        if (motionToggle) {
            motionToggle.setAttribute('aria-pressed', String(paused));
            motionToggle.setAttribute('aria-label', paused ? 'Phát hoạt ảnh' : 'Tạm dừng hoạt ảnh');
            motionToggle.querySelector('.motion-toggle-label').textContent = reducedMotion.matches ? 'Giảm chuyển động' : (paused ? 'Phát hoạt ảnh' : 'Tạm dừng');
            motionToggle.disabled = reducedMotion.matches;
        }
    };
    if (scene && motionToggle) {
        motionToggle.hidden = false;
        motionToggle.addEventListener('click', () => {
            userPaused = !userPaused;
            syncScene();
        });
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(([entry]) => {
                sceneVisible = entry.isIntersecting;
                syncScene();
            }).observe(scene);
        }
        document.addEventListener('visibilitychange', syncScene);
        reducedMotion.addEventListener('change', syncScene);
        syncScene();
    }

    // Give the shared skip link a stable destination on the existing page templates.
    const main = document.querySelector('main');
    if (main && !main.id) main.id = 'kleer-main';

    if (header && menuToggle && navigation) {
        menuToggle.hidden = false;
        const setMenu = (open, restoreFocus = false) => {
            header.classList.toggle('header--menu-open', open);
            menuToggle.setAttribute('aria-expanded', String(open));
            menuToggle.setAttribute('aria-label', open ? 'Đóng menu điều hướng' : 'Mở menu điều hướng');
            if (restoreFocus) menuToggle.focus();
        };
        menuToggle.addEventListener('click', () => {
            setMenu(menuToggle.getAttribute('aria-expanded') !== 'true');
        });
        navigation.addEventListener('click', (event) => {
            if (event.target.closest('a')) setMenu(false);
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && menuToggle.getAttribute('aria-expanded') === 'true') setMenu(false, true);
        });
        document.addEventListener('click', (event) => {
            if (!header.contains(event.target)) setMenu(false);
        });
        header.addEventListener('focusout', (event) => {
            if (!header.contains(event.relatedTarget)) setMenu(false);
        });
        mobile.addEventListener('change', () => setMenu(false));
    }

    // Reveal once, with small staggered entrances for the individual cards.
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-revealed');
                observer.unobserve(entry.target);
            });
        }, { threshold: 0, rootMargin: '0px 0px -32px 0px' });
        document.querySelectorAll('[data-reveal]').forEach((element) => {
            if (reducedMotion.matches) return;
            element.classList.add('reveal-ready');
            observer.observe(element);
        });
        const itemObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const element = entry.target;
                element.classList.add(element.matches('.store-title-line') ? 'motion-heading-enter' : 'motion-enter');
                itemObserver.unobserve(element);
            });
        }, { threshold: .08, rootMargin: '0px 0px -20px 0px' });
        const refresh = (root = document) => {
            if (reducedMotion.matches) return;
            root.querySelectorAll('.store-title-line, .routine-chapter, #shelf-scroller > *, .store-service, .bento-grid > .product-card, .shop-product-grid > .product-card').forEach((element, index) => {
                if (element.dataset.motionObserved) return;
                element.dataset.motionObserved = 'true';
                element.style.setProperty('--motion-delay', `${(index % 4) * 80}ms`);
                itemObserver.observe(element);
            });
        };
        window.KleerMotion = {
            refresh,
            release: (root) => root.querySelectorAll('[data-motion-observed]').forEach((element) => itemObserver.unobserve(element)),
        };
        refresh();
        reducedMotion.addEventListener('change', () => {
            if (!reducedMotion.matches) return;
            document.querySelectorAll('.reveal-ready').forEach((element) => element.classList.add('is-revealed'));
            observer.disconnect();
            itemObserver.disconnect();
        });
        // Keyboard focus must never land on a still-transparent section.
        document.addEventListener('focusin', (event) => {
            const section = event.target.closest('[data-reveal]');
            if (section) section.classList.add('is-revealed');
        });
    }
})();
