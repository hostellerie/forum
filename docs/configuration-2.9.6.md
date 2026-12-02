# Forum 2.9.6 — persistent configuration (upstream issue #17)

Settings previously available only in the private plugin's config.php now
appear in Geeklog Configuration → Forum → Advanced settings. Database values
take precedence over file defaults. The default forum title and date formats
still follow Geeklog when their configuration values are empty.

## Existing installation

1. Back up the database and the private plugins/forum/config.php **before**
   replacing files, particularly if you customized the configuration.
2. If you customized that file, retain a copy of your **old** file in the
   private plugin directory as plugins/forum/config.local.php before running
   the migration. Do not put the backup under public_html. For an update tool
   that automatically runs migration or replaces the whole plugin directory,
   instead copy the plugin files manually and restore the backup as
   config.local.php before selecting Update in Geeklog.
3. Run the plugin upgrade. For an already installed 2.9.6 development build,
   open Forum administration once to initialize the missing settings.
4. Open Configuration → Forum → Advanced settings, verify the migrated
   settings, then remove config.local.php if desired.

The registration only adds missing settings. Existing database values take
precedence on retry and remain unchanged. If a customized old config.php
has already been overwritten and no backup exists, its earlier values
cannot be recovered automatically; set those options in the configuration UI.

User-level preferences and the old Geeklog Japanese mobile override still
take precedence where applicable. New keys have English and French labels;
other languages fall back to English until a translation is provided.

## Login required to post (issue #98)

The global `registered_to_post` setting remains the default. Category and
forum administration forms and the discussion toolbar (moderators with edit
permission) offer three choices: inherit, allow guests, require login.
A discussion overrides its forum, which overrides its category, which
overrides the global setting. New discussions use the forum policy; replies
use the root discussion policy. Existing records inherit without changing
their permissions. The separate registration-to-view, group access,
read-only, locked and auto-closed restrictions still apply. Open Forum
administration once after replacing an already installed 2.9.6 snapshot to
add the new columns. English and French controls are available.

## Native Geeklog submission queue (issue #31)

All three switches under Forum → Advanced settings are off by default:
moderate guest submissions; moderate all non-moderator submissions (including
guests); hold spam-flagged new posts for review (only when the enabled spam
filter returns a positive result to Forum). Existing spam rejection remains
the default; editing an existing post is not queued.

New topics and replies are stored separately from published posts, after
normal access, CAPTCHA, speed limit and content validation. Review them in
Geeklog's Administration → Submissions. The native edit link opens a safe
read-only preview with approve/reject controls; local edit moderators can
only see and act on their permitted forums. Forum administrators can review
all pending items. Approval rechecks the original author's current access,
account, login requirement, topic and posting restrictions and allocates a
new public ID and timestamp. Publication updates counters, RSS, plugins,
caches and notifications; rejection never publishes the content. Disabling
the switches does not automatically publish existing pending submissions.

The optional per-group rule and spam confidence/rating need separate design.
Legacy MyISAM tables cannot guarantee atomic publication across all side
effects. A submission is atomically claimed before publication; if execution
is interrupted after the public insert, a claimed row is never automatically
retried. Administrators should check the error log (submission/public post ID),
verify publication and rebuild counters if necessary before manually resolving
a claimed record. Do not reset a claim without checking for a published post.
Open Forum administration once after replacing an existing 2.9.6 snapshot.
