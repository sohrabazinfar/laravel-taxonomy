# Private Composer Distribution

This document is the authoritative installation guide for consuming these packages while the repository is private and no tagged release exists:

- `sohrabazinfar/laravel-taxonomy` (core), at the repository root.
- `sohrabazinfar/laravel-taxonomy-spatie-media` (optional media integration), at `packages/laravel-taxonomy-spatie-media/`.

Both packages are installed from a single Git checkout of this monorepo with **two Composer path repositories**. This is the official and recommended method. It is the only method that installs the media package today, because the media package lives in a subdirectory and cannot be discovered through a VCS repository pointed at the monorepo root.

Nothing in this guide changes package metadata, dependencies, tags, or repository visibility. It documents installation only.

## Why path repositories

Composer maps one `composer.json` per VCS repository root. Verified behavior:

- A `vcs` repository pointed at `https://github.com/sohrabazinfar/laravel-taxonomy.git` resolves the **core** package only. Requiring the media package name through it fails with "could not find package".
- Composer ignores the `repositories` section of a dependency. The media package's own path repository to `../..` exists for its local test suite and does not help an application resolve core. The application must declare both repositories itself.
- The repository is private, so Packagist cannot crawl it, and unauthenticated VCS installs fail.

Therefore the application declares both packages as path repositories against the same checkout.

## Requirements

- PHP 8.4 or newer.
- Laravel 13 or newer.
- Git and Composer 2.
- Core: no Spatie dependency.
- Media: `spatie/laravel-medialibrary` `^11.23` is installed as its dependency. Spatie Media Library requires `ext-exif`, `ext-fileinfo`, `ext-json`, `ext-mbstring`, and `ext-zlib`. `ext-gd` or `ext-imagick` is only needed if the application adds its own image conversions.

Do not install with `--ignore-platform-req=ext-exif` for a real deployment. That flag appears in this repository's CI-style validation only because the documentation sandbox lacks `ext-exif`; production and application CI must provide the extension.

## Obtaining the checkout

Clone the monorepo once, anywhere the application build can read it. The examples below assume a sibling directory named `laravel-taxonomy`:

```bash
git clone git@github.com:sohrabazinfar/laravel-taxonomy.git ../laravel-taxonomy
```

Keep the checkout on `main`. A different branch changes the version Composer infers for the path packages (see [Version semantics](#version-semantics-and-pinning)).

## Recommended configuration

Add both path repositories to the application's `composer.json`. Paths are relative to the application's `composer.json` unless absolute.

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
        },
        {
            "type": "path",
            "url": "../laravel-taxonomy/packages/laravel-taxonomy-spatie-media",
            "options": {
                "symlink": true,
                "versions": {
                    "sohrabazinfar/laravel-taxonomy-spatie-media": "1.0.0"
                }
            }
        }
    ],
    "require": {
        "sohrabazinfar/laravel-taxonomy": "^1.0",
        "sohrabazinfar/laravel-taxonomy-spatie-media": "^1.0"
    },
    "minimum-stability": "stable",
    "prefer-stable": true
}
```

Then:

```bash
composer update
```

If the application only needs the core package, declare only the first path repository and require only `sohrabazinfar/laravel-taxonomy`.

### Why the `versions` overrides

The `versions` option assigns a synthetic version to each path package. It is what makes the two packages resolve together deterministically:

- The media package requires core as `^1.0@dev || dev-main`. The override presents core as a stable `1.0.0`, which satisfies that constraint.
- Without an override, Composer infers the version from the checkout's Git branch, typically `dev-main`, and the application must request `dev-main` with `@dev` stability instead.

The synthetic version describes the **shape** of the checkout, not a published release. The installed code is always whatever the checkout contains, so the same `1.0.0` label can point at different code on different machines. This is expected until tagged releases exist.

### Local versus CI and production

| Context | `symlink` | Effect |
|---|---|---|
| Local development | `true` | `vendor/` links to the checkout; edits in the checkout are live. There is no content update step. |
| CI / production image build | `false` | Installed content is copied from the checkout at install time. |

For CI and production, change both `symlink` values to `false`. With `symlink: false`, installed files are copies and do not depend on the checkout existing at application runtime.

## Local development

1. Clone the monorepo as shown above and keep it on `main`.
2. Install in the application with the configuration above (`symlink: true`).
3. Edit inside the checkout. Changes are visible immediately through the symlink.

To switch the checkout to another branch or pull new commits, refresh the installed package content. `composer update`, `composer update -W`, and `composer require` do **not** re-copy path package content when the package's `composer.json` has not changed; the lock reference stays the same. Use one of:

```bash
# Refresh content for both packages in place
composer reinstall sohrabazinfar/laravel-taxonomy sohrabazinfar/laravel-taxonomy-spatie-media
```

or remove the installed copies and reinstall from the lock:

```bash
rm -rf vendor/sohrabazinfar/laravel-taxonomy vendor/sohrabazinfar/laravel-taxonomy-spatie-media
composer install
```

Deleting `vendor/` and running `composer install` also copies current content, but note that the lock reference is content-derived and may not change, so a fresh install in a clean environment is the only way to be certain every machine resolved identical content.

## CI

Use a second checkout of the monorepo so the build does not depend on a pre-existing sibling directory:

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

Configure the path repositories relative to the application root:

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
        },
        {
            "type": "path",
            "url": ".deps/laravel-taxonomy/packages/laravel-taxonomy-spatie-media",
            "options": {
                "symlink": false,
                "versions": {
                    "sohrabazinfar/laravel-taxonomy-spatie-media": "1.0.0"
                }
            }
        }
    ]
}
```

