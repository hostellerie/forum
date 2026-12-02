<?php
require_once dirname(__DIR__) . '/include/forum_solved.php';
$_TABLES = array('forum_topic'=>'topic');
$CONF_FORUM = array('allow_solved_topics'=>false);
$schema = false;
$allowAlter = true;
$writes = array();
function DB_query($sql,$ignore=0) {
    if (strpos($sql,'SHOW COLUMNS')===0) { return array($GLOBALS['schema']); }
    if (strpos($sql,'ALTER TABLE')===0) {
        $GLOBALS['writes'][]=$sql;
        if ($GLOBALS['allowAlter']) { $GLOBALS['schema']=true; return true; }
        return false;
    }
    $GLOBALS['writes'][]=$sql;
    return true;
}
function DB_numRows($result) { return $result[0] ? 1 : 0; }
function verify($ok,$msg) { if (!$ok) { fwrite(STDERR,"FAIL: $msg\n"); exit(1); } echo "PASS: $msg\n"; }
$allowAlter=false;
verify(!forum_solvedInstallSchema(),'Schema migration fails safely');
$allowAlter=true;
verify(forum_solvedInstallSchema(),'Schema migration retries');
$count=count($writes);
verify(forum_solvedInstallSchema() && count($writes)===$count,'Schema migration idempotent');
$topic=array('id'=>42,'pid'=>0,'forum'=>7,'uid'=>12,'solved'=>0,'is_readonly'=>0);
verify(!forum_solvedAvailable($topic) && !forum_solvedSet($topic,12,false,'1'),'Disabled by default');
$CONF_FORUM['allow_solved_topics']=true;
verify(forum_solvedAvailable($topic),'Enabled root topic');
$missing=$topic; unset($missing['solved']);
verify(!forum_solvedAvailable($missing),'Old snapshots with missing column do not expose controls');
verify(!forum_solvedCanSet($topic,1,true) && !forum_solvedCanSet($topic,13,false),'Anonymous and unrelated members denied');
verify(forum_solvedCanSet($topic,12,false) && forum_solvedCanSet($topic,13,true),'Owner and moderator authorized');
$reply=$topic; $reply['pid']=42;
verify(!forum_solvedCanSet($reply,12,true),'Replies cannot be marked solved');
$readonly=$topic; $readonly['is_readonly']=1;
verify(!forum_solvedCanSet($readonly,12,false) && forum_solvedCanSet($readonly,13,true),'Read-only forum moderator policy');
$count=count($writes);
verify(!forum_solvedSet($topic,13,false,'1') && !forum_solvedSet($topic,12,false,array('1')) &&
    !forum_solvedSet($topic,12,false,'2') && count($writes)===$count,'Unauthorized and invalid changes do not write');
verify(forum_solvedSet($topic,12,false,'1') && strpos(end($writes),'SET solved = 1 WHERE id = 42 AND pid = 0 AND forum = 7 AND uid = 12')!==false,'Owner update scoped to root, forum and owner');
verify(forum_solvedSet($topic,13,true,'0') && strpos(end($writes),'SET solved = 0')!==false && strpos(end($writes),'lastupdated')===false,'Moderator clears status without changing activity');
$view=file_get_contents(dirname(__DIR__).'/include/viewtopic_core.php');
verify(strpos($view,'forum_chkUsercanAccess(')<strpos($view,'forum_solvedSet(') &&
    strpos($view,'$canSetSolved && SEC_checkToken()')!==false &&
    strpos($view,"=== 'POST'")!==false,'Access check, POST and CSRF enforced');
