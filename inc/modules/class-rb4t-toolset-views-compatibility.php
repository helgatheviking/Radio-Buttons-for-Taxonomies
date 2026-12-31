<?php
/**
 * Toolset Views Compatibility
 *
 * @package  Radio Buttons for Taxonomies/Compatibility/Modules
 * @since    2.5.0
 * @version  2.5.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * RB4T_ToolsetView_Compatibility Class.
 *
 * Disable our term Walker when setting up Views queries.
 */
class RB4T_ToolsetView_Compatibility {

	public static function init() {
		add_filter( 'wp_terms_checklist_args', array( __CLASS__, 'filter_terms_checklist_args' ), 1 );
	}

	/**
	 * Tell checklist function to use our new Walker
	 *
	 * @since 1.1.0
	 * 
	 * @param  array $args
	 * @return array
	 */
	public static function filter_terms_checklist_args( $args ) {

		// Look for Views' custom Walker.
		if ( isset( $args['walker'] ) && 'WPV_Walker_Taxonomy_Checkboxes_Flat' === get_class( $args['walker'] ) ) {

			foreach ( radio_buttons_for_taxonomies()->taxonomies as $tax ) {
				remove_filter( 'wp_terms_checklist_args', array( $tax, 'filter_terms_checklist_args' ) );
			}
			
		}
		return $args;
	}
}

RB4T_ToolsetView_Compatibility::init();
