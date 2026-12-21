/**
 * KLEER Quiz SPA Engine — 6 câu v4
 * Path: wp-content/themes/kleer-theme/assets/js/quiz.js
 *
 * Layer: Frontend Presentation / REST API Integration
 * Contract: POST /wp-json/kleer/v1/skin-quiz?version=v4[&tier=budget|balanced|premium]
 *           questions q1..q6, option codes 1A..6C (khớp QuizQuestions::getV4Questions()).
 */
(function () {
    'use strict';

    const QUESTIONS = [
        {
            id: 'q1',
            title: 'Sau khi rửa mặt, khoảng 30 phút không bôi gì, da bạn cảm thấy thế nào?',
            options: [
                ['1A', 'Căng, khô, có thể bong tróc'],
                ['1B', 'Thoải mái, không căng cũng không bóng'],
                ['1C', 'Bóng dầu khắp mặt'],
                ['1D', 'Bóng ở trán–mũi–cằm, hai má bình thường hoặc hơi khô'],
                ['1E', 'Châm chích, đỏ hoặc ngứa'],
            ],
        },
        {
            id: 'q2',
            title: 'Cuối ngày, vùng chữ T (trán, mũi, cằm) và hai má của bạn trông thế nào?',
            options: [
                ['2A', 'Cả mặt bóng dầu, lỗ chân lông to rõ'],
                ['2B', 'Chữ T bóng, hai má bình thường hoặc khô'],
                ['2C', 'Cả mặt mịn, không bóng, không khô'],
                ['2D', 'Xỉn, khô ráp, có vảy nhỏ'],
                ['2E', 'Hay ửng đỏ, nóng rát dù không làm gì'],
            ],
        },
        {
            id: 'q3',
            title: 'Khi đổi sản phẩm, đổi thời tiết hoặc thử hoạt chất mới (BHA, vitamin C…), da bạn phản ứng thế nào?',
            options: [
                ['3A', 'Rất hay đỏ, ngứa, rát'],
                ['3B', 'Thỉnh thoảng hơi đỏ hoặc châm chích nhẹ'],
                ['3C', 'Hiếm khi có phản ứng'],
                ['3D', 'Gần như không bao giờ có phản ứng'],
            ],
        },
        {
            id: 'q4',
            title: 'Điều bạn muốn cải thiện nhất ở làn da hiện tại là gì?',
            options: [
                ['4A', 'Mụn, mụn ẩn, mụn viêm'],
                ['4B', 'Thâm mụn, nám, da không đều màu'],
                ['4C', 'Nếp nhăn, da kém đàn hồi'],
                ['4D', 'Lỗ chân lông to, da xỉn, sần sùi'],
                ['4E', 'Không có vấn đề nổi bật, chỉ muốn duy trì da khỏe'],
            ],
        },
        {
            id: 'q5',
            title: 'Bạn muốn routine gồm bao nhiêu sản phẩm?',
            options: [
                ['5A', 'Nhanh gọn (2 sản phẩm)'],
                ['5B', 'Cơ bản (3 sản phẩm)'],
                ['5C', 'Tiêu chuẩn (4 sản phẩm)'],
                ['5D', 'Chi tiết (5 sản phẩm)'],
                ['5E', 'Đầy đủ (6 sản phẩm)'],
            ],
        },
        {
            id: 'q6',
            title: 'Hằng ngày bạn có trang điểm hoặc dùng kem chống nắng không?',
            options: [
                ['6A', 'Có, tôi trang điểm hằng ngày hoặc thường xuyên'],
                ['6B', 'Không trang điểm, nhưng có dùng kem chống nắng'],
                ['6C', 'Không trang điểm và không dùng kem chống nắng'],
            ],
        },
    ];

    const STEP_NAMES = {
        makeup_remover: 'Tẩy trang',
        cleanser: 'Làm sạch',
        toner: 'Toner',
        serum: 'Serum',
        treatment: 'Đặc trị',
        moisturizer: 'Dưỡng ẩm',
        sunscreen: 'Chống nắng',
    };

    const TIERS = [
        { key: null, label: 'Tất cả', hint: 'Mọi mức giá' },
        { key: 'budget', label: 'Tiết kiệm', hint: 'Đến 150.000đ' },
        { key: 'balanced', label: 'Cân bằng', hint: '150.000đ – 350.000đ' },
        { key: 'premium', label: 'Cao cấp', hint: 'Trên 350.000đ' },
    ];

    const LETTERS = ['A', 'B', 'C', 'D', 'E'];
    const SKIN_SLUG_BY_TYPE = {
        oily: 'da-dau',
        dry: 'da-kho',
        combination: 'da-hon-hop',
        normal: '',
        sensitive: 'da-nhay-cam',
    };

    const SAFE_DISCLAIMER = 'Gợi ý được cá nhân hóa theo câu trả lời của bạn và chỉ mang tính tham khảo, không thay thế tư vấn của bác sĩ da liễu. Hãy thử sản phẩm trên một vùng da nhỏ trước khi dùng cho toàn mặt.';
    const INTERNAL_DISCLAIMER_PATTERN = /(bản nháp|phê duyệt|\bpo\b|draft|approval)/i;

    const escapeHtml = (value) => {
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(value === null || value === undefined ? '' : value)
            .replace(/[&<>"']/g, (character) => map[character]);
    };

    const decoder = document.createElement('textarea');
    const decodeEntities = (value) => {
        decoder.innerHTML = String(value === null || value === undefined ? '' : value);
        return decoder.value;
    };

    const formatMoney = (value) => `${Math.round(Number(value) || 0).toLocaleString('vi-VN')}đ`;

    const safeHex = (value, fallback) => {
        const text = String(value || '').trim();
        return /^#[0-9a-f]{3,8}$/i.test(text) ? text : fallback;
    };

    const sanitizeDisclaimer = (value) => {
        const text = decodeEntities(value || '').trim();
        if (!text || INTERNAL_DISCLAIMER_PATTERN.test(text)) {
            return SAFE_DISCLAIMER;
        }
        return text;
    };

    const LEAF_PATH = 'M20.5 3.5C20.5 3.5 13.5 3.5 8.5 8.5C3.5 13.5 2.5 21.5 2.5 21.5C2.5 21.5 10.5 20.5 15.5 15.5C20.5 10.5 20.5 3.5 20.5 3.5Z';
    const LEAF_STEM = 'M2.5 21.5L11.5 12.5';

    /**
     * Cụm lá trắng bất đối xứng: trái nhỏ (24–58px), phải lớn (92–205px).
     */
    function buildAsymmetricWhiteLeavesHTML() {
        const left = [
            [3, 24, 12, -14, 5.4, 0.2], [6, 34, 26, 8, 6.1, 0.8], [9, 30, 44, -6, 5.8, 1.4],
            [12, 48, 62, 12, 6.6, 0.4], [14, 40, 78, -10, 5.2, 1.1], [16, 58, 34, 6, 6.9, 0.6],
            [5, 26, 88, 18, 5.6, 1.6],
        ];
        const right = [
            [-1, 118, 6, 16, 7.4, 0.3], [3, 176, 30, -8, 8.2, 1.2], [7, 132, 52, 10, 6.8, 0.7],
            [11, 205, 20, -12, 9.1, 0.2], [14, 150, 66, 14, 7.7, 1.5], [15, 92, 82, -6, 6.2, 0.9],
        ];

        const leaf = (size, side, offset, top, rotation, duration, delay) => `
            <svg class="kleer-white-leaf kleer-white-leaf--animated"
                style="width:${size}px;height:${size}px;${side}:${offset}%;top:${top}%;--leaf-rot:${rotation}deg;--leaf-dur:${duration}s;--leaf-delay:${delay}s"
                viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="${LEAF_PATH}" stroke="#ffffff" stroke-width="2" stroke-linejoin="round"/>
                <path d="${LEAF_STEM}" stroke="#ffffff" stroke-width="2" stroke-linecap="round"/>
            </svg>`;

        return [
            ...left.map((item) => leaf(item[1], 'left', item[0], item[2], item[3], item[4], item[5])),
            ...right.map((item) => leaf(item[1], 'right', item[0], item[2], item[3], item[4], item[5])),
        ].join('');
    }

    class KleerQuiz {
        constructor(root) {
            this.root = root;
            this.stage = document.getElementById('quiz-stage');
            this.result = document.getElementById('quiz-result');
            this.progressFill = document.getElementById('quiz-progress-fill');
            this.progressTrack = document.getElementById('quiz-progress-track');
            this.stepCount = document.getElementById('quiz-step-count');
            this.noteEl = document.getElementById('quiz-note');
            this.consent = document.getElementById('quiz-policy-consent');
            this.leadBox = document.getElementById('quiz-lead-capture');
            this.leadNameInput = document.getElementById('quiz-lead-name');
            this.leadPhoneInput = document.getElementById('quiz-lead-phone');
            this.leadEmailInput = document.getElementById('quiz-lead-email');
            this.leaves = document.getElementById('quiz-leaves');

            this.index = 0;
            this.answers = {};
            this.isTransitioning = false;
            this.isSubmitting = false;
            this.isTierLoading = false;
            this.selectedTier = null;
            this.currentData = null;

            this.cfg = window.kleerAjax || {};
        }

        init() {
            if (!this.stage) {
                return;
            }

            if (this.leaves) {
                this.leaves.innerHTML = buildAsymmetricWhiteLeavesHTML();
            }

            this.renderQuestion(0);

            if (this.consent) {
                this.consent.addEventListener('change', () => {
                    if (this.consent.checked) {
                        this.setNote('');
                    }
                });
            }
        }

        buildEndpoint(tier = null) {
            const base = this.cfg.rest_url || '/wp-json/kleer/v1/';

            try {
                const url = new URL(`${String(base).replace(/\/+$/, '')}/skin-quiz`, window.location.origin);
                url.searchParams.set('version', 'v4');
                if (tier) {
                    url.searchParams.set('tier', tier);
                }
                return url.toString();
            } catch (error) {
                return `/wp-json/kleer/v1/skin-quiz?version=v4${tier ? `&tier=${encodeURIComponent(tier)}` : ''}`;
            }
        }

        sessionId() {
            const key = 'kleer_quiz_session_id';

            try {
                const existing = window.localStorage.getItem(key);
                if (existing) {
                    return existing;
                }
            } catch (error) {
                // localStorage unavailable
            }

            const id = (window.crypto && typeof window.crypto.randomUUID === 'function')
                ? window.crypto.randomUUID()
                : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (character) => {
                    const random = Math.floor(Math.random() * 16);
                    const value = character === 'x' ? random : (random & 0x3) | 0x8;
                    return value.toString(16);
                });

            try {
                window.localStorage.setItem(key, id);
            } catch (error) {
                // ignore
            }

            return id;
        }

        setNote(message) {
            if (this.noteEl) {
                this.noteEl.textContent = message || '';
            }
        }

        updateProgress() {
            const percent = Math.round((this.index / QUESTIONS.length) * 100);

            if (this.progressFill) {
                this.progressFill.style.width = `${percent}%`;
            }

            if (this.progressTrack) {
                this.progressTrack.setAttribute('aria-valuenow', String(percent));
            }

            if (this.stepCount) {
                this.stepCount.textContent = `Câu ${Math.min(this.index + 1, QUESTIONS.length)}/${QUESTIONS.length}`;
            }
        }

        renderQuestion(index) {
            const question = QUESTIONS[index];
            if (!question) {
                return;
            }

            this.index = index;
            this.isTransitioning = false;
            this.updateProgress();

            this.stage.innerHTML = `
                <h3 class="quiz-question-title">${escapeHtml(question.title)}</h3>
                <div class="quiz-options-grid">
                    ${question.options.map(([value, label], optionIndex) => `
                        <button type="button" class="quiz-option-btn" data-value="${escapeHtml(value)}">
                            <span class="quiz-option-btn__badge">${LETTERS[optionIndex]}</span>
                            <span>${escapeHtml(label)}</span>
                        </button>
                    `).join('')}
                </div>
            `;

            this.stage.querySelectorAll('.quiz-option-btn').forEach((button) => {
                button.addEventListener('click', () => {
                    if (this.isTransitioning || this.isSubmitting) {
                        return;
                    }
                    this.selectOption(button, question);
                });
            });
        }

        selectOption(button, question) {
            this.isTransitioning = true;

            this.stage.querySelectorAll('.quiz-option-btn').forEach((item) => {
                item.classList.remove('selected');
            });

            button.classList.add('selected');

            const badge = button.querySelector('.quiz-option-btn__badge');
            if (badge) {
                badge.textContent = '✓';
            }

            this.answers[question.id] = button.getAttribute('data-value');

            window.setTimeout(() => {
                if (this.index < QUESTIONS.length - 1) {
                    this.advance(this.index + 1);
                    return;
                }
                this.finish();
            }, 190);
        }

        advance(nextIndex) {
            this.stage.classList.add('is-fading-out');

            window.setTimeout(() => {
                this.renderQuestion(nextIndex);
                this.stage.classList.add('is-fading-in-prep');

                window.requestAnimationFrame(() => {
                    window.requestAnimationFrame(() => {
                        this.stage.classList.remove('is-fading-out');
                        this.stage.classList.remove('is-fading-in-prep');
                        this.isTransitioning = false;
                    });
                });
            }, 310);
        }

        finish() {
            this.isTransitioning = false;
            if (this.progressFill) {
                this.progressFill.style.width = '100%';
            }
            if (this.progressTrack) {
                this.progressTrack.setAttribute('aria-valuenow', '100');
            }

            if (this.leadBox) {
                this.leadBox.hidden = false;
            }

            let submitButton = document.getElementById('quiz-submit-btn');
            if (!submitButton) {
                submitButton = document.createElement('button');
                submitButton.type = 'button';
                submitButton.id = 'quiz-submit-btn';
                submitButton.className = 'quiz-submit-btn';
                submitButton.textContent = 'XEM KẾT QUẢ PHÁC ĐỒ';
                submitButton.addEventListener('click', () => this.submit());
                this.stage.appendChild(submitButton);
            }

            if (this.consent && !this.consent.checked) {
                this.setNote('Vui lòng đồng ý với Chính sách bảo mật để nhận phác đồ da cá nhân hóa.');
            } else {
                this.setNote('Bạn có thể nhập thông tin nhận tư vấn (tùy chọn) và nhấn Xem kết quả phác đồ.');
            }
        }

        collectLeadPayload() {
            const fullName = this.leadNameInput ? this.leadNameInput.value.trim() : '';
            const rawPhone = this.leadPhoneInput ? this.leadPhoneInput.value.trim() : '';
            const email = this.leadEmailInput ? this.leadEmailInput.value.trim() : '';

            if (!fullName && !rawPhone && !email) {
                return { provided: false, lead: null };
            }

            if (!fullName) {
                return {
                    provided: true,
                    error: 'Vui lòng nhập Họ tên hoặc để trống cả 3 ô thông tin tư vấn.',
                    focusEl: this.leadNameInput,
                };
            }

            const normalizedPhone = rawPhone.replace(/[\s.\-()]+/g, '');
            if (!/^\+?[0-9]{8,15}$/.test(normalizedPhone)) {
                return {
                    provided: true,
                    error: 'Số điện thoại cần có 8–15 chữ số (hoặc để trống thông tin tư vấn).',
                    focusEl: this.leadPhoneInput,
                };
            }

            if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                return {
                    provided: true,
                    error: 'Địa chỉ email chưa đúng định dạng.',
                    focusEl: this.leadEmailInput,
                };
            }

            const lead = { full_name: fullName, phone: normalizedPhone };
            if (email) {
                lead.email = email;
            }
            return { provided: true, lead };
        }

        buildPayload(lead = null) {
            const payload = {
                session_id: this.sessionId(),
                consent: { policy_accepted: true, marketing_opt_in: false },
                context: {
                    locale: 'vi-VN',
                    device: window.innerWidth < 768 ? 'mobile' : (window.innerWidth < 1024 ? 'tablet' : 'desktop'),
                },
                answers: QUESTIONS.map((question) => ({
                    question_id: question.id,
                    answer: this.answers[question.id],
                })),
            };
            if (lead) {
                payload.lead = lead;
            }
            return payload;
        }

        async requestRoutine(tier, lead = null) {
            const payload = this.buildPayload(lead);
            const response = await fetch(this.buildEndpoint(tier), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': this.cfg.rest_nonce || '',
                    'X-KLEER-Session': payload.session_id,
                },
                body: JSON.stringify(payload),
            });

            const json = await response.json().catch(() => null);

            if (!response.ok) {
                const message = (json && (json.message || (json.data && json.data.message)))
                    || `Máy chủ trả về lỗi HTTP ${response.status}.`;
                throw new Error(message);
            }

            if (!json || json.status !== 'ok' || !json.data) {
                throw new Error('Dữ liệu phác đồ trả về không đúng định dạng.');
            }

            return json.data;
        }

        async submit() {
            if (this.isSubmitting) {
                return;
            }

            if (this.consent && !this.consent.checked) {
                this.setNote('Vui lòng đồng ý với Chính sách bảo mật để nhận phác đồ da cá nhân hóa.');
                this.consent.focus();
                return;
            }

            const leadResult = this.collectLeadPayload();
            if (leadResult.error) {
                this.setNote(leadResult.error);
                if (leadResult.focusEl) {
                    leadResult.focusEl.focus();
                }
                return;
            }

            this.isSubmitting = true;
            this.setNote('Đang phân tích câu trả lời và xây dựng phác đồ phù hợp...');

            const submitButton = document.getElementById('quiz-submit-btn');
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.textContent = 'ĐANG PHÂN TÍCH...';
            }

            try {
                const data = await this.requestRoutine(this.selectedTier, leadResult.lead);
                this.renderResult(data, this.selectedTier, { scroll: true });
            } catch (error) {
                console.error('[KLEER] quiz submission failed:', error);
                this.setNote(`${error.message} Vui lòng thử lại sau ít phút.`);

                if (submitButton) {
                    submitButton.disabled = false;
                    submitButton.textContent = 'THỬ LẠI';
                }
            } finally {
                this.isSubmitting = false;
            }
        }

        buildResultHeading(profile) {
            const label = decodeEntities(profile.label || '').trim();
            const sensitiveBadge = profile.is_sensitive
                ? '<span class="quiz-result__profile-badge">Ưu tiên dịu nhẹ</span>'
                : '';

            return `
                <div class="quiz-result__heading">
                    <p class="quiz-result__eyebrow">PHÁC ĐỒ CÁ NHÂN HÓA</p>
                    <h3 class="quiz-result__title">Phác đồ dành riêng cho bạn</h3>
                    <div class="quiz-result__profile">
                        <span class="quiz-result__profile-dot" aria-hidden="true"></span>
                        <span>${escapeHtml(label || 'Hồ sơ làn da của bạn')}</span>
                        ${sensitiveBadge}
                    </div>
                </div>
            `;
        }

        buildTierSelector(activeTier, disabled = false) {
            const activeKey = activeTier || '';
            return `
                <div class="quiz-tier">
                    <div class="quiz-tier__head">
                        <span class="quiz-tier__label">Mức ngân sách</span>
                        <span class="quiz-tier__hint">Chọn mức phù hợp để điều chỉnh phác đồ</span>
                    </div>
                    <div class="quiz-tier__options" role="group" aria-label="Mức ngân sách">
                        ${TIERS.map((tier) => {
                            const key = tier.key || '';
                            const pressed = key === activeKey;
                            return `
                                <button type="button"
                                    class="quiz-tier__btn"
                                    data-tier="${escapeHtml(key)}"
                                    aria-pressed="${pressed ? 'true' : 'false'}"
                                    ${disabled ? 'disabled' : ''}>
                                    <strong>${escapeHtml(tier.label)}</strong>
                                    <span>${escapeHtml(tier.hint)}</span>
                                </button>
                            `;
                        }).join('')}
                    </div>
                </div>
            `;
        }

        renderTierLoading(tier) {
            const profile = (this.currentData && this.currentData.skin_profile) || {};
            this.result.innerHTML = `
                ${this.buildResultHeading(profile)}
                ${this.buildTierSelector(tier, true)}
                <div class="quiz-result__loading" aria-busy="true" aria-live="polite">
                    <p class="quiz-result__loading-text">Đang điều chỉnh phác đồ theo mức ngân sách...</p>
                    <div class="quiz-skeleton-grid" aria-hidden="true">
                        <div class="quiz-skeleton-card"></div>
                        <div class="quiz-skeleton-card"></div>
                        <div class="quiz-skeleton-card"></div>
                    </div>
                </div>
            `;
        }

        renderProductCard(product, index) {
            const stepKey = String(product.routine_step || '');
            const stepLabel = STEP_NAMES[stepKey] || 'Chăm sóc da';
            const name = decodeEntities(product.name || 'Sản phẩm');
            const image = typeof product.image === 'string' ? product.image : '';
            const price = Number(product.price) || 0;
            const priceLabel = decodeEntities(product.priceFormatted || '').trim()
                || (price > 0 ? formatMoney(price) : 'Liên hệ');
            const skinLabel = decodeEntities(product.skinLabel || '').trim();
            const inciBadge = decodeEntities(product.inciBadge || '').trim();
            const reason = decodeEntities(product.reason || '').trim();
            const top = safeHex(product.cardTopBg, '#dce8dc');
            const bottom = safeHex(product.cardBottomBg, '#6f9177');
            const accent = safeHex(product.cardAccent, '#1e4627');

            return `
                <article class="quiz-product-card"
                    style="--quiz-card-top:${top};--quiz-card-bottom:${bottom};--quiz-card-accent:${accent}">
                    <div class="quiz-product-card__media">
                        <span class="quiz-product-card__step">Bước ${index + 1}</span>
                        ${image
                            ? `<img src="${escapeHtml(image)}" alt="${escapeHtml(name)}" loading="lazy" decoding="async">`
                            : '<span class="quiz-product-card__placeholder" aria-hidden="true">KLEER</span>'}
                    </div>
                    <div class="quiz-product-card__body">
                        <p class="quiz-product-card__eyebrow">${escapeHtml(stepLabel)}</p>
                        <h4 class="quiz-product-card__name">${escapeHtml(name)}</h4>
                        ${(skinLabel || inciBadge) ? `
                            <div class="quiz-product-card__chips">
                                ${skinLabel ? `<span class="quiz-chip">${escapeHtml(skinLabel)}</span>` : ''}
                                ${inciBadge ? `<span class="quiz-chip quiz-chip--inci">${escapeHtml(inciBadge)}</span>` : ''}
                            </div>
                        ` : ''}
                        ${reason ? `<p class="quiz-product-card__reason">${escapeHtml(reason)}</p>` : ''}
                        <div class="quiz-product-card__footer">
                            <span class="quiz-product-card__price">${escapeHtml(priceLabel)}</span>
                        </div>
                    </div>
                </article>
            `;
        }

        renderResult(data, tier = null, options = {}) {
            if (!this.result) {
                return;
            }

            const profile = data.skin_profile || {};
            const products = Array.isArray(data.recommended_products) ? data.recommended_products : [];

            this.currentData = data;
            this.selectedTier = tier;
            this.root.classList.add('is-result-mode');

            this.stage.hidden = true;
            if (this.leadBox) {
                this.leadBox.hidden = true;
            }
            this.result.hidden = false;
            this.setNote('');

            if (this.progressFill) {
                this.progressFill.style.width = '100%';
            }

            const noticeHtml = options.notice
                ? `<div class="quiz-result__notice" role="alert">${escapeHtml(options.notice)}</div>`
                : '';
            const tierSelector = this.buildTierSelector(tier);
            const shopUrl = escapeHtml(this.cfg.shop_url || '/shop/');

            let contentHtml;
            if (products.length) {
                const total = products.reduce((sum, product) => sum + (Number(product.price) || 0), 0);
                const discountHint = products.length >= 3
                    ? '<span class="quiz-result__save">Giảm 15% khi thêm trọn bộ</span>'
                    : '';
                contentHtml = `
                    <div class="quiz-products">
                        ${products.map((product, index) => this.renderProductCard(product, index)).join('')}
                    </div>
                    <div class="quiz-result__summary">
                        <div>
                            <span class="quiz-result__summary-label">Tạm tính · ${products.length} sản phẩm</span>
                            <strong class="quiz-result__total">${escapeHtml(formatMoney(total))}</strong>
                            ${discountHint}
                        </div>
                        <p class="quiz-result__summary-note">Thêm trọn bộ vào giỏ để giữ đúng các bước trong phác đồ. Bạn có thể điều chỉnh số lượng trước khi thanh toán.</p>
                    </div>
                    <div class="quiz-result__actions">
                        <button type="button" class="quiz-submit-btn" id="quiz-add-bundle">
                            Thêm 1 chạm — Thêm trọn bộ vào giỏ
                        </button>
                        <button type="button" class="quiz-result__btn-ghost" id="quiz-restart">
                            LÀM LẠI CHẨN ĐOÁN
                        </button>
                        <a class="quiz-result__link" href="${shopUrl}">Xem tất cả sản phẩm</a>
                    </div>
                `;
            } else {
                contentHtml = `
                    <div class="quiz-result__empty">
                        <p class="quiz-result__empty-title">Chưa có sản phẩm phù hợp ở mức ngân sách này</p>
                        <p class="quiz-result__empty-desc">Bạn có thể chọn mức ngân sách khác ở phía trên hoặc làm lại chẩn đoán để nhận gợi ý phù hợp.</p>
                        <div class="quiz-result__actions quiz-result__actions--center">
                            <button type="button" class="quiz-result__btn-ghost" id="quiz-restart">
                                LÀM LẠI CHẨN ĐOÁN
                            </button>
                            <a class="quiz-result__link" href="${shopUrl}">Xem tất cả sản phẩm</a>
                        </div>
                    </div>
                `;
            }

            this.result.innerHTML = `
                ${this.buildResultHeading(profile)}
                ${noticeHtml}
                ${tierSelector}
                ${contentHtml}
                <p class="quiz-result__disclaimer">${escapeHtml(sanitizeDisclaimer(data.disclaimer))}</p>
            `;

            this.bindTierButtons();
            this.bindResultActions(products);

            if (options.scroll) {
                window.requestAnimationFrame(() => {
                    this.result.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            }

            this.applySkinMatch(profile);
            window.dispatchEvent(new CustomEvent('kleer:quizCompleted', { detail: data }));
        }

        bindTierButtons(disabled = false) {
            if (!this.result) {
                return;
            }
            this.result.querySelectorAll('.quiz-tier__btn').forEach((button) => {
                button.addEventListener('click', () => {
                    if (disabled || this.isTierLoading) {
                        return;
                    }
                    const rawTier = button.getAttribute('data-tier') || '';
                    const nextTier = rawTier === '' ? null : rawTier;
                    this.changeTier(nextTier);
                });
            });
        }

        bindResultActions(products) {
            const bundleButton = this.result.querySelector('#quiz-add-bundle');
            if (bundleButton) {
                bundleButton.addEventListener('click', async () => {
                    const ids = products
                        .map((product) => parseInt(product.id, 10))
                        .filter((id) => Number.isInteger(id) && id > 0);

                    if (!ids.length) {
                        return;
                    }

                    if (window.KleerCart && typeof window.KleerCart.addBundle === 'function') {
                        const originalLabel = bundleButton.textContent;
                        bundleButton.disabled = true;
                        bundleButton.textContent = 'ĐANG THÊM VÀO GIỎ...';
                        try {
                            await window.KleerCart.addBundle(ids);
                            bundleButton.textContent = 'ĐÃ THÊM VÀO GIỎ';
                            window.setTimeout(() => {
                                if (bundleButton.isConnected) {
                                    bundleButton.disabled = false;
                                    bundleButton.textContent = originalLabel;
                                }
                            }, 1800);
                        } catch (error) {
                            bundleButton.disabled = false;
                            bundleButton.textContent = originalLabel;
                        }
                    }
                });
            }

            const restartButton = this.result.querySelector('#quiz-restart');
            if (restartButton) {
                restartButton.addEventListener('click', () => this.restart());
            }
        }

        async changeTier(tier) {
            if (this.isTierLoading || this.selectedTier === tier || !this.currentData) {
                return;
            }

            const previousData = this.currentData;
            const previousTier = this.selectedTier;

            this.isTierLoading = true;
            this.selectedTier = tier;
            this.renderTierLoading(tier);

            try {
                const data = await this.requestRoutine(tier, null);
                this.isTierLoading = false;
                this.renderResult(data, tier);
            } catch (error) {
                console.error('[KLEER] tier switch failed:', error);
                this.isTierLoading = false;
                this.selectedTier = previousTier;
                this.renderResult(previousData, previousTier, {
                    notice: 'Không thể tải mức ngân sách này. Vui lòng thử lại.',
                });
            }
        }

        restart() {
            this.answers = {};
            this.index = 0;
            this.isTransitioning = false;
            this.isSubmitting = false;
            this.isTierLoading = false;
            this.selectedTier = null;
            this.currentData = null;

            this.root.classList.remove('is-result-mode');
            this.result.hidden = true;
            this.result.innerHTML = '';
            this.stage.hidden = false;
            this.stage.classList.remove('is-fading-out', 'is-fading-in-prep');

            const existingSubmit = document.getElementById('quiz-submit-btn');
            if (existingSubmit) {
                existingSubmit.remove();
            }

            if (this.leadBox) {
                this.leadBox.hidden = true;
            }
            if (this.leadNameInput) {
                this.leadNameInput.value = '';
            }
            if (this.leadPhoneInput) {
                this.leadPhoneInput.value = '';
            }
            if (this.leadEmailInput) {
                this.leadEmailInput.value = '';
            }

            this.setNote('');
            this.renderQuestion(0);
            this.root.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        applySkinMatch(profile) {
            const slug = SKIN_SLUG_BY_TYPE[profile.primary_type] !== undefined
                ? SKIN_SLUG_BY_TYPE[profile.primary_type]
                : '';

            document.querySelectorAll('.chapternav-pill[data-skin-filter]').forEach((pill) => {
                const value = pill.getAttribute('data-skin-filter');
                pill.classList.toggle('active', slug ? value === slug : value === 'all');
            });

            document.querySelectorAll('#shelf-sec .rf-recommcard-33, #bento-catalog-grid .product-card').forEach((card) => {
                if (!slug) {
                    card.classList.remove('product-card--dimmed');
                    return;
                }

                const types = String(card.getAttribute('data-skin-types') || '').split(/\s+/).filter(Boolean);
                const matched = types.length === 0 || types.includes(slug);
                card.classList.toggle('product-card--dimmed', !matched);
            });
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const root = document.getElementById('quiz-sanctuary');
        if (!root) {
            return;
        }
        new KleerQuiz(root).init();
    });

    window.KleerQuizLeaves = buildAsymmetricWhiteLeavesHTML;
})();
