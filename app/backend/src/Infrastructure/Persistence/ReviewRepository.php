<?php

declare(strict_types=1);

namespace Recall\Infrastructure\Persistence;

use Cycle\ORM\EntityManager;
use Cycle\ORM\ORMInterface;
use Cycle\ORM\Select;
use Recall\Domain\Review;
use Recall\Domain\ValueObject\Day;

/** Доступ к повторениям через Cycle ORM. */
final readonly class ReviewRepository
{
    public function __construct(private ORMInterface $orm) {}

    public function save(Review $review): void
    {
        (new EntityManager($this->orm))->persist($review)->run();
    }

    /** @return list<string> календарные дни (Y-m-d), когда было хотя бы одно повторение */
    public function distinctReviewDays(): array
    {
        $days = [];
        foreach ((new Select($this->orm, Review::class))->fetchAll() as $review) {
            if ($review instanceof Review) {
                $days[$review->createdAt()->format('Y-m-d')] = true;
            }
        }

        return array_keys($days);
    }

    /** Сколько дней подряд было хотя бы одно повторение, считая от сегодня назад. */
    public function streak(Day $today): int
    {
        $active = array_fill_keys($this->distinctReviewDays(), true);
        if ($active === []) {
            return 0;
        }

        $start = $today;
        if (!isset($active[$start->value])) {
            $start = $today->minusCalendarDays(1);
            if (!isset($active[$start->value])) {
                return 0;
            }
        }

        $streak = 0;
        $cursor = $start;
        while (isset($active[$cursor->value])) {
            ++$streak;
            $cursor = $cursor->minusCalendarDays(1);
        }

        return $streak;
    }
}
