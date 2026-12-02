<?php
require_once __DIR__ . '/forum_post_permissions.php';
/** Separate, private submission storage. Never use the public post table for pending items. */
function forum_submissionSchema()
{
    global $_TABLES;
    return "CREATE TABLE IF NOT EXISTS {$_TABLES['forum_submission']} (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        forum INT NOT NULL, pid INT NOT NULL DEFAULT 0, uid INT NOT NULL,
        name VARCHAR(255) NOT NULL, subject VARCHAR(100) NOT NULL, comment LONGTEXT NOT NULL,
        postmode VARCHAR(10) NOT NULL, mood VARCHAR(100) NOT NULL, ip VARCHAR(255) NOT NULL,
        submitted INT UNSIGNED NOT NULL, notify TINYINT NOT NULL DEFAULT 0,
        spam TINYINT NOT NULL DEFAULT 0, claimed TINYINT NOT NULL DEFAULT 0,
        PRIMARY KEY (id), KEY forum_pending (forum, claimed), KEY author (uid)
    ) ENGINE=MyISAM";
}

function forum_submissionInstallSchema()
{
    return DB_query(forum_submissionSchema(), 1) !== false;
}

function forum_submissionRequired($uid, $moderator, $spam, $guests, $members, $holdSpam)
{
    if ($spam && $holdSpam) {
        return true;
    }
    return !$moderator && (((int) $uid <= 1 && ($guests || $members)) || ((int) $uid > 1 && $members));
}

function forum_submissionEnabledFor($uid, $forum, $spam)
{
    global $CONF_FORUM;
    if (empty($CONF_FORUM['submission_guests']) && empty($CONF_FORUM['submission_members']) && empty($CONF_FORUM['submission_spam'])) {
        return false;
    }
    return forum_submissionRequired($uid, forum_modPermission($forum, $uid), $spam,
        !empty($CONF_FORUM['submission_guests']), !empty($CONF_FORUM['submission_members']),
        !empty($CONF_FORUM['submission_spam']));
}

function forum_submissionLabel($key)
{
    global $_CONF;
    $en = array('title'=>'Forum submissions', 'subject'=>'Subject', 'forum'=>'Forum ID',
        'spam'=>'Spam flag', 'flags'=>'Spam / processing (0 or 1)', 'pending'=>'Your message has been submitted for moderation. It will be visible after approval.',
        'error'=>'The submission could not be processed. Please contact a forum administrator.',
        'denied'=>'You cannot moderate this submission.', 'review'=>'Review forum submission',
        'author'=>'Author', 'message'=>'Message', 'back'=>'Back to submissions', 'yes'=>'Yes', 'no'=>'No',
        'blocked'=>'This submission can no longer be published under the current forum permissions. Reject it or restore access.',
        'claimed'=>'This submission is already being processed.');
    $fr = array('title'=>'Soumissions du forum', 'subject'=>'Sujet', 'forum'=>'Identifiant du forum',
        'spam'=>'Spam signalé', 'flags'=>'Spam / traitement (0 ou 1)', 'pending'=>'Votre message attend la validation d’un modérateur avant sa publication.',
        'error'=>'La soumission n’a pas pu être traitée. Contactez un administrateur du forum.',
        'denied'=>'Vous ne pouvez pas modérer cette soumission.', 'review'=>'Examen de la soumission du forum',
        'author'=>'Auteur', 'message'=>'Message', 'back'=>'Retour aux soumissions', 'yes'=>'Oui', 'no'=>'Non',
        'blocked'=>'La publication de ce message est interdite par les droits actuels du forum. Refusez-le ou rétablissez l’accès.',
        'claimed'=>'Cette soumission est déjà en cours de traitement.');
    $french = isset($_CONF['language']) && strpos($_CONF['language'], 'french') === 0;
    $label = $french ? $fr[$key] : $en[$key];
    $charset = function_exists('COM_getCharset') ? COM_getCharset() : 'UTF-8';
    if ($french && strcasecmp($charset, 'UTF-8') !== 0 && function_exists('iconv')) {
        $label = iconv('UTF-8', $charset . '//TRANSLIT', $label);
    }
    return $label;
}

