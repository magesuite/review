<?php

declare(strict_types=1);

namespace MageSuite\Review\Service\AiProductReviewSummary;

class PromptBuilder
{
    public const VERDICT_MAX_LENGTH = 400;
    public const PROS_MIN = 3;
    public const PROS_MAX = 5;
    public const CONS_MIN = 0;
    public const CONS_MAX = 5;
    public const ITEM_TITLE_MAX_LENGTH = 40;
    public const ITEM_DESCRIPTION_MAX_LENGTH = 250;
    protected const LOW_RATING_THRESHOLD = 3;
    protected const SYSTEM_PROMPT = <<<'PROMPT'
You summarize customer reviews of a single product for an online shop's product page.

Rules:
- Use only statements that appear in the provided reviews. Do not add product specifications, facts or opinions that are not in the reviews.
- Do not mention reviewer names or any personal data.
- List every distinct strength and every distinct weakness that several customers mention, up to the maximum number allowed. Do not merge different topics into one item.
- Return the expected number of cons given with the rating distribution. Return fewer only if the reviews do not mention that many distinct weaknesses. Never invent a weakness that is not mentioned in the reviews.
- Write in %s.

Respond with a single JSON object only, without markdown and without any text around it:
{"verdict": "...", "pros": [{"title": "...", "description": "..."}], "cons": [{"title": "...", "description": "..."}]}
- "verdict": overall impression, at most %d characters. Start with the balanced overall impression including the main strength, then name the most frequently mentioned weakness if customers mention any, so shoppers see the main criticism without opening the cons.
- "pros": %d to %d strengths mentioned by customers.
- "cons": %d to %d weaknesses mentioned by customers.
- Each pro and con has a "title" of 1 to 3 words (at most %d characters) and a "description" of 1 to 2 sentences explaining what customers said about it (at most %d characters).
- Write every "title" in sentence case: capitalize only the first word and proper nouns.
PROMPT;

    public function __construct(
        protected \Magento\Framework\App\Config\ScopeConfigInterface $scopeConfig
    ) {
    }

    protected function getSystemPrompt(int $storeId): string
    {
        return sprintf(
            self::SYSTEM_PROMPT,
            $this->getLanguage($storeId),
            self::VERDICT_MAX_LENGTH,
            self::PROS_MIN,
            self::PROS_MAX,
            self::CONS_MIN,
            self::CONS_MAX,
            self::ITEM_TITLE_MAX_LENGTH,
            self::ITEM_DESCRIPTION_MAX_LENGTH
        );
    }

    protected function getUserPrompt(array $reviews): string
    {
        $lines = $this->getRatingDistributionLines($reviews);
        $lines[] = '';
        $lines[] = 'Customer reviews (rating in stars from 1 to 5):';

        foreach ($reviews as $index => $review) {
            $rating = $review['rating'] !== null ? sprintf('%d/5', $review['rating']) : 'no rating';
            $lines[] = sprintf(
                '%d. [%s] %s: %s',
                $index + 1,
                $rating,
                $review['title'],
                $review['text']
            );
        }

        return implode("\n", $lines);
    }

    protected function getRatingDistributionLines(array $reviews): array
    {
        $ratings = array_filter(array_column($reviews, 'rating'), static fn ($rating): bool => $rating !== null);
        $ratingCounts = array_count_values($ratings);
        $lines = ['Rating distribution:'];

        for ($stars = 5; $stars >= 1; $stars--) {
            $lines[] = sprintf('- %d stars: %d reviews', $stars, $ratingCounts[$stars] ?? 0);
        }

        $lowRatingShare = $this->getLowRatingShare($ratings);
        $lines[] = sprintf('Share of reviews with %d stars or less: %d%%', self::LOW_RATING_THRESHOLD, $lowRatingShare);
        $lines[] = sprintf('Expected number of cons: %d', $this->getExpectedConsCount($lowRatingShare));

        return $lines;
    }

    protected function getExpectedConsCount(int $lowRatingShare): int
    {
        $consCount = (int)ceil($lowRatingShare / 100 * self::CONS_MAX);

        return max(self::CONS_MIN, min(self::CONS_MAX, $consCount));
    }

    protected function getLowRatingShare(array $ratings): int
    {
        if (empty($ratings)) {
            return 0;
        }

        $lowRatings = array_filter($ratings, static fn (int $rating): bool => $rating <= self::LOW_RATING_THRESHOLD);

        return (int)round(count($lowRatings) / count($ratings) * 100);
    }

    public function build(int $storeId, array $reviews): array
    {
        return [
            'system' => $this->getSystemPrompt($storeId),
            'user' => $this->getUserPrompt($reviews),
        ];
    }

    protected function getLanguage(int $storeId): string
    {
        $locale = (string)$this->scopeConfig->getValue(\Magento\Directory\Helper\Data::XML_PATH_DEFAULT_LOCALE, \Magento\Store\Model\ScopeInterface::SCOPE_STORE, $storeId);

        $language = $locale !== '' ? \Locale::getDisplayLanguage($locale, 'en') : '';

        return $language !== '' ? $language : 'English';
    }
}
