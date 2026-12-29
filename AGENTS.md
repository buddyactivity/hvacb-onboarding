# AGENTS.md

Notes for an AI agent working in this repository. Short on purpose.

## What this repo is

The HVACB Onboarding WordPress plugin. Sites install it from a **GitHub release**, not
WordPress.org. `hvacb-onboarding.php` registers
`wpboilerplate/wpb-updater-checker-github`, which checks this repo.

## Release a new version

1. **Bump the version in two places.** They must match the tag or the build fails.
   - `hvacb-onboarding.php` → `* Version:` header
   - `hvacb-onboarding.php` → `define( 'HVACB_ONBOARDING_VERSION', ... )`
2. **Check syntax** (what CI runs):
   ```
   find . -path ./vendor -prune -o -name '*.php' -print0 | xargs -0 -n1 php -l
   ```
3. **Commit, tag, push.** Bare semver, no `v`:
   ```
   git commit -m "Release <version>"
   git tag -a <version> -m "..."    # annotated; its text is the release-notes fallback
   git push origin main && git push origin <version>
   ```
4. **Create the GitHub release** — `gh release create <version> -R buddyactivity/hvacb-onboarding --latest --notes-file <file>`.
   Pushing the tag starts the build, which waits for the release, then attaches
   `hvacb-onboarding.zip`.
5. **Verify**: build green, and the release has the zip asset.

## Update a site

Install `hvacb-onboarding.zip` **from the release assets**. Never a source archive — those
have no `vendor/`, so the update checker disappears and the site silently stops seeing
updates. After one such install, updates arrive in wp-admin by themselves.

## Rules that are easy to break

- **`vendor/` is not committed.** CI builds it with `composer install --no-dev`. It *is*
  shipped in the zip, because the plugin loads `vendor/autoload.php` at runtime.
- **Only a published release produces an update.** Pushing a tag or a commit to `main`
  does nothing visible to sites — detection is filtered to the release strategy.
- **A release with no zip asset offers nothing** rather than a broken update.
- **Keep the `class_alias` in `hvacb-onboarding.php`.** The updater package imports
  `…\v5\PucFactory`, which does not exist in the installed plugin-update-checker. Without
  the alias, wp-admin fatals on every request.
- **The `*.bak-*` and `*-bak-*.txt` files are editing history, not code.** 39 of them
  against 13 live files. They stay in git and are excluded from the zip; the build fails
  if one reaches it. Don't ship them, don't treat them as sources.

## Watch out on sites

The plugin directory was renamed (`hvacb-salon-claim` → `hvacb-onboarding`). A site that
had the old one may still carry an inactive copy, and a stale Settings menu link pointing
at the old `page=hvacb-salon-claim` slug.

## Sister repo

`buddyactivity/hvacb` uses the identical release machinery and has its own `AGENTS.md`,
with more detail on the toolchain. Fixes to the update path usually belong in both.
