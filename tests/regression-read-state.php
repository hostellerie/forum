<?php
// Exercise deletion against a populated database, with unrelated core hooks stubbed.
$source = file_get_contents(dirname(__DIR__) . '/functions.inc');
$start = strpos($source, 'function forum_deleteForumPost(');
$end = strpos($source, "\n/**", $start);
eval(substr($source, $start, $end - $start));
define('FORUM_PLUGIN_NAME', 'forum');
define('TOPIC_TYPE_FORUM_TOPIC', 'topic');
define('LIKES_TYPE_FORUM_POST', 'post');
$_TABLES = array('forum_topic'=>'forum_topic', 'forum_watch'=>'forum_watch', 'forum_log'=>'forum_log');
$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec("CREATE TABLE forum_topic (id INTEGER PRIMARY KEY, forum INTEGER, pid INTEGER, date INTEGER, lastupdated INTEGER);
CREATE TABLE forum_watch (topic_id INTEGER);
CREATE TABLE forum_log (uid INTEGER, topic INTEGER, time INTEGER);
INSERT INTO forum_topic VALUES (1,1,0,100,300),(2,1,1,200,200),(3,1,1,300,300);
INSERT INTO forum_log VALUES (10,1,-250),(11,1,-150),(12,1,0),(13,1,250);");
function DB_query($sql) { return $GLOBALS['db']->query($sql); }
function DB_fetchArray($result) { return $result->fetch(PDO::FETCH_BOTH); }
function DB_getItem($table,$field,$where) { return DB_query("SELECT $field FROM $table WHERE $where")->fetchColumn(); }
function PLG_itemDeleted($id,$plugin) {}
function TOPIC_deleteTopicAssignments($plugin,$id,$type) {}
function LIKES_deleteActions($plugin,$type,$id) {}
function COM_rdfUpToDateCheck($plugin) {}
function CACHE_remove_instance($name) {}
function gf_updateLastPost($forum,$pid) {
    DB_query("UPDATE forum_topic SET lastupdated = (SELECT MAX(date) FROM forum_topic WHERE id=$pid OR pid=$pid) WHERE id=$pid");
}
function verify($condition,$message) {
    if (!$condition) { fwrite(STDERR,"FAIL: $message\n"); exit(1); }
    echo "PASS: $message\n";
}
function readLog() { return DB_query('SELECT uid,time FROM forum_log ORDER BY uid')->fetchAll(PDO::FETCH_KEY_PAIR); }
verify(forum_deleteForumPost(3), 'Delete a spam reply');
verify(readLog() == array(10=>250,11=>-150,12=>0,13=>250), 'Restore previously read topic without marking genuine unread posts as read');
verify(forum_deleteForumPost(2), 'Delete remaining reply');
verify(readLog() == array(10=>250,11=>150,12=>0,13=>250), 'Notification marker resets once all unread activity is removed');
verify(forum_deleteForumPost(1) && count(readLog()) === 0, 'Deleting root removes its read state');
