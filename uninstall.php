<?php
/**
 * Remove plugin options on uninstall.
 *
 * @package Nxt_Block_Editor_Enhancements
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'nxt_block_editor_enhancements_settings' );
