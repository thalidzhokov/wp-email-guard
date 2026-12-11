<?php
/**
 * Build a WordPress.org-ready zip into releases/.
 *
 * Usage:
 *   php bin/build-zip.php
 *   php bin/build-zip.php --version=1.0.0
 *
 * From Docker (project root):
 *   docker compose exec -T php php /var/www/html/wp-content/plugins/email-guard/bin/build-zip.php
 *
 * @package Email_Guard
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	if ( PHP_SAPI !== 'cli' ) {
		exit;
	}
}

// phpcs:disable WordPress.WP.AlternativeFunctions -- CLI build; WP_Filesystem is not bootstrapped.
// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- CLI stdout/stderr.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- script-local CLI variables.

$email_guard_plugin_root = dirname( __DIR__ );
$email_guard_plugin_slug = 'email-guard';

$email_guard_version = null;
foreach ( $argv as $email_guard_arg ) {
	if ( str_starts_with( $email_guard_arg, '--version=' ) ) {
		$email_guard_version = substr( $email_guard_arg, 10 );
	}
}

if ( $email_guard_version === null || $email_guard_version === '' ) {
	$email_guard_main = file_get_contents( $email_guard_plugin_root . '/email-guard.php' );
	if ( $email_guard_main === false || ! preg_match( '/^\s*\*\s*Version:\s*(.+)$/mi', $email_guard_main, $email_guard_m ) ) {
		fwrite( STDERR, "Cannot detect plugin version.\n" );
		exit( 1 );
	}
	$email_guard_version = trim( $email_guard_m[1] );
}

$email_guard_version = preg_replace( '/[^0-9a-zA-Z.\-_]/', '', $email_guard_version ) ?? '';
if ( $email_guard_version === '' ) {
	fwrite( STDERR, "Invalid version.\n" );
	exit( 1 );
}

if ( ! class_exists( 'ZipArchive' ) ) {
	fwrite( STDERR, "ZipArchive extension is required.\n" );
	exit( 1 );
}

$email_guard_releases_dir = $email_guard_plugin_root . '/releases';
if ( ! is_dir( $email_guard_releases_dir ) && ! mkdir( $email_guard_releases_dir, 0755, true ) && ! is_dir( $email_guard_releases_dir ) ) {
	fwrite( STDERR, "Cannot create releases directory.\n" );
	exit( 1 );
}

$email_guard_zip_name = "{$email_guard_plugin_slug}-{$email_guard_version}.zip";
$email_guard_zip_path = $email_guard_releases_dir . '/' . $email_guard_zip_name;

$email_guard_exclude_dir_names = [
	'.git'     => true,
	'releases' => true,
	'bin'      => true,
	'tests'    => true,
];

$email_guard_exclude_file_names = [
	'.gitignore'     => true,
	'.gitattributes' => true,
	'.distignore'    => true,
	'.DS_Store'      => true,
];

if ( is_file( $email_guard_zip_path ) ) {
	unlink( $email_guard_zip_path );
}

$email_guard_zip = new ZipArchive();
if ( $email_guard_zip->open( $email_guard_zip_path, ZipArchive::CREATE ) !== true ) {
	fwrite( STDERR, "Cannot create zip: {$email_guard_zip_path}\n" );
	exit( 1 );
}

$email_guard_iterator = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator( $email_guard_plugin_root, FilesystemIterator::SKIP_DOTS ),
	RecursiveIteratorIterator::SELF_FIRST
);

$email_guard_added = 0;
/** @var SplFileInfo $email_guard_file */
foreach ( $email_guard_iterator as $email_guard_file ) {
	$email_guard_absolute = $email_guard_file->getPathname();
	$email_guard_relative = substr( $email_guard_absolute, strlen( $email_guard_plugin_root ) + 1 );
	$email_guard_relative = str_replace( '\\', '/', $email_guard_relative );

	$email_guard_parts = explode( '/', $email_guard_relative );
	if ( isset( $email_guard_exclude_dir_names[ $email_guard_parts[0] ] ) ) {
		continue;
	}

	$email_guard_base = basename( $email_guard_relative );
	if ( isset( $email_guard_exclude_file_names[ $email_guard_base ] ) ) {
		continue;
	}

	if ( $email_guard_file->isDir() ) {
		$email_guard_zip->addEmptyDir( $email_guard_plugin_slug . '/' . $email_guard_relative );
		continue;
	}

	if ( ! $email_guard_file->isFile() ) {
		continue;
	}

	$email_guard_zip->addFile( $email_guard_absolute, $email_guard_plugin_slug . '/' . $email_guard_relative );
	$email_guard_added++;
}

$email_guard_zip->close();

if ( $email_guard_added < 1 || ! is_file( $email_guard_zip_path ) ) {
	fwrite( STDERR, "Zip build failed.\n" );
	exit( 1 );
}

$email_guard_size = filesize( $email_guard_zip_path );
echo "Created: {$email_guard_zip_path}\n";
echo "Files: {$email_guard_added}\n";
echo 'Size: ' . ( $email_guard_size !== false ? (string) $email_guard_size : '?' ) . " bytes\n";
exit( 0 );
