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

use Illuminate\Database\ConnectionInterface;

/**
 * Loads and ranks monthly top poster history records for Rewind metrics.
 */
class TopPosterHistoryAggregator
{
    /**
     * @var ConnectionInterface
     */
    protected $db;

    public function __construct(ConnectionInterface $db)
    {
        $this->db = $db;
    }

    /**
     * Fetch and rank all top_posters_history entries for a calendar year.
     *
     * @return array<int, array{month: int, date_month: string, rank: int, user_id: int, username: ?string, post_count: int}>
     */
    public function rankedEntriesForYear(int $year): array
    {
        $startMonth = sprintf('%04d-01', $year);
        $endMonth = sprintf('%04d-12', $year);

        $rows = $this->db->table('top_posters_history')
            ->leftJoin('users', 'users.id', '=', 'top_posters_history.user_id')
            ->whereBetween('top_posters_history.date_month', [$startMonth, $endMonth])
            ->orderBy('top_posters_history.date_month')
            ->orderByDesc('top_posters_history.post_count')
            ->orderBy('top_posters_history.user_id')
            ->select([
                'top_posters_history.user_id',
                'top_posters_history.date_month',
                'top_posters_history.post_count',
                'users.username',
            ])
            ->get();

        return $this->rankRows($rows);
    }

    /**
     * Assign 1-based per-month ranks to pre-sorted top_posters_history rows.
     *
     * @param iterable<int, object|array<string, mixed>> $rows
     * @return array<int, array{month: int, date_month: string, rank: int, user_id: int, username: ?string, post_count: int}>
     */
    public function rankRows(iterable $rows): array
    {
        $entries = [];
        $currentMonth = null;
        $rank = 0;

        foreach ($rows as $row) {
            $item = (array) $row;
            $dateMonth = (string) ($item['date_month'] ?? '');

            if ($dateMonth !== $currentMonth) {
                $currentMonth = $dateMonth;
                $rank = 1;
            } else {
                $rank++;
            }

            $entries[] = [
                'month' => (int) substr($dateMonth, 5, 2),
                'date_month' => $dateMonth,
                'rank' => $rank,
                'user_id' => (int) ($item['user_id'] ?? 0),
                'username' => isset($item['username']) ? (string) $item['username'] : null,
                'post_count' => (int) ($item['post_count'] ?? 0),
            ];
        }

        return $entries;
    }
}
