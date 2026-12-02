<?php
// Standalone contract tests; no Geeklog database required.
require_once dirname(__DIR__) . '/include/forum_editor.php';

function check($condition, $message) {
    if (!$condition) {
        fwrite(STDERR, "FAIL: " . $message . "\n");
        exit(1);
    }
    echo "PASS: " . $message . "\n";
}

$root = dirname(__DIR__);
$source = file_get_contents($root . '/functions.inc');
$start = strpos($source, 'function plugin_upgrade_forum()');
// Isolate the upgrade function and stub only its dependencies.
$end = strpos($source, "\n/**", $start);
$upgrade = substr($source, $start, $end - $start);
$upgrade = preg_replace('/^\s*require_once .*;\s*$/m', '', $upgrade);
eval($upgrade);

$_CONF = array('path' => $root . '/');
$_TABLES = array('plugins' => 'plugins');
$installed = '2.9.5';
$fail = false;
$migrationFailure = false;
$dbCalls = 0;
function DB_getItem($table, $field, $where) { $GLOBALS['dbCalls']++; return $GLOBALS['installed']; }
function DB_query($sql) {
    $GLOBALS['dbCalls']++;
    if (!$GLOBALS['fail']) { $GLOBALS['installed'] = '2.9.6'; }
}
function DB_error() { return $GLOBALS['fail']; }
function plugin_chkVersion_forum() { return '2.9.6'; }
function plugin_compatible_with_this_version_forum($name) { return true; }
function plugin_autoinstall_forum($name) {
    return array('info' => array('pi_gl_version' => '2.2.2', 'pi_homepage' => 'https://github.com/Geeklog-Plugins/forum'));
}
function COM_errorLog($message, $type) {}
function upgrade_296() { return $GLOBALS['migrationFailure'] ? 1 : 0; }
function upgrade_295() { return $GLOBALS['migrationFailure'] ? 1 : 0; }

check(plugin_upgrade_forum() === true && $installed === '2.9.6', '2.9.5 upgrade returns strict true');
check(plugin_upgrade_forum() === true, 'Already current returns strict true');
$installed = '2.9.5';
$fail = true;
check(plugin_upgrade_forum() === 95 && $installed === '2.9.5', 'Failed version write returns error');
$fail = false;
$installed = '2.9.4';
$migrationFailure = true;
check(plugin_upgrade_forum() === 95 && $installed === '2.9.4', 'Failed migration does not advance version');

$controller = file_get_contents($root . '/public_html/createtopic.php');
check(strpos($controller, "set_var('mediagallery_picker'") < strpos($controller, "parse ('code', 'submissionform_code')"), 'Picker set before toolbar rendering');
foreach (array('default', 'denim') as $theme) {
    $template = file_get_contents($root . '/templates/' . $theme . '/submissionform_main.thtml');
    check(strpos($template, 'id="forum-media-transport"') !== false && strpos($template, '{mediagallery_picker}') !== false, $theme . ' picker and target');
}
$source = '<p>Before <span data-forum-autotag="[media:123]"><img src="preview.jpg"></span> after</p>';
$result = forum_editor_htmlToHtml($source);
check(strpos($result, '[media:123]') !== false && strpos($result, 'preview.jpg') === false, 'Media autotag survives HTML editor paragraph save');
$source = '<p><span data-forum-autotag="[media:123] [media:456]">Preview</span></p>';
$result = forum_editor_htmlToHtml($source);
check(strpos($result, '[media:123] [media:456]') !== false && strpos($result, 'Preview') === false, 'Multiple media tokens survive save');

 
// A browser caret placeholder must not become an extra line in stored source.
check(forum_editor_htmlToBBCode('<blockquote>hello</blockquote><p><br></p>') === '[quote]hello[/quote]', 'Quote exit placeholder is not stored');
check(forum_editor_htmlToBBCode('<blockquote>hello<p><br></p></blockquote><p>after</p>') === '[quote]hello[/quote][p]after[/p]', 'Empty quote line is not stored');
check(forum_editor_htmlToBBCode('<blockquote>hello<br data-forum-soft-break="1">world</blockquote>') === '[quote]hello[br]world[/quote]', 'Shift Enter remains a soft break');

