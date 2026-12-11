<?php

namespace Email_Guard\Tests\Functional;

use Email_Guard\Client;
use Email_Guard\Tests\Test_Case;

defined( 'ABSPATH' ) || exit;

final class Client_Test extends Test_Case {
	public function name(): string {
		return 'Postalon client';
	}

	public function run(): void {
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
				'ada@down.test' => [
					'error' => true,
				],
				'bob@down.test' => [
					'code' => 200,
					'body' => '{"blacklisted":true}',
				],
				'ada@bad.test' => [
					'code' => 400,
					'body' => '{"error":"not a domain or email"}',
				],
				'ada@broken.test' => [
					'code' => 200,
					'body' => '{"nope":1}',
				],
			]
		);

		$this->assert_false( Client::is_blacklisted( 'not-an-email' ), 'invalid address is not listed' );
		$this->assert_same( 0, $this->http_calls(), 'invalid address does not call Postalon' );

		$this->assert_true( Client::is_blacklisted( 'ada@listed.test' ), 'listed address is blocked' );
		$this->assert_true( Client::is_blacklisted( 'Ada@Listed.Test' ), 'cached lookup ignores case' );
		$this->assert_same( 1, $this->http_calls(), 'listed result is cached' );

		$this->assert_false( Client::is_blacklisted( 'ada@clean.test' ), 'clean address is allowed' );

		$this->assert_false( Client::is_blacklisted( 'ada@down.test' ), 'transport error fails open' );
		$this->assert_true( (bool) get_transient( 'email_guard_api_down' ), 'transport error pauses requests' );
		$calls_after_down = $this->http_calls();
		$this->assert_false( Client::is_blacklisted( 'bob@down.test' ), 'pause allows the next address' );
		$this->assert_same( $calls_after_down, $this->http_calls(), 'paused client does not call Postalon' );

		delete_transient( 'email_guard_api_down' );
		$this->forget_email( 'ada@bad.test' );
		$this->assert_false( Client::is_blacklisted( 'ada@bad.test' ), '400 fails open' );
		$this->assert_false( (bool) get_transient( 'email_guard_api_down' ), '400 does not pause requests' );
		$calls_after_400 = $this->http_calls();
		$this->forget_email( 'ada@bad.test' );
		Client::is_blacklisted( 'ada@bad.test' );
		$this->assert_same( $calls_after_400 + 1, $this->http_calls(), '400 is not cached' );

		delete_transient( 'email_guard_api_down' );
		$this->forget_email( 'ada@broken.test' );
		$this->assert_false( Client::is_blacklisted( 'ada@broken.test' ), 'unexpected JSON fails open' );
		$this->assert_true( (bool) get_transient( 'email_guard_api_down' ), 'unexpected JSON pauses requests' );

		$this->run_live_check();
	}

	private function run_live_check(): void {
		remove_filter( 'pre_http_request', [ $this, 'filter_pre_http_request' ], 10 );
		delete_transient( 'email_guard_api_down' );

		$listed = 'eg-live@mailinator.com';
		$clean = 'eg-live@example.com';
		$this->track_email( $listed );
		$this->track_email( $clean );
		$this->forget_email( $listed );
		$this->forget_email( $clean );

		$this->assert_true( Client::is_blacklisted( $listed ), 'live Postalon lists mailinator.com' );
		delete_transient( 'email_guard_api_down' );
		$this->assert_false( Client::is_blacklisted( $clean ), 'live Postalon allows example.com' );
	}
}
