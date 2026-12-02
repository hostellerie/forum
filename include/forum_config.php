<?php
/**
 * Defaults and persistent configuration for settings previously in config.php.
 * The database always wins; config.local.php is an optional legacy import.
 */

function forum_config_defaults()
{
    $CONF_FORUM = array();
    // Name of Forums used in Header. Used in headings etc...
    $CONF_FORUM['forums_name'] = '';

    // Set to true if you need to handle previous version 2.5 quotes and new line formatting - setting to false should be faster
    $CONF_FORUM['pre2.5_mode'] = true;

    // When a user or moderator edits a story - if the default should be to not change post timestamps
    // and trigger any user notifications - then set default as true
    $CONF_FORUM['silent_edit_default'] = true;

    // The BBCode tag [img] is enabled by default - set this to false to disable it
    $CONF_FORUM['allow_img_bbcode'] = true;

    // Disabled by default for performance gains. Enable if you need to show moderators on the main forum index page
    $CONF_FORUM['show_moderators'] = false;

    /* The forum uses a number of icons and you may have a need to use a mixture of image types.
     * Enabling the $CONF_FORUM['autoimagetype'] feature will invoke a function that will first
     * check for an image of the type set in your themes function.php $_IMAGE_TYPE
     * If the icon of that image type is not found, then it will use an image of type
     * specified by the $CONF_FORUM['image_type_override'] setting.
     * Set $CONF_FORUM['autoimagetype'] to false to disable this feature and
     * only icons of type set by the themes $_IMAGE_TYPE setting will be used
    */
    $CONF_FORUM['autoimagetype'] = true;
    $CONF_FORUM['image_type_override'] = 'gif';

    // Default date/time format to use if Forum setting for allow user-dateformat is disabled
    $CONF_FORUM['default_Datetime_format'] = '';

    // Date format that is shown at the top of of the topic post used if Forum setting for allow user-dateformat is disabled
    $CONF_FORUM['default_Topic_Datetime_format'] = '';

    /* Number of characters of the topic contents when hovering over the topic post subject link */
    $CONF_FORUM['contentinfo_numchars'] = 256;

    /* Width of pop-up info window that is displayed when hovering over topic posts. */
    $CONF_FORUM['linkinfo_width'] = 30;

    /* Format style for quotes */
    $CONF_FORUM['quoteformat'] = "[QUOTE][u]Quote by: %s[/u][p]%s[/p][/QUOTE]";

    // 0 shows all posts of user
    $CONF_FORUM['show_last_post_count'] = 10;

    // How many posts or views does a topic need to show on popular topics page. 0 shows all topics
    $CONF_FORUM['popular_limit'] = '0';

    // How many messages to show on the Most Popular page. 0 shows all topics
    $CONF_FORUM['show_popular_perpage'] = '20';

    // How many lines to show on one page in the search results
    $CONF_FORUM['show_search_perpage'] = 20;

    // How many lines to show on one page in the search results
    $CONF_FORUM['show_newposts_perpage'] = 20;

    // Include recently active public/accessible topics in Geeklog's What's New block.
    // The interval is expressed in seconds (default: four weeks).
    $CONF_FORUM['show_whatsnew'] = true;
    $CONF_FORUM['whatsnew_interval'] = 28 * 24 * 60 * 60;

    // -1 inherits the existing posting interval; 0 disables it for members.
    $CONF_FORUM['post_speedlimit_member'] = -1;

    // Automatically close inactive discussions (days); zero disables this policy.
    $CONF_FORUM['auto_close_days'] = 0;

    // Optional discussion resolution status.
    $CONF_FORUM['allow_solved_topics'] = false;
    $CONF_FORUM['submission_guests'] = false;
    $CONF_FORUM['submission_members'] = false;
    $CONF_FORUM['submission_spam'] = false;

    // How many users to show on one page in the memberlist results
    $CONF_FORUM['show_members_perpage'] = 20;

    // Show the members list page to anonymous users
    $CONF_FORUM['show_memberslist_anonymous'] = false;

    // View Anonymous Posts - register users can set this false
    $CONF_FORUM['show_anonymous_posts'] = 1;

    // Tells Forum to show blocks after every x number of forum topic posts displayed
    // Does not display in preview
    $CONF_FORUM['blocks_showtopic_repeat_after_num_posts'] = 3; // Needs to be greater than 1

    // Only send Notification once - even if more posts are created since your last visit
    $CONF_FORUM['notify_once'] = 1;

    // When this value is true, set the sort order of the forum posts for a topic to ASC. (oldest to newest)
    $CONF_FORUM['sort_order_asc'] = true;

    // Default Geeklog Topic to assign to most forum pages (must be only 1 Topic ID or TOPIC_ALL_OPTION)
    $CONF_FORUM['gl_topic_default'] = TOPIC_ALL_OPTION;

    // Mapping of Group Names to badges that can optionally be displayed in Forum Post under user avatar
    // Place images in the directory /forum/forum/image_set/badges
    // Note Root needs a unique mapping since if you are in the Root group, then you are in all groups
    // $CONF_FORUM['grouptags'] and $CONF_FORUM['groupnames'] needs to have the same element ids
    $CONF_FORUM['grouptags'] = array(
        'Root'            => 'siteadmin_badge.png',
        'Logged-in Users' => 'forum_user.png',
        'Group A'         => 'badge1.png',
        'Group B'         => 'badge2.png'
    );
    $CONF_FORUM['groupnames'] = array(
        'Root'            => 'Site Admin',
        'Logged-in Users' => 'Forum User',
        'Group A'         => 'Group A',
        'Group B'         => 'Group B'
    );

    // Should glMenu be used for this menublock
    $CONF_FORUM['use_glmenu'] = false;

    // What Forum User Profile Fields to Use and display
    $CONF_FORUM['profile']['interests'] = true;
    $CONF_FORUM['profile']['occupation'] = true;
    $CONF_FORUM['profile']['aim'] = false;
    $CONF_FORUM['profile']['yim'] = false;
    $CONF_FORUM['profile']['msnm'] = false;
    $CONF_FORUM['profile']['icq'] = false;

    return $CONF_FORUM;
}

