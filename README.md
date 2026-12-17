# Сьомий ярус: crew time tracking on construction sites

Workers mark their shifts in a Telegram Mini App, the foreman and the owner manage timesheets, payroll and a live map
in a web admin panel. The company and people are sample data.

**Backend:** PHP 8.4, Symfony 8.2, Doctrine DBAL, PostgreSQL 17, Messenger, Scheduler, Mercure.
**Frontend:** React 19, TypeScript, Vite, TanStack Query and Router, Zustand, React Hook Form, Zod, Tailwind, Radix UI, MapLibre.

## Getting started

Only Docker is required: PHP, Composer and Node run in containers.

```bash
bin/app setup     # first run: .env with secrets, dependencies, build, database, demo data (wipes the database!)
bin/app up        # regular start
```

- Admin panel: http://localhost:8099/admin/, login `owner` or `foreman`, password `ADMIN_PASSWORD` from `.env`.
- Mini App in a regular browser: `bin/app link Захар` prints a link with a genuine signature (only with `APP_ENV=dev`).

| Command | What it does |
|---|---|
| `bin/app check` | everything before a commit: code style, layer boundaries, PHPStan, backend and frontend tests |
| `bin/app unit`, `feature` | business logic without Symfony and the database; the application on the `crew_test` database |
| `bin/app fresh` | refills the demo data, Telegram links are kept |
| `bin/app build` | rebuilds the frontend |
| `bin/app tunnel`, `tunnel-off` | a temporary HTTPS address for Telegram and its removal |
| `bin/app migrate`, `console`, `composer`, `npm` | migrations and commands inside the containers |

After PHP changes that affect the queue and notifications: `docker compose restart worker`.

## Telegram

1. Put the token from @BotFather in `.env`, line `TELEGRAM_BOT_TOKEN=`, and the bot name in `TELEGRAM_BOT_USERNAME=`.
2. `bin/app tunnel`: the address, the webhook and the menu button are set up automatically.
3. In the admin panel open "Люди" (People), the "⋯" menu of a person, "Запросити в Telegram" (Invite to Telegram). The link works once and is valid for 7 days.
4. `bin/app tunnel-off` closes the tunnel.

Only the Mini App, its API and the webhook are exposed through the tunnel (`docker/nginx/default.conf`). From outside, the admin panel answers 404.

## Backend architecture

```mermaid
flowchart LR
    subgraph module [Module]
        P[Presentation] --> A[Application]
        I[Infrastructure] --> A
        A --> D[Domain]
    end
    A -. only Contract .-> C[Other modules]
    I --> Q[(Queue in PostgreSQL)]
    Q --> W[worker]
    W --> T[Telegram]
    W --> M[Mercure] --> B[Open admin panels]
```

Modules in `backend/src`: Identity, Sites, Shifts, Payroll, Absences, Notifications. Common code lives in Shared.

- **Domain**: plain PHP without Symfony, the database or the current time. **Application**: use cases and ports.
  **Infrastructure**: adapters. **Presentation**: HTTP. **Contract**: the only part other modules can see.
- The boundaries are described in `backend/deptrac.config.php`. A violation or a class outside the layers fails `bin/app check`.

## How the hard parts are solved

- **On site or not** is decided by the server. The GPS error circle is entirely inside the radius: on site; entirely outside:
  off site; otherwise "uncertain" (`WorkZone`).
- **One open shift.** A lock per person, a check in the use case and the `shifts_no_overlap` constraint in PostgreSQL,
  which forbids any overlapping shifts. `ConcurrentStartTest` runs 8 processes at once.
- **Repeated requests.** The client creates the identifier of a shift, a payout and a request, a repeat is recognised by it.
- **Offline.** A mark is saved on the phone first and sent later. The server keeps the time of the tap, of sending and of receipt:
  they reveal the delay and a wrong phone clock.
- **An event and a change** are written in one transaction (outbox). A Telegram message is marked as sent together with
  the sending, so a retry does not create a duplicate. A duplicate is possible only if the process crashes between sending and recording.
- **Money** is stored in kopecks, as integers, with a single rounding rule. A payout is never deleted, only reversed. An approved month
  is closed and can be reopened only with a reason.
- **Privacy.** Coordinates are taken only at the moment of a mark and erased after `LOCATION_RETENTION_DAYS` days. Photos are
  redrawn, no shooting metadata remains in them.

## Frontend

- `packages/core`: business logic without React and the network, covered by Vitest. `packages/api`: the client and response validation with Zod.
  `packages/theme`: shared colours.
- `apps/miniapp` and `apps/admin`: feature modules, only their `index.ts` is visible from outside. Enforced by ESLint.

## Limitations

The system does not follow people between marks: the Mini App sees the location only while it is open. Spoofed coordinates cannot be ruled out
completely, which is why the foreman sees the accuracy, the clock difference and the photos.

Map: [OpenFreeMap](https://openfreemap.org), data from [OpenStreetMap](https://www.openstreetmap.org/copyright).