`TAXONOMY_REPO_TOKEN` is a repository secret containing a token with read access to this private repository. The second checkout needs it; the application repository checkout does not. Because the checkout supplies the files, the path strategy itself needs no Composer authentication.

Commit `composer.lock` and run `composer install`, not `composer update`, so CI consumes the reviewed dependency set.

If the application and this repository are built in the same workflow with a single checkout available, the second checkout is unnecessary as long as the path URLs resolve to that checkout.

## Production

Prefer a build artifact: run `composer install` during the image or release build, with the checkout present at build time, then ship the application together with `vendor/`. Recommended flags:

```bash
composer install --no-dev --prefer-dist --no-interaction
```

- Keep both `symlink` options set to `false` so the deployed `vendor/` holds real copies.
- Do not run `composer update` in production.
- If the server must install dependencies itself, the checkout has to be present on the server at install time at the configured path. If it is not, copy both package directories into the deployable tree (for example under `packages/`) and point the path repositories there instead.

Either way, the running application must not depend on the monorepo checkout after dependencies are installed.

## Alternative: VCS install for core alone

The core package can be installed directly from its Git repository with Composer's VCS repository type. This is supported for **core only**. It does **not** install the media package, which is not visible through the monorepo VCS root.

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
- This route cannot be extended to the media package. For media, use the dual path repository configuration above.

## Version semantics and pinning

- With a path repository, the synthetic version comes from the branch checked out at the path, or from the `versions` override when present. Feature branches often infer `dev-<branch>`, which does not satisfy the media package's core constraint unless the override is used. Keep the checkout on `main`, or keep the overrides shown here.
- Path repositories cannot pin a commit. Their `options.reference` accepts only `auto`, `config`, or `none`. Pinning is only available through the VCS route for core, or by checking out the monorepo at the desired commit before installing.
- With `symlink: false`, the lock records a content-derived reference, not a Git commit.
- With `symlink: true`, the installed code is the live checkout, including uncommitted edits.

For reproducible application builds, use `symlink: false`, commit `composer.lock`, and control the monorepo checkout (branch or commit) in the build pipeline.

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

## Verified behavior

The commands and results below were executed on 2026-12-03 against this monorepo with PHP 8.4 and Composer 2:

- Dual path repositories with `versions: 1.0.0` and `symlink: true`, requiring `^1.0` for both packages: resolved and installed `sohrabazinfar/laravel-taxonomy 1.0.0` and `sohrabazinfar/laravel-taxonomy-spatie-media 1.0.0` as path packages, together with `spatie/laravel-medialibrary 11.23.15`.
- The same configuration with relative paths under `.deps/` and `symlink: false`: installed copied directories, and `composer reinstall sohrabazinfar/laravel-taxonomy` replaced local edits with the checkout content.
- `composer install --no-dev --prefer-dist --no-interaction` from the generated lock: installed both path packages and omitted dev tooling.
- VCS core install with `dev-main#25c457f3c18e59c3ebe55163e5fdd4ca62020b58` against the real private repository: locked and installed `sohrabazinfar/laravel-taxonomy` at source reference `25c457f3c18e59c3ebe55163e5fdd4ca62020b58`.
- A VCS repository at the monorepo root does not expose the media package, and a media-only path repository cannot resolve core because dependency `repositories` are ignored.

The validation runs used `--ignore-platform-req=ext-exif` because the sandbox lacks `ext-exif`. That is a sandbox limitation, not a supported deployment configuration.

Not verified in this repository: an actual GitHub Actions run of the CI snippet above, and a full Laravel application boot with both packages. The commands are composed from verified Composer behavior and standard Actions usage.

## Troubleshooting

| Symptom | Cause | Resolution |
|---|---|---|
| "could not find package sohrabazinfar/laravel-taxonomy-spatie-media" | Only a VCS repository was declared, or the path URL points at the monorepo root. | Add the second path repository pointing at `packages/laravel-taxonomy-spatie-media`. |
| "could not find package sohrabazinfar/laravel-taxonomy" | Only the media path repository was declared. | Declare the core path repository too; dependency repositories are ignored. |
| Package requires core `^1.0@dev || dev-main`, found `dev-feature/x` | Checkout is not on `main` and no `versions` override is set. | Check out `main` or add the `versions` override. |
| Changes to the checkout are not picked up | Path package content is not refreshed by `composer update`. | Run `composer reinstall <package>` or delete `vendor/` and run `composer install`. |
| `ext-exif` missing during install | Spatie Media Library requires it. | Install the extension; do not use `--ignore-platform-req` in deployment. |
| Authentication prompt or 404 from GitHub | Private repository and no credential. | Use SSH/deploy key for the checkout, or `COMPOSER_AUTH` for the VCS route. |

## Path to a published release

When the packages are ready for tagged releases:

1. Split the media package into its own repository (Packagist maps one package per repository root).
2. Change the media package's core constraint from `^1.0@dev || dev-main` to `^1.0` and remove its development path repository.
3. Tag both packages and publish them, then replace the path repositories in applications with normal `composer require` constraints.

Until then, the configuration on this page is the supported installation path.
