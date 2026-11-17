<?php

declare(strict_types=1);

namespace MageSuite\Review\Model\Config\Source\AiProductReviewSummary;

class Effort implements \Magento\Framework\Data\OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => '', 'label' => __('Model default')],
            ['value' => 'low', 'label' => __('Low')],
            ['value' => 'medium', 'label' => __('Medium')],
            ['value' => 'high', 'label' => __('High')],
            ['value' => 'xhigh', 'label' => __('Extra high')],
            ['value' => 'max', 'label' => __('Max')],
        ];
    }
}
