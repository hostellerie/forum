<?php
require_once dirname(__DIR__) . '/include/forum_topic_likes.php';
define('LIKES_ACTION_LIKE', 1);
$_CONF = array('likes_enabled'=>1);
$CONF_FORUM = array('likes_forum'=>1);
$_TABLES = array('forum_topic'=>'topic','likes'=>'likes');
$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE topic (id INTEGER PRIMARY KEY, pid INTEGER, forum INTEGER, uid INTEGER, sticky INTEGER, lastupdated INTEGER, subject TEXT, views INTEGER, replies INTEGER, name TEXT)');
$db->exec('CREATE TABLE likes (id TEXT, type TEXT, subtype TEXT, action INTEGER)');
$db->exec("INSERT INTO topic VALUES (1,0,1,2,0,100,'first',0,2,''),(2,1,1,2,0,110,'reply',0,0,''),(3,1,1,1,0,120,'reply',0,0,''),(4,0,1,2,0,200,'second',0,0,''),(5,0,1,1,0,300,'anon',0,0,''),(6,0,2,2,0,400,'private',0,0,''),(7,1,2,2,0,500,'orphan',0,0,''),(8,0,1,2,1,50,'sticky',0,0,'')");
$db->exec("INSERT INTO likes VALUES ('1','forum','post',1),('1','forum','post',1),('2','forum','post',1),('3','forum','post',1),('2','forum','post',2),('4','forum','post',1),('1','article','post',1),('1','forum','other',1),('6','forum','post',1),('7','forum','post',1),('999','forum','post',1)");
function verify($ok,$message) { if (!$ok) { fwrite(STDERR,"FAIL: $message\n"); exit(1); } echo "PASS: $message\n"; }
function listing($hide,$enabled,$order,$offset=0,$limit=10) {
    return $GLOBALS['db']->query(forum_topicListingQuery(1,$hide,$enabled,$order,$offset,$limit))->fetchAll(PDO::FETCH_ASSOC);
}
verify(forum_topicLikesEnabled(), 'Likes active in core and Forum');
$rows = listing(false,true,'total_likes DESC');
verify(count($rows)===4 && (int)$rows[0]['id']===8 && (int)$rows[1]['id']===1 && (int)$rows[1]['total_likes']===4, 'Sticky first, root and replies aggregated; ignore foreign and dislike actions');
verify((int)$rows[2]['id']===4 && (int)$rows[3]['total_likes']===0, 'Zero likes and descending order');
$rows = listing(false,true,'total_likes ASC');
verify((int)$rows[1]['id']===5 && (int)$rows[3]['id']===1, 'Ascending order');
$rows = listing(false,true,'total_likes DESC',1,1);
verify(count($rows)===1 && (int)$rows[0]['id']===1, 'Sort before pagination');
verify(count(listing(true,true,'total_likes DESC'))===3, 'Anonymous preference preserved');
verify((int)$db->query('SELECT COUNT(*) FROM topic topic' . forum_topicListingFilter(1,true))->fetchColumn()===3, 'Pagination count matches visible topics');
$_CONF['likes_enabled']=0;
verify(!forum_topicLikesEnabled(), 'Core disabled');
$_CONF['likes_enabled']=1;
$CONF_FORUM['likes_forum']=0;
verify(!forum_topicLikesEnabled(), 'Forum disabled');
$sql=forum_topicListingQuery(1,false,false,'total_likes DESC',0,10);
verify(strpos($sql,'JOIN likes')===false && strpos($sql,'lastupdated DESC')!==false, 'Disabled mode has no likes query and falls back to latest activity');
verify(strpos(forum_topicListingQuery(1,false,true,'id; DROP TABLE likes',0,10),'DROP')===false, 'Sort allowlist');
