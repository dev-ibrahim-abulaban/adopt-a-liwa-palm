# Agent skills

Claude Code loads these skills from `.claude/skills/` for anyone working in this repository. Each one was copied from a public source on 8 Dec 2026, read in full before adding, and kept under its original licence (the licence file sits in each skill's folder).

| Skill | Source (commit) | Licence | Use it for |
|---|---|---|---|
| `frontend-design` | [anthropics/skills](https://github.com/anthropics/skills) (`c82f95b`) | Apache 2.0 | Visual direction, typography and copy for new pages |
| `webapp-testing` | [anthropics/skills](https://github.com/anthropics/skills) (`c82f95b`) | Apache 2.0 | Playwright checks and screenshots of `/en` and `/ar` |
| `ui-ux-pro-max` | [nextlevelbuilder/ui-ux-pro-max-skill](https://github.com/nextlevelbuilder/ui-ux-pro-max-skill) (`a3cceff`) | MIT | UX rules, accessibility, RTL checks, stack guidance (Next.js, Laravel). Its `scripts/tests/` folder was left out |
| `systematic-debugging` | [obra/superpowers](https://github.com/obra/superpowers) (`22f0b46`) | MIT | Root cause first when something breaks |
| `verification-before-completion` | [obra/superpowers](https://github.com/obra/superpowers) (`22f0b46`) | MIT | Run the check before saying it works |

Local change: `systematic-debugging` pointed to two other Superpowers skills by their plugin names; those lines now point to the local skill or describe the step directly.

Laravel, Filament and Next.js have no skill source above the bar we set (about 50K GitHub stars). The official Laravel skills come with [laravel/boost](https://github.com/laravel/boost), installed inside a Laravel app with `php artisan boost:install`. Next.js 16 ships its own docs in `node_modules/next/dist/docs/`, which `src/web/AGENTS.md` already points to.
