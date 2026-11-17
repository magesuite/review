<?php

declare(strict_types=1);

namespace MageSuite\Review\Ui\DataProvider\Product\Form\Modifier;

class AiProductReviewSummary extends \Magento\Catalog\Ui\DataProvider\Product\Form\Modifier\AbstractModifier
{
    protected const GROUP_REVIEW = \Magento\Review\Ui\DataProvider\Product\Form\Modifier\Review::GROUP_REVIEW;

    protected const BUTTON_COMPONENT = 'MageSuite_Review/js/form/components/ai-product-review-summary-action-button';
    protected const GENERATE_URL_PATH = 'magesuite_review/aiProductReviewSummary/generate';
    protected const DELETE_URL_PATH = 'magesuite_review/aiProductReviewSummary/delete';

    public function __construct(
        protected \Magento\Catalog\Model\Locator\LocatorInterface $locator,
        protected \MageSuite\Review\Service\AiProductReviewSummary\StoreIdsResolver $storeIdsResolver,
        protected \Magento\Framework\UrlInterface $urlBuilder
    ) {
    }

    public function modifyMeta(array $meta): array
    {
        $productId = (int)$this->locator->getProduct()->getId();

        if (!isset($meta[self::GROUP_REVIEW]) || !$productId || empty($this->storeIdsResolver->resolve($productId, (int)$this->locator->getStore()->getId()))) {
            return $meta;
        }

        $meta[self::GROUP_REVIEW]['children']['ai_product_review_summary_generate_button'] = $this->getButtonMeta(__('Generate AI Product Review Summary'), self::GENERATE_URL_PATH, 10);
        $meta[self::GROUP_REVIEW]['children']['ai_product_review_summary_delete_button'] = $this->getButtonMeta(__('Delete AI Product Review Summary'), self::DELETE_URL_PATH, 15);

        if (isset($meta[self::GROUP_REVIEW]['children']['review_listing'])) {
            $meta[self::GROUP_REVIEW]['children']['review_listing']['arguments']['data']['config']['sortOrder'] = 20;
        }

        return $meta;
    }

    public function modifyData(array $data): array
    {
        return $data;
    }

    protected function getButtonMeta(\Magento\Framework\Phrase $title, string $urlPath, int $sortOrder): array
    {
        return [
            'arguments' => [
                'data' => [
                    'config' => [
                        'formElement' => 'container',
                        'componentType' => 'container',
                        'component' => self::BUTTON_COMPONENT,
                        'title' => $title,
                        'actionUrl' => $this->urlBuilder->getUrl($urlPath),
                        'productId' => (int)$this->locator->getProduct()->getId(),
                        'storeId' => (int)$this->locator->getStore()->getId(),
                        'sortOrder' => $sortOrder,
                    ],
                ],
            ],
        ];
    }
}
