<?php
require_once dirname(__DIR__) . '/include/forum_submission.php';
require_once dirname(__DIR__) . '/include/forum_config.php';
define('USER_ACCOUNT_ACTIVE', 3);
$_TABLES = array('forum_submission'=>'pending','forum_forums'=>'boards','forum_topic'=>'posts','users'=>'users','forum_banned_ip'=>'banned');
$CONF_FORUM = array('registration_required'=>false,'registered_to_post'=>false);
function verify($ok,$msg) { if (!$ok) { fwrite(STDERR,"FAIL: $msg\n"); exit(1); } echo "PASS: $msg\n"; }
$writes=array(); $claimed=false; $banned=false; $account=3; $readonly=0; $locked=0;
function DB_query($sql,$ignore=0) {
    $GLOBALS['writes'][]=$sql;
    if (strpos($sql,'SET claimed = 1')!==false) {
        if ($GLOBALS['claimed']) return 0;
        $GLOBALS['claimed']=true; return 1;
    }
    if (strpos($sql,'SELECT * FROM boards WHERE forum_id = 4')===0) return array('grp_id'=>2,'forum_cat'=>0,'is_readonly'=>$GLOBALS['readonly'],'post_login_required'=>-1);
    if (strpos($sql,'SELECT * FROM posts WHERE id = 11 AND pid = 0 AND forum = 4')===0) return array('locked'=>$GLOBALS['locked'],'date'=>time(),'post_login_required'=>-1);
    if (strpos($sql,'SELECT * FROM')===0) return false;
    return 1;
}
function DB_fetchArray($r,$both=false) {return $r;}
function DB_count($table,$field,$value) {return $GLOBALS['banned'] ? 1 : 0;}
function DB_affectedRows($r) {return $r;}
function DB_escapeString($s) {return addslashes($s);}
function DB_getItem($table,$col,$where) {return $table==='boards' ? 2 : $GLOBALS['account'];}
function SEC_hasRights($right,$group='',$uid=0) {return $right==='forum.edit' && $uid===9;}
function SEC_inGroup($group,$uid=0) {return ($uid===7 || $uid===8 || $uid===1) && $group===2;}
function forum_modPermission($forum,$uid,$right='') {return $forum==4 && $uid===7;}
verify(!forum_submissionRequired(1,false,false,false,false,false),'Default guest posting unchanged');
verify(!forum_submissionRequired(7,false,false,false,false,false),'Default member posting unchanged');
verify(forum_submissionRequired(1,false,false,true,false,false) && !forum_submissionRequired(7,false,false,true,false,false),'Guest only mode');
verify(forum_submissionRequired(1,false,false,false,true,false) && forum_submissionRequired(7,false,false,false,true,false),'All non-moderators mode');
verify(!forum_submissionRequired(7,true,false,true,true,false),'Moderators bypass normal queue');
verify(forum_submissionRequired(7,true,true,false,false,true),'Optional spam quarantine includes moderators');
verify(!forum_submissionRequired(7,true,true,false,false,false),'Disabled spam quarantine does not queue');
verify(forum_submissionInstallSchema() && strpos(end($writes),'CREATE TABLE IF NOT EXISTS pending')===0,'Idempotent separate table migration');
verify(forum_submissionEnqueue(4,0,7,"O\\'Brien","subject","body","text","neutral","127.0.0.1",1,false) && strpos(end($writes),'INSERT INTO pending')===0,'Queue writes only private storage');
verify(!forum_submissionCanReview(4,1) && !forum_submissionCanReview(8,7) && forum_submissionCanReview(4,7) && forum_submissionCanReview(8,9),'Moderator scope and admin permissions');
$row=array('forum'=>4,'pid'=>11,'uid'=>8,'ip'=>'127.0.0.1');
verify(forum_submissionCanPublish($row),'Valid reply can be approved');
$locked=1; verify(!forum_submissionCanPublish($row),'Locked topic blocks queued reply'); $locked=0;
$readonly=1; verify(!forum_submissionCanPublish($row),'Read-only board blocks queued reply'); $readonly=0;
$account=2; verify(!forum_submissionCanPublish($row),'Inactive account blocks publication'); $account=3;
$banned=true; verify(!forum_submissionCanPublish($row),'Banned IP blocks publication'); $banned=false;
$row['pid']=12; verify(!forum_submissionCanPublish($row),'Missing parent blocks publication');
$row['pid']=11; $row['forum']=5; verify(!forum_submissionCanPublish($row),'Missing forum blocks publication');
verify(forum_submissionClaim(17) && !forum_submissionClaim(17),'Atomic claim prevents duplicate concurrent approval');
$base=dirname(__DIR__);
$create=file_get_contents($base.'/public_html/createtopic.php');
verify(substr_count($create,'forum_submissionEnqueue(')===2 && substr_count($create,"PLG_submissionSaved('forum')")===2,'Both posting paths queue before public insertion');
$func=file_get_contents($base.'/functions.inc');
verify(strpos($func,"return array('id', \$_TABLES['forum_submission'], 'id', \$_TABLES['forum_submission']);")!==false,'Native core copy bypassed');
$queue=file_get_contents($base.'/include/forum_submission.php');
verify(strpos($queue,'forum_submissionCanReview($row')<strpos($queue,'forum_submissionClaim($row') && strpos($queue,'forum_submissionCanPublish($row)')<strpos($queue,'forum_submissionClaim($row'),'Scope and publication checks precede claim');
verify(strpos($queue,'INSERT INTO {$_TABLES[\'forum_topic\']}')<strpos($queue,'gf_chknotifications($post'),'Notifications follow public insert');
