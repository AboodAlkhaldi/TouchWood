<?php

declare(strict_types=1);

namespace Modules\Feedback\Infrastructure\Eloquent;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Feedback\Application\Query\FeedbackQueries;
use Modules\Feedback\Application\Query\WishlistItem;
use Modules\Feedback\Domain\Model\Question;
use Modules\Feedback\Domain\Model\Review;
use Modules\Feedback\Public\Enums\QuestionStatus;
use Modules\Feedback\Public\Enums\ReviewStatus;
use Shared\Domain\ValueObject\StoreId;
use Shared\Infrastructure\Persistence\Ulids;
use stdClass;

/**
 * `FeedbackQueries` in SQL (feedback.md §1.6, §5): each list on its index — "my" lists on the
 * customer's, the queues on (store, status, created_at, id), the counts on (store, product).
 */
final readonly class DatabaseFeedbackQueries implements FeedbackQueries
{
    public function __construct(
        private Connection $db,
    ) {}

    public function reviewsBy(string $customerId, ?string $afterId, int $limit): array
    {
        $query = $this->db->table('feedback.reviews')->where('customer_id', $customerId);

        return array_map(DatabaseReviews::toReview(...), $this->page($query, 'feedback.reviews', $afterId, true, $limit));
    }

    public function questionsBy(string $customerId, ?string $afterId, int $limit): array
    {
        $query = $this->db->table('feedback.questions')->where('customer_id', $customerId);

        return array_map(DatabaseQuestions::toQuestion(...), $this->page($query, 'feedback.questions', $afterId, true, $limit));
    }

    public function wishlistOf(string $customerId, ?array $storeIds): array
    {
        if ($storeIds === []) {
            return [];
        }

        return array_values($this->db->table('feedback.wishlist_items')
            ->where('customer_id', $customerId)
            ->when($storeIds !== null, static fn (Builder $query): Builder => $query->whereIn('store_id', $storeIds ?? []))
            ->orderByDesc('saved_at')
            ->orderBy('product_id')
            ->get()
            ->map(static fn (stdClass $row): WishlistItem => new WishlistItem((string) $row->product_id, (string) $row->store_id, CarbonImmutable::parse((string) $row->saved_at)))
            ->all());
    }

    public function reviewsIn(StoreId $store, ReviewStatus $status, ?string $afterId, int $limit): array
    {
        $query = $this->db->table('feedback.reviews')->where('store_id', $store->value)->where('status', $status->value);

        return array_map(DatabaseReviews::toReview(...), $this->page($query, 'feedback.reviews', $afterId, $status !== ReviewStatus::Pending, $limit));
    }

    public function questionsIn(StoreId $store, QuestionStatus $status, ?string $afterId, int $limit): array
    {
        $query = $this->db->table('feedback.questions')->where('store_id', $store->value)->where('status', $status->value);

        return array_map(DatabaseQuestions::toQuestion(...), $this->page($query, 'feedback.questions', $afterId, $status !== QuestionStatus::Pending, $limit));
    }

    public function reviewCounts(StoreId $store): array
    {
        return $this->countsBy('feedback.reviews', $store, array_map(static fn (ReviewStatus $status): string => $status->value, ReviewStatus::cases()));
    }

    public function questionCounts(StoreId $store): array
    {
        return $this->countsBy('feedback.questions', $store, array_map(static fn (QuestionStatus $status): string => $status->value, QuestionStatus::cases()));
    }

    /**
     * A store's rows of the table in each state, every state named: one query, on (store, status).
     *
     * @param  list<string>  $states
     * @return array<string, int>
     */
    private function countsBy(string $table, StoreId $store, array $states): array
    {
        $found = [];

        foreach ($this->db->table($table)->where('store_id', $store->value)->groupBy('status')->select('status')->selectRaw('count(*) AS total')->get()->all() as $row) {
            /** @var stdClass $row */
            $found[(string) $row->status] = (int) $row->total;
        }

        $counts = [];

        foreach ($states as $state) {
            $counts[$state] = $found[$state] ?? 0;
        }

        return $counts;
    }

    public function favouritesIn(StoreId $store, ?array $after, int $limit): array
    {
        $query = $this->db->table('feedback.wishlist_items')
            ->where('store_id', $store->value)
            ->groupBy('product_id')
            ->select('product_id')
            ->selectRaw('count(*) as saved_by');

        if ($after !== null) {
            $query->havingRaw('count(*) < ? OR (count(*) = ? AND product_id > ?)', [$after[0], $after[0], $after[1]]);
        }

        return array_values($query->orderByDesc('saved_by')->orderBy('product_id')->limit($limit)->get()
            ->map(static fn (stdClass $row): array => [(string) $row->product_id, (int) $row->saved_by])
            ->all());
    }

    public function review(string $reviewId): ?Review
    {
        $row = Ulids::valid($reviewId) ? $this->db->table('feedback.reviews')->where('id', strtolower($reviewId))->first() : null;

        return $row instanceof stdClass ? DatabaseReviews::toReview($row) : null;
    }

    public function question(string $questionId): ?Question
    {
        $row = Ulids::valid($questionId) ? $this->db->table('feedback.questions')->where('id', strtolower($questionId))->first() : null;

        return $row instanceof stdClass ? DatabaseQuestions::toQuestion($row) : null;
    }

    public function averageRating(StoreId $store): array
    {
        $row = $this->db->table('feedback.reviews')->where('store_id', $store->value)->where('status', ReviewStatus::Approved->value)
            ->first([$this->db->raw('count(*) AS reviews'), $this->db->raw('coalesce(sum(rating), 0) AS stars')]);

        return $row instanceof stdClass ? ['count' => (int) $row->reviews, 'sum' => (int) $row->stars] : ['count' => 0, 'sum' => 0];
    }

    public function counts(StoreId $store, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $created = fn (string $table): Builder => $this->db->table($table)->selectRaw('count(*)')->where('store_id', $store->value)
            ->where('created_at', '>=', Moment::of($from))->where('created_at', '<', Moment::of($to));

        $row = $this->db->query()
            ->selectSub($created('feedback.reviews'), 'reviews')
            ->selectSub($created('feedback.questions'), 'questions')
            ->selectSub($this->db->table('feedback.questions')->selectRaw('count(*)')->where('store_id', $store->value)->where('status', QuestionStatus::Pending->value), 'waiting')
            ->first();

        return $row instanceof stdClass ? [(int) $row->reviews, (int) $row->questions, (int) $row->waiting] : [0, 0, 0];
    }

    /**
     * A keyset page on (created_at, id): after the row with this id, newest first or oldest first.
     *
     * @return list<stdClass>
     */
    private function page(Builder $query, string $table, ?string $afterId, bool $newestFirst, int $limit): array
    {
        if ($afterId !== null) {
            $after = $this->db->table($table)->where('id', $afterId)->first(['created_at', 'id']);

            if (! $after instanceof stdClass) {
                return [];
            }

            $query->whereRowValues(['created_at', 'id'], $newestFirst ? '<' : '>', [(string) $after->created_at, (string) $after->id]);
        }

        $direction = $newestFirst ? 'desc' : 'asc';

        /** @var list<stdClass> $rows */
        $rows = $query->orderBy('created_at', $direction)->orderBy('id', $direction)->limit($limit)->get()->all();

        return $rows;
    }
}
