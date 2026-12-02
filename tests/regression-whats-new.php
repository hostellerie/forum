<?php
// Execute the actual What's New SQL against representative data and core API stubs.
$source = file_get_contents(dirname(__DIR__) . '/functions.inc');
$start = strpos($source, 'function plugin_whatsnewsupported_forum()');
$end = strpos($source, 'function plugin_autotags_forum(', $start);
eval(substr($source, $start, $end - $start));
define('LB', "\n");
$_CONF = array('title_trim_length' => 100);
$_TABLES = array('forum_topic' => 'topic', 'forum_forums' => 'forums');
$CONF_FORUM = array('show_whatsnew'=>true, 'whatsnew_interval'=>3600, 'registration_required'=>false);
$LANG_GF00 = array('pluginlabel'=>'Forum');
$LANG_WHATSNEW = array('new_last'=>'Last %s');
$groups = array('All Users' => 1);
$rights = false;
$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE forums (forum_id INTEGER, grp_id INTEGER, no_newposts INTEGER, is_hidden INTEGER)');
$db->exec('CREATE TABLE topic (id INTEGER, subject TEXT, date INTEGER, lastupdated INTEGER, last_reply_rec INTEGER, pid INTEGER, forum INTEGER)');
$db->exec('INSERT INTO forums VALUES (1,1,0,0),(2,2,0,0),(3,1,0,1),(4,1,1,0)');
$now = time();
$old = $now - 7200;
$insert = $db->prepare('INSERT INTO topic VALUES (?,?,?,?,?,?,?)');
foreach (array(
    array(1,'Old topic with replies',$old,$now-10,3,0,1),
    array(2,'Reply one',$now-20,0,0,1,1),
    array(3,'Reply two',$now-10,0,0,1,1),
    array(4,'Fresh <script> & topic',$now-30,$now-30,0,0,1),
    array(5,'Old inactive',$old,$old,0,0,1),
    array(6,'Private',$now-1,$now-1,0,0,2),
    array(7,'Hidden',$now-2,$now-2,0,0,3),
    array(8,'Excluded',$now-3,$now-3,0,0,4),
    array(9,'Old reply',$old,0,0,1,1),
    array(10,'Cross-forum orphan',$now-5,0,0,1,2)
) as $row) { $insert->execute($row); }
function SEC_getUserGroups() { return $GLOBALS['groups']; }
function SEC_hasRights($right) { return $GLOBALS['rights']; }
function COM_formatTimeString($text,$period) { return sprintf($text,$period); }
function COM_getCharset() { return 'UTF-8'; }
function COM_truncate($text,$length,$suffix) { return strlen($text)>$length ? substr($text,0,$length).$suffix : $text; }
function DB_query($sql) { return $GLOBALS['db']->query($sql); }
function DB_fetchArray($res) { return $res->fetch(PDO::FETCH_ASSOC); }
function forum_buildForumPostURL($id) { return '/forum/post/'.$id; }
function COM_createLink($text,$url,$attrs) { return '<a href="'.$url.'">'.$text.'</a>'; }
function PLG_getThemeItem($key,$plugin) { return ''; }
function COM_makeList($items,$class) { return implode('', $items); }
function verify($ok,$message) { if (!$ok) { fwrite(STDERR,"FAIL: $message\n"); exit(1); } echo "PASS: $message\n"; }
verify(plugin_whatsnewsupported_forum() === array('Forum','Last 3600'), 'API heading and period');
$html = plugin_getwhatsnew_forum();
verify(substr_count($html,'Old topic with replies') === 1 && strpos($html,'[+2]') !== false, 'One topic with exactly two eligible recent replies');
verify(strpos($html,'/forum/post/3') !== false && strpos($html,'/forum/post/4') !== false, 'Latest reply and root links');
verify(strpos($html,'Old topic') < strpos($html,'Fresh'), 'Latest activity first');
verify(strpos($html,'<script>') === false && strpos($html,'&lt;script&gt; &amp;') !== false, 'Escape subject HTML');
foreach (array('Private','Hidden','Excluded','Old inactive','Cross-forum orphan') as $title) {
    verify(strpos($html,$title) === false, 'Exclude '.$title);
}
$groups['Members'] = 2;
verify(strpos(plugin_getwhatsnew_forum(),'Private') !== false, 'Authorized group sees private topic');
$CONF_FORUM['registration_required'] = true;
verify(plugin_whatsnewsupported_forum() === false && plugin_getwhatsnew_forum() === '', 'Registration requirement honored');
$rights = true;
verify(strpos(plugin_getwhatsnew_forum(),'Private') !== false, 'Authorized registered member');
$CONF_FORUM['show_whatsnew'] = false;
verify(plugin_whatsnewsupported_forum() === false && plugin_getwhatsnew_forum() === '', 'Disable integration');
