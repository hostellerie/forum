<?php
// Exercise the orphan-repair SQL against real rows with a lightweight database.
// The unrelated MySQL-specific maintenance queries are stubbed.
$source = file_get_contents(dirname(__DIR__) . '/admin/gf_functions.php');
$start = strpos($source, 'function gf_cleanforum(');
$end = strpos($source, 'function gf_updateSystem(', $start);
eval(substr($source, $start, $end - $start));

$_TABLES = array();
foreach (array('forum_topic', 'forum_moderators', 'forum_userinfo', 'forum_userprefs',
               'forum_log', 'forum_watch', 'forum_forums', 'users') as $table) {
    $_TABLES[$table] = $table;
}
$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE forum_topic (id INTEGER PRIMARY KEY, pid INTEGER, forum INTEGER, last_reply_rec INTEGER, comment TEXT)');
$db->exec("INSERT INTO forum_topic VALUES
    (1271,1270,1,99,'first reply'), (1272,1270,1,0,'second reply'),
    (1273,1270,2,0,'other forum'), (1300,0,1,0,'valid root'),
    (1301,1300,1,0,'valid reply'), (1401,1400,1,0,'single orphan')");
$repairs = array();

function DB_query($sql) {
    global $db;
    if (strpos($sql, 'forum_topic') !== false &&
        (strpos(ltrim($sql), 'UPDATE forum_topic') === 0 || strpos(ltrim($sql), 'SELECT MIN(id)') === 0)) {
        return $db->query($sql);
    }
    return $db->query('SELECT 1 WHERE 0');
}
function DB_fetchArray($result) { return $result->fetch(PDO::FETCH_ASSOC); }
function DB_numRows($result) { return 0; } // unrelated watch cleanup is empty
function DB_affectedRows($result) { return 0; }
function COM_errorLog($message) {}
function gf_updateLastPost($forum, $parent) { $GLOBALS['repairs'][] = array($forum, $parent); }
function verify($condition, $message) {
    if (!$condition) {
        fwrite(STDERR, "FAIL: $message\n");
        exit(1);
    }
    echo "PASS: $message\n";
}
function parents() {
    return $GLOBALS['db']->query('SELECT id, pid FROM forum_topic ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
}

$result = gf_cleanforum(1);
verify($result[0] === 2, 'Two orphan threads repaired in selected forum');
verify(parents() == array(1271=>0, 1272=>1271, 1273=>1270, 1300=>0, 1301=>1300, 1401=>0),
       'Oldest reply promoted, siblings attached, valid thread and other forum preserved');
verify($repairs === array(array(1,1271), array(1,1401)), 'Repaired topics and forum counters resynced');
$result = gf_cleanforum();
verify($result[0] === 1 && parents()[1273] == 0, 'Remaining orphan repaired by global cleanup');
$result = gf_cleanforum();
verify($result[0] === 0 && count(parents()) === 6, 'Retry is safe and no posts are lost');
verify($db->query('SELECT comment FROM forum_topic WHERE id=1272')->fetchColumn() === 'second reply',
       'Message content unchanged');
