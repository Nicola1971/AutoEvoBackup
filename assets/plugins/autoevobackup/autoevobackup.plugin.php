<?php
/**
 * AutoEvoBackup 2.0.2 - automatic EvoBackup on system events
 * Evolution CMS 1.4.x and 3.x, PHP 7.4 - 8.4
 *
 * Requires the EvoBackup 2.0.1 module (assets/modules/evobackup/): same classes,
 * same folders and settings (Backup Directory, Dump logs tables) of the module.
 *
 * Included by the plugin code (install/assets/plugins/AutoEvoBackup.tpl) inside
 * evalPlugin(): the plugin properties are local variables.
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
if (!defined('MODX_BASE_PATH') && !defined('EVO_BASE_PATH')) {
    die('What are you doing? Get out of here!');
}
if (!isset($modx) || !is_object($modx)) {
    $modx = function_exists('evo') ? evo() : evolutionCMS();
}

$aebBase = rtrim(str_replace('\\', '/', defined('EVO_BASE_PATH') ? EVO_BASE_PATH : MODX_BASE_PATH), '/') . '/';
$aebEvb = $aebBase . 'assets/modules/evobackup/';
$aebEvent = isset($modx->event->name) ? (string)$modx->event->name : '';

// ------------------------------------------------------------------ EvoBackup 2.0
if (!is_file($aebEvb . 'classes/EvoBackupDumper.php') || !is_file($aebEvb . 'includes/functions.php')) {
    $modx->logEvent(0, 2, 'AutoEvoBackup 2.0.1 requires the EvoBackup 2.0.1 module (assets/modules/evobackup/). No backup created.', 'AutoEvoBackup');
    return;
}
if (!defined('IN_MANAGER_MODE')) {
    define('IN_MANAGER_MODE', true); // required by includes/functions.php of EvoBackup
}
require_once $aebEvb . 'classes/EvoBackupDumper.php';
require_once $aebEvb . 'classes/EvoBackupArchiver.php';
require_once $aebEvb . 'includes/functions.php';

// one backup for each event in the same request
if (isset($GLOBALS['autoevobackup_done'][$aebEvent])) {
    return;
}
$GLOBALS['autoevobackup_done'][$aebEvent] = true;

// ------------------------------------------------------------------ properties
$aebP = array(
    'allow_backup'      => isset($allow_backup) ? (string)$allow_backup : 'All',
    'ThisRole'          => isset($ThisRole) ? trim((string)$ThisRole) : '',
    'ThisUser'          => isset($ThisUser) ? trim((string)$ThisUser) : '',
    'bkpmode'           => isset($bkpmode) ? (string)$bkpmode : 'dbonly',
    // yes/no (2.0.2); 1/0 of the saved settings of the older versions still work
    'rootfiles'         => isset($rootfiles) && in_array((string)$rootfiles, array('yes', '1'), true),
    'zipdb'             => isset($zipdb) && in_array((string)$zipdb, array('yes', '1'), true),
    'deletesql'         => isset($deletesql) && in_array((string)$deletesql, array('yes', '1'), true),
    'customfiles'       => isset($customfiles) && in_array((string)$customfiles, array('yes', '1'), true),
    'logBackups'        => isset($logBackups) && in_array((string)$logBackups, array('yes', '1'), true),
    'number_of_backups' => isset($number_of_backups) ? (int)$number_of_backups : 6,
    'sendEmail'         => isset($sendEmail) && (string)$sendEmail === 'yes',
    'SendTo'            => isset($SendTo) ? (string)$SendTo : '',
    'SendToCC'          => isset($SendToCC) ? (string)$SendToCC : '',
    'emSubject'         => isset($emSubject) && (string)$emSubject !== '' ? (string)$emSubject : 'Auto Backup Done',
    'custom'            => array(),
);
for ($i = 1; $i <= 5; $i++) {
    $v = 'customfold' . $i;
    $aebP['custom'][$i] = isset($$v) ? trim((string)$$v) : '';
}
if (!in_array($aebP['bkpmode'], array('dbonly', 'light', 'medium', 'full'), true)) {
    $aebP['bkpmode'] = 'dbonly';
}

// ------------------------------------------------------------------ who
$aebRole = isset($_SESSION['mgrRole']) ? (int)$_SESSION['mgrRole'] : 0;
$aebUser = (string)$modx->getLoginUserName();
switch ($aebP['allow_backup']) {
    case 'All':
        $aebRun = true;
        break;
    case 'AdminOnly':
        $aebRun = ($aebRole === 1);
        break;
    case 'AdminExcluded':
        $aebRun = ($aebRole !== 1);
        break;
    case 'ThisRoleOnly':
        $aebRun = ($aebP['ThisRole'] !== '' && $aebRole === (int)$aebP['ThisRole']);
        break;
    case 'ThisUserOnly':
        $aebRun = ($aebP['ThisUser'] !== '' && $aebUser === $aebP['ThisUser']);
        break;
    default:
        $aebRun = false;
}
if (!$aebRun) {
    return;
}

// ------------------------------------------------------------------ settings of the EvoBackup module
$dbCfg = evb_db_config($modx);
if (!in_array($dbCfg['driver'], array('mysql', 'mariadb'), true)) {
    $modx->logEvent(0, 2, 'AutoEvoBackup: database driver ' . evb_h($dbCfg['driver']) . ' not supported (MySQL/MariaDB only). No backup created.', 'AutoEvoBackup');
    return;
}
$aebModuleId = 0;
$aebModule = array();
try {
    $conn = EvoBackupDumper::open($dbCfg);
    $tbl = '`' . str_replace('`', '``', $dbCfg['prefix'] . 'site_modules') . '`';
    $rs = $conn->query("SELECT id, properties FROM {$tbl} WHERE name = 'EvoBackup' ORDER BY id LIMIT 1");
    if ($rs instanceof mysqli_result) {
        $row = $rs->fetch_assoc();
        $rs->free();
        if ($row) {
            $aebModuleId = (int)$row['id'];
            $parsed = $modx->parseProperties((string)$row['properties'], 'EvoBackup', 'module');
            $aebModule = is_array($parsed) ? $parsed : array();
        }
    }
    $conn->close();
} catch (Throwable $e) {
    $modx->logEvent(0, 3, 'AutoEvoBackup: ' . evb_h($e->getMessage()), 'AutoEvoBackup');
    return;
}
$aebM = function ($k, $default) use ($aebModule) {
    return (isset($aebModule[$k]) && (string)$aebModule[$k] !== '') ? (string)$aebModule[$k] : $default;
};

$aebBackupDir = evb_resolve_dir($aebM('backup_dir', '_evobackup_archives/'), $aebBase);
$aebExtractDir = evb_resolve_dir($aebM('extract_dir', '_extract/'), $aebBase);
if (evb_cfg($modx, 'snapshot_path') !== '') {
    $aebSqlDir = rtrim(str_replace('\\', '/', (string)evb_cfg($modx, 'snapshot_path')), '/') . '/';
} elseif (is_dir($aebBase . 'temp/backup/')) {
    $aebSqlDir = $aebBase . 'temp/backup/';
} else {
    $aebSqlDir = $aebBase . 'assets/backup/';
}
$dumpLogs = in_array($aebM('dump_logs', 'false'), array('true', '1'), true);
$skipData = $dumpLogs ? array() : array($dbCfg['prefix'] . 'event_log', $dbCfg['prefix'] . 'manager_log');
$aebLang = evb_load_lang($aebEvb . 'lang/', evb_cfg($modx, 'manager_language', 'english'));
$aebSiteTitle = (string)evb_cfg($modx, 'site_name');
$aebSite = trim(preg_replace('/[^a-zA-Z0-9]+/', '_', $aebSiteTitle), '_');
if ($aebSite === '') {
    $aebSite = 'evo';
}
$aebUserSlug = trim(preg_replace('/[^a-zA-Z0-9_-]+/', '_', $aebUser), '_');
$aebStamp = date('Y-m-d-His');

// ------------------------------------------------------------------ backup
$aebCore = '';
if (defined('EVO_CORE_PATH')) {
    $cp = rtrim(str_replace('\\', '/', (string)realpath(EVO_CORE_PATH)), '/');
    $bp = rtrim(str_replace('\\', '/', (string)realpath($aebBase)), '/');
    if ($cp !== '' && $bp !== '' && strpos($cp, $bp . '/') === 0) {
        $aebCore = substr($cp, strlen($bp) + 1);
    }
}

foreach (array($aebSqlDir, $aebBackupDir) as $dir) {
    $err = evb_prepare_dir($dir, $aebBase);
    if ($err !== '') {
        $modx->logEvent(0, 3, 'AutoEvoBackup: ' . $err, 'AutoEvoBackup');
        return;
    }
}

$sqlName = evb_unique_name($aebSqlDir, $aebStamp . '_' . ($aebUserSlug !== '' ? $aebUserSlug . '_' : '') . 'auto_db_bkp.sql');
$zipName = '';
try {
    evb_raise_limits($aebM('db_t_limit', '600'), $aebM('db_m_limit', '256M'));
    $dumper = new EvoBackupDumper($dbCfg);
    $dbStats = $dumper->dumpToFile($aebSqlDir . $sqlName, array(
        'skip_data'   => $skipData,
        'generator'   => $aebSiteTitle,
        'description' => 'AutoEvoBackup 2.0.2 - ' . $aebEvent . ' - ' . $aebUser,
    ));

    if ($aebP['bkpmode'] !== 'dbonly') {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('The PHP zip extension (ZipArchive) is not installed: only the database has been saved');
        }
        evb_raise_limits($aebM('zip_t_limit', '600'), $aebM('zip_m_limit', '256M'));
        // same presets of the module: light, medium, full
        $presets = array(
            'light'  => array('dumptemplates', 'dumpfiles', 'dumpimages', 'dumpviews'),
            'medium' => array('dumptemplates', 'dumpfiles', 'dumpimages', 'dumpviews', 'dumpmodules', 'dumpplugins',
                              'dumpsnippets', 'dumptvs', 'dumplib', 'dumpjs', 'dumpconfig', 'dumpcoreconfig', 'dumprobots'),
            'full'   => array('dumpassets', 'dumpmanager', 'dumpcore', 'dumpcoreconfig', 'dumpviews',
                              'dumpindex', 'dumphtaccess', 'dumprobots'),
        );
        $post = array_fill_keys($presets[$aebP['bkpmode']], '1');
        if ($aebP['rootfiles']) {
            $post['dumpindex'] = $post['dumphtaccess'] = $post['dumprobots'] = '1';
        }
        if ($aebP['customfiles']) {
            for ($i = 1; $i <= 5; $i++) {
                $post['dumpcustomfold' . $i] = '1';
            }
        }
        $paths = evb_selected_paths($post, $aebBase, $aebP['custom'], $aebCore);
        $extra = $aebP['zipdb'] ? array($sqlName => $aebSqlDir . $sqlName) : array();
        $zipName = evb_unique_name($aebBackupDir, $aebSite . '_' . $aebStamp . ($aebUserSlug !== '' ? '_' . $aebUserSlug : '') . '_auto_bkp' . ($aebP['zipdb'] ? '_db' : '') . '.zip');
        $archiver = new EvoBackupArchiver($aebBase, array(
            $aebBackupDir,
            $aebExtractDir !== $aebBase ? $aebExtractDir : '',
            $aebCore !== '' ? $aebBase . $aebCore . '/storage' : '',
        ));
        $zipStats = $archiver->create($aebBackupDir . $zipName, $paths, $extra);
        if ($aebP['zipdb'] && $aebP['deletesql']) {
            unlink($aebSqlDir . $sqlName);
        }
    }
} catch (Throwable $e) {
    evb_db_alive($modx);
    $modx->logEvent(0, 3, 'AutoEvoBackup (' . evb_h($aebEvent) . '): ' . evb_h($e->getMessage()), 'AutoEvoBackup');
    return;
}

// ------------------------------------------------------------------ keep the last N automatic backups
$aebKeep = max(1, $aebP['number_of_backups']);
$aebRotate = function ($dir, $ext, $marker) use ($aebKeep) {
    $auto = array();
    foreach (evb_list_files($dir, $ext) as $f) { // newest first
        if (strpos($f['name'], $marker) !== false) {
            $auto[] = $f['name'];
        }
    }
    foreach (array_slice($auto, $aebKeep) as $name) {
        if (is_file($dir . $name)) {
            unlink($dir . $name);
        }
    }
};
$aebRotate($aebSqlDir, 'sql', '_auto_db_bkp');
if ($zipName !== '') {
    $aebRotate($aebBackupDir, 'zip', '_auto_bkp');
}

// the connection of Evo may have been closed by the server during a long backup
evb_db_alive($modx);
$aebResult = ($zipName !== '') ? $zipName : $sqlName;
if ($aebP['logBackups']) {
    $modx->logEvent(0, 1, 'Automatic backup (' . evb_h($aebEvent) . ', ' . evb_h($aebUser) . '): ' . evb_h($aebResult)
    . ' - ' . evb_h(evb_ph($aebLang['db_summary'], array('tables' => $dbStats['tables'], 'rows' => $dbStats['rows'], 'size' => evb_size($dbStats['bytes'])))), 'AutoEvoBackup');
}

// ------------------------------------------------------------------ email (link to the module, login required)
if ($aebP['sendEmail']) {
    $mail = evb_send_email($modx, array(
        'SendTo'    => $aebP['SendTo'] !== '' ? $aebP['SendTo'] : (string)evb_cfg($modx, 'emailsender'),
        'SendToCC'  => $aebP['SendToCC'],
        'emSubject' => $aebP['emSubject'],
    ), $aebLang, $aebModuleId, $aebResult, ($zipName !== '') ? 'zip' : 'sql', defined('EVO_CORE_PATH') || !$aebModuleId);
    if ($mail[0] !== 'success') {
        $modx->logEvent(0, 2, 'AutoEvoBackup: ' . evb_h(html_entity_decode(strip_tags($mail[1]), ENT_QUOTES, 'UTF-8')), 'AutoEvoBackup');
    }
}
return;
