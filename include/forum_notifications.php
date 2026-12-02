<?php
/*
* Function is called to add and exempt topic notifications as needed
*/
function gf_setnotification($notify, $forum, $id, $uid)
{
    global $_TABLES;

    if (!forum_notificationsEnabled()) {
        return;
    }

	if ($uid > 1) {
		$nid = -$id;  // Negative Topic ID Value for exemption

		$currentForumNotifyRecID = DB_getItem($_TABLES['forum_watch'],'id', "forum_id='$forum' AND topic_id=0 AND uid='$uid'");
		$currentTopicNotifyRecID = DB_getItem($_TABLES['forum_watch'],'id', "forum_id='$forum' AND topic_id=$id AND uid='$uid'");
		$currentTopicUnNotifyRecID = DB_getItem($_TABLES['forum_watch'],'id', "forum_id='$forum' AND topic_id=$nid AND uid='$uid'");
		// Only insert topic notification if not already subscribed to forum or parent topic
		if ($notify == 1 AND $currentForumNotifyRecID < 1 AND $currentTopicNotifyRecID < 1) {
			$sql = "INSERT INTO {$_TABLES['forum_watch']} (forum_id,topic_id,uid,date_added) ";
			$sql .= "VALUES ('$forum','$id','$uid',now() )";
			DB_query($sql);
		} elseif ($notify == 1 AND $currentTopicUnNotifyRecID > 1) { // Had un-subcribed to topic and now wants to subscribe
			DB_query("DELETE FROM {$_TABLES['forum_watch']} WHERE id=$currentTopicUnNotifyRecID");
		} elseif ($notify == '' AND $currentTopicNotifyRecID > 1) { // Subscribed to topic - but does not want to be notified anymore
			DB_query("DELETE FROM {$_TABLES['forum_watch']} WHERE uid='$uid' AND forum_id='$forum' and topic_id = '$id'");
		} elseif ($notify == '' AND $currentForumNotifyRecID > 1) { // Subscribed to forum - but does not want to be notified about this topic
			DB_query("DELETE FROM {$_TABLES['forum_watch']} WHERE uid='$uid' AND forum_id='$forum' and topic_id = '$id'");
			DB_query("DELETE FROM {$_TABLES['forum_watch']} WHERE uid='$uid' AND forum_id='$forum' and topic_id = '$nid'");
			DB_query("INSERT INTO {$_TABLES['forum_watch']} (forum_id,topic_id,uid,date_added) VALUES ('$forum','$nid','$uid',now() )");
		}
	}
}

