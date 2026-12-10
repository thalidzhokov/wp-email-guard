<?php
/**
 * Uninstall Email Guard.
 *
 * @package Email_Guard
 */

defined('WP_UNINSTALL_PLUGIN') || exit;

/**
 * Remove plugin settings for the current site.
 */
function email_guard_uninstall_site(): void {
	delete_option('email_guard_settings');
	delete_transient('email_guard_api_down');
}

if (is_multisite()) {
	$email_guard_site_ids = get_sites(['fields' => 'ids', 'number' => 0]);
	foreach ($email_guard_site_ids as $email_guard_site_id) {
		switch_to_blog((int) $email_guard_site_id);
		email_guard_uninstall_site();
		restore_current_blog();
	}
} else {
	email_guard_uninstall_site();
}
