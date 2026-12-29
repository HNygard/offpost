# Offpost

- Work from the repo root. Keep diffs focused and use `git --no-pager diff`.
  Before and after each tool use report confidence in its usefulness (0–10).
- Update [feature docs](docs/) and [README](README.md) with capabilities.
  Stage and commit completed changes without asking. Explain what and why
  in detail. Push only when asked.
- Change CLAUDE.md, .claude/ and CODEOWNERS paths only by PR. Keep rules
  here and references in unguarded docs/ or nearby READMEs.

## Security

Never read, edit or commit .env files, config/secrets files, PEM files
or anything containing credentials, API keys or tokens. Use environment
variables for secrets. Keep credentials out of logs and output.

## Tests

- Run tests after changes. Follow [development commands](docs/development-commands.md)
  and restart after adding migrations. For container-only unit tests use
  [run-tests-in-container](.claude/skills/run-tests-in-container/SKILL.md).
- Structure tests with `// :: Setup`, `// :: Act`, `// :: Assert`.
  Fail clearly on missing requirements. Never skip tests.
- Use fixed inputs and sequential or fixed unique IDs. Never use random
  or clock-derived test data. Use assertEquals for predictable results.
  Reserve containment assertions for variable ordering, dynamic output
  or checks specifically for presence.
- Add context without restating assertions. For array size failures include
  the array via `json_encode(..., JSON_PRETTY_PRINT)`.
