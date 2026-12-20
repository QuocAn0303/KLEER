(() => {
    'use strict';

    const root = document.querySelector('.kleer-auth');
    if (!root) return;

    /* ---------------------------------------------------------------------
     * Chuyển tab Đăng nhập / Tạo tài khoản
     * ------------------------------------------------------------------- */
    const tabButtons = Array.from(root.querySelectorAll('[data-auth-tab]'));
    const panels = Array.from(root.querySelectorAll('[data-auth-panel]'));

    const setActiveTab = (name, focusPanel = false) => {
        const target = name === 'register' ? 'register' : 'login';

        root.querySelectorAll('[role="tab"][data-auth-tab]').forEach((tab) => {
            const active = tab.dataset.authTab === target;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
            tab.setAttribute('tabindex', active ? '0' : '-1');
        });

        panels.forEach((panel) => {
            const active = panel.dataset.authPanel === target;
            panel.hidden = !active;
        });

        try {
            const url = new URL(window.location.href);
            if (target === 'register') {
                url.searchParams.set('tab', 'register');
            } else {
                url.searchParams.delete('tab');
            }
            url.searchParams.delete('state');
            url.searchParams.delete('auth_error');
            url.searchParams.delete('auth_notice');
            window.history.replaceState({}, '', url.toString());
        } catch (error) {
            // URL API không khả dụng: bỏ qua, tab vẫn hoạt động.
        }

        if (focusPanel) {
            const panel = panels.find((item) => item.dataset.authPanel === target && !item.hidden);
            const firstField = panel?.querySelector('input:not([type="hidden"]), button, a');
            if (firstField) firstField.focus({ preventScroll: true });
        }
    };

    tabButtons.forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            const inPanel = Boolean(button.closest('[data-auth-panel]'));
            setActiveTab(button.dataset.authTab || 'login', inPanel);
        });
    });

    // Hỗ trợ phím mũi tên trên thanh tab.
    const tabList = root.querySelector('[role="tablist"]');
    if (tabList) {
        tabList.addEventListener('keydown', (event) => {
            if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
            const tabs = Array.from(tabList.querySelectorAll('[role="tab"]'));
            if (tabs.length < 2) return;
            const currentIndex = tabs.findIndex((tab) => tab.getAttribute('aria-selected') === 'true');
            const nextIndex = event.key === 'ArrowRight'
                ? (currentIndex + 1) % tabs.length
                : (currentIndex - 1 + tabs.length) % tabs.length;
            event.preventDefault();
            tabs[nextIndex].click();
            tabs[nextIndex].focus();
        });
    }

    /* ---------------------------------------------------------------------
     * Hiện / ẩn mật khẩu
     * ------------------------------------------------------------------- */
    root.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.passwordToggle || '');
            if (!input) return;

            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            button.textContent = showing ? 'Hiện' : 'Ẩn';
            button.setAttribute('aria-pressed', showing ? 'false' : 'true');
            button.setAttribute('aria-label', showing ? 'Hiện mật khẩu' : 'Ẩn mật khẩu');
            input.focus({ preventScroll: true });
        });
    });

    /* ---------------------------------------------------------------------
     * Gợi ý loại tài khoản khi đăng ký (Email/Gmail hay số điện thoại)
     * ------------------------------------------------------------------- */
    const identifierInput = root.querySelector('[data-identifier-input]');
    const identifierHint = root.querySelector('[data-identifier-hint]');
    if (identifierInput && identifierHint) {
        const defaultHint = identifierHint.textContent || '';
        const updateIdentifierHint = () => {
            const value = identifierInput.value.trim();
            identifierHint.classList.remove('is-email', 'is-phone');

            if (value === '') {
                identifierHint.textContent = defaultHint;
                return;
            }

            if (value.includes('@')) {
                identifierHint.textContent = 'Bạn sẽ tạo tài khoản và đăng nhập bằng địa chỉ email/Gmail này.';
                identifierHint.classList.add('is-email');
                return;
            }

            if (/^[+\d\s.\-()]+$/.test(value)) {
                identifierHint.textContent = 'Bạn sẽ tạo tài khoản và đăng nhập bằng số điện thoại này. Hãy ghi nhớ mật khẩu đã đặt.';
                identifierHint.classList.add('is-phone');
                return;
            }

            identifierHint.textContent = 'Nhập email/Gmail (có dấu @) hoặc số điện thoại Việt Nam hợp lệ.';
        };

        identifierInput.addEventListener('input', updateIdentifierHint);
        updateIdentifierHint();
    }

    /* ---------------------------------------------------------------------
     * Độ mạnh mật khẩu & kiểm tra xác nhận mật khẩu
     * ------------------------------------------------------------------- */
    const passwordInput = root.querySelector('[data-password-input]');
    const strengthBox = root.querySelector('[data-password-strength]');
    const strengthLabel = root.querySelector('[data-password-strength-label]');
    const confirmInput = root.querySelector('[data-password-confirm]');
    const matchMessage = root.querySelector('[data-password-match]');

    const updateStrength = () => {
        if (!passwordInput || !strengthBox || !strengthLabel) return;

        const value = passwordInput.value;
        if (value === '') {
            strengthBox.dataset.strengthLevel = '0';
            strengthLabel.textContent = 'Tối thiểu 8 ký tự.';
            return;
        }

        let score = 0;
        if (value.length >= 8) score++;
        if (/[a-z]/.test(value) && /[A-Z]/.test(value)) score++;
        if (/\d/.test(value) || /[^A-Za-z0-9]/.test(value)) score++;
        if (value.length >= 12) score++;

        const level = score <= 1 ? 1 : (score === 2 ? 2 : 3);
        const labels = {
            1: 'Độ mạnh: Yếu — nên thêm chữ hoa, số hoặc ký tự đặc biệt.',
            2: 'Độ mạnh: Trung bình.',
            3: 'Độ mạnh: Mạnh.',
        };
        strengthBox.dataset.strengthLevel = String(level);
        strengthLabel.textContent = labels[level];
    };

    const updateMatch = () => {
        if (!passwordInput || !confirmInput || !matchMessage) return;

        const hasValue = confirmInput.value !== '';
        const matches = passwordInput.value === confirmInput.value;
        const showError = hasValue && !matches;
        matchMessage.hidden = !showError;
        confirmInput.setCustomValidity(showError ? 'Mật khẩu xác nhận chưa khớp.' : '');
    };

    if (passwordInput) {
        passwordInput.addEventListener('input', () => {
            updateStrength();
            updateMatch();
        });
        updateStrength();
    }

    if (confirmInput) {
        confirmInput.addEventListener('input', updateMatch);
    }
})();
