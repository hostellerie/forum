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

$CONF_FORUM = array('post_speedlimit'=>60);
verify(forum_postSpeedLimit(1) === array(60,'forum',''), 'Guest interval uses existing IP bucket');
verify(forum_postSpeedLimit(7) === array(60,'forum-member','uid:7'), 'Member inherits interval in separate account bucket');
$CONF_FORUM['post_speedlimit_member'] = 10;
verify(forum_postSpeedLimit(7) === array(10,'forum-member','uid:7') && forum_postSpeedLimit(8)[2] === 'uid:8', 'Distinct account identities and member interval');
$calls = array();
function COM_clearSpeedlimit($interval,$type) { $GLOBALS['calls'][] = array('clear',$interval,$type); }
function COM_checkSpeedlimit($type,$max,$property) { $GLOBALS['calls'][] = array('check',$type,$max,$property); return 3; }
function COM_updateSpeedlimit($type,$property) { $GLOBALS['calls'][] = array('update',$type,$property); }
verify(forum_checkPostSpeedLimit(7) === 3, 'Member speed check returns core result');
forum_updatePostSpeedLimit(7);
verify($calls === array(array('clear',10,'forum-member'),array('check','forum-member',1,'uid:7'),array('update','forum-member','uid:7')), 'Check and write use same account bucket');
$CONF_FORUM['post_speedlimit_member'] = 0;
$calls = array();
verify(forum_checkPostSpeedLimit(7) === 0, 'Zero disables member throttling');
forum_updatePostSpeedLimit(7);
verify(empty($calls) && forum_postSpeedLimit(1)[0] === 60, 'Disabled members do not change guest limit or write records');
$controller = file_get_contents(dirname(__DIR__).'/public_html/createtopic.php');
verify(strpos($controller, 'if ($isNewPost && (empty($submit) || $newPostTokenValid))') !== false && substr_count($controller,'forum_updatePostSpeedLimit($uid)') === 2, 'Both new topic and reply enforce interval at submission and record successful post');

$now = 2000000000;
$old = array('date'=>$now-90*86400,'lastupdated'=>$now-30*86400,'locked'=>0);
$CONF_FORUM['auto_close_days'] = 0;
verify(!forum_topicAutoClosed($old,$now), 'Automatic closure disabled by default');
$CONF_FORUM['auto_close_days'] = 30;
verify(forum_topicAutoClosed($old,$now), 'Close exactly at the inactivity threshold');
verify(!forum_topicAutoClosed($old,$now-1), 'Stay open until the threshold');
verify(!forum_topicAutoClosed(array('date'=>$now-90*86400,'lastupdated'=>$now-1),$now), 'Recent activity keeps old discussion open');
verify(!forum_topicAutoClosed(array('date'=>1,'lastupdated'=>0),$now), 'Legacy sentinel not treated as activity');
verify(forum_topicAutoClosed(array('date'=>$now-31*86400,'lastupdated'=>0),$now), 'Use creation date when lastupdated absent');
verify(forum_newPostDenial(false,$old,false,$now)==='inactive', 'Reject ordinary reply to inactive topic');
verify(forum_newPostDenial(false,$old,true,$now)==='', 'Moderator can reopen inactive topic by replying');
verify(forum_newPostDenial(false,array(),false,$now)==='', 'New topics not affected by inactivity');
verify(forum_newPostDenial(true,array(),false,$now)==='locked', 'Read-only forum blocks new topics');
$old['locked']=1;
verify(forum_newPostDenial(false,$old,false,$now)==='locked', 'Manual lock has priority');
$CONF_FORUM['auto_close_days']=0;
verify(forum_newPostDenial(false,$old,false,$now)==='locked', 'Disabling automatic closure preserves manual lock');
$controller = file_get_contents(dirname(__DIR__).'/public_html/createtopic.php');
verify(strpos($controller,'forum_newPostDenial(')<strpos($controller,'if ($newPostTokenValid)') &&
    strpos($controller,'AND pid = 0 AND forum = ')!==false, 'Check restrictions and root scope before insert');
$view = file_get_contents(dirname(__DIR__).'/include/viewtopic_core.php');
verify(substr_count($view,'if ($canReply)')===2 && strpos($view,"['auto_closed'] = ")!==false, 'Both reply toolbars and post quote state use inactivity policy');
