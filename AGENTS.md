# AGENTS.md — yii3-ab-testing-outbox

Guidance for AI agents working on this package. Read before changing code.

## What this is

DI definition and params for Yii3 over `rasuvaeff/ab-testing-outbox`. Namespace
`Rasuvaeff\Yii3AbTestingOutbox`, one `@internal` class: `TrackerFactory` reads the params
and builds the tracker. The messages, their ids and types belong to
`rasuvaeff/ab-testing-outbox`; the public API here is `config/params.php` and the binding
of `EventTracker`.

## Golden rules

1. **Verification is mandatory.** Never claim "done" without a fresh green
   `composer build`. "Should work" does not count.
2. **No suppressions.** No `@psalm-suppress`, no baseline. Fix the root cause.
3. **Only an exposure may be lost.** `failSafeExposures` wraps exposures alone: a
   conversion or a refund that is not written must fail the transaction of the order.
4. **Preserve the public contract.** Update README + tests with any API change.

## Commands

No PHP/Composer on the host — run in Docker via the `composer:2` image.

```bash
docker run --rm -v "$PWD":/app -w /app composer:2 composer build
docker run --rm -v "$PWD":/app -w /app composer:2 composer cs:fix
docker run --rm -v "$PWD":/app -w /app composer:2 composer psalm
docker run --rm -v "$PWD":/app -w /app composer:2 composer test
docker run --rm -v "$PWD":/app -w /app composer:2 composer release-check
```

Or with Make:

```bash
make build
make cs-fix
make psalm
make test
make test-coverage
make mutation
make release-check
```

`composer.lock` is gitignored (library).
`make test-coverage` and `make mutation` bootstrap `pcov` inside the
`composer:2` container because the base image has no coverage driver.

## Invariants & gotchas

- `EventTracker` is the one key bound here. `Outbox` belongs to the storage package,
  `ExperimentProvider` to the application or `yii3-ab-testing-db`.
- An unknown param throws: a misspelt `failSafeExposures` would be found on the day the
  outbox fails.
- `config/*.php` are outside cs and psalm; `ConfigWiringTest` builds them with a real
  container. After a change there run `bin/config-merge-harness` of the monorepo with
  the family and `yii3-outbox-db` as well.
- Code: `declare(strict_types=1)`, `final readonly class`, `#[\Override]`,
  explicit types.
- `examples/` is part of the public contract: keep scripts runnable and update
  `examples/README.md` when example usage changes.
- **CI workflows are SHA-pinned.** Every `uses:` in `.github/workflows/*.yml`
  references a 40-char commit SHA with a `# vN` trailing comment
  (e.g. `actions/checkout@<sha> # v4`). Never revert to floating `@vN` tags.
  Updates go through Dependabot, which bumps the SHA and preserves the comment.
  Workflows also carry `permissions: { contents: read }` at workflow level and
  `persist-credentials: false` on every `actions/checkout` step. Verify with
  `zizmor --persona=auditor .github/` — must report no `unpinned-uses`,
  `excessive-permissions`, or `artipacked` findings.

## When you finish

- Update `README.md` **and `README.ru.md`** (both languages, same commit), and
  `examples/`, `llms.txt` and `resources/skills/` if usage changed; update
  `CHANGELOG.md` when releasing.
- Re-run `composer build`; if the change affects the public API or release
  process, also run `make release-check`. Paste the output.
