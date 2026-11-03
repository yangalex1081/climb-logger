# Climb Logger -- Web App

Placeholder for the app we build in **Milestone 4**. The platform is decided; the framework is not.

**Platform: mobile-first web app.** Climbers only have their phone at the wall, so a phone layout lets them log an attempt right after making it — and a browser app needs no app-store install while still working on a laptop for reviewing past sessions. See [`../docs/ui.md`](../docs/ui.md) for the full Milestone 2 design: screen ownership, Figma links, navigation, and the validation each screen assumes.

## Connecting to the database

Read the connection values from [`../.env`](../.env.example) — `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`. Copy `../.env.example` to `../.env` and fill it in. Never hard-code credentials, and never commit `.env`.

Every dev points the app at their **own local** XAMPP database, built from `db/` with `./db/reset.sh`. Nobody connects to the host's production DB.

## Where things go

- Queries the app needs belong in `db/queries/<owner>.sql`, so they end up in the Milestone 3 `COMMANDS.sql` deliverable.
- Screen areas follow the Milestone 2 split, which lines up with who owns which tables: Alex accounts + gear, Chenyue sessions + attempts, Peijie locations + problems, Kushaal progress + goals.
