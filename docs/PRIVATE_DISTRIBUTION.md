# Private Composer Distribution

This document is the authoritative installation guide for consuming `sohrabazinfar/laravel-taxonomy` while the repository is private and no tagged release exists. The package includes taxonomy management and native Spatie Media Library integration; `spatie/laravel-medialibrary` is installed automatically as a Composer dependency.

Nothing in this guide changes package metadata, dependencies, tags, or repository visibility. It documents installation only.

## Why path repositories

Composer maps one `composer.json` per VCS repository root. The repository is private, so Packagist cannot crawl it, and unauthenticated VCS installs fail. For a local checkout, the recommended method is a single Composer path repository pointing at the repository root.

## Requirements

- PHP 8.4 or newer.
- Laravel 13 or newer.
- Git and Composer 2.
- PHP extensions `ext-exif`, `ext-fileinfo`, `ext-json`, `ext-mbstring`, and `ext-zlib` for Spatie Media Library. `ext-gd` or `ext-imagick` is only needed when image conversions are configured.

Do not install with `--ignore-platform-req=ext-exif` for a real deployment. Production and application CI must provide the extension.

## Obtaining the checkout

Clone the monorepo once, anywhere the application build can read it. The examples below assume a sibling directory named `laravel-taxonomy`:

```bash
git clone git@github.com:sohrabazinfar/laravel-taxonomy.git ../laravel-taxonomy
```

Keep the checkout on `main`. A different branch changes the version Composer infers for the path package (see [Version semantics](#version-semantics-and-pinning)).

## Recommended configuration

Add one path repository to the application's `composer.json`. Paths are relative to the application's `composer.json` unless absolute.

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "../laravel-taxonomy",
            "options": {
                "symlink": true,
                "versions": {
                    "sohrabazinfar/laravel-taxonomy": "1.0.0"
                }
            }
        }
    ],
    "require": {
        "sohrabazinfar/laravel-taxonomy": "^1.0"
    },
    "minimum-stability": "stable",
    "prefer-stable": true
}
```

Then:

```bash
composer update
```

### Why the `versions` override

The `versions` option assigns a synthetic version to the path package. Without an override, Composer infers the version from the checkout's Git branch, typically `dev-main`, and the application must request `dev-main` with `@dev` stability instead.

The synthetic version describes the **shape** of the checkout, not a published release. The installed code is always whatever the checkout contains, so the same `1.0.0` label can point at different code on different machines. This is expected until tagged releases exist.

### Local versus CI and production

| Context | `symlink` | Effect |
|---|---|---|
| Local development | `true` | `vendor/` links to the checkout; edits in the checkout are live. There is no content update step. |
| CI / production image build | `false` | Installed content is copied from the checkout at install time. |

For CI and production, change `symlink` to `false`. With `symlink: false`, installed files are copies and do not depend on the checkout existing at application runtime.

## Local development

1. Clone the repository as shown above and keep it on `main`.
2. Install in the application with the configuration above (`symlink: true`).
3. Edit inside the checkout. Changes are visible immediately through the symlink.

To switch the checkout to another branch or pull new commits, refresh the installed package content. `composer update`, `composer update -W`, and `composer require` do **not** re-copy path package content when the package's `composer.json` has not changed; the lock reference stays the same. Use one of:

```bash
composer reinstall sohrabazinfar/laravel-taxonomy
```

or remove the installed copy and reinstall from the lock:

```bash
rm -rf vendor/sohrabazinfar/laravel-taxonomy
composer install
```

Deleting `vendor/` and running `composer install` also copies current content, but note that the lock reference is content-derived and may not change, so a fresh install in a clean environment is the only way to be certain every machine resolved identical content.

## CI

Use a second checkout of the repository so the build does not depend on a pre-existing sibling directory:

```yaml
jobs:
  build:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4

      - uses: actions/checkout@v4
        with:
          repository: sohrabazinfar/laravel-taxonomy
          ref: main
          path: .deps/laravel-taxonomy
          token: ${{ secrets.TAXONOMY_REPO_TOKEN }}

      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.4'
          extensions: exif, fileinfo, json, mbstring, zlib

      - run: composer install --no-dev --prefer-dist --no-interaction
