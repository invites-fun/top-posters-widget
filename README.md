# Top Posters Widget

![License](https://img.shields.io/badge/license-MIT-blue.svg?style=flat-square) [![Latest Stable Version](https://img.shields.io/packagist/v/afrux/top-posters-widget.svg?style=flat-square)](https://packagist.org/packages/afrux/top-posters-widget) [![Total Downloads](https://img.shields.io/packagist/dt/afrux/top-posters-widget.svg?style=flat-square)](https://packagist.org/packages/afrux/top-posters-widget) [![donate](https://img.shields.io/badge/donate-buy%20me%20a%20coffee-%23ffde39?style=flat-square)](https://www.buymeacoffee.com/sycho)

A [Flarum](http://flarum.org) extension. Top Posters in the past month Widget.

This deployment uses the `main` branch of `invites-fun/top-posters-widget`, retaining the package name `afrux/top-posters-widget` and existing widget settings. Configure Composer to use this repository when updating; the public release does not include these changes.

The widget respects the forum's existing `viewForum` permission before exposing counts or users. During Halloween, the Halloween extension supplies matching anonymous user IDs and count keys; this widget refreshes when the event starts or ends. Deploy the corresponding Halloween compatibility update together with this version.

![flarum lan_ (5)](https://user-images.githubusercontent.com/20267363/127893614-e4874003-4a2f-451d-9f84-37cebc4430ed.png)

## Installation

This will also install [Forum Widgets Core](https://github.com/afrux/forum-widgets-core) as it relies on it.

Install with composer:

```sh
composer require afrux/top-posters-widget:"*"
```

## Updating

```sh
composer update afrux/top-posters-widget:"*" --with-dependencies
php flarum migrate
php flarum cache:clear
```

## Flarum Rewind Integration

When `huseyinfiliz/rewind` is enabled, this extension automatically registers two metrics from `top_posters_history` for custom Blade templates:

- **User metric (`$metrics['top_posters']`)**: `count`, `best_rank`, `first_place_count`, `total_posts_in_top`, and `months` (`month`, `date_month`, `rank`, `post_count`).
- **Community metric (`$metrics['monthly_top_posters']`)**: `recorded_months`, `months` (each month with up to 5 ranked `users`: `rank`, `user_id`, `username`, `display_name`, `post_count`), and `users` (all users ranked by `appearances` and `first_place_count`).
- **Timezone note**: `afrux-top-posters-widget.timezone` controls the `YYYY-MM` bucket written to `top_posters_history`; set it to match `huseyinfiliz-rewind.timezone` in admin if you want both extensions using the same timezone.

## Links

- [Packagist](https://packagist.org/packages/afrux/top-posters-widget)
- [GitHub](https://github.com/afrux/top-posters-widget)
- [Discuss](https://discuss.flarum.org/d/PUT_DISCUSS_SLUG_HERE)
