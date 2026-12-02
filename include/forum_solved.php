<?php
/** Idempotent schema migration for fresh and existing development builds. */
function forum_solvedInstallSchema()
{
    global $_TABLES;
    $sql = "SHOW COLUMNS FROM {$_TABLES['forum_topic']} LIKE 'solved'";
    $result = DB_query($sql, 1);
    if ($result === false) {
        return false;
    }
    if (DB_numRows($result) > 0) {
        return true;
    }
    DB_query("ALTER TABLE {$_TABLES['forum_topic']} ADD solved TINYINT(1) NOT NULL DEFAULT 0", 1);
    // Verify, including when another admin has just added the column.
    $result = DB_query($sql, 1);
    return $result !== false && DB_numRows($result) > 0;
}

function forum_solvedAvailable($topic)
{
    global $CONF_FORUM;
    return !empty($CONF_FORUM['allow_solved_topics']) && isset($topic['solved']) &&
        isset($topic['pid']) && (int) $topic['pid'] === 0;
}

function forum_solvedCanSet($topic, $uid, $moderator)
{
    return forum_solvedAvailable($topic) && (int) $uid > 1 &&
        ($moderator || (empty($topic['is_readonly']) && (int) $topic['uid'] === (int) $uid));
}

function forum_solvedLabel($key)
{
    global $LANG_GF02;
    $fallback = array('topic_solved'=>'Solved','topic_mark_solved'=>'Mark as solved',
        'topic_mark_unsolved'=>'Mark as unresolved','topic_solved_error'=>'The discussion status could not be changed.');
    return isset($LANG_GF02[$key]) ? $LANG_GF02[$key] : $fallback[$key];
}

/** Update only an accessible root topic after the caller checks the CSRF token. */
function forum_solvedSet($topic, $uid, $moderator, $value)
{
    global $_TABLES;
    if (!forum_solvedCanSet($topic, $uid, $moderator) || !in_array($value, array('0', '1'), true)) {
        return false;
    }
    $sql = "UPDATE {$_TABLES['forum_topic']} SET solved = " . (int) $value
        . " WHERE id = " . (int) $topic['id'] . " AND pid = 0 AND forum = " . (int) $topic['forum'];
    if (!$moderator) {
        $sql .= " AND uid = " . (int) $uid;
    }
    return DB_query($sql, 1) !== false;
}