```

Configure the path repository relative to the application root:

```json
{
    "repositories": [
        {
            "type": "path",
            "url": ".deps/laravel-taxonomy",
            "options": {
                "symlink": false,
                "versions": {
                    "sohrabazinfar/laravel-taxonomy": "1.0.0"
                }
            }
        }
    ]
}
```

`TAXONOMY_REPO_TOKEN` is a repository secret containing a token with read access to this private repository. The second checkout needs it; the application repository checkout does not. Because the checkout supplies the files, the path strategy itself needs no Composer authentication.

Commit `composer.lock` and run `composer install`, not `composer update`, so CI consumes the reviewed dependency set.

If the application and this repository are built in the same workflow with a single checkout available, the second checkout is unnecessary as long as the path URL resolves to that checkout.

## Production

Prefer a build artifact: run `composer install` during the image or release build, with the checkout present at build time, then ship the application together with `vendor/`. Recommended flags:

```bash
composer install --no-dev --prefer-dist --no-interaction
```

- Keep `symlink` set to `false` so the deployed `vendor/` holds real copies.
- Do not run `composer update` in production.
- If the server must install dependencies itself, the checkout has to be present on the server at install time at the configured path. If it is not, copy the package into the deployable tree and point the path repository there instead.

Either way, the running application must not depend on the repository checkout after dependencies are installed.

## Alternative: VCS installation

The package can also be installed directly from its Git repository with Composer's VCS repository type:

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/sohrabazinfar/laravel-taxonomy.git"
        }
    ],
    "require": {
        "sohrabazinfar/laravel-taxonomy": "dev-main#<commit-sha>"
    }
}
```

```bash
composer update
```

Details:

- `dev-main#<commit-sha>` pins the exact commit. Without the fragment, Composer follows the tip of `main`.
- VCS installation requires authentication for the private repository (see [Authentication](#authentication)).
- The package still has no tagged release. When one exists, replace the dev constraint with the released `^1.0` constraint.

## Version semantics and pinning

- With a path repository, the synthetic version comes from the branch checked out at the path, or from the `versions` override when present. Feature branches often infer `dev-<branch>`, so keep the checkout on `main` or keep the override shown here.
- Path repositories cannot pin a commit. Their `options.reference` accepts only `auto`, `config`, or `none`. Pinning is available through the VCS route or by checking out the repository at the desired commit before installing.
- With `symlink: false`, the lock records a content-derived reference, not a Git commit.
- With `symlink: true`, the installed code is the live checkout, including uncommitted edits.

For reproducible application builds, use `symlink: false`, commit `composer.lock`, and control the repository checkout (branch or commit) in the build pipeline.

## Authentication

The recommended path strategy reads files from a checkout, so it needs Git access, not Composer access. Use SSH (`git@github.com:...`) with a deploy key or agent, or an HTTPS personal access token stored by your CI's Git configuration.

Composer-level authentication is needed only for the VCS alternative:

```bash
export COMPOSER_AUTH='{"github-oauth":{"github.com":"<read-only-token>"}}'
```

or, persistently in the Composer home directory:

```bash
composer config --global github-oauth.github.com <read-only-token>
```

Guidance:

- Use a read-only token or a read-only deploy key scoped to this repository.
- Never place a token in a repository URL. Composer records repository URLs in `composer.lock`, which would leak the credential.
- Do not commit `auth.json`. Keep it gitignored or supply `COMPOSER_AUTH` at runtime.
- `GITHUB_TOKEN` works for checkouts of the same repository in GitHub Actions. A cross-repository checkout needs a separate token secret (`TAXONOMY_REPO_TOKEN`), a deploy key, or a GitHub App installation.

## Troubleshooting

| Symptom | Cause | Resolution |
|---|---|---|
| Changes to the checkout are not picked up | Path package content is not refreshed by `composer update`. | Run `composer reinstall sohrabazinfar/laravel-taxonomy` or delete `vendor/` and run `composer install`. |
| `ext-exif` missing during install | Spatie Media Library requires it. | Install the extension; do not use `--ignore-platform-req` in deployment. |
| Authentication prompt or 404 from GitHub | Private repository and no credential. | Use SSH/deploy key for the checkout, or `COMPOSER_AUTH` for the VCS route. |
| `media` table missing at runtime | Spatie's migration was not published or run. | Run `php artisan vendor:publish --provider="Spatie\MediaLibrary\MediaLibraryServiceProvider" --tag="medialibrary-migrations"` then `php artisan migrate`. |

## Path to a published release

When the package is ready for a tagged release:

1. Tag the repository and publish it to Packagist.
2. Replace the path repository in applications with a normal `composer require` constraint.
3. Keep publishing Spatie's migration as documented in [MEDIA.md](MEDIA.md#installation).

Until then, the path repository configuration on this page is the supported installation path.
