<?php
/**
 * Plugin Name:       Block Editor Enhancements
 * Description:       Expands padding, margin and layout width controls in the block inspector for every supported block.
 * Version:           1.4.1
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            nexTab - Oliver Gehrmann
 * Author URI:        https://nextab.de
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       nxt-block-editor-enhancements
 * Domain Path:       /languages
 *
 * @package Nxt_Block_Editor_Enhancements
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NXT_BEE_VERSION', '1.4.1' );
define( 'NXT_BEE_FILE', __FILE__ );
define( 'NXT_BEE_PATH', plugin_dir_path( __FILE__ ) );
define( 'NXT_BEE_URL', plugin_dir_url( __FILE__ ) );

require_once NXT_BEE_PATH . 'includes/class-settings.php';
require_once NXT_BEE_PATH . 'includes/class-admin.php';
require_once NXT_BEE_PATH . 'includes/class-editor.php';

/**
 * Load bundled translations.
 *
 * @return void
 */
function nxt_bee_load_textdomain(): void {
	load_plugin_textdomain(
		'nxt-block-editor-enhancements',
		false,
		dirname( plugin_basename( NXT_BEE_FILE ) ) . '/languages'
	);
}
add_action( 'plugins_loaded', 'nxt_bee_load_textdomain' );

Nxt_Bee_Settings::init();
Nxt_Bee_Admin::init();
Nxt_Bee_Editor::init();

register_activation_hook(
	NXT_BEE_FILE,
	static function (): void {
		if ( false === get_option( Nxt_Bee_Settings::OPTION_KEY, false ) ) {
			add_option( Nxt_Bee_Settings::OPTION_KEY, Nxt_Bee_Settings::defaults() );
		}
	}
);
