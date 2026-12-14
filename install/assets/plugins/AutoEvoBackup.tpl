//<?php
/**
 * AutoEvoBackup
 *
 * Automatic EvoBackup on system events
 *
 * @author    Nicola Lambathakis
 * @category    plugin
 * @version    2.0.1
 * @license	 http://www.gnu.org/copyleft/gpl.html GNU Public License (GPL)
 * @internal    @events OnBeforeManagerLogout
 * @internal    @disabled  1
 * @internal    @installset base
 * @internal    @modx_category Admin
 * @internal    @properties {"allow_backup":[{"label":"Run Backup for","type":"list","value":"All","default":"All","desc":"","options":"All,AdminOnly,AdminExcluded,ThisRoleOnly,ThisUserOnly"}],"ThisRole":[{"label":"Run only for this role","type":"string","value":"","default":"","desc":"role id (ThisRoleOnly)"}],"ThisUser":[{"label":"Run only for this user","type":"string","value":"","default":"","desc":"username (ThisUserOnly)"}],"bkpmode":[{"label":"Backup mode","type":"list","value":"dbonly","default":"dbonly","desc":"dbonly: .sql in the database backups folder; light, medium, full: .zip in the EvoBackup folder","options":"dbonly,light,medium,full"}],"rootfiles":[{"label":"Root files","type":"list","value":"0","default":"0","desc":"add index.php, .htaccess, robots.txt","options":"0,1"}],"zipdb":[{"label":"Zip .sql","type":"list","value":"0","default":"0","desc":"include the .sql database backup in the zip","options":"0,1"}],"deletesql":[{"label":"Delete .sql","type":"list","value":"0","default":"0","desc":"with Zip .sql = 1: delete the .sql file after creating the zip","options":"0,1"}],"customfiles":[{"label":"Enable custom files","type":"list","value":"0","default":"0","desc":"add custom files and folders","options":"0,1"}],"customfold1":[{"label":"Custom file or folder 1","type":"string","value":"","default":"","desc":"relative to the site root"}],"customfold2":[{"label":"Custom file or folder 2","type":"string","value":"","default":"","desc":""}],"customfold3":[{"label":"Custom file or folder 3","type":"string","value":"","default":"","desc":""}],"customfold4":[{"label":"Custom file or folder 4","type":"string","value":"","default":"","desc":""}],"customfold5":[{"label":"Custom file or folder 5","type":"string","value":"","default":"","desc":""}],"number_of_backups":[{"label":"Number of backups","type":"string","value":"6","default":"6","desc":"automatic backups to keep (zip and sql), older ones are deleted"}],"sendEmail":[{"label":"Send email","type":"menu","value":"no","default":"no","desc":"email with the name of the backup and a link to the manager","options":"yes,no"}],"SendTo":[{"label":"Send to email address","type":"string","value":"","default":"","desc":"one or more addresses, comma separated (empty: emailsender)"}],"SendToCC":[{"label":"Send to CC email address","type":"string","value":"","default":"","desc":""}],"emSubject":[{"label":"Subject","type":"string","value":"Auto Backup Done","default":"Auto Backup Done","desc":""}]}
 */

/**
 * AutoEvoBackup 2.0.1 - Evolution CMS 1.4.x and 3.x
 * Requires the EvoBackup 2.0 module
 */
return include (defined('EVO_BASE_PATH') ? EVO_BASE_PATH : MODX_BASE_PATH) . 'assets/plugins/autoevobackup/autoevobackup.plugin.php';
