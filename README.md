# CAEWeb

A collection of single page web applications for a university computer lab
(the CAE Center): room scheduling, an audio/visual log, inventory, and
employee functions such as clocking in and out and employee schedules. It
was originally written in 2014–2015 on Laravel 4, Backbone/Marionette and
the Kendo UI Scheduler, and rebuilt in 2026 on **Laravel 13** (PHP 8.4,
SQLite).

The rebuild keeps the original design: the same pages, Mustache templates
and Backbone/Marionette code, updated to current versions and still plain
script files with no build step. The original code is on the
`legacy-laravel4` branch, and its README, which explains how and why it was
built, is in [ORIGINAL-README.md](ORIGINAL-README.md).

## What it does

- **Room Scheduling**: a day at a time with a column for each room, for
  classrooms, computer classrooms, breakout rooms and special rooms. Bookings
  are classes or events, can repeat (daily, weekly, monthly), and can be
  dragged to another time or room. Changing a repeating booking asks whether
  to change just that occurrence or the whole series.
- **Audio/Visual**: notes about each room's equipment.
- **Inventory**: current stock, placing and viewing orders, and a log of every change.
- **Employee**: clock in and out and see your hours by pay period; the
  administrator, attendant and programmer schedules, by day or by week with a
  column for each person. Shifts may end after midnight. Each person's hours
  for the days shown are totaled.
- **User Admin**: add, change and remove users and what they can use.
- **Kiosk feed**: `GET /roomschedule/api/kiosk?room=C-122&startdate=2026-12-14&enddate=2026-12-21`
  lists a room's bookings as JSON, with repeating ones expanded, for screens
  outside the rooms. It needs no login.

All times are Eastern (America/Detroit) wall-clock times, whatever time zone
the browser is in, and repeating bookings keep their time across daylight
saving changes.

## Logging in

The sample users are `admin1`, `admin2`, `attendant1`, `attendant2`,
`programmer1`, `programmer2`, `director1` and `building1`. They all have the
password set by `CAEWEB_DEMO_PASSWORD` (`password` unless you set it).
Attendants can't use User Admin or change the staff schedules; everyone else
can use everything.

## The data

The users, rooms, A/V notes, inventory, orders and clock-ins are the original
site's sample data, kept as CSV files in [database/data/](database/data/) and
loaded by [DatabaseSeeder](database/seeders/DatabaseSeeder.php).
`php artisan data:export` rewrites the files from a MySQL/MariaDB copy of the
original database. Passwords are not exported.

The original calendars held only a few test entries, so
[DemoScheduleSeeder](database/seeders/DemoScheduleSeeder.php) fills them
around the current week: a semester-style timetable of 50-, 80- and
150-minute classes in every room, and staff shifts, some past midnight.

`php artisan caeweb:reset` puts the database back to the demo data. With
`CAEWEB_NIGHTLY_RESET=true`, the scheduler does this every night at 3:00, for
a public demo. That also keeps the demo calendars on the current week.

## Code tour

| Where | What |
| --- | --- |
| [routes/web.php](routes/web.php) | Every URL, grouped by the permission it needs |
| [app/Http/Controllers/Api/](app/Http/Controllers/Api/) | The JSON APIs the pages use, one controller per area |
| [app/Support/Occurrences.php](app/Support/Occurrences.php) | Expanding repeating events (RRULEs) into occurrences, for the calendars and the kiosk feed |
| [app/Support/EventStore.php](app/Support/EventStore.php) | Listing, adding and deleting calendar events, including single occurrences |
| [app/Models/](app/Models/) | The models; `CalendarEvent` serves all seven calendar tables |
| [public/js/](public/js/) | The original Backbone/Marionette apps, one folder per area |
| [public/js/caeweb.js](public/js/caeweb.js) | Small shims that let the Marionette 1 code run on Marionette 4 (`App.module()`, `addRegions()`) |
| [public/js/scheduler.js](public/js/scheduler.js) | The room and staff calendars (FullCalendar) and their add/edit dialog |
| [public/template/](public/template/) | The Mustache templates the apps load |
| [public/vendor/](public/vendor/) | jQuery, jQuery UI, Underscore, Backbone, Marionette, Handlebars and FullCalendar, served from the site |
| [resources/views/](resources/views/) | The page layouts and the login page |
| [database/migrations/](database/migrations/) | The schema, matching the original MySQL tables |
| [tests/Feature/](tests/Feature/) | Tests for logins, permissions and every API, including time zones and repeating events |

Things the rebuild changed from the original:

- Every API needs a login and the matching permission (the original's APIs
  were open to anyone), and changing staff schedules needs schedule access.
- Logins use the users table with hashed passwords, and are rate limited.
- CSRF protection on every form and AJAX call.
- The Kendo UI Scheduler is replaced by FullCalendar, with the same views:
  a column per room, and per employee (first names turned on their side, as
  in the original's Kendo changes). Repeating events are expanded on the
  server, and skipped occurrences are matched by date, so moving a series
  keeps them skipped.
- Times are stored and shown as Eastern time. The original's Kendo setup
  showed UTC times and stored them shifted by the time zone offset.
- User Admin can add, change and delete users; the original only listed them.
- The timesheet tab is gone; it never had anything behind it.
- The kiosk feed is plain JSON (the original also answered JSONP).
- Library updates: jQuery 3.7, jQuery UI 1.14, Underscore 1.13, Backbone 1.6,
  Marionette 4.1, Handlebars 4.7, all served from the site instead of CDNs.

## Running it locally

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve            # http://127.0.0.1:8000
php artisan test             # the tests use an in-memory database
```

## Docker

```sh
cp .env.docker.example .env   # then set APP_KEY (the file says how)
docker compose up -d --build  # http://127.0.0.1:8013
docker compose --profile test run --rm --build test   # run the tests
```

Three containers, all with read-only file systems:

- **web**: nginx; serves the CSS, JavaScript, images and templates and passes the rest to `app`.
  It listens on `127.0.0.1:${WEB_PORT}` only; put the server's own nginx in front of it for HTTPS.
- **app**: PHP-FPM running Laravel. On first start it creates the database and loads the demo data.
- **scheduler**: runs the nightly reset when it's turned on.

The database is `/data/caeweb.sqlite` in the `data` volume, so it survives
rebuilds and updates.

## On the server (ubombtu)

It lives in `~/docker/caeweb`, a clone of this repository, with its settings
in `.env` there. nginx on the host serves https://caeweb.barnesbrothers.net
and proxies to `127.0.0.1:8013`.

**Updating it** after pushing changes:

```sh
cd ~/docker/caeweb
git pull
sudo docker compose up -d --build
```

**Resetting the data**: `sudo docker compose exec app php artisan caeweb:reset --force`

**Backing up the database** (it's one file):
`sudo docker compose cp app:/data/caeweb.sqlite ./caeweb-backup.sqlite`

**When something's wrong**: `sudo docker compose ps` and
`sudo docker compose logs --tail 50 app` (or `web`, `scheduler`).

## License

CAEWeb is free software under the [GNU Affero General Public License v3](LICENSE)
or any later version. It uses FullCalendar's scheduler plugin under the same
license.
