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

## Remaining official 2.9.6 features, proposed implementation order

1. [#77](https://github.com/Geeklog-Plugins/forum/issues/77): topic total likes; aggregate all posts without duplicates, respect access controls, sort/paginate efficiently, handle disabled likes.
2. [#27](https://github.com/Geeklog-Plugins/forum/issues/27): automatic closing of inactive discussions, disabled by default, based on latest genuine activity. Define reopening/moderation behavior and enforce both editor and submission.
3. [#38](https://github.com/Geeklog-Plugins/forum/issues/38): solved state; settle permissions (owner and moderators), configuration scope and accessible listing indicators before adding database fields.
4. [#98](https://github.com/Geeklog-Plugins/forum/issues/98): inherited posting permissions at site/category/forum/topic level; preserve existing installations and test anonymous/member/moderator access consistently on every POST path.
5. [#31](https://github.com/Geeklog-Plugins/forum/issues/31): submission/moderation queue; design visibility, counters, notifications and spam handling before implementation. This is separate from the proposed Geeklog core email queue.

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
