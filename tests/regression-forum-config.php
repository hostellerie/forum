<?php
define('TOPIC_ALL_OPTION', 'all');
$_CONF = array('site_name'=>'Test site', 'shortdate'=>'%Y-%m-%d', 'timeonly'=>'%H:%M');
$LANG_GF01 = array('FORUMS'=>'Forums');
$_TABLES = array('conf_values'=>'conf_values');
require_once dirname(__DIR__) . '/include/forum_config.php';
class config {
    public static $rows = array();
    public static $writes = 0;
    public static function get_instance() { return new self(); }
    public function add($key,$value,$type,$groupId,$fieldset,$selection,$sort,$set,$group,$tab) {
        self::$rows[$key] = $value;
        self::$writes++;
    }
}
function DB_count($table,$fields,$values) { return array_key_exists($values[0], config::$rows) ? 1 : 0; }
function verify($condition,$message) {
    if (!$condition) { fwrite(STDERR,"FAIL: $message\n"); exit(1); }
    echo "PASS: $message\n";
}
$legacy = tempnam(sys_get_temp_dir(), 'forum-config-');
file_put_contents($legacy, '<?php $CONF_FORUM["show_whatsnew"] = false; $CONF_FORUM["forums_name"] = "My Forum"; $CONF_FORUM["popular_limit"] = 25;');
$defaults = forum_config_defaults();
verify(array_keys($defaults) == array_keys(forum_config_schema()), 'Every formerly file-only option is registered');
$effective = forum_config_effective(array(), $legacy . '-missing');
verify($effective['forums_name'] === 'Test site Forums' && $effective['default_Datetime_format'] === '%Y-%m-%d %H:%M', 'Dynamic defaults resolve without storing site language or date format');
verify(forum_config_effective(array('show_whatsnew'=>true), $legacy)['show_whatsnew'] === true, 'Stored setting overrides legacy backup');
verify(forum_config_effective(array('blocks_showtopic_repeat_after_num_posts'=>0), $legacy)['blocks_showtopic_repeat_after_num_posts'] === 3, 'Invalid block repeat interval cannot cause division by zero');
config::$rows['popular_limit'] = 7;
verify(forum_config_register($legacy), 'Register advanced configuration');
verify(config::$rows['popular_limit'] === 7 && config::$rows['show_whatsnew'] === false && config::$rows['forums_name'] === 'My Forum', 'Import old file values without overwriting existing database values');
$count = config::$writes;
verify(forum_config_register($legacy) && $count === config::$writes, 'Retry does not overwrite settings');
verify(isset(config::$rows['profile']) && isset(config::$rows['grouptags']) && array_key_exists('tab_advanced',config::$rows), 'Associative and profile settings registered');
forum_config_addLabels('french_france_utf-8');
verify(isset($LANG_confignames['forum']['show_whatsnew']) && $LANG_tab['forum']['tab_advanced'] === 'Paramètres avancés', 'French settings labels');
unlink($legacy);
