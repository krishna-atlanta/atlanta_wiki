# Repository Guidelines

## Project Structure & Module Organization

This is a CodeIgniter 4 application targeting PHP 8.2+. Application code lives in `app/`: controllers in `app/Controllers`, configuration and routes in `app/Config`, and PHP views in `app/Views`. The portal UI uses `app/Views/layouts` and `app/Views/portal`; its static CSS, JavaScript, and images are in `public/assets/`. Keep the web server document root pointed at `public/`.

Database material is in `database/` (including `atlanta_local_db.sql`). Tests are under `tests/`, with reusable fixtures, seeders, and migrations in `tests/_support/`. Do not modify `vendor/` or generated runtime/log files in `writable/`.

## Build, Test, and Development Commands

- `composer install` installs the locked PHP dependencies.
- `php spark serve` runs the local CodeIgniter development server.
- `composer test` runs the complete PHPUnit suite (equivalent to `vendor\\bin\\phpunit` on Windows).
- `vendor\\bin\\phpunit tests\\unit` runs only the unit tests.

Copy `env` to `.env` and set the base URL and database credentials for local work. Never commit credentials or environment-specific secrets.

## Coding Style & Naming Conventions

Follow the existing CodeIgniter/PHP style: four-space indentation, braces on the same line as declarations, and one class per file. Use PSR-4 namespaces under `App\\` (for example, `App\\Controllers\\ProductController`) and PascalCase class/file names. Use camelCase for methods and variables, and descriptive snake_case only for configuration or database fields. Keep view names lowercase and path-based, such as `portal/index`.

Match the existing HTML/CSS/JavaScript conventions in nearby files; keep presentation assets in `public/assets/` rather than embedding large inline blocks in views.

## Testing Guidelines

PHPUnit 10 is configured by `phpunit.dist.xml`; all tests in `tests/` are discovered. Name test classes `*Test.php`, extend CodeIgniter test cases where appropriate, and name methods `test...`, e.g. `testHomePageShowsPortal()`. Add focused tests for controller behavior and database changes. Configure the `tests` database group before running tests that require MySQL. Coverage reports write to `build/logs/` when coverage is enabled with Xdebug.

## Commit & Pull Request Guidelines

This supplied checkout has no Git history, so no repository-specific commit pattern is available. Use concise imperative subjects, such as `Add product category page`; keep commits narrowly scoped. Pull requests should explain the user-visible change, list test commands run, link any related issue, and include screenshots for portal/UI changes. Call out database schema or `.env` configuration changes clearly.
