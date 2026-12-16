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

use HuseyinFiliz\Rewind\Community\CommunityMetric;

/**
 * Rewind community metric aggregating all monthly Top Posters and yearly leaderboard.
 */
class MonthlyTopPosters implements CommunityMetric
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
        return 'monthly_top_posters';
    }

    public function requiredExtension(): ?string
    {
        return 'afrux-top-posters-widget';
    }

    public function calculate(int $year): array
    {
        $monthsByKey = [];
        $byUser = [];

        foreach ($this->history->rankedEntriesForYear($year) as $entry) {
            $userId = $entry['user_id'];
            if ($userId <= 0) {
                continue;
            }

            $dateMonth = $entry['date_month'];
            if (! isset($monthsByKey[$dateMonth])) {
                $monthsByKey[$dateMonth] = [
                    'month' => $entry['month'],
                    'date_month' => $dateMonth,
                    'users' => [],
                ];
            }

            $monthsByKey[$dateMonth]['users'][] = [
                'rank' => $entry['rank'],
                'user_id' => $userId,
                'username' => $entry['username'],
                'display_name' => $entry['display_name'],
                'post_count' => $entry['post_count'],
            ];

            if (! isset($byUser[$userId])) {
                $byUser[$userId] = [
                    'user_id' => $userId,
                    'username' => $entry['username'],
                    'display_name' => $entry['display_name'],
                    'appearances' => 0,
                    'first_place_count' => 0,
                    'best_rank' => $entry['rank'],
                    'total_posts' => 0,
                ];
            }

            $byUser[$userId]['appearances']++;
            if ($entry['rank'] === 1) {
                $byUser[$userId]['first_place_count']++;
            }
            if ($entry['rank'] < $byUser[$userId]['best_rank']) {
                $byUser[$userId]['best_rank'] = $entry['rank'];
            }
            $byUser[$userId]['total_posts'] += $entry['post_count'];
        }

        $users = array_values($byUser);
        usort($users, static function (array $a, array $b): int {
            return ($b['appearances'] <=> $a['appearances'])
                ?: ($b['first_place_count'] <=> $a['first_place_count'])
                ?: ($b['total_posts'] <=> $a['total_posts'])
                ?: ($a['user_id'] <=> $b['user_id']);
        });

        $months = array_values($monthsByKey);

        return [
            'recorded_months' => count($months),
            'months' => $months,
            'users' => $users,
        ];
    }
}
