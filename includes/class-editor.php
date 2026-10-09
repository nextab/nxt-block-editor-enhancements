<?php
/**
 * Block editor assets.
 *
 * @package Nxt_Block_Editor_Enhancements
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Editor script loader.
 */
class Nxt_Bee_Editor {

	/**
	 * Hook editor enqueue.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue_editor' ) );
		add_action( 'enqueue_block_assets', array( __CLASS__, 'enqueue_shared' ) );
	}

	/**
	 * Frontend + editor canvas styles.
	 *
	 * @return void
	 */
	public static function enqueue_shared(): void {
		if ( ! Nxt_Bee_Settings::is_enabled( 'equal_grid_height' ) ) {
			return;
		}

		$path = NXT_BEE_PATH . 'assets/css/equal-grid-height.css';
		if ( ! is_readable( $path ) ) {
			return;
		}

		wp_enqueue_style(
			'nxt-block-editor-enhancements-equal-grid-height',
			NXT_BEE_URL . 'assets/css/equal-grid-height.css',
			array(),
			(string) filemtime( $path )
		);
	}

	/**
	 * Enqueue inspector helpers.
	 *
	 * @return void
	 */
	public static function enqueue_editor(): void {
		$settings    = Nxt_Bee_Settings::get();
		$script_path = NXT_BEE_PATH . 'assets/js/editor.js';
		$version     = is_readable( $script_path ) ? (string) filemtime( $script_path ) : NXT_BEE_VERSION;

		wp_enqueue_script(
			'nxt-block-editor-enhancements',
			NXT_BEE_URL . 'assets/js/editor.js',
			array(
				'wp-blocks',
				'wp-hooks',
				'wp-data',
				'wp-element',
				'wp-components',
				'wp-block-editor',
				'wp-i18n',
			),
			$version,
			false
		);

		wp_set_script_translations(
			'nxt-block-editor-enhancements',
			'nxt-block-editor-enhancements',
			NXT_BEE_PATH . 'languages'
		);

		wp_add_inline_script(
			'nxt-block-editor-enhancements',
			'window.nxtBlockEditorEnhancements = ' . wp_json_encode(
				array(
					'features' => $settings,
				)
			) . ';',
			'before'
		);
	}
}
