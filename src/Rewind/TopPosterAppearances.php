<?php

/*
 * This file is part of afrux/top-posters-widget.
 *
 * Copyright (c) 2021 Sami Mazouz.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Afrux\TopPosters\Rewind;

use Flarum\User\User;
use HuseyinFiliz\Rewind\Metric\RewindMetric;

/**
 * Rewind user metric tracking monthly Top Posters appearances in a given year.
 */
class TopPosterAppearances implements RewindMetric
{
    /**
     * @var TopPosterHistoryAggregator
     */
    protected $history;

    public function __construct(TopPosterHistoryAggregator $history)
    {
        $this->history = $history;
    }

    public function key(): string
    {
        return 'top_posters';
    }

    public function requiredExtension(): ?string
    {
        return 'afrux-top-posters-widget';
    }

    public function calculate(User $user, int $year): array
    {
        $userId = (int) $user->id;
        $months = [];
        $bestRank = null;
        $firstPlaceCount = 0;
        $totalPosts = 0;

        foreach ($this->history->rankedEntriesForYear($year) as $entry) {
            if ($entry['user_id'] !== $userId) {
                continue;
            }

            $rank = $entry['rank'];
            if ($bestRank === null || $rank < $bestRank) {
                $bestRank = $rank;
            }
            if ($rank === 1) {
                $firstPlaceCount++;
            }
            $totalPosts += $entry['post_count'];

            $months[] = [
                'month' => $entry['month'],
                'date_month' => $entry['date_month'],
                'rank' => $rank,
                'post_count' => $entry['post_count'],
            ];
        }

        return [
            'count' => count($months),
            'best_rank' => $bestRank,
            'first_place_count' => $firstPlaceCount,
            'total_posts_in_top' => $totalPosts,
            'months' => $months,
        ];
    }
}