function forum_config_schema()
{
    return array(
        'forums_name' => array('text', 'Forum name (blank = site name)', 'Nom du forum (vide = nom du site)'),
        'pre2.5_mode' => array('select', 'Legacy BBCode compatibility', 'Compatibilité BBCode historique'),
        'silent_edit_default' => array('select', 'Silent edits by default', 'Modifications silencieuses par défaut'),
        'allow_img_bbcode' => array('select', 'Allow image BBCode', 'Autoriser le BBCode image'),
        'show_moderators' => array('select', 'Show moderators on forum index', 'Afficher les modérateurs sur l’index'),
        'autoimagetype' => array('select', 'Detect theme image type automatically', 'Détecter automatiquement le type d’image'),
        'image_type_override' => array('text', 'Fallback image extension', 'Extension d’image de secours'),
        'default_Datetime_format' => array('text', 'Default date/time format (blank = site)', 'Format date/heure (vide = site)'),
        'default_Topic_Datetime_format' => array('text', 'Post date/time format (blank = site)', 'Format date/heure des messages (vide = site)'),
        'contentinfo_numchars' => array('text', 'Preview content length', 'Longueur de l’aperçu'),
        'linkinfo_width' => array('text', 'Link preview width', 'Largeur de l’aperçu des liens'),
        'quoteformat' => array('text', 'Quote format', 'Format des citations'),
        'show_last_post_count' => array('text', 'Number of recent user posts', 'Nombre de messages récents par utilisateur'),
        'popular_limit' => array('text', 'Minimum popularity threshold', 'Seuil de popularité'),
        'show_popular_perpage' => array('text', 'Popular topics per page', 'Sujets populaires par page'),
        'show_search_perpage' => array('text', 'Search results per page', 'Résultats de recherche par page'),
        'show_newposts_perpage' => array('text', 'New posts per page', 'Nouveaux messages par page'),
        'show_whatsnew' => array('select', 'Show Forum in What’s New', 'Afficher le forum dans les nouveautés'),
        'whatsnew_interval' => array('text', 'What’s New interval (seconds)', 'Période des nouveautés (secondes)'),
        'post_speedlimit_member' => array('text', 'Member posting interval (seconds; -1 = inherit, 0 = disabled)', 'Délai de publication des membres (secondes ; -1 = héritage, 0 = désactivé)'),
        'auto_close_days' => array('text', 'Automatically close inactive discussions (days; 0 = disabled)', 'Fermer automatiquement les discussions inactives (jours ; 0 = désactivé)'),
        'allow_solved_topics' => array('select', 'Allow discussions to be marked solved', 'Autoriser le marquage des discussions résolues'),
        'submission_guests' => array('select', 'Moderate guest submissions', 'Modérer les publications des visiteurs'),
        'submission_members' => array('select', 'Moderate all non-moderator submissions', 'Modérer les publications hors modérateurs'),
        'submission_spam' => array('select', 'Hold spam-flagged new posts for review', 'Mettre en attente les nouveaux messages signalés comme spam'),
        'show_members_perpage' => array('text', 'Members per page', 'Membres par page'),
        'show_memberslist_anonymous' => array('select', 'Allow guests to view member list', 'Autoriser les visiteurs à voir les membres'),
        'show_anonymous_posts' => array('select', 'Show anonymous posts by default', 'Afficher les messages anonymes par défaut'),
        'blocks_showtopic_repeat_after_num_posts' => array('text', 'Repeat topic blocks after N posts', 'Répéter les blocs après N messages'),
        'notify_once' => array('select', 'Notify once by default', 'Notifier une seule fois par défaut'),
        'sort_order_asc' => array('select', 'Show oldest posts first', 'Afficher les anciens messages en premier'),
        'gl_topic_default' => array('text', 'Default Geeklog topic ID', 'Identifiant de catégorie Geeklog par défaut'),
        'grouptags' => array('*text', 'Group badge image mapping', 'Images des badges par groupe'),
        'groupnames' => array('*text', 'Group badge name mapping', 'Noms des badges par groupe'),
        'use_glmenu' => array('select', 'Use glMenu for forum menu block', 'Utiliser glMenu pour le menu du forum'),
        'profile' => array('@select', 'Visible profile fields', 'Champs de profil visibles'),
    );
}