define('XHTML', ' /');
$CONF_FORUM = array('path_include' => $root . '/include/', 'charset' => 'UTF-8', 'allow_smilies' => false, 'use_censor' => false, 'use_glfilter' => false);
function PLG_replacetags($str) { return $str; }
require_once $root . '/include/gf_format.php';
// Exercise the real Geeklog callback contract, including the global right-block override.
function forum_registerLayoutAssets() {}
function COM_showBlocks($side) { return $side; }
function COM_createHTMLDocument($content, $info) {
    $GLOBALS['blockInfo'] = $info;
    $callback = $info['what'];
    return array(call_user_func($callback[0], $callback[1], 'left'),
        ($info['rightblock'] || $GLOBALS['forceRight']) ? call_user_func($callback[0], $callback[1], 'right') : '');
}
$layoutContent = 'forum';
foreach (array(false, true) as $forceRight) {
    foreach (array('noblocks' => array('', ''), 'leftblocks' => array('left', ''),
        'rightblocks' => array('', 'right'), 'allblocks' => array('left', 'right')) as $mode => $expected) {
        $CONF_FORUM['showblocks'] = $mode;
        $CONF_FORUM['usermenu'] = 'blockmenu';
        check(gf_createHTMLDocument($layoutContent, 'Forum') === $expected, $mode . ' with global right override ' . (int) $forceRight);
        check($CONF_FORUM['add_forum_menu_check'] === ($mode === 'noblocks' ? 0 : 1), $mode . ' menu block eligibility');
    }
}
unset($CONF_FORUM['showblocks']);
check(gf_createHTMLDocument($layoutContent, 'Forum') === array('left', ''), 'Default left block mode');

$rendered = gf_formatTextBlock('[quote]hello[br]world[/quote]', 'text');
check(strpos($rendered, '[br]') === false && strpos($rendered, '<br') !== false, 'Standalone BBCode break renders correctly');

// Language files also initialize configuration choices supplied by Geeklog core.
// Stub these constants for this standalone test; their values are not under test.
foreach (array('TOPIC_ALL_OPTION', 'TOPIC_HOMEONLY_OPTION', 'TOPIC_SELECTED_OPTION',
               'RECAPTCHA_NO_SUPPORT', 'RECAPTCHA_SUPPORT_V2', 'RECAPTCHA_SUPPORT_V2_INVISIBLE') as $constant) {
    if (!defined($constant)) {
        define($constant, $constant);
    }
}

// Deleting the opening post removes the whole topic; deleting a reply does not.
foreach (array('french_france_utf-8', 'french_canada_utf-8', 'english_utf-8', 'english') as $locale) {
    $LANG_GF01 = array();
    $LANG_GF02 = array();
    require $root . '/language/' . $locale . '.php';
    $reply = forum_deleteConfirmationMessage(false, 4, 'hello <world>');
    $topic = forum_deleteConfirmationMessage(true, 4, 'hello <world>');
    check($reply === sprintf($LANG_GF02['delete_reply_confirm'], 4, 'hello &lt;world&gt;'), $locale . ' reply confirmation and escaped subject');
    check(strpos($topic, $LANG_GF02['msg65']) !== false && strpos($reply, $LANG_GF02['msg65']) === false, $locale . ' warning only for entire topic');
    if (strpos($locale, 'french') === 0) {
        check(strpos($LANG_GF02['gl_topics_desc'], 'These are Geeklog Topics') === false &&
            strpos($LANG_GF02['gl_topics_desc'], 'Toutes les catégories') !== false &&
            substr_count($LANG_GF02['gl_topics_desc'], '<br') === 4 &&
            strpos($LANG_GF02['gl_topics_inherit_forum'], 'hérité du forum') !== false,
            $locale . ' translated category assignment help and inheritance');
        check($LANG_GF01['CONFIRM'] === 'Confirmer' && $LANG_GF01['CANCEL'] === 'Annuler' && $LANG_GF02['msg182'] === 'Confirmation de modération', $locale . ' French confirmation controls');
    }
}
unset($LANG_GF02['delete_reply_confirm']);
check(strpos(forum_deleteConfirmationMessage(false, 4, 'hello'), '#4: hello') !== false, 'Older translation fallback');

