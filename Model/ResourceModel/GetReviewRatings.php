<?php

declare(strict_types=1);

namespace MageSuite\Review\Model\ResourceModel;

class GetReviewRatings
{
    public function __construct(
        protected \Magento\Framework\App\ResourceConnection $resourceConnection,
        protected \Magento\Store\Model\StoreManagerInterface $storeManager
    ) {
    }

    public function execute(array $reviewIds, int $storeId): array
    {
        if (empty($reviewIds)) {
            return [];
        }

        $connection = $this->resourceConnection->getConnection();
        $select = $connection->select()
            ->from(
                ['vote' => $this->resourceConnection->getTableName('rating_option_vote')],
                ['review_id', 'rating' => new \Zend_Db_Expr('ROUND(AVG(vote.value))')]
            )
            ->where('vote.review_id IN (?)', $reviewIds)
            ->group('vote.review_id');

        $this->addRatingStoreFilter($select, $storeId);

        return array_map('intval', $connection->fetchPairs($select));
    }

    protected function addRatingStoreFilter(\Magento\Framework\DB\Select $select, int $storeId): void
    {
        if ($this->storeManager->isSingleStoreMode()) {
            return;
        }

        $select->join(
            ['rating_store' => $this->resourceConnection->getTableName('rating_store')],
            'vote.rating_id = rating_store.rating_id',
            []
        );
        $select->where('rating_store.store_id = ?', $storeId);
    }
}
