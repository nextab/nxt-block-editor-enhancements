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
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Enqueue inspector helpers.
	 *
	 * @return void
	 */
	public static function enqueue(): void {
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
			),
			$version,
			false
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
