<?php

declare(strict_types=1);

namespace Kleer\Controllers;

use Kleer\Controllers\Concerns\ValidatesJsonPayload;
use Kleer\Repositories\WooCommerceProductRepository;
use Kleer\Services\LeadWebhookService;
use Kleer\Services\OdooLeadWebhookService;
use Kleer\Services\QuizEngineService;
use Kleer\Exceptions\RoutineUnavailableException;
use Kleer\Support\Validation\JsonSchema;

// Prevent direct file access
defined('ABSPATH') || exit;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * REST API Controller for the Skin Quiz submission endpoint.
 *
 * Layer: Controllers
 * Responsibility: Tiếp nhận HTTP request, xác thực schema JSON payload,
 *                 ủy quyền xử lý cho QuizEngineService và đóng gói response HTTP chuẩn.
 * Boundary: Không trực tiếp truy vấn cơ sở dữ liệu, không tính toán điểm nghiệp vụ.
 */
class SkinQuizController
{
    use ValidatesJsonPayload;

    private QuizEngineService $quizEngineService;
    private LeadWebhookService $leadWebhookService;
    private OdooLeadWebhookService $odooLeadWebhookService;

    public function __construct(
        ?QuizEngineService $quizEngineService = null,
        ?LeadWebhookService $leadWebhookService = null,
        ?OdooLeadWebhookService $odooLeadWebhookService = null
    ) {
        $this->quizEngineService = $quizEngineService
            ?? new QuizEngineService(new WooCommerceProductRepository());
        $this->leadWebhookService = $leadWebhookService ?? new LeadWebhookService();
        $this->odooLeadWebhookService = $odooLeadWebhookService ?? new OdooLeadWebhookService();
    }

    /**
     * Xử lý gửi câu trả lời Quiz từ Frontend.
     *
     * Route: POST /wp-json/kleer/v1/skin-quiz (hoặc alias /wp-json/kleer/v1/recommend)
     */
    public function handleSubmission(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        // 1. Kiểm tra payload theo hợp đồng JSON Schema dùng chung
        $validatedPayload = $this->validateJsonPayload($request, 'quiz-submission.schema.json');

        if (is_wp_error($validatedPayload)) {
            return $validatedPayload; // Tự động trả HTTP 400 kèm danh sách lỗi có JSON Pointer
        }

        // 2. Consent phải được xác nhận ở backend, không chỉ ở JavaScript.
        $consent = is_array($validatedPayload['consent'] ?? null)
            ? $validatedPayload['consent']
            : [];

        if (($consent['policy_accepted'] ?? null) !== true) {
            return new WP_Error(
                'kleer_consent_required',
                __('Bạn cần đồng ý với Chính sách bảo mật của KLEER trước khi gửi bài Quiz.', 'kleer-plugin'),
                [
                    'status' => 400,
                ]
            );
        }

        // 3. Chuyển tiếp sang tầng Service xử lý thuật toán phân loại và gợi ý sản phẩm
        try {
            $version = 'v1';

            if (method_exists($request, 'get_param')) {
                $paramVersion = $request->get_param('version');

                if (is_string($paramVersion) && $paramVersion !== '') {
                    if (!in_array($paramVersion, ['v1', 'v4'], true)) {
                        return new WP_Error(
                            'kleer_invalid_version',
                            __('Phiên bản Quiz không hợp lệ. Chỉ chấp nhận "v1" hoặc "v4".', 'kleer-plugin'),
                            [
                                'status' => 400,
                            ]
                        );
                    }

                    $version = $paramVersion;
                }
            }

            $tier = null;
            if (method_exists($request, 'get_param')) {
                $paramTier = $request->get_param('tier');
                if (is_string($paramTier)) {
                    $candidateTier = strtolower(trim($paramTier));
                    if ($candidateTier !== '') {
                        if (!in_array($candidateTier, QuizEngineService::VALID_TIERS, true)) {
                            return new WP_Error(
                                'kleer_invalid_tier',
                                __('Mức ngân sách không hợp lệ. Chỉ chấp nhận "budget", "balanced" hoặc "premium".', 'kleer-plugin'),
                                [
                                    'status' => 400,
                                ]
                            );
                        }
                        $tier = $candidateTier;
                    }
                } elseif ($paramTier !== null) {
                    return new WP_Error(
                        'kleer_invalid_tier',
                        __('Mức ngân sách không hợp lệ. Chỉ chấp nhận "budget", "balanced" hoặc "premium".', 'kleer-plugin'),
                        [
                            'status' => 400,
                        ]
                    );
                }
            }

            $result = $this->quizEngineService->processSubmission($validatedPayload, $version, $tier);
            $result = $this->presentRecommendedProducts($result);
            if (JsonSchema::validate($result, JsonSchema::fromFile('quiz-submission-response.schema.json'))->isInvalid()) {
                throw new \RuntimeException('Invalid routine response contract.');
            }
            if (!empty($validatedPayload['lead']) && is_array($validatedPayload['lead'])) {
                $this->leadWebhookService->sendSkinQuizLead(
                    $validatedPayload['lead'],
                    $result,
                    (string) ($validatedPayload['session_id'] ?? '')
                );

                try {
                    $odooLeadResult = $this->odooLeadWebhookService->sendQuizLead(
                        $validatedPayload['lead'],
                        $result
                    );
                    if (empty($odooLeadResult['sent']) && ($odooLeadResult['reason'] ?? '') !== 'not_configured') {
                        $this->logOdoo(
                            'warning',
                            'Không gửi được lead Skin Quiz sang Odoo: ' . (string) ($odooLeadResult['reason'] ?? 'unknown')
                        );
                    }
                } catch (\Throwable $e) {
                    // Fail-open: Odoo lỗi/timeout không được làm hỏng kết quả Skin Quiz.
                    $this->logOdoo('error', 'Lỗi gửi lead Skin Quiz sang Odoo: ' . $e->getMessage());
                }
            }
            return new WP_REST_Response($result, 200);
        } catch (\InvalidArgumentException $e) {
            return $this->answerError('/answers', $e->getMessage());
        } catch (RoutineUnavailableException $e) {
            return new WP_Error('kleer_' . $e->reason, $e->getMessage(), [
                'status' => 503,
                'missing_steps' => $e->missingSteps,
            ]);
        } catch (\Throwable $e) {
            // Không lộ exception/SQL/credentials ra response public
            return new WP_Error(
                'kleer_quiz_engine_error',
                __('Đã xảy ra lỗi nội bộ trong quá trình phân tích phác đồ da.', 'kleer-plugin'),
                [
                    'status' => 500,
                ]
            );
        }
    }

