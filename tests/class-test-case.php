<?php

namespace Email_Guard\Tests;

defined( 'ABSPATH' ) || exit;

abstract class Test_Case {
	/** @var list<string> */
	private array $failures = [];

	/** @var list<int> */
	private array $created_user_ids = [];

	/** @var list<int> */
	private array $created_post_ids = [];

	/** @var list<int> */
	private array $created_comment_ids = [];

	/** @var list<string> */
	private array $emails_to_forget = [];

	/** @var array<string, array{code?: int, body?: string, error?: bool}> */
	private array $http_by_email = [];

	private int $http_calls = 0;

	/** @var mixed */
	private $settings_backup;

	abstract public function name(): string;

	abstract public function run(): void;

	public function set_up(): void {
		$this->failures = [];
		$this->created_user_ids = [];
		$this->created_post_ids = [];
		$this->created_comment_ids = [];
		$this->emails_to_forget = [];
		$this->http_by_email = [];
		$this->http_calls = 0;
		$this->settings_backup = get_option( \Email_Guard\Settings::OPTION_KEY, null );
		delete_transient( 'email_guard_api_down' );
		if ( empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
		}
		wp_set_current_user( 0 );
	}

	public function tear_down(): void {
		remove_filter( 'pre_http_request', [ $this, 'filter_pre_http_request' ], 10 );

		foreach ( $this->created_comment_ids as $comment_id ) {
			wp_delete_comment( $comment_id, true );
		}
		foreach ( $this->created_post_ids as $post_id ) {
			wp_delete_post( $post_id, true );
		}
		foreach ( $this->created_user_ids as $user_id ) {
			if ( ! function_exists( 'wp_delete_user' ) ) {
				require_once ABSPATH . 'wp-admin/includes/user.php';
			}
			// Тема цепляется на delete_user к таблицам, которых может не быть в локали.
			remove_all_actions( 'delete_user' );
			remove_all_actions( 'deleted_user' );
			wp_delete_user( $user_id );
		}

		foreach ( $this->emails_to_forget as $email ) {
			$this->forget_email( $email );
		}
		delete_transient( 'email_guard_api_down' );

		if ( $this->settings_backup === null || $this->settings_backup === false ) {
			delete_option( \Email_Guard\Settings::OPTION_KEY );
		} else {
			update_option( \Email_Guard\Settings::OPTION_KEY, $this->settings_backup, false );
		}

		wp_set_current_user( 0 );
	}

	/**
	 * @return list<string>
	 */
	public function failures(): array {
		return $this->failures;
	}

	public function record_exception( \Throwable $e ): void {
		$this->failures[] = 'Exception: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine();
	}

	protected function assert_true( bool $condition, string $message ): void {
		if ( ! $condition ) {
			$this->failures[] = $message;
		}
	}

	protected function assert_false( bool $condition, string $message ): void {
		$this->assert_true( ! $condition, $message );
	}

	protected function assert_same( mixed $expected, mixed $actual, string $message ): void {
		if ( $expected !== $actual ) {
			$this->failures[] = $message . sprintf(
				' (expected %s, got %s)',
				wp_json_encode( $expected ),
				wp_json_encode( $actual )
			);
		}
	}

	protected function track_email( string $email ): void {
		$this->emails_to_forget[] = strtolower( trim( $email ) );
	}

	protected function forget_email( string $email ): void {
		delete_transient( 'email_guard_' . md5( strtolower( trim( $email ) ) ) );
	}

	/**
	 * @param array<string, array{code?: int, body?: string, error?: bool}> $by_email
	 */
	protected function stub_postalon( array $by_email ): void {
		$this->http_by_email = $by_email;
		$this->http_calls = 0;
		foreach ( array_keys( $by_email ) as $email ) {
			$this->track_email( $email );
			$this->forget_email( $email );
		}
		remove_filter( 'pre_http_request', [ $this, 'filter_pre_http_request' ], 10 );
		add_filter( 'pre_http_request', [ $this, 'filter_pre_http_request' ], 10, 3 );
	}

	/**
	 * @param mixed  $pre
	 * @param mixed  $args
	 * @param string $url
	 * @return mixed
	 */
	public function filter_pre_http_request( $pre, $args, $url ) {
		unset( $args );
		if ( ! is_string( $url ) || ! str_contains( $url, 'postalon.org/blacklist' ) ) {
			return $pre;
		}

		$this->http_calls++;
		$query = (string) wp_parse_url( $url, PHP_URL_QUERY );
		parse_str( $query, $params );
		$email = isset( $params['q'] ) ? strtolower( (string) $params['q'] ) : '';
		$spec = $this->http_by_email[ $email ] ?? [
			'code' => 500,
			'body' => '',
		];

		if ( ! empty( $spec['error'] ) ) {
			return new \WP_Error( 'http_request_failed', 'stub' );
		}

		return [
			'headers' => [],
			'body' => $spec['body'] ?? '',
			'response' => [
				'code' => (int) ( $spec['code'] ?? 200 ),
				'message' => 'stub',
			],
			'cookies' => [],
			'filename' => null,
		];
	}

	protected function http_calls(): int {
		return $this->http_calls;
	}

	protected function delete_user_by_email( string $email ): void {
		$user = get_user_by( 'email', $email );
		if ( ! $user instanceof \WP_User ) {
			return;
		}
		if ( ! function_exists( 'wp_delete_user' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}
		remove_all_actions( 'delete_user' );
		remove_all_actions( 'deleted_user' );
		wp_delete_user( $user->ID );
	}

	protected function track_user( int $user_id ): void {
		if ( $user_id > 0 ) {
			$this->created_user_ids[] = $user_id;
		}
	}

	protected function create_user( string $email ): int {
		$this->track_email( $email );
		$login = 'eg' . strtolower( wp_generate_password( 8, false ) );
		$user_id = wp_insert_user(
			[
				'user_login' => $login,
				'user_pass' => wp_generate_password( 16 ),
				'user_email' => $email,
				'role' => 'subscriber',
			]
		);

		if ( is_wp_error( $user_id ) ) {
			$this->failures[] = 'Failed to create user: ' . $user_id->get_error_message();
			return 0;
		}

		$this->created_user_ids[] = (int) $user_id;
		return (int) $user_id;
	}

	protected function create_post(): int {
		$post_id = wp_insert_post(
			[
				'post_title' => 'EG Test ' . wp_generate_password( 6, false ),
				'post_status' => 'publish',
				'post_type' => 'post',
				'post_content' => 'email-guard test',
			],
			true
		);

		if ( is_wp_error( $post_id ) ) {
			$this->failures[] = 'Failed to create post: ' . $post_id->get_error_message();
			return 0;
		}

		$this->created_post_ids[] = (int) $post_id;
		return (int) $post_id;
	}
}
