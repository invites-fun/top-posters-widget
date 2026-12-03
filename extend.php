<?php

/*
 * This file is part of afrux/top-posters-widget.
 *
 * Copyright (c) 2021 Sami Mazouz.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Afrux\TopPosters;

use Flarum\Api\Serializer as FlarumSerializer;
use Flarum\Api\Controller\ShowForumController;
use Flarum\Extend;
use Flarum\Settings\Event\Saved;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\User\Filter\UserFilterer;
use Flarum\User\Search\UserSearcher;
use Illuminate\Console\Scheduling\Event;

return [
    (new Extend\Frontend('forum'))
        ->js(__DIR__.'/js/dist/forum.js')
        ->css(__DIR__.'/less/forum.less'),

    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js')
        ->css(__DIR__.'/less/admin.less'),

    new Extend\Locales(__DIR__.'/locale'),

    (new Extend\ApiSerializer(FlarumSerializer\ForumSerializer::class))
        ->attributes(AddTopPostersToApi::class)
        ->hasMany('topPosters', FlarumSerializer\UserSerializer::class),

    (new Extend\ApiController(ShowForumController::class))
        ->addInclude(['topPosters'])
        ->prepareDataForSerialization(LoadForumTopPostersRelationship::class),

    (new Extend\Filter(UserFilterer::class))
        ->addFilter(Query\TopPosterGambitFilter::class),

    (new Extend\SimpleFlarumSearch(UserSearcher::class))
        ->addGambit(Query\TopPosterGambitFilter::class),

    (new Extend\Settings())
        ->default('afrux-top-posters-widget.excludeGroups', '[]')
        ->default('afrux-top-posters-widget.excludePrivatePosts', true)
        ->default('afrux-top-posters-widget.timezone', 'UTC'),

    (new Extend\Event())
        ->listen(Saved::class, Listener\UpdateTopPostersOnSettingsChange::class),

        (new Extend\Console())
        ->command(Console\CalculateTopPostersCommand::class)
        ->schedule('afrux:top-posters:calculate', function (Event $event) {
            $settings = resolve(SettingsRepositoryInterface::class);
            $timezone = $settings->get('afrux-top-posters-widget.timezone', 'UTC');

            $event->daily()
                ->timezone($timezone)
                ->description('Calculate top posters for the current month and save to database.');
        }),

    (new Extend\Conditional())
        ->whenExtensionEnabled('huseyinfiliz-rewind', function () {
            if (! class_exists(\HuseyinFiliz\Rewind\Extend\Rewind::class)) {
                return [];
            }

            return [
                (new \HuseyinFiliz\Rewind\Extend\Rewind())
                    ->userMetric(Rewind\TopPosterAppearances::class)
                    ->communityMetric(Rewind\MonthlyTopPosters::class)
                    ->templateVariable("\$metrics['top_posters']['count']", 'Months user placed in Top Posters')
                    ->templateVariable("\$metrics['top_posters']['best_rank']", 'Best monthly Top Poster rank (1-5)')
                    ->templateVariable("\$metrics['top_posters']['first_place_count']", 'Months ranked #1 Top Poster')
                    ->templateVariable("\$metrics['top_posters']['total_posts_in_top']", 'Total posts across Top Poster months')
                    ->templateVariable("\$metrics['top_posters']['months']", 'User monthly Top Poster placements')
                    ->templateVariable("\$metrics['monthly_top_posters']['recorded_months']", 'Number of months recorded in year')
                    ->templateVariable("\$metrics['monthly_top_posters']['months']", 'All Top Posters grouped by month')
                    ->templateVariable("\$metrics['monthly_top_posters']['users']", 'All Top Poster users ranked by appearances'),
            ];
        }),
];
