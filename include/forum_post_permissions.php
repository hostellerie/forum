<?php
/** Posting login policy: -1 inherits, 0 allows guests, 1 requires login. */
function forum_postPolicyValue($row)
{
    return isset($row['post_login_required']) && in_array((string) $row['post_login_required'], array('0', '1'), true)
        ? (int) $row['post_login_required'] : -1;
}

function forum_postPolicyResolve($global, $category, $forum, $topic)
{
    foreach (array($topic, $forum, $category) as $row) {
        $value = forum_postPolicyValue($row);
        if ($value !== -1) {
            return (bool) $value;
        }
    }
    return (bool) $global;
}

function forum_postPolicyInstallSchema()
{
    global $_TABLES;
    foreach (array('forum_categories', 'forum_forums', 'forum_topic') as $table) {
        $sql = "SHOW COLUMNS FROM " . $_TABLES[$table] . " LIKE 'post_login_required'";
        $result = DB_query($sql, 1);
        if ($result === false) {
            return false;
        }
        if (!DB_numRows($result)) {
            DB_query("ALTER TABLE " . $_TABLES[$table] . " ADD post_login_required TINYINT NOT NULL DEFAULT -1", 1);
            $result = DB_query($sql, 1);
            if ($result === false || !DB_numRows($result)) {
                return false;
            }
        }
    }
    return true;
}

function forum_postPolicyRow($scope, $id, $forum = 0)
{
    global $_TABLES;
    $tables = array('category' => array('forum_categories', 'id'),
        'forum' => array('forum_forums', 'forum_id'), 'topic' => array('forum_topic', 'id'));
    if (!isset($tables[$scope]) || (int) $id <= 0) {
        return array();
    }
    list($table, $key) = $tables[$scope];
    $where = $key . ' = ' . (int) $id;
    if ($scope === 'topic') {
        $where .= ' AND pid = 0 AND forum = ' . (int) $forum;
    }
    return DB_fetchArray(DB_query("SELECT * FROM " . $_TABLES[$table] . " WHERE " . $where), false);
}

function forum_postLoginRequired($forum, $topic = 0)
{
    global $CONF_FORUM;
    static $cache = array();
    $key = (int) $forum . ':' . (int) $topic;
    if (!isset($cache[$key])) {
        $board = forum_postPolicyRow('forum', $forum);
        $category = forum_postPolicyRow('category', isset($board['forum_cat']) ? $board['forum_cat'] : 0);
        $root = forum_postPolicyRow('topic', $topic, $forum);
        // Invalid root IDs must never bypass a discussion-specific restriction.
        $cache[$key] = ((int) $topic > 0 && empty($root)) ||
            forum_postPolicyResolve($CONF_FORUM['registered_to_post'], $category, $board, $root);
    }
    return $cache[$key];
}

/** Call only after checking administrative/moderator rights and CSRF. */
function forum_postPolicySet($scope, $id, $value, $forum = 0)
{
    global $_TABLES;
    if (!in_array($value, array('-1', '0', '1'), true)) {
        return false;
    }
    $row = forum_postPolicyRow($scope, $id, $forum);
    if (!isset($row['post_login_required'])) {
        return false;
    }
    $tables = array('category' => array('forum_categories', 'id'),
        'forum' => array('forum_forums', 'forum_id'), 'topic' => array('forum_topic', 'id'));
    list($table, $key) = $tables[$scope];
    $where = $key . ' = ' . (int) $id;
    if ($scope === 'topic') {
        $where .= ' AND pid = 0 AND forum = ' . (int) $forum;
    }
    return DB_query("UPDATE " . $_TABLES[$table] . " SET post_login_required = " . (int) $value . " WHERE " . $where, 1) !== false;
}

function forum_postPolicyLabel($key)
{
    global $LANG_GF02;
    $labels = array('post_policy' => 'Login required to post', 'post_policy_inherit' => 'Inherit',
        'post_policy_guest' => 'Allow guests to post', 'post_policy_login' => 'Require login',
        'post_policy_error' => 'The posting policy could not be saved.');
    return isset($LANG_GF02[$key]) ? $LANG_GF02[$key] : $labels[$key];
}

function forum_postPolicyControl($row)
{
    global $CONF_FORUM;
    $value = forum_postPolicyValue($row);
    $html = '<div class="uk-form-row forum-post-policy"><label for="forum-post-policy">'
        . htmlspecialchars(forum_postPolicyLabel('post_policy'), ENT_QUOTES, $CONF_FORUM['charset'])
        . '</label> <select id="forum-post-policy" name="posting_policy">';
    foreach (array(-1 => 'post_policy_inherit', 0 => 'post_policy_guest', 1 => 'post_policy_login') as $option => $label) {
        $html .= '<option value="' . $option . '"' . ($option === $value ? ' selected="selected"' : '') . '>'
            . htmlspecialchars(forum_postPolicyLabel($label), ENT_QUOTES, $CONF_FORUM['charset']) . '</option>';
    }
    return $html . '</select></div>';
}
