<?php

declare(strict_types=1);

namespace MageSuite\Review\Model\ResourceModel;

class AiProductReviewSummary extends \Magento\Framework\Model\ResourceModel\Db\AbstractDb
{
    public const TABLE_NAME = 'magesuite_ai_product_review_summary';

    protected function _construct(): void
    {
        $this->_init(self::TABLE_NAME, 'summary_id');
    }

    public function loadByProductAndStore(\MageSuite\Review\Model\AiProductReviewSummary $summary, int $productId, int $storeId): \MageSuite\Review\Model\AiProductReviewSummary
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable())
            ->where('product_id = ?', $productId)
            ->where('store_id = ?', $storeId);
        $data = $connection->fetchRow($select);

        if ($data) {
            $summary->setData($data);
        }

        return $summary;
    }
}
