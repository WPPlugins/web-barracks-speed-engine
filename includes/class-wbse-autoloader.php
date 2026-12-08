<?php
/**
 * Maps plugin classes to their files.
 *
 * @package WebBarracks\SpeedEngine
 */

namespace WebBarracks\SpeedEngine;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( __NAMESPACE__ . '\\Autoloader' ) ) {

	/**
	 * Loads WebBarracks\SpeedEngine classes from includes/.
	 */
	class Autoloader {

		/**
		 * Search directories for class files.
		 *
		 * @var array<string>
		 */
		private static $dirs = array();

		/**
		 * Track registration state.
		 *
		 * @var bool
		 */
		private static $registered = false;

		/**
		 * Register the loader once.
		 *
		 * @param string $dir Optional directory path to add to search roots.
		 * @return void
		 */
		public static function register( $dir = '' ) {
			if ( empty( $dir ) ) {
				$dir = __DIR__;
			}

			$normalized = rtrim( str_replace( '\\', '/', $dir ), '/' );
			if ( ! in_array( $normalized, self::$dirs, true ) ) {
				self::$dirs[] = $normalized;
			}

			if ( ! self::$registered ) {
				spl_autoload_register( array( self::class, 'load' ) );
				self::$registered = true;
			}
		}

		/**
		 * Require a class file when it belongs to this plugin.
		 *
		 * @param string $class Fully qualified class name.
		 * @return void
		 */
		public static function load( $class ) {
			$prefix = 'WebBarracks\\SpeedEngine\\';

			if ( 0 !== strpos( (string) $class, $prefix ) ) {
				return;
			}

			$relative = substr( (string) $class, strlen( $prefix ) );
			$parts    = explode( '\\', $relative );
			$name     = (string) array_pop( $parts );
			$name     = preg_replace( '/([a-z])([A-Z])/', '$1-$2', $name );
			$name     = preg_replace( '/([A-Z])([A-Z][a-z])/', '$1-$2', (string) $name );
			$name     = strtolower( (string) $name );
			$sub      = $parts ? implode( '/', $parts ) . '/' : '';
			$filename = $sub . 'class-wbse-' . $name . '.php';

			$roots = ! empty( self::$dirs ) ? self::$dirs : array( rtrim( str_replace( '\\', '/', __DIR__ ), '/' ) );

			foreach ( $roots as $root ) {
				$file = $root . '/' . $filename;
				if ( is_readable( $file ) ) {
					require_once $file;
					return;
				}
			}
		}

		/**
		 * Convert a class name into an absolute file path.
		 *
		 * @param string $class Fully qualified class name.
		 * @return string Empty when the class is outside this namespace.
		 */
		public static function class_to_file( $class ) {
			$prefix = 'WebBarracks\\SpeedEngine\\';

			if ( 0 !== strpos( (string) $class, $prefix ) ) {
				return '';
			}

			$relative = substr( (string) $class, strlen( $prefix ) );
			$parts    = explode( '\\', $relative );
			$name     = (string) array_pop( $parts );
			$name     = preg_replace( '/([a-z])([A-Z])/', '$1-$2', $name );
			$name     = preg_replace( '/([A-Z])([A-Z][a-z])/', '$1-$2', (string) $name );
			$name     = strtolower( (string) $name );
			$dir      = $parts ? implode( '/', $parts ) . '/' : '';

			return __DIR__ . '/' . $dir . 'class-wbse-' . $name . '.php';
		}
	}
}
