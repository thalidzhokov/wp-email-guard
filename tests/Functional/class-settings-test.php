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
		$this->assert_true( $all['check_site_form'], 'missing option enables the site form' );
		$this->assert_true( $all['check_wp_login'], 'missing option enables wp-login.php' );
		$this->assert_true( $all['check_social'], 'missing option enables social sign-up' );
		$this->assert_true( $all['check_admin_new'], 'missing option enables Add New' );
		$this->assert_true( $all['check_comments'], 'missing option enables comment check' );
		$this->assert_true( $all['check_profile'], 'missing option enables profile check' );

		Settings::save(
			[
				'check_site_form' => '1',
				'check_comments' => '',
			]
		);
		$all = Settings::all();
		$this->assert_true( $all['check_site_form'], 'site form flag saved' );
		$this->assert_false( $all['check_wp_login'], 'omitted wp-login flag is off' );
		$this->assert_false( $all['check_social'], 'omitted social flag is off' );
		$this->assert_false( $all['check_admin_new'], 'omitted Add New flag is off' );
		$this->assert_false( $all['check_comments'], 'empty comment flag is off' );
		$this->assert_true( Settings::enabled( Settings::CHECK_SITE_FORM ), 'enabled() reads the site form' );
		$this->assert_false( Settings::enabled( 'nope' ), 'unknown key is off' );

		$this->assert_same( Settings::defaults(), Settings::sanitize( 'nope' ), 'non-array sanitize uses defaults' );

		update_option(
			Settings::OPTION_KEY,
			[
				'check_registration' => false,
				'check_comments' => true,
				'check_profile' => true,
			],
			false
		);
		$all = Settings::all();
		$this->assert_false( $all['check_site_form'], 'legacy registration off covers the site form' );
		$this->assert_false( $all['check_wp_login'], 'legacy registration off covers wp-login.php' );
		$this->assert_false( $all['check_social'], 'legacy registration off covers social sign-up' );
		$this->assert_false( $all['check_admin_new'], 'legacy registration off covers Add New' );
		$this->assert_true( $all['check_comments'], 'legacy row still reads comments' );

		Settings::save( [] );
		$all = Settings::all();
		$this->assert_false( $all['check_site_form'], 'empty save turns the site form off' );
		$this->assert_false( $all['check_comments'], 'empty save turns comments off' );
		$this->assert_false( $all['check_profile'], 'empty save turns profile off' );
	}
}
