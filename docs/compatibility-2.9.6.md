# Forum 2.9.6 — compatibility mission

One installable plugin, with minimum Geeklog 2.2.2 and PHP 5.6.
Maintain compatibility with Geeklog 2.2.3 and supported PHP 8 releases.
PHP 5.6 support is for legacy installations, not a security recommendation.

## Consolidated work

- Language branch: updated and additional translations (English reference).
- Modern discussion branch: editor, usability, markup, design, structured data,
  permission-aware item display and collection contracts.
- What's New integration and current upstream metadata.
- Legacy maintenance branch: carry across applicable compatibility fixes
  without replacing the newer schema, editor or security changes.

## Release gates (pending runtime validation)

- PHP syntax checks in CI: 5.6, 7.4, 8.1, 8.3.
- Audit PHP API availability and dependencies, not just syntax.
- Test Geeklog 2.2.2 and 2.2.3 on PHP 5.6 and 8.x.
- Test fresh installs, upgrades from 2.9.1 and 2.9.5, and backup/rollback;
  verify topic, reply, user, subscription, permission and configuration data.
- Test anonymous and member topic reading (including legacy showtopic URLs),
  member list, posting, moderation, BBCode/autotags, RSS and structured data.
- Test advanced editor and fallback on both Geeklog versions, desktop/mobile,
  default and Denim templates, French and English.
- Verify language parity and placeholders against English; review translations.
- Validate What's New and collection permissions with private forums.
- Validate installable archive and test in staging before production deployment
  (ecologie-pratique.org and le-cordiste.com currently use PHP 5.6).
- Do not publish a stable release until the runtime and migration gates pass.

The branch archive is a development build, not a certified release.
