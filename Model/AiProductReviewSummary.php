<?php

declare(strict_types=1);

namespace MageSuite\Review\Model;

class AiProductReviewSummary extends \Magento\Framework\Model\AbstractModel
{
    protected const EMPTY_SUMMARY = ['verdict' => '', 'pros' => [], 'cons' => []];

    public function __construct(
        \Magento\Framework\Model\Context $context,
        \Magento\Framework\Registry $registry,
        protected \Magento\Framework\Serialize\SerializerInterface $serializer,
        ?\Magento\Framework\Model\ResourceModel\AbstractResource $resource = null,
        ?\Magento\Framework\Data\Collection\AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        parent::__construct($context, $registry, $resource, $resourceCollection, $data);
    }

    protected function _construct(): void
    {
        $this->_init(\MageSuite\Review\Model\ResourceModel\AiProductReviewSummary::class);
    }

    public function getSummary(): array
    {
        $serializedSummary = $this->_getData('summary');

        if (!is_string($serializedSummary) || $serializedSummary === '') {
            return self::EMPTY_SUMMARY;
        }

        $summary = $this->serializer->unserialize($serializedSummary);

        return is_array($summary) ? $summary : self::EMPTY_SUMMARY;
    }

    public function setSummary(array $summary): void
    {
        $this->setData('summary', $this->serializer->serialize($summary));
    }

    public function getReviewCount(): int
    {
        return (int)$this->_getData('review_count');
    }
}
