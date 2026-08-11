# Makefile: запуск і staging

## Локальний запуск однією командою

Потрібні лише Docker Desktop (або Docker Engine з Compose) та `make`.

```bash
make
```

Команда збирає frontend і backend, запускає PostgreSQL, чекає healthchecks і повертається лише після готовності всієї системи. Backend entrypoint автоматично виконує:

```bash
php artisan migrate --force
php artisan db:seed --force
```

Після запуску:

- frontend: <http://localhost:3000/invoices>
- API: <http://localhost:8080/api/invoices>

Повторний `make` безпечний: Compose оновить лише змінені контейнери, міграції та сіди є повторюваними.

## Корисні команди

| Команда | Дія |
| --- | --- |
| `make` / `make up` | Повний запуск проєкту |
| `make down` | Зупинити контейнери, зберігши PostgreSQL volume |
| `make restart` | Перезапустити весь stack |
| `make logs` | Дивитися логи всіх сервісів |
| `make ps` | Перевірити стан і healthchecks |
| `make migrate` | Окремо виконати міграції |
| `make seed` | Окремо повторити сіди |
| `make test` | Запустити backend API-тести в SQLite |
| `make ci` | Зібрати всі образи та запустити тести |

## Staging

На staging-сервері один раз створіть конфігурацію:

```bash
cp .env.staging.example .env.staging
```

Заповніть реальні домени, паролі та `APP_KEY`. Ключ можна згенерувати командою:

```bash
printf 'base64:%s\n' "$(openssl rand -base64 32)"
```

Після цього staging запускається однією командою:

```bash
make stage
```

Файл `.env.staging` ігнорується Git та не повинен потрапляти до репозиторію.

## GitHub Actions

Workflow `.github/workflows/ci.yml` збирає Docker-образи й запускає тести для push та pull request. Після успішної перевірки гілки `main` або ручного запуску він виконує `make stage` на сервері.

У GitHub Environment `staging` потрібно додати secrets:

- `STAGING_HOST` — адреса сервера;
- `STAGING_PORT` — SSH-порт;
- `STAGING_USER` — SSH-користувач;
- `STAGING_SSH_KEY` — приватний deploy key;
- `STAGING_KNOWN_HOSTS` — перевірений рядок `known_hosts`;
- `STAGING_PATH` — каталог уже клонованого репозиторію на сервері.

На сервері мають бути встановлені Git, Docker Compose і `make`, а в `STAGING_PATH` має існувати заповнений `.env.staging`.
