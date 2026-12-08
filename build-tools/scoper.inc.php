<?php

/**
 * PHP-Scoper config: prefixes the vendor dependencies (Perique etc) so they cannot clash with
 * another plugin loading its own copy. WordPress symbols come from build-tools/patchers/wordpress.php.
 */

declare(strict_types=1);

$plugin_dir = dirname( __DIR__ );
$patcher    = __DIR__ . '/patchers/wordpress.php';

if ( ! file_exists( $patcher ) ) {
	throw new RuntimeException( 'Missing build-tools/patchers/wordpress.php, run php build-tools/create_patchers.php first.' );
}

$wordpress = require $patcher;

// The PHAR ships an isolated Finder, a Composer install uses Symfony's own.
$finder = class_exists( 'Isolated\Symfony\Component\Finder\Finder' )
	? 'Isolated\Symfony\Component\Finder\Finder'
	: 'Symfony\Component\Finder\Finder';

// Templates are copied as is.
$views = array_map(
	static function ( SplFileInfo $file ): string {
		return $file->getPathname();
	},
	iterator_to_array( $finder::create()->files()->name( '*.php' )->in( $plugin_dir . '/views' ), false )
);

return array(
	'prefix'             => 'Ecowitt_Weather_Block_Vendor',
	'finders'            => array(
		$finder::create()
			->files()
			->ignoreVCS( true )
			->in( $plugin_dir )
			->exclude(
				array(
					'vendor',
					'node_modules',
					'tests',
					'build',
					'build-tools',
					'wordpress',
					'phpstan-stubs',
					'coverage-report',
					'block/src',
					'assets/src',
				)
			)
			->notName(
				array(
					'composer.lock',
					'package.json',
					'package-lock.json',
					'webpack.config.js',
					'phpcs.xml',
					'phpstan.neon.dist',
					'phpunit.xml',
					'readme.md',
					'*.tmp',
					'CLAUDE.md',
					'AGENTS.md',
					'build.sh',
				)
			),
		$finder::create()
			->files()
			->ignoreVCS( true )
			->notName( '/LICENSE|.*\\.md|.*\\.dist|Makefile/' )
			->exclude( array( 'bin', 'doc', 'docs', 'test', 'tests', 'Tests' ) )
			->in( $plugin_dir . '/vendor' ),
	),
	'patchers'           => array(
		// Give the PinkCrab packages' WordPress hook names our own prefix, so another copy of Perique does not hear our hooks.
		static function ( string $file_path, string $prefix, string $contents ): string {
			if ( false === strpos( str_replace( '\\', '/', $file_path ), '/vendor/pinkcrab/' ) ) {
				return $contents;
			}
			return (string) preg_replace( '#([\'"])((?:PinkCrab|pinkcrab)/)#', '$1ecowitt_weather_block/$2', $contents );
		},
	),
	'exclude-files'      => $views,
	'exclude-namespaces' => array_merge(
		array(
			'PinkCrab\Ecowitt_Weather_Block',
			'Composer',
		),
		$wordpress['namespaces']
	),
	'exclude-classes'    => $wordpress['classes'],
	'exclude-functions'  => $wordpress['functions'],
	'exclude-constants'  => array_merge( $wordpress['constants'], array( 'PC_WEATHER_BASENAME' ) ),
);