// Load the notification functions without executing the page controller.
$functionsSource = file_get_contents($root . '/functions.inc');
$start = strpos($functionsSource, 'function forum_notificationsEnabled()');
$end = strpos($functionsSource, "\n}", $start);
eval(substr($functionsSource, $start, $end - $start + 2));
$notificationSource = file_get_contents($root . '/public_html/createtopic.php');
$start = strpos($notificationSource, 'function gf_setnotification(');
$end = strrpos($notificationSource, '?>');
eval(substr($notificationSource, $start, $end - $start));

foreach (array(false, 0, '0', null, 'false') as $disabled) {
    $CONF_FORUM['allow_notification'] = $disabled;
    check(!forum_notificationsEnabled(), 'Disabled notification setting');
    $dbCalls = 0;
    $_CONF['notification'] = array();
    gf_setnotification(1, 1, 4, 2);
    gf_setnotification('', 1, 4, 2);
    gf_chknotifications(4, 2);
    gf_chknotifications(4, 2, true, true);
    check($dbCalls === 0, 'Disabled subscriptions and notifications perform no database query');
}
foreach (array(true, 1, '1') as $enabled) {
    $CONF_FORUM['allow_notification'] = $enabled;
    check(forum_notificationsEnabled(), 'Enabled notification setting');
}
unset($CONF_FORUM['allow_notification']);
check(!forum_notificationsEnabled(), 'Missing notification setting is disabled');

// Verify each shipped settings template hides notification controls together.
foreach (array('default', 'denim', 'denim_three') as $theme) {
    $template = file_get_contents($root . '/templates/' . $theme . '/userprefs/user_settings.thtml');
    $start = strpos($template, '{!if notifications_enabled}');
    $end = strpos($template, '{!endif}', $start);
    check($start !== false && $end !== false &&
        strpos($template, 'name="xalwaysnotify"') > $start &&
        strpos($template, 'name="xnotifyonce"') < $end &&
        strpos($template, 'name="xshowiframe"') > $end, $theme . ' notification preferences hidden independently');
}

// Right-aligned menu buttons must open toward the content, not outside it.
foreach (array('denim' => "pos:'bottom-right'", 'denim_three' => 'pos: bottom-right') as $theme => $position) {
    $template = file_get_contents($root . '/templates/' . $theme . '/forum_links.thtml');
    foreach (array('topicmenu_link', 'forummenu_link', 'categorymenu_link') as $menu) {
        $start = strpos($template, '<!-- BEGIN ' . $menu . ' -->');
        $end = strpos($template, '<!-- END ' . $menu . ' -->', $start);
        check($start !== false && $end !== false && strpos(substr($template, $start, $end - $start), $position) !== false, $theme . ' ' . $menu . ' opens right-aligned');
    }
}

// All native themes use the same editor submission contract and compact post layout.
foreach (array('default', 'denim', 'denim_three') as $theme) {
    $template = file_get_contents($root . '/templates/' . $theme . '/submissionform_main.thtml');
    check(strpos($template, 'class="forum-compose"') !== false &&
        strpos($template, 'name="subject"') < strpos($template, '{code}') &&
        strpos($template, '{code}') < strpos($template, 'id="forum-visual-editor"'), $theme . ' full-width subject and toolbar');
    foreach (array('forum-editor-source', 'forum-media-transport', 'forum-editor-html', 'forum-editor-dirty') as $id) {
        check(substr_count($template, 'id="' . $id . '"') === 1, $theme . ' editor field ' . $id);
    }
    check(strpos($template, 'name="postmode" value="{postmode}"') !== false &&
        strpos($template, '{mediagallery_picker}') !== false &&
        strpos($template, 'name="submitmode"') !== false &&
        strpos($template, '{invisible_recaptcha}') !== false &&
        strpos($template, '<details class="forum-compose-smilies">') !== false, $theme . ' media picker, captcha, smileys and submit contract');
    $post = file_get_contents($root . '/templates/' . $theme . '/topic.thtml');
    foreach (array('forum-post-header', 'forum-post-sidebar', 'forum-post-grid', 'forum-post-content', 'forum-post-body', '{mod_functions}', '{topic_comment}', '{likes_control}', '{edittopic_link}', '{quotetopic_link}', '{blocks_showtopic}', '{ip_address}') as $part) {
        check(strpos($post, $part) !== false, $theme . ' preserves post element ' . $part);
    }
    check(strpos($post, '/forum/image_set/avatar.png') !== false && is_file($root . '/public_html/image_set/avatar.png'), $theme . ' existing fallback avatar');
}

