<?php
/** Positive reactions for a discussion, including its root post and replies. */
function forum_topicLikesEnabled()
{
    global $_CONF, $CONF_FORUM, $_TABLES;
    return !empty($_CONF['likes_enabled']) && !empty($CONF_FORUM['likes_forum']) &&
        !empty($_TABLES['likes']) && defined('LIKES_ACTION_LIKE');
}

/**
 * Build the topic-list query. The caller must already have checked forum access.
 * Aggregate once for the selected forum, before ordering and pagination.
 */
function forum_topicListingQuery($forum, $hideAnonymous, $showLikes, $sortOrder, $offset, $limit)
{
    global $_TABLES;
    $forum = (int) $forum;
    $sql = "SELECT topic.*";
    if ($showLikes) {
        $sql .= ", COALESCE(reactions.total_likes, 0) AS total_likes";
    }
    $sql .= " FROM {$_TABLES['forum_topic']} topic";
    if ($showLikes) {
        $sql .= " LEFT JOIN (SELECT CASE WHEN p.pid = 0 THEN p.id ELSE p.pid END AS topic_id,"
             . " COUNT(*) AS total_likes FROM {$_TABLES['forum_topic']} p"
             . " INNER JOIN {$_TABLES['likes']} l ON l.id = CAST(p.id AS CHAR)"
             . " AND l.type = 'forum' AND l.subtype = 'post' AND l.action = " . (int) LIKES_ACTION_LIKE
             . " WHERE p.forum = $forum GROUP BY CASE WHEN p.pid = 0 THEN p.id ELSE p.pid END) reactions"
             . " ON reactions.topic_id = topic.id";
    }
    $sql .= forum_topicListingFilter($forum, $hideAnonymous);
    // Sort orders are restricted to the existing listing columns; never interpolate user input.
    $allowed = array('subject', 'views', 'replies', 'name', 'lastupdated');
    if ($showLikes) {
        $allowed[] = 'total_likes';
    }
    $parts = explode(' ', $sortOrder);
    if (count($parts) !== 2 || !in_array($parts[0], $allowed, true) ||
        !in_array($parts[1], array('ASC', 'DESC'), true)) {
        $sortOrder = 'lastupdated DESC';
    }
    return $sql . " ORDER BY topic.sticky DESC, $sortOrder, topic.id DESC LIMIT "
        . max(0, (int) $offset) . ", " . max(1, (int) $limit);
}


/** Shared filter for the paginated listing and its count. */
function forum_topicListingFilter($forum, $hideAnonymous)
{
    global $_TABLES;
    $sql = " WHERE topic.forum = " . (int) $forum . " AND topic.pid = 0";
    if ($hideAnonymous) {
        $sql .= " AND (topic.uid > 1 OR EXISTS (SELECT 1 FROM {$_TABLES['forum_topic']} ft2"
             . " WHERE ft2.pid = topic.id AND ft2.forum = topic.forum AND ft2.uid > 1))";
    }
    return $sql;
}
