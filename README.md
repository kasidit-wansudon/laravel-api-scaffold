# laravel-api-scaffold

A Laravel 13 project to start a REST API from. It has no pages, no build step and no sessions; what it has is the part that every API needs and that is tedious to get right: tokens that expire and rotate, one format for every answer, two versions side by side, limits, and messages in English and Thai.

## Start

PHP 8.4.1 or newer and Composer.

```bash
git clone https://github.com/kasidit-wansudon/laravel-api-scaffold my-api
cd my-api
composer setup        # installs, writes .env, creates a SQLite database with two users
php artisan serve
```

In a second terminal:

```bash
curl -s localhost:8000/api/v1/auth/login -d email=admin@example.com -d password=password
```

```json
{
  "success": true,
  "data": {
    "token": "1|O0AAsSD12G4XNgmHd7Ze...",
    "token_type": "Bearer",
    "expires_at": "2026-12-25T12:03:20.000000Z",
    "session_expires_at": "2027-01-24T11:03:20.000000Z"
  }
}
```

```bash
TOKEN='1|...'      # from the answer
curl -s 'localhost:8000/api/v1/users?per_page=1' -H "Authorization: Bearer $TOKEN"
curl -s -X POST localhost:8000/api/v1/users -H "Authorization: Bearer $TOKEN" -d email=nobody
curl -s localhost:8000/nothing -H 'Accept-Language: th'
```

The other user is `member@example.com`, also with `password`. Both are created only when `APP_ENV` is `local`. On a server you make the first administrator yourself: `php artisan make:admin you@example.com`.

## One format

```json
{ "success": true, "data": [ ... ], "meta": { "pagination": { "total": 2, "per_page": 1, "current_page": 1, "last_page": 2 } } }
{ "success": false, "message": "Validation failed", "errors": { "email": ["The email field must be a valid email address."] } }
```

This holds for all answers of the application, also for unknown addresses, wrong methods, broken JSON, too many requests, maintenance mode and crashes. Errors of the framework are not passed on, because their texts name classes and tables; with `APP_DEBUG=true` a crash carries a `debug` field.

In a controller: `return $this->success($data)`, `$this->error($message, 409)` or `$this->page($paginator, SomeResource::class)`. Everywhere else throw or `abort()`. The common statuses, such as 403 and 404, always carry the text from `lang/*/api.php`; a message given to `abort()` is shown for the others, for example 409.

## Endpoints

Each exists below `/api/v1` and `/api/v2`.

| | | |
|---|---|---|
| `POST` | `/auth/login` | `email`, `password`, optional `device_name` |
| `POST` | `/auth/refresh` | exchanges the token for a new one |
| `POST` | `/auth/logout` | ends this session, not the others of the same user |
| `GET` | `/auth/me` | |
| `POST` | `/auth/forgot-password` | `email`; always answers 202 |
| `POST` | `/auth/reset-password` | `email`, `token`, `password`; ends all sessions |
| `GET` | `/users`, `/users/{id}` | e-mail address and last login only of yourself, or for administrators |
| `POST` `PUT` `DELETE` | `/users`, `/users/{id}` | administrators |
| `GET` | `/ping` | no token needed |

`GET /health` (without `/api`) tries the database and the cache and answers 200 or 503.

## Decisions you inherit

**Tokens.** A token opens the API for 60 minutes. After that it can do one thing: be exchanged at `/auth/refresh`, once, until 30 days after the login. Then a password is needed again; refreshing does not move that date. If two requests exchange the same token at the same moment, one of them gets 401, so a client has to refresh in one place. A disabled user is out with his next request. Rows of ended sessions are deleted by the scheduler, so let cron run `php artisan schedule:run` every minute.

**What strangers can learn.** Unknown address, wrong password and disabled account give the same answer. `forgot-password` only writes a job, so its duration tells nothing either. The mail therefore needs a worker: `php artisan queue:work`. With the default `MAIL_MAILER=log` it ends up in `storage/logs/laravel.log`.

**Limits** per minute: 120 for a user, 60 for an address without a valid token, and for login and password reset 5 per account and address and 30 per address. Behind a load balancer set `TRUSTED_PROXIES`, or all visitors share one address.

**Lists.** `?page=2&per_page=50` as usual. `?pagination=cursor` answers with a `next_cursor` for `?cursor=`: it neither skips nor repeats rows while others write, but knows no total. An unreadable cursor is a 422; Laravel alone would start again at page one.

**Versions.** v2 contains only what differs: a nested user, and lists by cursor. Set `API_V1_DEPRECATED_AT` and `API_V1_SUNSET_AT` and v1 announces its end in the headers `Deprecation`, `Sunset` and `Link`; from the second date on it answers 410.

**Language.** `Accept-Language` decides for guests, the `locale` of the account for users, also in the mail. A validation rule without Thai text in `lang/th/validation.php` falls back to English.

**The last administrator** cannot be deleted, disabled or demoted, not even by two administrators who do it to each other at the same time.

## Add your own

```bash
php artisan make:model Note -m
php artisan make:resource NoteResource
php artisan make:controller Api/V1/NoteController
```

```php
// app/Http/Controllers/Api/V1/NoteController.php
public function index(Request $request): JsonResponse
{
    return $this->page($this->paginate($request, Note::query()), NoteResource::class);
}
```

Put the route into the `auth:sanctum` group in `routes/api.php`. Lists are sorted by `id`. A second row with the same unique value becomes a 409 by itself.

`config/` holds only what differs from the framework. The rest comes with `php artisan config:publish`.

## Not included

Registration, confirmation of e-mail addresses, two-factor login, changing your own profile, and roles beyond administrator and member. Several addresses together can still try more than 5 passwords a minute for one account.

## Tests

```bash
composer test
```

SQLite is the default. For another database set `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` in the environment; **the tests empty it**. They pass on SQLite, MySQL 9.6 and PostgreSQL 14 with PHP 8.4 and 8.5. `RaceTest` sends its requests from up to six PHP processes at once.

## License

[MIT](LICENSE)
