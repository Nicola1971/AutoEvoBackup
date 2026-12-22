//<?php
/**
 * AutoEvoBackup
 *
 * Automatic EvoBackup on system events
 *
 * @author    Nicola Lambathakis
 * @category    plugin
 * @version    2.0.2
 * @license	 http://www.gnu.org/copyleft/gpl.html GNU Public License (GPL)
 * @internal    @events OnBeforeManagerLogout
 * @internal    @disabled  1
 * @internal    @installset base
 * @internal    @modx_category Admin
 * @internal    @properties {"allow_backup":[{"label":"Run Backup for","type":"list","value":"All","default":"All","desc":"","options":"All,AdminOnly,AdminExcluded,ThisRoleOnly,ThisUserOnly"}],"ThisRole":[{"label":"Run only for this role","type":"string","value":"","default":"","desc":"role id (ThisRoleOnly)"}],"ThisUser":[{"label":"Run only for this user","type":"string","value":"","default":"","desc":"username (ThisUserOnly)"}],"bkpmode":[{"label":"Backup mode","type":"list","value":"dbonly","default":"dbonly","desc":"dbonly: .sql in the database backups folder; light, medium, full: .zip in the EvoBackup folder","options":"dbonly,light,medium,full"}],"rootfiles":[{"label":"Root files","type":"menu","value":"no","default":"no","desc":"add index.php, .htaccess, robots.txt","options":"yes,no"}],"zipdb":[{"label":"Zip .sql","type":"menu","value":"no","default":"no","desc":"include the .sql database backup in the zip","options":"yes,no"}],"deletesql":[{"label":"Delete .sql","type":"menu","value":"no","default":"no","desc":"with Zip .sql = 1: delete the .sql file after creating the zip","options":"yes,no"}],"customfiles":[{"label":"Enable custom files","type":"menu","value":"no","default":"no","desc":"add custom files and folders","options":"yes,no"}],"customfold1":[{"label":"Custom file or folder 1","type":"string","value":"","default":"","desc":"relative to the site root"}],"customfold2":[{"label":"Custom file or folder 2","type":"string","value":"","default":"","desc":""}],"customfold3":[{"label":"Custom file or folder 3","type":"string","value":"","default":"","desc":""}],"customfold4":[{"label":"Custom file or folder 4","type":"string","value":"","default":"","desc":""}],"customfold5":[{"label":"Custom file or folder 5","type":"string","value":"","default":"","desc":""}],"number_of_backups":[{"label":"Number of backups","type":"string","value":"6","default":"6","desc":"automatic backups to keep (zip and sql), older ones are deleted"}],"logBackups":[{"label":"Write completed backups in the Event Log","type":"menu","value":"no","default":"no","desc":"errors are always written in the Event Log","options":"yes,no"}],"sendEmail":[{"label":"Send email","type":"menu","value":"no","default":"no","desc":"email with the name of the backup and a link to the manager","options":"yes,no"}],"SendTo":[{"label":"Send to email address","type":"string","value":"","default":"","desc":"one or more addresses, comma separated (empty: emailsender)"}],"SendToCC":[{"label":"Send to CC email address","type":"string","value":"","default":"","desc":""}],"emSubject":[{"label":"Subject","type":"string","value":"Auto Backup Done","default":"Auto Backup Done","desc":""}]}
 */

/**
 * AutoEvoBackup 2.0.2 - Evolution CMS 1.4.x and 3.x
 * Requires the EvoBackup 2.0 module
 */
return include (defined('EVO_BASE_PATH') ? EVO_BASE_PATH : MODX_BASE_PATH) . 'assets/plugins/autoevobackup/autoevobackup.plugin.php';
