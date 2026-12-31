# Upgrading

Notes for administrators and developers. Changes for users are in the [changelog](CHANGELOG.md).

## 1.0.0

First release. Nothing to upgrade.

### For developers

- Events in `classes/event` and the web services in `db/services.php` are the interface for other plugins and systems. Changes to
  them are listed here.
- Classes in `classes/local` are internal and can change in any release.
