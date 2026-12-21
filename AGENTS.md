# AGENTS.md

How coding agents should work on ShelterKit Donations. Read
[CONTRIBUTING.md](CONTRIBUTING.md) before changing anything: it covers setup,
the quality gates, coding standards, translations and the names that must
never change. [RELEASING.md](RELEASING.md) covers releases, what each gate is
for and the security sniff baseline, and [tests/README.md](tests/README.md)
the three test suites. This file lists what is easy to get wrong despite them.

## Files this repository only carries

- **`includes/shelterkit/` and `bin/sync-shelter-profile.sh`** are copies from
  [shelterkit-profile](https://github.com/jwincek/shelterkit-profile).
- **Every script in `bin/` that starts with the shelterkit-dev notice** is a
  copy from [shelterkit-dev](https://github.com/jwincek/shelterkit-dev):
  `build-dist.sh`, `check-screenshots.sh`, `install-wp-tests.sh`,
  `sync-shelterkit-dev.sh` and `versions.php`.

Never edit either kind here: CI compares each copy with the release it claims
to be, and fails on any difference. Change the source repository, release it,
then sync, as RELEASING's "The shared ShelterKit files" explains.

## What fails quietly, or late

- **Indent with four spaces, not tabs,** unlike most WordPress code. Match the
  file you are editing.
- **Regenerate the translation template** with the command in CONTRIBUTING's
  "Translations" whenever a translatable string is added, removed or moved.
  Line references count, so a line added above a string moves it. Use
  WP-CLI 3.x, as CI does: 2.x lays the file out differently. Run it in a
  folder named `shelterkit-donations`, because `make-pot` builds the
  `Report-Msgid-Bugs-To` header from the folder's name.
- **A security sniff finding outside RELEASING's "Security sniff baseline" is
  real.** Fix it. Don't silence it with `phpcs:ignore` to get CI green.
- **Donations are real payments.** Tests create orders directly, as the
  `tests/wc/` suite does, and never reach a payment gateway.
- **The `AUDIT-*.md` files are history.** They review version 1.1.1, under the
  plugin's earlier names, and much has changed since. Check the current code
  before acting on a finding in them.
- **After changing `composer.json`, refresh only the lock's hash:**
  `composer update --lock --no-install --no-scripts --no-plugins`. Then check
  that `composer.lock` changed only its `content-hash`: a Composer older than
  the one that wrote the lock also rewrites `plugin-api-version`, which should
  be put back.
- **A fix comes with the test that would have caught it,** and that test fails
  once the fix is reverted. Try it.

## Pull requests and releases

A person reviews and merges pull requests, and decides when to release. Agents
prepare both, and don't merge.

- **Work on a branch** and open a pull request. `main` is what releases are
  tagged from.
- **Never push a `v*` tag unless asked.** It starts the release workflow,
  which publishes to GitHub and WordPress.org.
- **Add an entry under `## [Unreleased]` in [CHANGELOG.md](CHANGELOG.md)** for
  anything a site, a developer or a contributor would notice. A change only
  to docs needs none.
- **Put every `@` word in backticks** in commit messages, pull request
  descriptions, issues, comments and release notes, docblock tags such as
  `@since` and `@param` included. GitHub links a bare one to the account of
  that name, and in a pull request, issue or comment notifies that person.

## This repository is public

Nothing about a particular shelter, site, person or machine goes into code,
tests, fixtures, commits, pull requests or issues: no real donor, member or
order data, no keys, no site URLs, no local paths. Invent example data.

## Markdown

Hard-wrap Markdown at about 79 columns, like the other docs here.