/** Store the already validated, prepared content (without its SQL escaping). */
function forum_submissionEnqueue($forum, $pid, $uid, $name, $subject, $comment, $postmode, $mood, $ip, $notify, $spam)
{
    global $_TABLES;
    $values = array();
    foreach (array(stripslashes($name), stripslashes($subject), stripslashes($comment), $postmode, $mood, $ip) as $value) {
        $values[] = "'" . DB_escapeString($value) . "'";
    }
    $sql = "INSERT INTO {$_TABLES['forum_submission']} (forum,pid,uid,name,subject,comment,postmode,mood,ip,submitted,notify,spam) VALUES ("
        . (int) $forum . ',' . (int) $pid . ',' . (int) $uid . ',' . implode(',', $values) . ','
        . time() . ',' . ($notify == 1 ? 1 : 0) . ',' . ($spam ? 1 : 0) . ')';
    return DB_query($sql, 1) !== false;
}

function forum_submissionRow($id)
{
    global $_TABLES;
    if (!is_scalar($id) || !ctype_digit((string) $id) || (int) $id <= 0) {
        return false;
    }
    $result = DB_query("SELECT * FROM {$_TABLES['forum_submission']} WHERE id = " . (int) $id, 1);
    return $result === false ? false : DB_fetchArray($result, false);
}

/** Admins can review all submissions; local moderators need edit and read access. */
function forum_submissionCanReview($forum, $uid)
{
    global $_TABLES, $CONF_FORUM;
    if ((int) $uid <= 1) {
        return false;
    }
    if (SEC_hasRights('forum.edit', '', $uid) || SEC_inGroup('Root', $uid)) {
        return true;
    }
    if (!empty($CONF_FORUM['registration_required']) && !SEC_hasRights('forum.user', '', $uid)) {
        return false;
    }
    $group = DB_getItem($_TABLES['forum_forums'], 'grp_id', 'forum_id = ' . (int) $forum);
    return $group !== '' && $group !== null && (int) $group > 0
        && SEC_inGroup((int) $group, $uid) && forum_modPermission($forum, $uid, 'mod_edit');
}

function forum_submissionReviewWhere($uid)
{
    global $_TABLES;
    if ((int) $uid <= 1) {
        return '1=0';
    }
    if (SEC_hasRights('forum.edit', '', $uid) || SEC_inGroup('Root', $uid)) {
        return '1=1';
    }
    if (!forum_modPermission('', $uid, 'mod_edit')) {
        return '1=0';
    }
    $ids = array();
    $result = DB_query("SELECT forum_id FROM {$_TABLES['forum_forums']}");
    while ($row = DB_fetchArray($result, false)) {
        if (forum_submissionCanReview($row['forum_id'], $uid)) {
            $ids[] = (int) $row['forum_id'];
        }
    }
    return empty($ids) ? '1=0' : 'forum IN (' . implode(',', $ids) . ')';
}

function forum_submissionCanPublish($row)
{
    global $_TABLES, $CONF_FORUM;
    $forum = (int) $row['forum'];
    $pid = (int) $row['pid'];
    $uid = (int) $row['uid'];
    $board = forum_postPolicyRow('forum', $forum);
    if (empty($board) || !SEC_inGroup((int) $board['grp_id'], $uid)) {
        return false;
    }
    if (DB_count($_TABLES['forum_banned_ip'], 'host_ip', $row['ip']) > 0) {
        return false;
    }
    if ($uid > 1 && (int) DB_getItem($_TABLES['users'], 'status', 'uid = ' . $uid) !== USER_ACCOUNT_ACTIVE) {
        return false;
    }
    if (!empty($CONF_FORUM['registration_required']) && ($uid <= 1 || !SEC_hasRights('forum.user', '', $uid))) {
        return false;
    }
    if ($uid <= 1 && forum_postLoginRequired($forum, $pid)) {
        return false;
    }
    $root = $pid ? forum_postPolicyRow('topic', $pid, $forum) : array();
    if ($pid && empty($root)) {
        return false;
    }
    return forum_newPostDenial($board['is_readonly'], $root, forum_modPermission($forum, $uid, 'mod_edit')) === '';
}

