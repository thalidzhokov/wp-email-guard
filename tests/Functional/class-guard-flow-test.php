<?php

namespace Email_Guard\Tests\Functional;

use Email_Guard\Settings;
use Email_Guard\Tests\Test_Case;

defined( 'ABSPATH' ) || exit;

final class Guard_Flow_Test extends Test_Case {
	public function name(): string {
		return 'Registration, comments, and email change';
	}

	public function run(): void {
		foreach ( [ 'ada@listed.test', 'ada@clean.test', 'new@listed.test' ] as $email ) {
			$this->delete_user_by_email( $email );
		}

		Settings::save(
			[
				'check_site_form' => '1',
				'check_wp_login' => '1',
				'check_social' => '1',
				'check_admin_new' => '1',
				'check_comments' => '1',
				'check_profile' => '1',
			]
		);
		$this->stub_postalon(
			[
				'ada@listed.test' => [
					'code' => 200,
					'body' => '{"blacklisted":true}',
				],
				'ada@clean.test' => [
					'code' => 200,
					'body' => '{"blacklisted":false}',
				],
				'new@listed.test' => [
					'code' => 200,
					'body' => '{"blacklisted":true}',
				],
			]
		);

		$errors = apply_filters( 'registration_errors', new \WP_Error(), 'eguser', 'ada@listed.test' );
		$this->assert_true( $this->has_block( $errors ), 'wp-login.php rejects a listed address' );

		$errors = apply_filters( 'registration_errors', new \WP_Error(), 'eguser', 'ada@clean.test' );
		$this->assert_false( $this->has_block( $errors ), 'wp-login.php allows a clean address' );

		$existing = new \WP_Error();
		$existing->add( 'empty_username', 'missing' );
		$calls = $this->http_calls();
		$errors = apply_filters( 'registration_errors', $existing, 'eguser', 'ada@listed.test' );
		$this->assert_false( $this->has_block( $errors ), 'existing registration error skips the blacklist' );
		$this->assert_same( $calls, $this->http_calls(), 'existing registration error does not call Postalon' );

		$blocked_id = $this->insert_user( 'ada@listed.test', [ 'action' => 'set_async_register' ] );
		$this->assert_true( is_wp_error( $blocked_id ), 'site form rejects a listed address' );
		$this->assert_false( (bool) email_exists( 'ada@listed.test' ), 'listed address is not stored' );

		$plain_id = $this->insert_user( 'ada@listed.test', [] );
		$this->assert_false( is_wp_error( $plain_id ), 'an insert outside the four paths is allowed' );
		if ( ! is_wp_error( $plain_id ) ) {
			$this->track_user( (int) $plain_id );
			$this->delete_user_by_email( 'ada@listed.test' );
		}

		$social_id = $this->insert_user( 'ada@listed.test', [ 'action' => 'set_async_social_email' ] );
		$this->assert_true( is_wp_error( $social_id ), 'social sign-up rejects a listed address' );

		$admin_id = $this->insert_user( 'ada@listed.test', [ 'pagenow' => 'user-new.php' ] );
		$this->assert_true( is_wp_error( $admin_id ), 'Add New rejects a listed address' );

		$user_id = $this->create_user( 'ada@clean.test' );
		$this->assert_true( $user_id > 0, 'clean address can register' );

		$updated = wp_update_user(
			[
				'ID' => $user_id,
				'user_email' => 'ada@clean.test',
			]
		);
		$this->assert_false( is_wp_error( $updated ), 'saving the same address is allowed' );

		$updated = wp_update_user(
			[
				'ID' => $user_id,
				'user_email' => 'new@listed.test',
			]
		);
		$this->assert_true( is_wp_error( $updated ), 'changing to a listed address is rejected' );
		$stored = get_userdata( $user_id );
		$this->assert_true( $stored instanceof \WP_User && strcasecmp( $stored->user_email, 'ada@clean.test' ) === 0, 'rejected change keeps the old address' );

		$profile_errors = new \WP_Error();
		$profile_user = (object) [
			'ID' => $user_id,
			'user_email' => 'new@listed.test',
		];
		do_action_ref_array( 'user_profile_update_errors', [ &$profile_errors, true, &$profile_user ] );
		$this->assert_true( in_array( 'email_guard_blocked', $profile_errors->get_error_codes(), true ), 'profile screen rejects a listed address' );

		$approved = apply_filters(
			'pre_comment_approved',
			1,
			[
				'comment_author_email' => 'ada@listed.test',
				'comment_type' => 'comment',
			]
		);
		$this->assert_true( is_wp_error( $approved ) && $approved->get_error_code() === 'email_guard_blocked', 'comment with a listed address is rejected' );

		$ping = apply_filters(
			'pre_comment_approved',
			1,
			[
				'comment_author_email' => 'ada@listed.test',
				'comment_type' => 'pingback',
			]
		);
		$this->assert_same( 1, $ping, 'pingback is not checked' );

		$post_id = $this->create_post();
		$comment = wp_new_comment(
			[
				'comment_post_ID' => $post_id,
				'comment_author' => 'EG',
				'comment_author_email' => 'ada@listed.test',
				'comment_author_url' => '',
				'comment_content' => 'email-guard listed',
			],
			true
		);
		$this->assert_true( is_wp_error( $comment ), 'wp_new_comment rejects a listed address' );

		Settings::save(
			[
				'check_site_form' => '',
				'check_comments' => '',
				'check_profile' => '1',
			]
		);
		$this->forget_email( 'ada@listed.test' );

		$open_id = $this->insert_user( 'ada@listed.test', [ 'action' => 'set_async_register' ] );
		$this->assert_false( is_wp_error( $open_id ), 'site form check off allows a listed address' );
		if ( ! is_wp_error( $open_id ) ) {
			$this->track_user( (int) $open_id );
		}

		$approved = apply_filters(
			'pre_comment_approved',
			1,
			[
				'comment_author_email' => 'ada@listed.test',
				'comment_type' => '',
			]
		);
		$this->assert_same( 1, $approved, 'comment check off leaves approval unchanged' );
	}

	private function has_block( mixed $errors ): bool {
		return $errors instanceof \WP_Error && in_array( 'email_guard_blocked', $errors->get_error_codes(), true );
	}

	/**
	 * @param array{action?: string, pagenow?: string} $context
	 * @return int|\WP_Error
	 */
	private function insert_user( string $email, array $context ) {
		$old_action = $_REQUEST['action'] ?? null;
		$old_pagenow = $GLOBALS['pagenow'] ?? null;

		if ( isset( $context['action'] ) ) {
			$_REQUEST['action'] = $context['action'];
		}
		if ( isset( $context['pagenow'] ) ) {
			$GLOBALS['pagenow'] = $context['pagenow'];
		}

		try {
			return wp_insert_user(
				[
					'user_login' => 'eg' . strtolower( wp_generate_password( 8, false ) ),
					'user_pass' => wp_generate_password( 16 ),
					'user_email' => $email,
					'role' => 'subscriber',
				]
			);
		} finally {
			if ( $old_action === null ) {
				unset( $_REQUEST['action'] );
			} else {
				$_REQUEST['action'] = $old_action;
			}
			if ( $old_pagenow === null ) {
				unset( $GLOBALS['pagenow'] );
			} else {
				$GLOBALS['pagenow'] = $old_pagenow;
			}
		}
	}
}