// Blank editor markup cannot satisfy a minimum-length requirement.
check(!forum_postHasContent('[b][/b][p][br][/p]', 'text', 5), 'Empty BBCode cannot be submitted');
check(!forum_postHasContent('<p>&nbsp;<br></p>', 'html', 5), 'Empty HTML cannot be submitted');
check(!forum_postHasContent('[b]abc[/b]', 'text', 5), 'Formatting does not count towards minimum length');
check(forum_postHasContent('[b]hello[/b]', 'text', 5), 'Visible text satisfies minimum length');
check(forum_postHasContent('<img src="https://example.org/photo.jpg">', 'html', 5), 'Image-only content is allowed');
check(!forum_postHasContent('', 'html', 0), 'Blank content rejected even with zero minimum');

// Responsive layout is shared independently of theme overrides and CSS caching.
$layout = file_get_contents($root . '/public_html/forum-layout.css');
check(strpos($layout, 'container-type: inline-size') !== false && strpos($layout, '@container forum (max-width: 680px)') !== false, 'Forum responds to content width instead of viewport width');
check(strpos($layout, 'max-width: 48px !important') !== false, 'Avatar remains compact even when theme sets image width');
$format = file_get_contents($root . '/include/gf_format.php');
check(strpos($format, 'forum_registerLayoutAssets();') !== false && strpos($format, 'class="forum-layout"') !== false, 'Public Forum pages register shared layout CSS and wrapper');
foreach (array('default', 'denim', 'denim_three') as $theme) {
    $navbar = file_get_contents($root . '/templates/' . $theme . '/navbar.thtml');
    $search = file_get_contents($root . '/templates/' . $theme . '/forum_search.thtml');
    $post = file_get_contents($root . '/templates/' . $theme . '/topic.thtml');
    check(strpos($navbar, 'forum-toolbar') !== false && strpos($search, 'aria-label="{search}"') !== false && strpos($search, '<svg') !== false, $theme . ' accessible icon-only search and flexible toolbar');
    check(strpos($post, 'width="48" height="48"') !== false && strpos($post, '<details class="forum-post-moderation">') !== false, $theme . ' bounded fallback avatar and compact moderation');
}

// Legacy article migration must work on PHP 8, where magic quotes APIs are gone.
$migrateSource = file_get_contents($root . '/admin/migrate.php');
$start = strpos($migrateSource, 'function prepareStringForDB(');
$end = strpos($migrateSource, "\nfunction migrate_topicsList", $start);
eval(substr($migrateSource, $start, $end - $start));
check(prepareStringForDB("O'Reilly", 'html', false, false) === addslashes("O'Reilly"), 'Migration escapes unfiltered HTML on PHP 5.6 and PHP 8');
check(prepareStringForDB('<test>', 'text', false, false) === '&lt;test&gt;', 'Migration escapes text without magic quotes API');

foreach (array('default','denim','denim_three') as $theme) {
    $listing = file_get_contents($root . '/templates/' . $theme . '/topiclisting.thtml');
    check(strpos($listing,'sort=6') !== false && strpos($listing,'{total_likes}') !== false &&
        strpos($listing,'show_topic_likes') !== false, $theme . ' optional sortable topic likes');
}
