# bagus-design-system
Standarisasi style dan layout Bagus Discovery website

WordPress plugin for bagusjati.com, bagusagropelaga.com, puribaguscandidasa.com, puribaguslovina.com and puribagusmanggis.com.

This repository is the update server: the installed plugin (3.6.0+) reads `update.json` every 6 hours and installs `bagus-design-system.zip` when `version` is newer.

## Releasing a new version
1. Replace `bagus-design-system.zip` with the new build (folder `bagus-design-system/` inside).
2. Set `version` (and `changelog`) in `update.json` to the version in the plugin header.
3. Commit to `main`. Sites update within 6 hours (or WordPress → Settings → Bagus Design System → Check for updates now).

## Bagus theme (builder-free)
`bagus-theme.zip` + `theme-update.json` = update server for the Bagus theme (1.1.0+). Same release steps: replace the zip, raise `version`, commit to `main`.

## Updates from the WordPress dashboard

| Package | Zip | Manifest | Source |
|---|---|---|---|
| Bagus theme | `bagus-theme.zip` | `theme-update.json` | `source/theme-bagus` |
| Bagus Booking Forms plugin | `bagus-forms.zip` | `forms-update.json` | `source/bagus-forms` |
| Bagus Migration plugin | `bagus-migration.zip` | `migration-update.json` | `source/bagus-migration` |

Each site reads the manifest every 6 hours (Dashboard → Updates → "Check again" reads it at once).
When `version` in a manifest is newer than the installed one, WordPress offers "Update now",
and installs it by itself when auto-updates are enabled for that theme or plugin.

To release: bump the version in the code, rebuild the zip, then bump `version` in the matching manifest and push to `main`.
Plugins older than Forms 1.2.1 / Migration 1.8.2 have no updater: upload those zips once by hand (Plugins → Add New → Upload → Replace current).
