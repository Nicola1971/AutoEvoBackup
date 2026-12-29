<?php
/**
 * AutoEvoBackup 2.1.0 - automatic EvoBackup on system events
 * Evolution CMS 1.4.x and 3.x, PHP 7.4 - 8.4
 *
 * Requires the EvoBackup 2.1.0 module (assets/modules/evobackup/): same classes, same
 * types of backup, and its settings: folders, limits, log tables, other tables,
 * compression, custom files and folders.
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

$aebVersion = '2.1.0';

// ------------------------------------------------------------------ when
// Only in the manager. On Evo 3 the login and logout events are the same for the
// users of the website: they must not start a backup.
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    return;
}
$aebLogout = in_array($aebEvent, array('OnBeforeManagerLogout', 'OnManagerLogout', 'OnBeforeUserLogout', 'OnUserLogout'), true);
if ($aebLogout && strpos($aebEvent, 'OnBefore') === 0
    && (empty($_SESSION['mgrValidated']) || (isset($userid) && (int)$userid !== (int)$_SESSION['mgrInternalKey']))) {
    return; // not the manager user
}
// one backup for each event in the same request, and one for each logout whatever
// the events are (Evo 1.4 and 3.5: OnBeforeManagerLogout, 3.1: OnBeforeUserLogout)
$aebOnce = $aebLogout ? 'logout' : $aebEvent;
if (isset($GLOBALS['autoevobackup_done'][$aebOnce])) {
    return;
}
$GLOBALS['autoevobackup_done'][$aebOnce] = true;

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
if ($aebUser === '' && $aebLogout && isset($username)) {
    $aebUser = (string)$username; // after the logout the session is already empty
}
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

// ------------------------------------------------------------------ EvoBackup 2.1
if (is_file($aebEvb . 'classes/EvoBackupDumper.php') && is_file($aebEvb . 'includes/functions.php')) {
    require_once $aebEvb . 'classes/EvoBackupDumper.php';
    require_once $aebEvb . 'classes/EvoBackupArchiver.php';
    require_once $aebEvb . 'includes/functions.php';
}
if (!function_exists('evb_items')) {
    $modx->logEvent(0, 3, 'AutoEvoBackup ' . $aebVersion . ' requires the EvoBackup module 2.1.0 or later: install or update it with Extras. No backup created.', 'AutoEvoBackup');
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
$aebGzip = $aebM('sql_gzip', 'no') === 'yes' && function_exists('gzopen');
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

// one operation at a time, together with the module
$aebLock = evb_lock($aebBackupDir, 3);
if (!$aebLock) {
    $modx->logEvent(0, 2, 'AutoEvoBackup (' . evb_h($aebEvent) . ', ' . evb_h($aebUser) . '): another backup, restore or extraction is running. No backup created.', 'AutoEvoBackup');
    return;
}
// second click on Logout while the first one was making its backup: already done
if ($aebLogout && $aebUserSlug !== '' && isset($_SERVER['REQUEST_TIME'])) {
    clearstatcache();
    foreach (array($aebSqlDir => 'sql', $aebBackupDir => 'zip') as $dir => $ext) {
        foreach (evb_list_files($dir, $ext) as $f) {
            if ($f['time'] < (int)$_SERVER['REQUEST_TIME']) {
                break; // newest first
            }
            if (strpos($f['name'], '_' . $aebUserSlug . '_auto_') !== false) {
                evb_unlock($aebLock);
                return;
            }
        }
    }
}
if ($aebLock !== true) {
    evb_clean_partials(array($aebBackupDir, $aebSqlDir)); // nothing is running: left by a killed backup
}
evb_lock_mark($aebLock, true);
ignore_user_abort(true);

// a time or memory limit stops PHP without exceptions: the partial files are deleted
$aebState = new stdClass();
$aebState->running = true;
register_shutdown_function(function () use ($aebState, $aebLock, $aebBackupDir, $aebSqlDir, $modx, $aebEvent) {
    if (!$aebState->running) {
        return;
    }
    evb_clean_partials(array($aebBackupDir, $aebSqlDir));
    evb_unlock($aebLock);
    try {
        evb_db_alive($modx);
        $modx->logEvent(0, 3, 'AutoEvoBackup (' . evb_h($aebEvent) . '): the backup was stopped by the server (time or memory limit). Raise the limits in the configuration of the EvoBackup module or choose a smaller backup mode.', 'AutoEvoBackup');
    } catch (Throwable $e) {
    }
});

$aebAbout = 'AutoEvoBackup ' . $aebVersion . ' - ' . $aebEvent . ($aebUser !== '' ? ' - ' . $aebUser : '');
$aebZipDb = $aebP['bkpmode'] !== 'dbonly' && $aebP['zipdb'];
$aebDeleteSql = $aebZipDb && $aebP['deletesql'];
$sqlExt = ($aebGzip && !$aebDeleteSql) ? '.sql.gz' : '.sql';
$sqlName = evb_unique_name($aebSqlDir, $aebStamp . '_' . ($aebUserSlug !== '' ? $aebUserSlug . '_' : '') . 'auto_db_bkp' . $sqlExt);
$zipName = '';
$aebTmp = '';
$aebError = '';
try {
    evb_raise_limits($aebM('db_t_limit', '600'), $aebM('db_m_limit', '256M'));
    $dumper = new EvoBackupDumper($dbCfg);
    $part = $aebSqlDir . 'evb_' . bin2hex(random_bytes(6)) . $sqlExt . '.part';
    $extraTables = $aebM('extra_tables', '');
    $dbStats = $dumper->dumpToFile($part, array(
        'extra'       => $extraTables !== '' ? evb_match_tables($extraTables, array_keys($dumper->getOtherTables())) : array(),
        'skip_data'   => $skipData,
        'live'        => array($dbCfg['prefix'] . 'active_users', $dbCfg['prefix'] . 'active_user_locks', $dbCfg['prefix'] . 'active_user_sessions'),
        'generator'   => $aebSiteTitle,
        'description' => $aebAbout,
    ));
    if (!@rename($part, $aebSqlDir . $sqlName)) {
        throw new RuntimeException('Unable to rename the temporary file to ' . $sqlName);
    }

    if ($aebP['bkpmode'] !== 'dbonly') {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('The PHP zip extension (ZipArchive) is not installed: only the database has been saved');
        }
        evb_raise_limits($aebM('zip_t_limit', '600'), $aebM('zip_m_limit', '256M'));

        // same types of the module, read from the folders of the site
        $custom = array();
        for ($i = 1; $i <= 5; $i++) {
            $custom[] = $aebM('customfold' . $i, '');
        }
        if ($aebP['customfiles']) {
            $custom = array_merge($custom, array_values($aebP['custom']));
        }
        $items = evb_items($aebBase, $aebCore, $custom, array($aebBackupDir, $aebExtractDir));
        $add = $aebP['rootfiles'] ? array('index.php', '.htaccess', 'robots.txt') : array();
        if ($aebP['customfiles']) {
            foreach ($custom as $rel) {
                $rel = trim(str_replace('\\', '/', $rel), '/ ');
                if ($rel !== '') {
                    $add[] = $rel;
                    // name used by evb_items() for a path such as "a/../b"
                    $real = str_replace('\\', '/', (string)realpath($aebBase . $rel));
                    $root = rtrim(str_replace('\\', '/', (string)realpath($aebBase)), '/') . '/';
                    if (strpos($real, $root) === 0) {
                        $add[] = substr($real, strlen($root));
                    }
                }
            }
        }
        $selected = array();
        foreach ($items as $group) {
            foreach ($group as $path => $item) {
                if (!$item['link'] && (in_array($aebP['bkpmode'], $item['presets'], true) || in_array((string)$path, $add, true))) {
                    $selected[] = (string)$path;
                }
            }
        }

        $extra = array();
        if ($aebZipDb) {
            $sqlLocal = preg_replace('/\.gz$/', '', $sqlName);
            $extra[$sqlLocal] = $aebSqlDir . $sqlName;
            if ($sqlExt === '.sql.gz') {
                // the zip always contains a plain .sql, like the archives of the module
                $aebTmp = $aebBackupDir . 'evb_' . bin2hex(random_bytes(6)) . '.sql.part';
                if (!@copy('compress.zlib://' . $aebSqlDir . $sqlName, $aebTmp)) {
                    throw new RuntimeException('Unable to add the database to the archive');
                }
                $extra[$sqlLocal] = $aebTmp;
            }
        }
        $info = array(
            'evobackup' => $aebVersion,
            'evo'       => (string)evb_cfg($modx, 'settings_version'),
            'type'      => evb_preset($selected, $items),
            'note'      => $aebAbout,
            'user'      => $aebUser,
            'db'        => $aebZipDb ? array('tables' => $dbStats['tables'], 'rows' => $dbStats['rows'], 'extra' => array_slice($dbStats['extra'], 0, 300)) : null,
            'items'     => array_slice($selected, 0, 300),
        );
        $archiver = new EvoBackupArchiver($aebBase, array(
            'exclude' => array($aebBackupDir !== $aebBase ? $aebBackupDir : '', $aebExtractDir !== $aebBase ? $aebExtractDir : ''),
            // Evo 3 does not start without these folders: added empty
            'empty'   => $aebCore === '' ? array() : array_map(function ($d) use ($aebBase, $aebCore) {
                return $aebBase . $aebCore . '/storage/' . $d;
            }, EvoBackupArchiver::$storageDirs),
            'sql_dir' => $aebSqlDir,
        ));
        // written with a name of the module, that cleans the partial files, then renamed
        $work = evb_unique_name($aebBackupDir, $aebSite . '_' . $aebStamp . '.zip');
        $archiver->create($aebBackupDir . $work, evb_item_paths($selected, $aebBase), $extra, function ($files) use ($info) {
            $info['files'] = $files;
            return json_encode($info, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        });
        $name = evb_unique_name($aebBackupDir, $aebSite . '_' . $aebStamp . ($aebUserSlug !== '' ? '_' . $aebUserSlug : '') . '_auto_bkp' . ($aebZipDb ? '_db' : '') . '.zip');
        $zipName = @rename($aebBackupDir . $work, $aebBackupDir . $name) ? $name : $work;
        if ($aebDeleteSql) {
            @unlink($aebSqlDir . $sqlName);
        }
    }
} catch (Throwable $e) {
    $aebError = $e->getMessage();
}
if ($aebTmp !== '') {
    @unlink($aebTmp);
}
if ($aebError !== '') {
    evb_clean_partials(array($aebBackupDir, $aebSqlDir));
}
$aebState->running = false;
evb_lock_mark($aebLock, false);
if ($aebError !== '') {
    evb_unlock($aebLock);
    evb_db_alive($modx);
    $modx->logEvent(0, 3, 'AutoEvoBackup (' . evb_h($aebEvent) . '): ' . evb_h($aebError), 'AutoEvoBackup');
    return;
}

// ------------------------------------------------------------------ keep the last N automatic backups
$aebKeep = max(1, $aebP['number_of_backups']);
$aebRotate = function ($dir, $ext, $marker, $current) use ($aebKeep) {
    $auto = array($current);
    foreach (evb_list_files($dir, $ext) as $f) { // newest first
        if ($f['name'] !== $current && strpos($f['name'], $marker) !== false) {
            $auto[] = $f['name'];
        }
    }
    foreach (array_slice($auto, $aebKeep) as $name) {
        if (is_file($dir . $name)) {
            unlink($dir . $name);
        }
    }
};
if (!$aebDeleteSql) {
    $aebRotate($aebSqlDir, 'sql', '_auto_db_bkp', $sqlName);
}
if ($zipName !== '') {
    $aebRotate($aebBackupDir, 'zip', '_auto_bkp', $zipName);
}
evb_unlock($aebLock);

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
