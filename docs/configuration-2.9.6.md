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