    /**
     * Bổ sung dữ liệu thẻ sản phẩm Hai Tông (màu nền, ảnh, nhãn INCI) cho từng sản phẩm gợi ý.
     * Chỉ thêm các khóa đã khai báo optional trong quiz-submission-response.schema.json.
     *
     * @param array<string, mixed> $result
     * @return array<string, mixed>
     */
    private function presentRecommendedProducts(array $result): array
    {
        if (!function_exists('wc_get_product') || !class_exists('\WC_Product')) {
            return $result;
        }

        $products = $result['data']['recommended_products'] ?? null;
        if (!is_array($products)) {
            return $result;
        }

        foreach ($products as $index => $product) {
            $product_id = (int) ($product['id'] ?? 0);
            if ($product_id <= 0) {
                continue;
            }

            $wc_product = wc_get_product($product_id);
            if (!$wc_product instanceof \WC_Product) {
                continue;
            }

            $card = \Kleer\Support\ProductCardPresenter::present($wc_product);

            $products[$index]['cardTopBg'] = $card['cardTopBg'];
            $products[$index]['cardBottomBg'] = $card['cardBottomBg'];
            $products[$index]['cardAccent'] = $card['cardAccent'];
            $products[$index]['image'] = $card['image'];
            $products[$index]['skinLabel'] = $this->localizeSkinLabel($card['skinTypes'] ?? [], (string) $card['skinLabel']);
            $products[$index]['inciBadge'] = $card['inciBadge'];
            $products[$index]['inciGroup'] = $card['inciGroup'];
            $products[$index]['priceFormatted'] = $card['priceFormatted'];
        }

        $result['data']['recommended_products'] = $products;

        return $result;
    }

    /**
     * Chuẩn hóa nhãn loại da hiển thị cho khách hàng từ slug taxonomy.
     *
     * @param list<string> $skinSlugs
     */
    private function localizeSkinLabel(array $skinSlugs, string $fallback): string
    {
        $labels = [
            'sensitive'      => 'Da nhạy cảm',
            'dry'            => 'Da khô',
            'combination'    => 'Da hỗn hợp',
            'oily'           => 'Da dầu',
            'normal'         => 'Da thường',
            'all_skin_types' => 'Mọi loại da',
        ];

        $localized = [];
        foreach ($skinSlugs as $slug) {
            $slug = strtolower(trim((string) $slug));
            if (isset($labels[$slug]) && !in_array($labels[$slug], $localized, true)) {
                $localized[] = $labels[$slug];
            }
        }

        if (in_array('Mọi loại da', $localized, true) || count($localized) >= 5) {
            return 'Mọi loại da';
        }

        if ($localized === []) {
            $fallback = trim($fallback);
            return $fallback !== '' ? $fallback : 'Mọi loại da';
        }

        return implode(' · ', array_slice($localized, 0, 2));
    }

    private function answerError(string $pointer, string $message): WP_Error
    {
        return new WP_Error('kleer_invalid_payload', $message, [
            'status' => 400,
            'errors' => [['pointer' => $pointer, 'keyword' => 'quiz_answers', 'message' => $message]],
        ]);
    }

    /**
     * Ghi log tích hợp Odoo vào source kleer-odoo (fail-open nếu logger không khả dụng).
     */
    private function logOdoo(string $level, string $message): void
    {
        if (function_exists('wc_get_logger')) {
            wc_get_logger()->log($level, $message, ['source' => 'kleer-odoo']);
            return;
        }

        if (function_exists('error_log')) {
            error_log('[kleer-odoo][' . $level . '] ' . $message);
        }
    }
}