/** Atomically claim a pending row. No concurrent approval or rejection can duplicate it. */
function forum_submissionClaim($id)
{
    global $_TABLES;
    $result = DB_query("UPDATE {$_TABLES['forum_submission']} SET claimed = 1 WHERE id = " . (int) $id . " AND claimed = 0", 1);
    return $result !== false && (int) DB_affectedRows($result) === 1;
}

function forum_submissionAbort($key)
{
    global $_CONF;
    COM_setSystemMessage(forum_submissionLabel($key));
    COM_redirect($_CONF['site_admin_url'] . '/moderation.php');
    exit;
}

/** Called by Geeklog's moderation API, after its CSRF check. Abort before core's
 * unconditional delete if permission, state or publication checks fail. */
function forum_submissionModerate($id, $approve)
{
    global $_TABLES, $_USER, $CONF_FORUM;
    $row = forum_submissionRow($id);
    $uid = isset($_USER['uid']) ? (int) $_USER['uid'] : 1;
    if (!$row || !forum_submissionCanReview($row['forum'], $uid)) {
        forum_submissionAbort('denied');
    }
    if ($approve && !forum_submissionCanPublish($row)) {
        forum_submissionAbort('blocked');
    }
    if (!forum_submissionClaim($row['id'])) {
        forum_submissionAbort('claimed');
    }
    $qid = (int) $row['id'];
    if (!$approve) {
        if (DB_query("DELETE FROM {$_TABLES['forum_submission']} WHERE id = $qid AND claimed = 1", 1) === false) {
            DB_query("UPDATE {$_TABLES['forum_submission']} SET claimed = 0 WHERE id = $qid", 1);
            forum_submissionAbort('error');
        }
        return '';
    }
    $forum = (int) $row['forum'];
    $pid = (int) $row['pid'];
    $author = (int) $row['uid'];
    $date = time(); // Public timestamps reflect approval, not the private submission time.
    $sql = "INSERT INTO {$_TABLES['forum_topic']} (forum,pid,uid,name,subject,comment,postmode,mood,ip,date,lastupdated)
        SELECT forum,pid,uid,name,subject,comment,postmode,mood,ip,$date,$date
        FROM {$_TABLES['forum_submission']} WHERE id = $qid AND claimed = 1";
    $result = DB_query($sql, 1);
    if ($result === false || (int) DB_affectedRows($result) !== 1) {
        DB_query("UPDATE {$_TABLES['forum_submission']} SET claimed = 0 WHERE id = $qid", 1);
        forum_submissionAbort('error');
    }
    $post = (int) DB_insertID();
    COM_errorLog('Forum submission ' . $qid . ' published as post ' . $post, 1);
    // A claimed row is never automatically retried after an interrupted publish.
    // This prevents duplicates even when using legacy MyISAM tables.
    require_once $CONF_FORUM['path_include'] . 'gf_format.php';
    require_once $CONF_FORUM['path_include'] . 'forum_notifications.php';
    gf_updateLastPost($forum, $pid ? $pid : $post);
    PLG_itemSaved($post, 'forum');
    COM_rdfUpToDateCheck('forum');
    CACHE_remove_instance('forum__newpostsblock_');
    CACHE_remove_instance('forum__centerblock_');
    gf_chknotifications($post, $author);
    gf_setnotification($row['notify'] ? 1 : '', $forum, $pid ? $pid : $post, $author);
    DB_query("DELETE FROM {$_TABLES['forum_submission']} WHERE id = $qid AND claimed = 1");
    return '';
}
