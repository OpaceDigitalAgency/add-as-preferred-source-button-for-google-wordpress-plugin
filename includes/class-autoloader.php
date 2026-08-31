<?php
/**
 * PSR-4-style autoloader mapping Opace\PreferredSourcePopup\ to includes/.
 *
 * @package Opace\PreferredSourcePopup
 */

namespace Opace\PreferredSourcePopup;

defined( 'ABSPATH' ) || exit;

/**
 * Autoloader for the plugin's classes.
 */
final class Autoloader {

	/**
	 * Namespace prefix handled by this autoloader.
	 *
	 * @var string
	 */
	const PREFIX = 'Opace\\PreferredSourcePopup\\';

	/**
	 * Register the autoloader with SPL.
	 *
	 * @return void
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	/**
	 * Load a class file for a fully qualified class name.
	 *
	 * @param string $class_name Fully qualified class name.
	 * @return void
	 */
	public static function load( $class_name ) {
		if ( 0 !== strpos( $class_name, self::PREFIX ) ) {
			return;
		}

		$relative = substr( $class_name, strlen( self::PREFIX ) );
		$parts    = explode( '\\', $relative );
		$class    = array_pop( $parts );
		$file     = 'class-' . strtolower( str_replace( '_', '-', $class ) ) . '.php';
		$dir      = OPSRC_PLUGIN_DIR . 'includes/';

		if ( ! empty( $parts ) ) {
			$dir .= implode( '/', $parts ) . '/';
		}

		$path = $dir . $file;

		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
}
