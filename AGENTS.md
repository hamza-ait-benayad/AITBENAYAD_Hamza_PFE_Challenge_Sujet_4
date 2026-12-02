# Repository Guidelines

## Project Structure

Médiathèque uses Symfony 7.4, Doctrine ORM, and MySQL 8. Public controllers live in `src/Controller/`. Admin controllers and forms live in `src/Controller/Admin/` and `src/Form/Admin/`. Entities and backed enums live in `src/Entity/` and `src/Enum/`. Custom queries live in `src/Repository/` and loan operations in `src/Service/LoanService.php`. Twig views live in `templates/`. See `docs/MODELE.md` and `docs/DECISIONS.md`.

## Local Development

Use PHP 8.4.1 or later with `pdo_mysql`, Composer, and Docker. Follow `README.md` to create `.env.local` and set `APP_SECRET`. Keep local secrets out of Git.

- `composer install` installs the locked dependencies.
- `docker compose up -d --wait` starts MySQL on local port 3307.
- `php bin/console doctrine:migrations:migrate --no-interaction` applies pending migrations.
- `php bin/console app:load-demo` seeds an empty database.
- `php -S 127.0.0.1:8000 -t public public/index.php` serves the app locally.

## Coding Conventions

Use four spaces, typed declarations, PascalCase classes, and camelCase methods and properties. Keep entity fields private and use getters, setters, or domain methods. Map validated form fields explicitly to constructors during creation and use PropertyAccess for mapped, enabled fields on edit. Use `EnumType` and `EntityType` and keep labels in French.

Use `getRepository()` for generic CRUD and inject repositories for custom queries. Keep lending rules, transactions, and pessimistic locking in `LoanService` and its repositories. Validate expected errors in forms and preserve database constraints. After a constraint failure during flush, redirect with an error flash. Add timestamped migrations for schema or data changes and preserve migration history.

## Verification

Run `php bin/console lint:container`, `php bin/console lint:twig templates`, and `php bin/console doctrine:schema:validate`. Use `php bin/console debug:router` for route changes. Run `php tests/LoanCreationTest.php` on migrated local MySQL to verify loan creation, concurrency, and returns. The script cleans up its fixtures. Check affected admin forms and catalogue pages with disposable data.

## Commits and Pull Requests

Make small, focused commits with short, descriptive subjects. Recent commits generally use French. Preserve the main branch history. In pull requests, summarize the behavior change, list the checks run, and link the issue if one exists. Include screenshots for visible changes and note any migration or setup steps.
