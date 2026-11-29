<?php

declare(strict_types=1);

namespace Modules\Feedback\Infrastructure\Eloquent;

use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use JsonException;
use Modules\Feedback\Application\Shop\ShopFeedbackQueries;
use Modules\Feedback\Application\Shop\ShopFeedbackRows;
use Modules\Feedback\Application\Shop\ShopQuestion;
use Modules\Feedback\Application\Shop\ShopReview;
use Modules\Feedback\Public\Enums\QuestionStatus;
use Modules\Feedback\Public\Enums\ReviewMark;
use Modules\Feedback\Public\Enums\ReviewStatus;
use Shared\Domain\ValueObject\StoreId;
use stdClass;

/**
 * `ShopFeedbackQueries` in **one statement** (feedback.md §8: "a product page fills Feedback's
 * sections in a fixed number of queries, however many reviews"): the rating, a page of approved
 * reviews on (product, status, created_at DESC, id), a page of answered questions on (product,
 * status, answered_at DESC, id), and — for a signed-in customer — whether they saved it here and
 * whether they reviewed it.
 */
final readonly class DatabaseShopFeedbackQueries implements ShopFeedbackQueries
{
    public function __construct(
        private Connection $db,
    ) {}

    public function forProduct(string $productId, StoreId $store, ?string $customerId, ?string $reviewsAfter, ?string $questionsAfter, int $limit, ?int $star = null): ShopFeedbackRows
    {
        $reviews = $this->db->table('feedback.reviews as v')
            ->select(['v.id', 'v.customer_id', 'v.variant_id', 'v.rating', 'v.body', 'v.locale', 'v.mark', 'v.created_at'])
            ->where('v.product_id', $productId)
            ->where('v.status', ReviewStatus::Approved->value)
            ->when($star !== null, static fn (Builder $query) => $query->where('v.rating', $star))
            ->when($reviewsAfter !== null, static fn (Builder $query) => $query->whereRaw('(v.created_at, v.id) < (SELECT a.created_at, a.id FROM feedback.reviews a WHERE a.id = ?)', [$reviewsAfter]))
            ->orderByDesc('v.created_at')->orderByDesc('v.id')
            ->limit($limit);

        $questions = $this->db->table('feedback.questions as q')
            ->select(['q.id', 'q.customer_id', 'q.store_id', 'q.body', 'q.locale', 'q.answer', 'q.answered_at'])
            ->where('q.product_id', $productId)
            ->where('q.status', QuestionStatus::Answered->value)
            ->when($questionsAfter !== null, static fn (Builder $query) => $query->whereRaw(
                '(q.answered_at, q.id) < (SELECT a.answered_at, a.id FROM feedback.questions a WHERE a.id = ? AND a.answered_at IS NOT NULL)',
                [$questionsAfter],
            ))
            ->orderByDesc('q.answered_at')->orderByDesc('q.id')
            ->limit($limit);

        $stars = $this->db->table('feedback.reviews as b')
            ->select('b.rating')
            ->selectRaw('count(*) AS reviews')
            ->where('b.product_id', $productId)
            ->where('b.status', ReviewStatus::Approved->value)
            ->groupBy('b.rating');

        $row = $this->db->query()
            ->selectSub($this->db->table('feedback.product_ratings as r')->select('r.rating_sum')->where('r.product_id', $productId), 'rating_sum')
            ->selectSub($this->db->table('feedback.product_ratings as r')->select('r.rating_count')->where('r.product_id', $productId), 'rating_count')
            ->selectSub($this->db->query()->fromSub($stars, 's')->selectRaw("coalesce(json_object_agg(s.rating, s.reviews), '{}'::json)"), 'stars')
            ->selectSub($this->db->query()->fromSub($reviews, 'page')->selectRaw("coalesce(json_agg(page ORDER BY page.created_at DESC, page.id DESC), '[]'::json)"), 'reviews')
            ->selectSub($this->db->query()->fromSub($questions, 'page')->selectRaw("coalesce(json_agg(page ORDER BY page.answered_at DESC, page.id DESC), '[]'::json)"), 'questions')
            ->selectSub($this->db->table('feedback.wishlist_items as w')->selectRaw('true')
                ->where('w.customer_id', $customerId ?? '')->where('w.product_id', $productId)->where('w.store_id', $store->value)->limit(1), 'saved')
            ->selectSub($this->db->table('feedback.reviews as m')->selectRaw('true')
                ->where('m.customer_id', $customerId ?? '')->where('m.product_id', $productId)->limit(1), 'reviewed')
            ->first();

        if (! $row instanceof stdClass) {
            return new ShopFeedbackRows(0, 0, [], [], false, false, self::stars('{}'));
        }

        return new ShopFeedbackRows(
            (int) ($row->rating_sum ?? 0),
            (int) ($row->rating_count ?? 0),
            array_map(static fn (array $review): ShopReview => new ShopReview(
                (string) $review['id'],
                (string) $review['customer_id'],
                (string) $review['variant_id'],
                (int) $review['rating'],
                (string) $review['body'],
                (string) $review['locale'],
                ReviewMark::from((string) $review['mark']),
                CarbonImmutable::parse((string) $review['created_at']),
            ), self::json($row->reviews)),
            array_map(static fn (array $question): ShopQuestion => new ShopQuestion(
                (string) $question['id'],
                (string) $question['customer_id'],
                (string) $question['store_id'],
                (string) $question['body'],
                (string) $question['locale'],
                (string) $question['answer'],
                CarbonImmutable::parse((string) $question['answered_at']),
            ), self::json($row->questions)),
            $customerId !== null && (bool) $row->saved,
            $customerId !== null && (bool) $row->reviewed,
            self::stars($row->stars),
        );
    }

    /**
     * Every star, 5 to 1, with its approved reviews — 0 where none.
     *
     * @return array<int, int>
     *
     * @throws JsonException
     */
    private static function stars(mixed $text): array
    {
        /** @var array<array-key, int|string> $counts */
        $counts = json_decode((string) $text, true, 512, JSON_THROW_ON_ERROR);
        $stars = [];

        foreach ([5, 4, 3, 2, 1] as $star) {
            $stars[$star] = (int) ($counts[$star] ?? 0);
        }

        return $stars;
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @throws JsonException
     */
    private static function json(mixed $text): array
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = json_decode((string) $text, true, 512, JSON_THROW_ON_ERROR);

        return $rows;
    }
}