function forum_config_seed($legacyFile = null)
{
    global $_CONF, $LANG_GF01;
    $defaults = forum_config_defaults();
    $CONF_FORUM = $defaults;
    if ($legacyFile === null) {
        $legacyFile = dirname(__DIR__) . '/config.local.php';
    }
    // Only a site administrator can create this private PHP backup.
    if (is_file($legacyFile)) {
        require $legacyFile;
    }
    return array_intersect_key($CONF_FORUM, $defaults) + $defaults;
}

function forum_config_effective($stored, $legacyFile = null)
{
    global $_CONF, $LANG_GF01;
    $defaults = forum_config_defaults();
    $missing = array_diff_key($defaults, $stored);
    $values = array_merge(empty($missing) ? $defaults : forum_config_seed($legacyFile), $stored);
    if ($values['forums_name'] === '') {
        $values['forums_name'] = $_CONF['site_name'] . ' ' . $LANG_GF01['FORUMS'];
    }
    foreach (array('default_Datetime_format', 'default_Topic_Datetime_format') as $key) {
        if ($values[$key] === '') {
            $values[$key] = $_CONF['shortdate'] . ' ' . $_CONF['timeonly'];
        }
    }

    // Avoid division/modulo by zero if an administrator enters an invalid
    // pagination value or block interval.
    foreach (array('show_popular_perpage', 'show_search_perpage', 'show_newposts_perpage', 'show_members_perpage', 'whatsnew_interval') as $key) {
        if ((int) $values[$key] < 1) {
            $values[$key] = $defaults[$key];
        }
    }
    if ((int) $values['blocks_showtopic_repeat_after_num_posts'] < 2) {
        $values['blocks_showtopic_repeat_after_num_posts'] = $defaults['blocks_showtopic_repeat_after_num_posts'];
    }
    return $values;
}

