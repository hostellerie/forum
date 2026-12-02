<?php
require_once dirname(__DIR__) . '/include/forum_post_permissions.php';
$_TABLES = array('forum_categories'=>'categories','forum_forums'=>'forums','forum_topic'=>'topics');
$CONF_FORUM = array('registered_to_post'=>true,'charset'=>'UTF-8');
$schema = array();
$writes = array();
$alter = false;
function verify($ok,$msg) { if (!$ok) { fwrite(STDERR,"FAIL: $msg\n"); exit(1); } echo "PASS: $msg\n"; }
function DB_query($sql,$ignore=0) {
    if (preg_match('/^SHOW COLUMNS FROM (\w+)/',$sql,$m)) return isset($GLOBALS['schema'][$m[1]]) ? array(1) : array();
    if (preg_match('/^ALTER TABLE (\w+)/',$sql,$m)) {
        $GLOBALS['writes'][]=$sql;
        if (!$GLOBALS['alter']) return false;
        $GLOBALS['schema'][$m[1]]=true;
        return true;
    }
    if (strpos($sql,'SELECT * FROM forums WHERE forum_id = 7')===0) return array('forum_cat'=>4,'post_login_required'=>0);
    if (strpos($sql,'SELECT * FROM categories WHERE id = 4')===0) return array('post_login_required'=>1);
    if ($sql === 'SELECT * FROM topics WHERE id = 42 AND pid = 0 AND forum = 7') return array('post_login_required'=>1);
    if (strpos($sql,'SELECT')===0) return false;
    $GLOBALS['writes'][]=$sql;
    return true;
}
function DB_numRows($result) { return count($result); }
function DB_fetchArray($result,$assoc=false) { return $result; }
verify(!forum_postPolicyInstallSchema(),'Migration failure detected');
$alter = true;
verify(forum_postPolicyInstallSchema() && count($schema)===3,'Migration creates all columns');
$count = count($writes);
verify(forum_postPolicyInstallSchema() && count($writes)===$count,'Migration idempotent');
$levels=array(-1,0,1);
foreach (array(false,true) as $global) {
    foreach ($levels as $cat) foreach ($levels as $forum) foreach ($levels as $topic) {
        $expected=$topic!==-1?$topic:($forum!==-1?$forum:($cat!==-1?$cat:$global));
        verify(forum_postPolicyResolve($global,array('post_login_required'=>$cat),array('post_login_required'=>$forum),array('post_login_required'=>$topic))===(bool)$expected,'Inheritance combination');
    }
}
verify(forum_postPolicyResolve(true,array(),array(),array())===true,'Legacy records inherit global');
verify(!forum_postLoginRequired(7) && forum_postLoginRequired(7,42),'New discussion uses forum; reply uses root');
verify(forum_postLoginRequired(7,43) && forum_postLoginRequired(8,42),'Invalid or mismatched topic fails closed');
$count=count($writes);
verify(!forum_postPolicySet('topic',42,array('1'),7) && !forum_postPolicySet('topic',42,'2',7) && !forum_postPolicySet('topic',42,'0',8) && count($writes)===$count,'Invalid values and cross-forum updates rejected');
verify(forum_postPolicySet('topic',42,'0',7) && end($writes)==='UPDATE topics SET post_login_required = 0 WHERE id = 42 AND pid = 0 AND forum = 7','Write scoped to root and forum');
$create=file_get_contents(dirname(__DIR__).'/public_html/createtopic.php');
verify(strpos($create,'forum_postLoginRequired($forum, $pid)')<strpos($create,'forum_chkUsercanAccess($secureCheck') && strpos($create,'forum_chkUsercanAccess($secureCheck')<strpos($create,'INSERT INTO'),'Server-side check precedes creation');
$view=file_get_contents(dirname(__DIR__).'/include/viewtopic_core.php');
verify(strpos($view,'forum_chkUsercanAccess(')<strpos($view,'forum_postPolicySet(') && strpos($view,'$canSetPostingPolicy && SEC_checkToken()')!==false,'Access, moderator rights and CSRF checked before policy update');
foreach (glob(dirname(__DIR__).'/templates/*/admin/boards_edt*.thtml') as $file) {
    verify(strpos(file_get_contents($file),'{posting_policy}')!==false,'Admin template includes policy control');
}
