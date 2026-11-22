# Fit Sport Claude Code setup
Install this folder in **the Laravel repository root** alongside `CLAUDE.md` (the root instructions are NOT inside `.claude`).

1. Extract the ZIP into project root so you get `CLAUDE.md` + `.claude/agents/` + `.claude/settings.json` + `.claude/hooks/` + `.claude/docs/`.
2. Install Python 3 for hook execution (`python --version`; on Windows use Python command alias or modify settings to `py -3 ...`); also PHP, Composer, Node/npm, MySQL, Redis if chosen.
3. Open Claude Code from repository root and paste `START_PROMPT_FOR_CLAUDE.md`.
4. Inspect `.claude/settings.json` before trusting commands. The hooks execute local scripts using your shell. Reload/restart Claude Code to apply changed settings.
5. Hook runs after each Claude Write/Edit/MultiEdit event, and on Stop. Backend `php artisan test` runs for PHP changes; front `npm run test:unit`, `npm run typecheck`, `npm run build` when scripts exist for Vue/TS/CSS/JSON; full checks on Stop. This can be slower and is intentional. Add `test:unit` and `typecheck` scripts when bootstrapping. Real browser/Playwright E2E must be run by agent or CI additionally. For browser tool and shell changes not represented as Write/Edit, main agent MUST explicitly run tests.
6. Hooks skip before app/dependencies exist and report SKIP; do not mistake skips for passes. Use an isolated testing database and .env.testing; never run tests against production.
7. Inspect outputs and approve actual content, image rights, addresses and legal text before launch.

Official Claude Code references: https://code.claude.com/docs/en/sub-agents and https://code.claude.com/docs/en/hooks
