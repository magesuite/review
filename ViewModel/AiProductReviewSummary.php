<?php

declare(strict_types=1);

namespace MageSuite\Review\ViewModel;

class AiProductReviewSummary implements \Magento\Framework\View\Element\Block\ArgumentInterface
{
    protected const PANEL_ID_PREFIX = 'cs-ai-product-review-summary-panel-';
    protected const TYPE_PRO = 'pro';
    protected const TYPE_CON = 'con';
    protected const SUMMARY_KEYS = [
        self::TYPE_PRO => 'pros',
        self::TYPE_CON => 'cons',
    ];

    public function __construct(
        protected \Magento\Framework\Registry $registry,
        protected \Magento\Store\Model\StoreManagerInterface $storeManager,
        protected \MageSuite\Review\Model\AiProductReviewSummaryFactory $summaryFactory,
        protected \MageSuite\Review\Model\ResourceModel\AiProductReviewSummary $summaryResource,
        protected \Magento\Framework\DataObjectFactory $dataObjectFactory
    ) {
    }

    public function getSummaryData(): ?\Magento\Framework\DataObject
    {
        $summary = $this->getSummary();

        if ($summary === null) {
            return null;
        }

        $summaryContent = $summary->getSummary();
        $groups = $this->getGroups($summaryContent);

        return $this->dataObjectFactory->create(['data' => [
            'review_count' => $summary->getReviewCount(),
            'verdict' => (string)($summaryContent['verdict'] ?? ''),
            'groups' => $groups,
            'items' => $this->getItems($groups),
        ]]);
    }

    protected function getSummary(): ?\MageSuite\Review\Model\AiProductReviewSummary
    {
        $product = $this->registry->registry('product');

        if (!$product || !$product->getId()) {
            return null;
        }

        $summary = $this->summaryFactory->create();
        $this->summaryResource->loadByProductAndStore($summary, (int)$product->getId(), (int)$this->storeManager->getStore()->getId());

        return $summary->getId() ? $summary : null;
    }

    protected function getGroups(array $summaryContent): array
    {
        $groups = [];

        foreach (self::SUMMARY_KEYS as $type => $summaryKey) {
            $items = $this->getGroupItems($type, $summaryContent[$summaryKey] ?? [], $groups === []);

            if (empty($items)) {
                continue;
            }

            $groups[] = $this->dataObjectFactory->create(['data' => [
                'type' => $type,
                'title' => $this->getGroupTitle($type),
                'items' => $items,
            ]]);
        }

        return $groups;
    }

    protected function getGroupItems(string $type, array $summaryItems, bool $isFirstGroup): array
    {
        $items = [];

        foreach (array_values($summaryItems) as $index => $summaryItem) {
            $items[] = $this->dataObjectFactory->create(['data' => [
                'type' => $type,
                'title' => (string)($summaryItem['title'] ?? ''),
                'description' => (string)($summaryItem['description'] ?? ''),
                'panel_id' => sprintf('%s%s-%d', self::PANEL_ID_PREFIX, $type, $index),
                'is_active' => $isFirstGroup && $index === 0,
            ]]);
        }

        return $items;
    }

    protected function getItems(array $groups): array
    {
        $groupItems = array_map(
            static fn (\Magento\Framework\DataObject $group): array => $group->getData('items'),
            $groups
        );

        return array_merge([], ...$groupItems);
    }

    protected function getGroupTitle(string $type): \Magento\Framework\Phrase
    {
        return $type === self::TYPE_PRO ? __('<strong>Pros</strong> mentioned by most') : __('Few mentioned the following <strong>cons</strong>');
    }
}
