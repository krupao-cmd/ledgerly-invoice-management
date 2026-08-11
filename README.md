# Ledgerly Invoice Management

Мінімальний full-stack модуль для створення, перегляду та редагування інвойсів за тестовим завданням. Стек: Nuxt 4, Vue 3.5, Tailwind CSS 4, vee-validate + zod, Laravel 12, PostgreSQL 16 і Docker Compose.

## Запуск

Потрібні Docker з Docker Compose та `make`.

```bash
make
```

Це одна команда для повного запуску: вона збирає образи, запускає PostgreSQL, виконує міграції та сіди, очікує готовності API й frontend. Усі команди та staging-налаштування описані в [MAKEFILE.md](MAKEFILE.md).

Після запуску:

- frontend: <http://localhost:3000/invoices>
- створення інвойсу: <http://localhost:3000/invoices/create>
- REST API: <http://localhost:8080/api/invoices>
- health check: <http://localhost:8080/up>

Міграції та 100 демонстраційних інвойсів створюються автоматично. Зупинка: `docker compose down`. Щоб також видалити локальні дані PostgreSQL: `docker compose down -v`.

## API

| Метод | URL | Призначення |
| --- | --- | --- |
| `GET` | `/api/invoices` | Список по 10 записів; підтримує `page`, `sort`, `status` |
| `GET` | `/api/invoices/{id}` | Один інвойс |
| `POST` | `/api/invoices` | Створення інвойсу |
| `PUT` | `/api/invoices/{id}` | Редагування сум і due date лише для `pending` |

Приклад створення:

```bash
curl -X POST http://localhost:8080/api/invoices \
  -H 'Accept: application/json' \
  -H 'Content-Type: application/json' \
  -d '{
    "number":"INV-2026-005",
    "supplier_name":"Example Supplier",
    "supplier_tax_id":"12345678",
    "net_amount":"100.00",
    "vat_amount":"20.00",
    "gross_amount":"120.00",
    "currency":"UAH",
    "status":"pending",
    "issue_date":"2026-08-11",
    "due_date":"2026-08-25"
  }'
```

Коди відповіді: `200` для читання/оновлення, `201` для створення, `404` якщо запису немає, `409` при спробі змінити не-pending інвойс, `422` для помилок валідації.

## Перевірки

```bash
docker compose run --rm --no-deps -e APP_ENV=testing -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: --entrypoint php backend vendor/bin/phpunit
docker compose build frontend
```

Frontend image виконує `nuxt build` з увімкненим TypeScript typecheck.

## Архітектурні рішення

### 1. Як структуровано frontend і backend?

Frontend — окремий Nuxt-застосунок. Сторінки відповідають маршрутам `/invoices`, `/invoices/create` та `/invoices/[id]`; `InvoiceEditForm` інкапсулює редагування, `StatusBadge` — відображення статусу, composable — вибір server/client API URL, а типи й форматування винесені в маленькі спільні модулі. SSR звертається до Docker-імені `backend`, браузер — до `localhost:8080`.

Backend — Laravel REST API: controller керує HTTP-відповідями, Form Request-и виконують server-side validation, сервіс централізовано обчислює gross amount, Eloquent-модель працює з даними, міграція задає типи, унікальність та індекс. PostgreSQL зберігає суми як `decimal(14,2)`, а PHP рахує їх через BCMath без похибок float.

### 2. Які компроміси зроблено і чому?

- Немає authentication/authorization — це прямо поза scope завдання.
- Новий інвойс завжди створюється зі статусом `pending`: це залишає workflow статусів поза формою й відповідає правилу редагування.
- Статус не редагується через UI/API update, щоб не вигадувати workflow погодження.
- Pagination виконується на backend по 10 записів; сортування та фільтр статусу застосовуються до всього набору даних на сервері.
- Seed виконується при кожному старті idempotently (`updateOrCreate`), що зручно для перевірки, але production deployment розділяв би міграцію й наповнення даними.

### 3. Що покращити в production-версії?

Додати authentication та policy/roles, audit trail змін, state-machine для статусів, idempotency key для POST, optimistic locking (`updated_at`/version), фільтри й пошук, повну OpenAPI-документацію, rate limiting, локалізацію, observability, CI та ширші integration/E2E тести. Секрети й APP_KEY мають надходити зі secret manager, backend запускався б через PHP-FPM + Nginx, а міграції — окремим deployment job.

### 4. Які UX edge cases враховано?

- loading skeleton, empty state, API error і retry;
- сортування реєстру за датою створення, строком оплати, сумою, статусом і постачальником та швидкі фільтри статусів;
- keyboard-accessible clickable rows;
- форматування грошей за валютою та читабельні дати;
- кольоровий status badge має також текст, а не покладається лише на колір;
- автоматичний gross amount, vee-validate + zod у формах і незалежна server-side validation;
- нативну браузерну валідацію вимкнено через `novalidate`, тому UI показує лише контрольовані повідомлення форми;
- перевірка унікальності номера на сервері та відображення помилки у формі створення;
- захист від строку оплати, ранішого за дату виставлення, у create та edit формах;
- native date/number inputs, мінімальна due date дорівнює issue date;
- форма повністю заблокована для approved/rejected;
- submit lock, повідомлення про успіх, field-level backend errors і конфлікт паралельної зміни статусу.
