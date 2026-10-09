<?php
/**
 * Plugin settings storage.
 *
 * @package Nxt_Block_Editor_Enhancements
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings helper.
 */
class Nxt_Bee_Settings {

	const OPTION_KEY = 'nxt_block_editor_enhancements_settings';

	/**
	 * Register the option.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Default feature flags. All on, matching previous theme behaviour.
	 *
	 * @return array<string, bool>
	 */
	public static function defaults(): array {
		return array(
			'expand_padding'     => true,
			'unlink_padding'     => true,
			'expand_margin'      => true,
			'unlink_margin'      => true,
			'expand_layout'      => true,
			'equal_grid_height'  => true,
		);
	}

	/**
	 * Feature keys that may be stored.
	 *
	 * @return list<string>
	 */
	public static function keys(): array {
		return array_keys( self::defaults() );
	}

	/**
	 * Merged settings.
	 *
	 * @return array<string, bool>
	 */
	public static function get(): array {
		$stored = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		$settings = array();
		foreach ( self::defaults() as $key => $default ) {
			$settings[ $key ] = array_key_exists( $key, $stored )
				? (bool) $stored[ $key ]
				: $default;
		}

		return $settings;
	}

	/**
	 * Single flag.
	 *
	 * @param string $key Feature key.
	 * @return bool
	 */
	public static function is_enabled( string $key ): bool {
		$settings = self::get();

		return ! empty( $settings[ $key ] );
	}

	/**
	 * Register setting with Settings API.
	 *
	 * @return void
	 */
	public static function register(): void {
		register_setting(
			'nxt_block_editor_enhancements',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitize checkbox payload. Unchecked boxes are absent from POST.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string, bool>
	 */
	public static function sanitize( $input ): array {
		$input  = is_array( $input ) ? $input : array();
		$output = array();

		foreach ( self::keys() as $key ) {
			$output[ $key ] = ! empty( $input[ $key ] );
		}

		return $output;
	}
}
