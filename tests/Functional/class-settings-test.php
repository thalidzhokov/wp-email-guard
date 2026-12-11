<?php

namespace Email_Guard\Tests\Functional;

use Email_Guard\Settings;
use Email_Guard\Tests\Test_Case;

defined( 'ABSPATH' ) || exit;

final class Settings_Test extends Test_Case {
	public function name(): string {
		return 'Settings save/normalize';
	}

	public function run(): void {
		delete_option( Settings::OPTION_KEY );

		$all = Settings::all();
		$this->assert_true( $all['check_registration'], 'missing option enables registration check' );
		$this->assert_true( $all['check_comments'], 'missing option enables comment check' );
		$this->assert_true( $all['check_profile'], 'missing option enables profile check' );

		Settings::save(
			[
				'check_registration' => '1',
				'check_comments' => '',
			]
		);
		$all = Settings::all();
		$this->assert_true( $all['check_registration'], 'registration flag saved' );
		$this->assert_false( $all['check_comments'], 'empty comment flag is off' );
		$this->assert_false( $all['check_profile'], 'omitted profile flag is off' );
		$this->assert_true( Settings::enabled( Settings::CHECK_REGISTRATION ), 'enabled() reads registration' );
		$this->assert_false( Settings::enabled( 'nope' ), 'unknown key is off' );

		$this->assert_same( Settings::defaults(), Settings::sanitize( 'nope' ), 'non-array sanitize uses defaults' );

		Settings::save( [] );
		$all = Settings::all();
		$this->assert_false( $all['check_registration'], 'empty save turns registration off' );
		$this->assert_false( $all['check_comments'], 'empty save turns comments off' );
		$this->assert_false( $all['check_profile'], 'empty save turns profile off' );
	}
}