/*
* Function is called to check for notifications that may be setup by forum users
* A record in the forum_watch table is created for each user's subscribed notifications
* Users can subscribe to a complete forum or individual topics.
* If they have both selected - we only want to send one notification - hence the SQL LIMIT 1
*
* This function needs to be called when there is a new topic, new reply, or edit
*/
function gf_chknotifications($topicid, $userid, $editFlag = false, $siteNotificationOnly = false)
{
    global $_TABLES,$LANG_GF01,$LANG_GF02,$_CONF,$CONF_FORUM, $LANG08, $LANG31;

    // Site administrator alerts are controlled separately by Geeklog core.
    $notifySite = isset($_CONF['notification']) && in_array('forum', $_CONF['notification']);
    $notifySubscribers = !$siteNotificationOnly && forum_notificationsEnabled();
    if (!$notifySite && !$notifySubscribers) {
        return;
    }

	$result = DB_query("SELECT forum, pid FROM {$_TABLES['forum_topic']} WHERE id = $topicid");
	list($forumid, $pid) = DB_fetchArray($result);
	$pid_flag = false;
    if ($pid == 0) {
		$pid_flag = true;
        $pid = $topicid;
    }

	$mailSubject = "{$_CONF['site_name']} {$LANG_GF02['msg22']}"; // - Forum Post Notification
	$postername = COM_getDisplayName($userid);

	// Notify Site Email if enabled in Configuration
    if ($notifySite) {
		$topicrec = DB_query("SELECT subject,name,forum FROM {$_TABLES['forum_topic']} WHERE id='$pid'");
		$A = DB_fetchArray($topicrec);
		// Create HTML and plaintext version of email
		$t = COM_newTemplate(CTL_plugin_templatePath('forum', 'emails'));

		$t->set_file(array('email_html' => 'post_notification-html.thtml'));
		$t->set_file(array('email_plaintext' => 'post_notification-plaintext.thtml'));

		$t->set_var('email_divider', $LANG31['email_divider']);
		$t->set_var('email_divider_html', $LANG31['email_divider_html']);
		$t->set_var('LB', LB);

		// ***************************************************************
		// This code logic is very similar to the user notifications below. If change here make sure it is reflected below
		if ($editFlag) {
			// Edit of existing post then
			$t->set_var('lang_topic_thread_msg', sprintf($LANG_GF02['edit_to_post_msg'], $A['subject'], $postername));
			$t->set_var('lang_topic_started_msg', sprintf($LANG_GF02['topic_started_msg'], $A['name'], $_CONF['site_name']));
			$t->set_var('lang_view_post_at_msg', $LANG_GF02['view_edit_at_msg']);
			$t->set_var('post_url', html_entity_decode(forum_buildForumPostURL($topicid)));
		} else {
			// New Topic or New Reply
			if ($pid_flag) {
				// New Topic (first post in topic (a parent))
				$forum_name = DB_getItem($_TABLES['forum_forums'], "forum_name", "forum_id='$forumid'");

				$t->set_var('lang_topic_thread_msg', sprintf($LANG_GF02['new_topic_msg'], $A['subject'], $A['name'], $forum_name, $_CONF['site_name']));
				$t->set_var('lang_view_post_at_msg', $LANG_GF02['view_topic_at_msg']);
				$t->set_var('post_url', html_entity_decode(forum_buildForumPostURL($pid)));
			} else {
				// Reply then
				// Lets find the current last post in $topic
				$sql = DB_query("SELECT MAX(id) FROM {$_TABLES['forum_topic']} WHERE pid=$pid");
				list($lastrecid) = DB_fetchArray($sql);

				$t->set_var('lang_topic_thread_msg', sprintf($LANG_GF02['reply_to_thread_msg'], $A['subject'], $postername));
				$t->set_var('lang_topic_started_msg', sprintf($LANG_GF02['topic_started_msg'], $A['name'], $_CONF['site_name']));
				$t->set_var('lang_view_post_at_msg', $LANG_GF02['view_reply_at_msg']);
				$t->set_var('post_url', html_entity_decode(forum_buildForumPostURL($lastrecid)));
			}
		}
		// ***************************************************************

		// Output final content
		$message = [];
		$message[] = $t->parse('output', 'email_html');
		$message[] = $t->parse('output', 'email_plaintext');

		COM_mail($_CONF['site_mail'], $mailSubject, $message, '' , true);
	}

	if ($notifySubscribers) {
		$sql = "SELECT * FROM {$_TABLES['forum_watch']} WHERE ((topic_id = $pid) OR ((forum_id = $forumid) AND (topic_id = 0) )) GROUP BY uid";
		$sqlresult = DB_query($sql);
		$nrows = DB_numRows($sqlresult);

		$site_language = unserialize(DB_getItem($_TABLES['conf_values'], 'value', "group_name='Core' AND name='language'")); // Retrieve original language of site
		$mail_language = $_CONF['language'];
		$last_mail_language = $mail_language;
		$plugin_path = $_CONF['path'] . 'plugins/forum/';

		for ($i =1; $i <= $nrows; $i++) {
			$N = DB_fetchArray($sqlresult);
			// Don't need to send a notification to the user that posted this message and users with NOTIFY disabled
			if ($N['uid'] > 1 AND $N['uid'] != $userid AND forum_notificationsEnabled() ) {

				// if the topic_id is 0 for this record - user has subscribed to complete forum. Check if they have opted out of this forum topic.
				if (DB_count($_TABLES['forum_watch'],array('uid','forum_id','topic_id'),array($N['uid'],$forumid,-$pid)) == 0) {

					// Check if user does not want to receive multiple notifications for same topic and already has been notified
					$userNotifyOnceOption = DB_getItem($_TABLES['forum_userprefs'],'notify_once',"uid='{$N['uid']}'");

					// Retrieve the log record for this user if it exists then check if user has viewed this topic yet
					// The logtime value may be 0 which indicates the user has not yet viewed the topic
					$lsql = DB_query("SELECT time FROM {$_TABLES['forum_log']} WHERE uid='{$N['uid']}' AND forum='$forumid' AND topic='$pid'");

					if (DB_numRows($lsql) == 1) {
						$nologRecord = false;
						list ($logtime) = DB_fetchArray($lsql);
					} else {
						$nologRecord = true;
						$logtime = 0;
					}

					if  ($userNotifyOnceOption == 0 OR ($userNotifyOnceOption == 1 AND ($nologRecord OR $logtime > 0)) ) {
						$topicrec = DB_query("SELECT subject,name,forum FROM {$_TABLES['forum_topic']} WHERE id='$pid'");
						$A = DB_fetchArray($topicrec);
						$userrec = DB_query("SELECT username,email,language,status FROM {$_TABLES['users']} WHERE uid='{$N['uid']}'");
						$B = DB_fetchArray($userrec);
						if ($B['status'] == USER_ACCOUNT_ACTIVE) {
							// Need to send email in user own language if set, else site default
							// Should not use current user language if does not match
							if (empty($B['language'])) {
								$mail_language = $site_language;
							} else {
								$mail_language = $B['language'];
							}

							if ($mail_language != $last_mail_language) {
								$langfile = $plugin_path . 'language/' . $mail_language . '.php';
								if (file_exists($langfile)) {
									require $langfile;
									$last_mail_language = $mail_language;
								} else {
									// Use site default language as backup
									$langfile = $plugin_path . 'language/' . $site_language . '.php';
									if (file_exists($langfile)) {
										require $langfile;
										$last_mail_language = $site_language;
									} else {
										require $plugin_path . 'language/english.php';
										$last_mail_language = 'english';
									}
								}
							}

							// Create HTML and plaintext version of email
							$t = COM_newTemplate(CTL_plugin_templatePath('forum', 'emails'));

							$t->set_file(array('email_html' => 'post_notification-html.thtml'));
							$t->set_file(array('email_plaintext' => 'post_notification-plaintext.thtml'));

							$t->set_var('email_divider', $LANG31['email_divider']);
							$t->set_var('email_divider_html', $LANG31['email_divider_html']);
							$t->set_var('LB', LB);

							$t->set_var('site_name', $_CONF['site_name']);
							$t->set_var('site_url', $_CONF['site_url']);
							$t->set_var('site_slogan', $_CONF['site_slogan']);

							$t->set_var('lang_hello_msg', $LANG_GF01['HELLO']);
							$t->set_var('username', $B['username']);
							// ***************************************************************
							// This code logic is very similar to the site notification above. If change here make sure it is reflected above
							if ($editFlag) {
								// Edit of existing post then
								$t->set_var('lang_topic_thread_msg', sprintf($LANG_GF02['edit_to_post_msg'], $A['subject'], $postername));
								$t->set_var('lang_topic_started_msg', sprintf($LANG_GF02['topic_started_msg'], $A['name'], $_CONF['site_name']));
								$t->set_var('lang_view_post_at_msg', $LANG_GF02['view_edit_at_msg']);
								$t->set_var('post_url', html_entity_decode(forum_buildForumPostURL($topicid)));
							} else {
								// New Topic or New Reply
								if ($pid_flag) {
									// New Topic (first post in topic (a parent))
									$forum_name = DB_getItem($_TABLES['forum_forums'], "forum_name", "forum_id='$forumid'");

									$t->set_var('lang_topic_thread_msg', sprintf($LANG_GF02['new_topic_msg'], $A['subject'], $A['name'], $forum_name, $_CONF['site_name']));
									$t->set_var('lang_view_post_at_msg', $LANG_GF02['view_topic_at_msg']);
									$t->set_var('post_url', html_entity_decode(forum_buildForumPostURL($pid)));
									$t->set_var('lang_stop_notify_msg', $LANG_GF02['stop_new_notify_msg']);
									$t->set_var('subscriptions_url', "{$_CONF['site_url']}/forum/notify.php");
								} else {
									// Reply then
									// Lets find the current last post in $topic
									$sql = DB_query("SELECT MAX(id) FROM {$_TABLES['forum_topic']} WHERE pid=$pid");
									list($lastrecid) = DB_fetchArray($sql);

									$t->set_var('lang_topic_thread_msg', sprintf($LANG_GF02['reply_to_thread_msg'], $A['subject'], $postername));
									$t->set_var('lang_topic_started_msg', sprintf($LANG_GF02['topic_started_msg'], $A['name'], $_CONF['site_name']));
									$t->set_var('lang_view_post_at_msg', $LANG_GF02['view_reply_at_msg']);
									$t->set_var('post_url', html_entity_decode(forum_buildForumPostURL($lastrecid)));
									$t->set_var('lang_stop_notify_msg', $LANG_GF02['stop_reply_notify_msg']);
									$t->set_var('subscriptions_url', "{$_CONF['site_url']}/forum/notify.php");
								}
							}
							// ***************************************************************
							$t->set_var('lang_great_day_msg', $LANG_GF02['great_day_msg']);
							$t->set_var('lang_admin', $LANG_GF01['ADMIN']);

							// Output final content
							$message = [];
							$message[] = $t->parse('output', 'email_html');
							$message[] = $t->parse('output', 'email_plaintext');

							// Check and see if Site admin has enabled email notifications
							if (forum_notificationsEnabled()) {
								if ($nologRecord and $userNotifyOnceOption == 1 ) {
									DB_query("INSERT INTO {$_TABLES['forum_log']} (uid,forum,topic,time) VALUES ('{$N['uid']}', '$forumid', '$pid','0') ");
                                } elseif ($userNotifyOnceOption == 1 && $logtime > 0) {
                                    // The negative timestamp means notified since the last visit,
                                    // while preserving the actual last-read time in ABS(time).
                                    DB_query("UPDATE {$_TABLES['forum_log']} SET time = -ABS(time) WHERE uid = {$N['uid']} AND topic = $pid AND time > 0");
								}
								if (($B['email'] != '')  AND COM_isEmail($B['email'])) {
									COM_mail($B['email'], $mailSubject, $message, '' , true);
								}
							}
						}
					}
				}
			}
		}
	}
}
