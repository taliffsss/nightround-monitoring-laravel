# nightround/monitoring-laravel

Registers a Laravel application's scheduled tasks with Nightround and pings it from every one of them, so a missed or failed run alerts you. No changes to `routes/console.php` are needed.

## Requirements

PHP 8.2 or later, Laravel 11, 12 or 13.

## Install

```bash
composer require nightround/monitoring-laravel
```

```dotenv
MONITORING_API_TOKEN=     # Team → API tokens, with "Can make changes"
MONITORING_MONITOR_ID=    # the monitor the tasks belong to: the number in its page's address
MONITORING_GRACE_MINUTES=5
```

It reports to https://www.nightround.app. If you run your own installation, set `MONITORING_URL` to its address.

Then, on every deploy:

```bash
php artisan monitoring:sync-schedule
```

## What it does

- The sync command sends your schedule. Each task is registered under its description, or else its artisan command. Tasks that are no longer scheduled are removed.
- From then on it pings `/start` when a task starts, the ping address when it finishes, and `/fail` (with the exception message or exit code) when it fails.
- Tasks run with `runInBackground()` are reported when they really end.
- A ping that cannot be delivered never fails your task.

## Good to know

- The ping addresses are kept in `storage/framework/monitoring-schedule.json`. Run the sync command on **every server** that runs the scheduler, and after anything that clears `storage/`.
- Give closures and jobs a description (`->description('nightly report')`), so their names stay readable.
- A task without a description is named after its command line. Passwords and tokens that are recognised in it are replaced with `***`, but give such tasks a description to be sure nothing private is sent.
- Two tasks with the same name are registered once.

## Configuration

```bash
php artisan vendor:publish --tag=monitoring-client-config
```

## Licence

MIT
