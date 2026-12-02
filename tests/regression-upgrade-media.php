<?php
// Standalone contract tests; no Geeklog database required.
require_once dirname(__DIR__) . '/include/forum_editor.php';

function check($condition, $message) {
    if (!$condition) {
        fwrite(STDERR, "FAIL: " . $message . "\n");
        exit(1);
    }
    echo "PASS: " . $message . "\n";
}

$root = dirname(__DIR__);
$source = file_get_contents($root . '/functions.inc');
$start = strpos($source, 'function plugin_upgrade_forum()');
// Isolate the upgrade function and stub only its dependencies.
$end = strpos($source, "\n/**", $start);
$upgrade = substr($source, $start, $end - $start);
$upgrade = preg_replace('/^\s*require_once .*;\s*$/m', '', $upgrade);
eval($upgrade);

$_CONF = array('path' => $root . '/');
$_TABLES = array('plugins' => 'plugins');
$installed = '2.9.5';
$fail = false;
$migrationFailure = false;
function DB_getItem($table, $field, $where) { return $GLOBALS['installed']; }
function DB_query($sql) {
    if (!$GLOBALS['fail']) { $GLOBALS['installed'] = '2.9.6'; }
}
function DB_error() { return $GLOBALS['fail']; }
function plugin_chkVersion_forum() { return '2.9.6'; }
function plugin_compatible_with_this_version_forum($name) { return true; }
function plugin_autoinstall_forum($name) {
    return array('info' => array('pi_gl_version' => '2.2.2', 'pi_homepage' => 'https://github.com/Geeklog-Plugins/forum'));
}
function COM_errorLog($message, $type) {}
function upgrade_295() { return $GLOBALS['migrationFailure'] ? 1 : 0; }

check(plugin_upgrade_forum() === true && $installed === '2.9.6', '2.9.5 upgrade returns strict true');
check(plugin_upgrade_forum() === true, 'Already current returns strict true');
$installed = '2.9.5';
$fail = true;
check(plugin_upgrade_forum() === 95 && $installed === '2.9.5', 'Failed version write returns error');
$fail = false;
$installed = '2.9.4';
$migrationFailure = true;
check(plugin_upgrade_forum() === 95 && $installed === '2.9.4', 'Failed migration does not advance version');

$controller = file_get_contents($root . '/public_html/createtopic.php');
check(strpos($controller, "set_var('mediagallery_picker'") < strpos($controller, "parse ('code', 'submissionform_code')"), 'Picker set before toolbar rendering');
foreach (array('default', 'denim') as $theme) {
    $template = file_get_contents($root . '/templates/' . $theme . '/submissionform_main.thtml');
    check(strpos($template, 'id="forum-media-transport"') !== false && strpos($template, '{mediagallery_picker}') !== false, $theme . ' picker and target');
}
$source = '<p>Before <span data-forum-autotag="[media:123]"><img src="preview.jpg"></span> after</p>';
$result = forum_editor_htmlToHtml($source);
check(strpos($result, '[media:123]') !== false && strpos($result, 'preview.jpg') === false, 'Media autotag survives HTML editor paragraph save');
$source = '<p><span data-forum-autotag="[media:123] [media:456]">Preview</span></p>';
$result = forum_editor_htmlToHtml($source);
check(strpos($result, '[media:123] [media:456]') !== false && strpos($result, 'Preview') === false, 'Multiple media tokens survive save');
