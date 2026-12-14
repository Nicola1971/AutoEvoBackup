# AutoEvoBackup 2.0.0 for Evolution CMS 1.4.x and 3.x

Automatic EvoBackup on system events.

**more info and instructions**: https://www.tattoocms.it/extras/plugins/autoevobackup.html

Requires the **[EvoBackup 2.0](https://github.com/Nicola1971/EvoBackup)** module, Evolution CMS 1.4.x or 3.x (tested on 1.4.37 and 3.5.12), PHP 7.4 – 8.4.
The same package works on both versions.

## Features

* Database or database + files backup when a system event fires (ie OnBeforeManagerLogout, OnManagerLogin, OnBeforeDocFormSave, OnDocFormSave...)
* Backup modes: dbonly, light, medium, full (same presets of the EvoBackup module)
* Run the backup for all users, admins only, all but admins, one role or one user
* Optional: root files, up to 5 custom files or folders, .sql included in the zip
* Keeps the last N automatic backups, older ones are deleted
* Uses the folders and settings of the EvoBackup module: automatic backups are listed, downloaded and restored from the module
* Optional email with the name of the backup and a link to the manager