/** Add missing records only, making repeated installation/migration safe. */
function forum_config_register($legacyFile = null)
{
    global $_TABLES;
    $c = config::get_instance();
    $seed = forum_config_seed($legacyFile);
    $group = 'forum';
    $tab = 6;
    $fieldset = 8;
    $sort = 100;
    foreach (array('tab_advanced' => 'tab', 'fs_advanced' => 'fieldset') as $key => $type) {
        if (!DB_count($_TABLES['conf_values'], array('name', 'group_name'), array($key, $group))) {
            $c->add($key, null, $type, 0, $type === 'tab' ? $tab : $fieldset, null, 0, true, $group, $tab);
        }
    }
    foreach (forum_config_schema() as $key => $definition) {
        if (!DB_count($_TABLES['conf_values'], array('name', 'group_name'), array($key, $group))) {
            $type = $definition[0];
            $selection = strpos($type, 'select') !== false ? 0 : null;
            $c->add($key, $seed[$key], $type, 0, $fieldset, $selection, $sort, true, $group, $tab);
        }
        $sort++;
    }
    return true;
}

function forum_config_addLabels($language)
{
    global $LANG_confignames, $LANG_tab, $LANG_fs;
    $french = strpos($language, 'french') === 0;
    $title = $french ? 'Paramètres avancés' : 'Advanced settings';
    $charset = function_exists('COM_getCharset') ? COM_getCharset() : 'UTF-8';
    if ($french && strcasecmp($charset, 'UTF-8') !== 0 && function_exists('iconv')) {
        $title = iconv('UTF-8', $charset . '//TRANSLIT', $title);
    }
    $LANG_tab['forum']['tab_advanced'] = $title;
    $LANG_fs['forum']['fs_advanced'] = $title;
    foreach (forum_config_schema() as $key => $definition) {
        $label = $definition[$french ? 2 : 1];
        if ($french && strcasecmp($charset, 'UTF-8') !== 0 && function_exists('iconv')) {
            $label = iconv('UTF-8', $charset . '//TRANSLIT', $label);
        }
        $LANG_confignames['forum'][$key] = $label;
    }
}

/** Return the interval, core speed-limit bucket and identity for a new post. */
function forum_postSpeedLimit($uid)
{
    global $CONF_FORUM;
    $guestInterval = max(0, (int) $CONF_FORUM['post_speedlimit']);
    if ((int) $uid <= 1) {
        return array($guestInterval, 'forum', '');
    }
    $memberInterval = isset($CONF_FORUM['post_speedlimit_member']) && is_numeric($CONF_FORUM['post_speedlimit_member'])
        ? (int) $CONF_FORUM['post_speedlimit_member'] : -1;
    return array($memberInterval < 0 ? $guestInterval : $memberInterval, 'forum-member', 'uid:' . (int) $uid);
}

function forum_checkPostSpeedLimit($uid)
{
    list($interval, $type, $property) = forum_postSpeedLimit($uid);
    if ($interval <= 0) {
        return 0;
    }
    COM_clearSpeedlimit($interval, $type);
    return COM_checkSpeedlimit($type, 1, $property);
}

function forum_updatePostSpeedLimit($uid)
{
    list($interval, $type, $property) = forum_postSpeedLimit($uid);
    if ($interval > 0) {
        COM_updateSpeedlimit($type, $property);
    }
}

/** Virtual inactivity closure, independent of the moderator's persistent lock. */
function forum_topicAutoClosed($topic, $now = null)
{
    global $CONF_FORUM;
    $days = isset($CONF_FORUM['auto_close_days']) ? (int) $CONF_FORUM['auto_close_days'] : 0;
    if ($days <= 0) {
        return false;
    }
    $activity = max(isset($topic['lastupdated']) ? (int) $topic['lastupdated'] : 0,
        isset($topic['date']) ? (int) $topic['date'] : 0);
    if ($activity <= 1) {
        return false; // Missing/legacy sentinel timestamps must not close a topic.
    }
    $now = $now === null ? time() : (int) $now;
    return ($now - $activity) / 86400 >= $days;
}

/** Return a denial reason before any new post is persisted. */
function forum_newPostDenial($readOnly, $topic, $moderator, $now = null)
{
    if ($moderator) {
        return '';
    }
    if ($readOnly || (!empty($topic) && !empty($topic['locked']))) {
        return 'locked';
    }
    return !empty($topic) && forum_topicAutoClosed($topic, $now) ? 'inactive' : '';
}

function forum_autoCloseMessage()
{
    global $LANG_GF02;
    return isset($LANG_GF02['topic_inactive_closed']) ? $LANG_GF02['topic_inactive_closed']
        : 'This discussion is closed automatically due to inactivity. A moderator can reopen it by replying.';
}
