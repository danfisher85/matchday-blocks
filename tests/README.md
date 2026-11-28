# Tests and checks

All checks run in GitHub Actions (`.github/workflows/ci.yml`) on every push
and pull request. To run them locally:

```bash
composer install            # once
composer lint               # PHP syntax on every file
composer phpcs              # WordPress coding standards + PHP 7.4 compatibility (phpcs.xml.dist)
composer test               # PHPUnit unit tests (tests/Unit)
composer check              # all three

npm ci                      # once
npm run lint:js             # node --check on assets/js
npm run build               # rebuild build/ and assets/css/blocks.css
```

CI also rebuilds `build/` and `assets/css/blocks.css` and fails if they differ
from the committed files, so run `npm run build` and commit the result after
changing anything in `src/` or `assets/css/src/`.

## Unit tests

The PHP tests use Brain Monkey to stub WordPress functions, so they need no
WordPress install or database. Options and transients are kept in memory,
HTTP requests are answered from the test, and logo files go to an in-memory
filesystem (`tests/stubs/class-fake-filesystem.php`).

- `TournamentDataTest`: fetching and caching, the fallback to the last good
  data during an API outage, and the local logo cache (sizes, validation,
  cleanup).
- `SettingsTest`: Tournament ID and cache time sanitizing.
- `BlocksManagerTest`: the helpers used by the templates (ordinals, match
  titles, dates, error messages).
- `BlockRenderTest`: renders every `src/*/render.php` with the synthetic
  tournament in `tests/fixtures/tournament.json`. PHPUnit turns notices into
  failures, so a missing optional API field shows up here.

## Releases

1. Bump the version in the `matchday-blocks.php` header, the
   `MATCHDAY_BLOCKS_VERSION` constant and the readme `Stable tag`, and add a
   changelog entry for it.
2. Run `npm run build`, commit, and push.
3. Push a tag with the version, e.g. `git tag 1.1.4 && git push origin 1.1.4`.

The tag runs `.github/workflows/deploy.yml`. It checks that the tag, the plugin
header, `MATCHDAY_BLOCKS_VERSION`, the readme `Stable tag` and the changelog
agree, and that the committed build matches the sources. Then it commits the
release to WordPress.org SVN (trunk and `tags/<version>`). The files listed in
`.distignore` are left out of the release.

To try it without committing anything, run the workflow manually from the
Actions tab with "Dry run" checked; the release zip is attached to the run.

The repository needs the secrets `SVN_USERNAME` and `SVN_PASSWORD` (a
WordPress.org account with commit access to the plugin).
