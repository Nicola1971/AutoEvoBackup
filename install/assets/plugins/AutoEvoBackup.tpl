//<?php
/**
 * AutoEvoBackup
 *
 * Automatic EvoBackup on system events
 *
 * @category    plugin
 * @version     2.1.0
 * @author      Nicola Lambathakis http://www.tattoocms.it/
 * @license     http://www.gnu.org/copyleft/gpl.html GNU Public License (GPL)
 * @internal    @events OnBeforeManagerLogout,OnBeforeUserLogout
 * @internal    @disabled  1
 * @internal    @installset base
 * @internal    @modx_category Admin
 * @internal    @properties &allow_backup=Run Backup for;list;All,AdminOnly,AdminExcluded,ThisRoleOnly,ThisUserOnly;All &ThisRole=Run only for this role (role id, with ThisRoleOnly);string; &ThisUser=Run only for this user (username, with ThisUserOnly);string; &bkpmode=Backup mode (dbonly saves a .sql, the others also a .zip with the files of the same type of EvoBackup);list;dbonly,light,medium,full;dbonly &rootfiles=Root files (add index.php, .htaccess and robots.txt to light and medium);menu;yes,no;no &zipdb=Zip .sql (include the database in the zip);menu;yes,no;no &deletesql=Delete .sql (with Zip .sql, delete the .sql file after creating the zip);menu;yes,no;no &customfiles=Custom files (add to every type the custom files and folders of the EvoBackup module and the ones below);menu;yes,no;no &customfold1=Custom file or folder 1 (relative to the site root);string; &customfold2=Custom file or folder 2;string; &customfold3=Custom file or folder 3;string; &customfold4=Custom file or folder 4;string; &customfold5=Custom file or folder 5;string; &number_of_backups=Number of automatic backups to keep (zip and sql), older ones are deleted;string;6 &logBackups=Write completed backups in the Event Log (errors are always written);menu;yes,no;no &sendEmail=Send email (name of the backup and link to the manager);menu;yes,no;no &SendTo=Send to email address (more than one, comma separated. Empty uses the site address);string; &SendToCC=Send to CC email address;string; &emSubject=Email subject;string;Auto Backup Done
 * @documentation Requirements: EvoBackup 2.1.0, Evolution CMS 1.4.x or 3.x, PHP 7.4 or later. https://www.tattoocms.it/extras/plugins/autoevobackup.html
 * @reportissues https://github.com/Nicola1971/AutoEvoBackup/issues
 * @lastupdate  29/12/2026
 */

return include MODX_BASE_PATH . 'assets/plugins/autoevobackup/autoevobackup.plugin.php';
