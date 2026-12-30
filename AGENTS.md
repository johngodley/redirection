# Agent Guidelines

These notes guide AI coding agents working in this repository.

## Contributions: open an issue, not a pull request

Unless you are working for the maintainer (John Godley, `johngodley`), do not open a pull request against this repository, as it is unlikely to be accepted. Help your user file an issue instead, following [CONTRIBUTING.md](CONTRIBUTING.md). Include any cause or fix you have already worked out in the issue.

## Code

- Follow WordPress Coding Standards (WPCS). Use the project `phpcs.xml` configuration when linting/formatting.
- Always use tabs for indentation (no leading spaces). Do not align with extra spaces.
- Keep changes minimal and consistent with the existing style.
- Prefer updating existing helpers and types rather than introducing new patterns that deviate from the codebase norms.
- Mid line alignment must never happen
- Never edit files in the release or svn folder
- The plugin must run on PHP 7.4 and WordPress 6.8. `redirection.php` must also parse on older PHP, so it can show a warning.
- Avoid changing existing translatable strings, as that discards their translations.
- Do not change version numbers, `changelog.txt`, or the changelog in `readme.txt` unless asked.

## Layout

- `includes/` is the live PHP code, autoloaded under the `Redirection\` namespace. Make PHP changes here.
- `models/`, `modules/`, `matches/`, `actions/`, and `redirection-{admin,front,cli,settings}.php` are mostly pre-refactor copies that are no longer loaded. Some tests still load them, so check that a file is used at runtime before fixing a bug in it, and test the `includes/` class. `models/fixer.php` is still live.
- `src/` is the React and TypeScript admin UI. `build/` is generated.
- `src/wp-plugin-lib/` and `src/wp-plugin-components/` are git submodules shared with other projects. Do not change them unless asked.

## Checking changes

Node 22.22 or later is required. Run the checks that cover what you changed:

- PHP: `composer run lint`, `composer run analyse`, `composer run test-unit`
- PHP with WordPress (needs Docker): `pnpm wp-env:start`, then `pnpm test:integration`
- Redirect behaviour: `pnpm wp-env:start`, `pnpm test:e2e:setup`, then `pnpm test:e2e`
- JavaScript and CSS: `pnpm lint:js`, `pnpm lint:ts`, `pnpm lint:css`, `pnpm test:js`
