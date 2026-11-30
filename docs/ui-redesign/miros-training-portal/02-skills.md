# Installed skills discovery and usage

Discovery used the skill catalog supplied to this agent by the execution environment and direct inspection of the corresponding `SKILL.md` files. There is no exposed `skills.list` runtime API in this session. Filesystem presence, catalog availability, instruction reading, and a successful tool invocation are distinct facts; this report does not imply a missing discovery API was called.

Project skill root: `/home/hizal/trainingWeb/.agents/skills`. Personal skill root: `/home/hizal/.agents/skills`. System and plugin catalogs are also present in the session. A targeted filesystem listing found seven project `SKILL.md` entries and fourteen personal entries. Selection followed the project's instruction to use the smallest relevant combination, rather than activating the entire library.

| Skill | Read source | Purpose and application |
|---|---|---|
| `impeccable` | `/home/hizal/trainingWeb/.agents/skills/impeccable/SKILL.md` | Redesign direction, homepage hierarchy, distinct public/staff surfaces, craft floor, real rendered review, empty/error/loading states, and truthful copy. Supporting new-work and craft-floor references were inspected. The user's pinned gold/orange/black direction takes priority over previous project teal styling. |
| `tailwindcss-development` | `/home/hizal/trainingWeb/.agents/skills/tailwindcss-development/SKILL.md` | Tailwind 4 utilities, centralized `@theme` colour aliases, responsive layouts, shared controls, and scoped styling in existing Blade views. |
| `laravel-best-practices` | `/home/hizal/trainingWeb/.agents/skills/laravel-best-practices/SKILL.md` | Laravel PHP presentation changes, existing structure, explicit typing, existing authentication/policies, named routes, and supported panel configuration. |
| `fixing-accessibility` | `/home/hizal/.agents/skills/fixing-accessibility/SKILL.md` | Form names, described errors, heading structure, menu expansion/Escape behavior, focus visibility, keyboard controls, and accessible unavailable-service notices. |
| `browser-automation` | `/home/hizal/.agents/skills/browser-automation/SKILL.md` | Genuine rendered screenshots and semantic browser journeys, observed UI states, bounded waits, explicit widths, and synthetic fixtures in the isolated backend. Browser outcomes must be read from current-run evidence. |
| `testing-best-practices` | `/home/hizal/trainingWeb/.agents/skills/testing-best-practices/SKILL.md` | Existing PHPUnit suite, meaningful coverage, dependency isolation, focused failure diagnosis, and truthful reporting of changed presentation expectations. |
| `code-review-checklist` | `/home/hizal/.agents/skills/code-review-checklist/SKILL.md` | Review changed PHP against existing authorization, business logic, destructive actions, and maintainability. Current scoped review evidence is `admin-review.json` in the isolated runtime. |
| `cc-skill-security-review` | `/home/hizal/.agents/skills/cc-skill-security-review/SKILL.md` | Privacy and credential handling, retained input/permission protections, no secret values in reports, no new external delivery, and fail-closed isolation review. Its detailed-guide reference was consulted for the focused scope; framework migration examples were not adopted. |
| `verification-before-completion` | `/home/hizal/.agents/skills/verification-before-completion/SKILL.md` | Fresh baseline and current comparison results, explicit unavailable SQL verification, honest distinction between screenshots, code review, functional tests, and unexecuted checks. |

## Version and tool boundaries

Installed package versions observed in the existing lockfile are Laravel 13.39.0, Filament 5.11.0, Livewire 4.4.8, PHPUnit 12.5.42, and Pint 1.32.1. The observed host PHP version is 8.5.12. These identify the package versions used for implementation review; the final build report records resolved JavaScript tool versions.

No separately installed Filament-specific or Livewire-specific skill was found in the supplied catalog. Existing package code, the Laravel skill, and version-matched framework documentation cover those APIs. Laravel Boost tools are listed in this environment, but normal-application bootstrap tools were avoided to protect its cache/logs. Availability is not a claim that any particular Boost operation ran.

The testing skill contains the statement that real browser tests require Laravel Dusk and a browser download. That blanket statement does not describe the installed Python Playwright capability or this task's explicit browser-testing requirement. The user's authorization and observed local runtime take precedence: existing Python Playwright is used without installing Dusk or another dependency.

`hallmark` was not activated: its instructions prohibit applying it to an existing design unless the user names Hallmark. `sites:sites` was not used to recreate or host this existing Laravel repository. `imagegen` was not needed: no new raster, official logo, or invented training photography was requested or produced. Deployment, convention-sweep, and unrelated React/Node/TrackScore skills were outside scope.

Skill guidance did not authorize database writes, F1 promotion, dependency changes, messaging, merging, or deployment. Where ambitious design guidance suggests invented examples or extra workflow artifacts, the explicit privacy, approved-content, and isolation boundaries govern this task.
