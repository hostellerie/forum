# Forum development roadmap

Status as reviewed on 2026-12-02. This is a working plan for the
hostellerie/forum development branch, not an upstream release commitment.
The official milestones are https://github.com/Geeklog-Plugins/forum/milestones.

## Stabilization and verification

| Upstream issue | Official milestone | Branch status |
| --- | --- | --- |
| [#95](https://github.com/Geeklog-Plugins/forum/issues/95) | 2.9.6 | Empty/formatting-only posts rejected; regression tests |
| [#99](https://github.com/Geeklog-Plugins/forum/issues/99) | 2.9.6 | Read state preserved after spam deletion; date column in admin posts |
| [#17](https://github.com/Geeklog-Plugins/forum/issues/17) | 2.9.6 | Persistent advanced settings; migration and retry tests |
| [#96](https://github.com/Geeklog-Plugins/forum/issues/96) | 2.9.6 | PHP syntax CI and obsolete magic-quotes API removed; runtime validation still required |
| [#102](https://github.com/Geeklog-Plugins/forum/issues/102) | 2.9.5 | What's New integration in branch; existing upstream PR #104; regression tests |
| [#97](https://github.com/Geeklog-Plugins/forum/issues/97) | 2.9.6 | Member-specific posting interval, separate account/guest buckets, enforced on submission; manual testing pending |
| [#77](https://github.com/Geeklog-Plugins/forum/issues/77) | 2.9.6 | Total positive likes across root and replies; sortable topic list, regression tests; manual validation pending |
| [#27](https://github.com/Geeklog-Plugins/forum/issues/27) | 2.9.6 | Optional inactivity closure, server-side enforcement, moderator reopening; manual validation pending |
| [#38](https://github.com/Geeklog-Plugins/forum/issues/38) | 2.9.6 | Optional solved state, root owner/moderator controls, idempotent migration; manual validation pending |
| [#98](https://github.com/Geeklog-Plugins/forum/issues/98) | 2.9.6 | Inherited login-to-post policy at category, forum and discussion level, server-side enforcement and regression tests; manual validation pending |
| [#31](https://github.com/Geeklog-Plugins/forum/issues/31) | 2.9.6 | Native Geeklog submission moderation for guest/member posts and optional spam holds; private queue, scoped review and publication; manual validation pending |

## Remaining scope

Group-specific submission policies and spam confidence scores are optional follow-up proposals. The publication queue is separate from the proposed Geeklog core email queue.

These are upstream 2.9.6 milestone items, not silently reassigned to 3.0.0.
Review scope with upstream maintainers before releasing; if necessary, explicitly
agree which larger features should be deferred.

## 3.0.0 / future

- [#39](https://github.com/Geeklog-Plugins/forum/issues/39): edited-post indication with timestamp, moderator silent edit policy, optional edit reason.
- Consider shared asynchronous email delivery when a Geeklog core queue becomes available; no queue is required for the current Forum update.

## Release gates

Complete the runtime and migration checklist in [compatibility-2.9.6.md](compatibility-2.9.6.md),
including Geeklog 2.2.2 and 2.2.3, PHP 5.6 and PHP 8, public/private forums,
real production-like database copies, language and theme checks. Keep CI green,
maintain independently reviewable commits, and do not mark upstream issues closed
until their fixes are reviewed and merged.

The 2.9.6 development archive is not yet a stable upstream release.
