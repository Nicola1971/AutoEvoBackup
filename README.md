# AutoEvoBackup for Evolution CMS 1.4.x and 3.x

**Automatic backups of your Evolution CMS site.** By default, one every time a manager user logs out: the database alone, or the database and the files. One zip for 1.4, 3.1 Community Edition and 3.5.

**more info and instructions:** https://www.tattoocms.it/extras/plugins/autoevobackup.html

Requires the **[EvoBackup](https://github.com/Nicola1971/EvoBackup) 2.1.0** module: install or update it first. PHP 7.4 or later.

## Features

- **Backup on logout**, or on other manager events: login, before or after saving a document, a template, a chunk...
- **Four backup modes**: database only, light, medium and full, the same types of EvoBackup.
- **Choose who starts it**: all manager users, administrators only, everyone else, one role or one user. Website users never do.
- **Automatic cleanup**: keeps the last automatic backups and deletes the older ones. The backups you make by hand are not touched.
- **Everything in one place**: automatic backups are listed, downloaded and restored from the EvoBackup module, with their contents and the event that started them.
- **Uses the settings of EvoBackup**: folders, limits, compression, other tables, custom files and folders.
- **Email** when a backup is done, if you want it.

Install the zip with **Extras**, then choose the settings and enable the plugin. Updating keeps your settings. If you linked the plugin to other events, check them after the update: Extras restores the default one.

## 2.1.0

- Requires EvoBackup 2.1.0
- Fixed: on Evolution 3.1 Community Edition the plugin was installed without its event and never ran
- Fixed: on Evolution 3 the logout of a website user could start a backup. The plugin now works only in the manager
- Light and medium include your own folders in assets, such as assets/galleries, like the module
- The full backup no longer contains the old .sql backups
- Uses the new options of the module: other tables, .sql.gz compression, custom files and folders
- One operation at a time, together with the module: two clicks on Logout make one backup
- The list of EvoBackup shows the event, the user and the contents of each automatic archive
- An interrupted backup no longer leaves incomplete files in the list
