<?php
/**
 * Block publishing until a required term is chosen.
 *
 * Covers the block editor, classic editor, quick edit and bulk edit. Only the move to a published
 * status is blocked: drafts save, posts that are already live can still be updated, and scheduled
 * posts, imports and other code that publishes posts are left alone.
 *
 * @since   3.0.0
 * @package Radio Buttons for Taxonomies
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * RB4T_Required_Terms class.
 */
class RB4T_Required_Terms {

	/**
	 * Statuses that count as published.
	 */
	const LIVE_STATUSES = array( 'publish', 'private', 'future' );

	/**
	 * Attach hooks.
	 */
	public static function init() {
		// Block editor.
		add_action( 'rest_api_init', array( __CLASS__, 'add_rest_filters' ) );

		// Classic editor.
		add_action( 'load-post.php', array( __CLASS__, 'watch_classic_editor' ) );

		// Quick and bulk edit.
		add_action( 'wp_ajax_inline-save', array( __CLASS__, 'check_quick_edit' ), 0 );
		add_action( 'load-edit.php', array( __CLASS__, 'check_bulk_edit' ) );

		// Explain what happened after a redirect.
		add_action( 'admin_notices', array( __CLASS__, 'admin_notices' ) );
		add_filter( 'removable_query_args', array( __CLASS__, 'removable_query_args' ) );
	}

	// ------------------------------------------------------------------------------
	// Helpers
	// ------------------------------------------------------------------------------

	/**
	 * Would this save publish a post that isn't published yet?
	 *
	 * @param string $new_status - the status being saved.
	 * @param int    $post_id    - the post ID, 0 for a new post.
	 * @return bool
	 */
	private static function is_publishing( $new_status, $post_id ) {
		return in_array( $new_status, self::LIVE_STATUSES, true )
			&& ! in_array( $post_id ? get_post_field( 'post_status', $post_id ) : '', self::LIVE_STATUSES, true );
	}

	/**
	 * Get the taxonomies in which the current user has to choose a term.
	 *
	 * @param string $post_type - the post type.
	 * @return WP_Taxonomy[]
	 */
	private static function get_taxonomies( $post_type ) {
		return array_filter(
			get_object_taxonomies( $post_type, 'objects' ),
			function ( $taxonomy ) {
				return Radio_Buttons_for_Taxonomies()->must_choose_term( $taxonomy->name ) && current_user_can( $taxonomy->cap->assign_terms );
			}
		);
	}

	/**
	 * Does the post already have a term?
	 *
	 * @param int    $post_id  - the post ID.
	 * @param string $taxonomy - the taxonomy name.
	 * @return bool
	 */
	private static function has_saved_term( $post_id, $taxonomy ) {
		$terms = $post_id ? get_the_terms( $post_id, $taxonomy ) : false;
		return ! empty( $terms ) && ! is_wp_error( $terms );
	}

	/**
	 * Were this taxonomy's radio buttons part of the submitted form?
	 *
	 * @param string $taxonomy - the taxonomy name.
	 * @return bool
	 */
	private static function is_in_form( $taxonomy ) {
		$nonce = isset( $_REQUEST[ '_radio_nonce-' . $taxonomy ] ) ? sanitize_key( $_REQUEST[ '_radio_nonce-' . $taxonomy ] ) : '';
		return $nonce && wp_verify_nonce( $nonce, 'radio_nonce-' . $taxonomy );
	}

	/**
	 * Was a term chosen in the submitted form?
	 *
	 * @param string $taxonomy - the taxonomy name.
	 * @return bool
	 */
	private static function has_submitted_term( $taxonomy ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified in is_in_form().
		$terms = isset( $_REQUEST['radio_tax_input'][ $taxonomy ] ) ? (array) $_REQUEST['radio_tax_input'][ $taxonomy ] : array();
		$term  = intval( reset( $terms ) );
		return $term > 0 && term_exists( $term, $taxonomy );
	}

	/**
	 * Get the message for one taxonomy.
	 *
	 * @param WP_Taxonomy $taxonomy - the taxonomy.
	 * @return string
	 */
	private static function get_message( $taxonomy ) {
		/* translators: %s: taxonomy name, ex: Genres. */
		return sprintf( __( 'Choose a term in “%s” before publishing.', 'radio-buttons-for-taxonomies' ), $taxonomy->labels->name );
	}

	/**
	 * Get the message for several taxonomies.
	 *
	 * @param WP_Taxonomy[] $taxonomies - the taxonomies.
	 * @return string
	 */
	private static function get_messages( $taxonomies ) {
		return implode( ' ', array_map( array( __CLASS__, 'get_message' ), $taxonomies ) );
	}

	// ------------------------------------------------------------------------------
	// Block editor
	// ------------------------------------------------------------------------------

	/**
	 * Data for checking in the browser, before the post is sent.
	 *
	 * @return array[]
	 */
	public static function get_block_editor_data() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$data   = array();

		if ( $screen && $screen->post_type ) {
			foreach ( self::get_taxonomies( $screen->post_type ) as $taxonomy ) {
				if ( $taxonomy->show_in_rest ) {
					$data[] = array(
						'rest_base' => $taxonomy->rest_base ? $taxonomy->rest_base : $taxonomy->name,
						'message'   => self::get_message( $taxonomy ),
					);
				}
			}
		}

		return $data;
	}

	/**
	 * Check posts of every type that has a radio taxonomy.
	 */
	public static function add_rest_filters() {
		foreach ( Radio_Buttons_for_Taxonomies()->get_radio_taxonomies() as $name ) {
			$taxonomy = get_taxonomy( $name );

			foreach ( $taxonomy ? (array) $taxonomy->object_type : array() as $post_type ) {
				// Adding the same callback twice has no effect.
				add_filter( 'rest_pre_insert_' . $post_type, array( __CLASS__, 'check_rest_request' ), 10, 2 );
			}
		}
	}

	/**
	 * Refuse to publish from the editor without a required term.
	 *
	 * @param stdClass|WP_Error $prepared_post - the post about to be saved.
	 * @param WP_REST_Request   $request       - the request.
	 * @return stdClass|WP_Error
	 */
	public static function check_rest_request( $prepared_post, $request ) {
		// The editor sends a nonce. Apps and scripts that sign in another way are not checked.
		if ( is_wp_error( $prepared_post ) || ! $request->get_header( 'X-WP-Nonce' ) || preg_match( '#/autosaves$#', $request->get_route() ) ) {
			return $prepared_post;
		}

		$post_id   = isset( $prepared_post->ID ) ? (int) $prepared_post->ID : 0;
		$post_type = $post_id ? get_post_type( $post_id ) : ( isset( $prepared_post->post_type ) ? $prepared_post->post_type : '' );

		if ( ! $post_type || ! isset( $prepared_post->post_status ) || ! self::is_publishing( $prepared_post->post_status, $post_id ) ) {
			return $prepared_post;
		}

		$missing = array();

		foreach ( self::get_taxonomies( $post_type ) as $taxonomy ) {
			if ( ! $taxonomy->show_in_rest ) {
				continue;
			}

			$rest_base = $taxonomy->rest_base ? $taxonomy->rest_base : $taxonomy->name;
			$has_term  = isset( $request[ $rest_base ] ) ? ! empty( $request[ $rest_base ] ) : self::has_saved_term( $post_id, $taxonomy->name );

			if ( ! $has_term ) {
				$missing[] = $taxonomy;
			}
		}

		if ( $missing ) {
			return new WP_Error( 'rb4t_term_required', self::get_messages( $missing ), array( 'status' => 400 ) );
		}

		return $prepared_post;
	}

	// ------------------------------------------------------------------------------
	// Classic editor
	// ------------------------------------------------------------------------------

	/**
	 * Data for checking in the browser, before the form is submitted.
	 *
	 * @return array[]
	 */
	public static function get_classic_editor_data() {
		$post = get_post();
		$data = array();

		if ( ! $post || in_array( $post->post_status, self::LIVE_STATUSES, true ) ) {
			return $data;
		}

		// Without this capability the button submits the post for review.
		$post_type = get_post_type_object( $post->post_type );

		if ( ! $post_type || ! current_user_can( $post_type->cap->publish_posts ) ) {
			return $data;
		}

		foreach ( self::get_taxonomies( $post->post_type ) as $taxonomy ) {
			$data[] = array(
				'taxonomy' => $taxonomy->name,
				'message'  => self::get_message( $taxonomy ),
			);
		}

		return $data;
	}

	/**
	 * Check the post while the classic editor form is being saved.
	 */
	public static function watch_classic_editor() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Core checks the form's nonce before it saves.
		if ( isset( $_POST['action'], $_POST['post_ID'] ) && 'editpost' === $_POST['action'] ) {
			add_filter( 'wp_insert_post_data', array( __CLASS__, 'check_classic_editor' ), 10, 2 );
		}
	}

	/**
	 * Keep the post as a draft if a required term is missing, so nothing the author wrote is lost.
	 *
	 * @param array $data    - slashed post data.
	 * @param array $postarr - the data passed to wp_insert_post().
	 * @return array
	 */
	public static function check_classic_editor( $data, $postarr ) {
		$post_id = isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Core has checked the form's nonce.
		if ( ! $post_id || (int) $_POST['post_ID'] !== $post_id || ! self::is_publishing( $data['post_status'], $post_id ) ) {
			return $data;
		}

		$missing = array();

		foreach ( self::get_taxonomies( $data['post_type'] ) as $taxonomy ) {
			if ( self::is_in_form( $taxonomy->name ) && ! self::has_submitted_term( $taxonomy->name ) ) {
				$missing[] = $taxonomy->name;
			}
		}

		if ( ! $missing ) {
			return $data;
		}

		// Same values core uses for a draft: no slug or publish date unless the author set one.
		if ( 'future' !== $data['post_status'] && empty( $postarr['edit_date'] ) ) {
			$data['post_date_gmt'] = '0000-00-00 00:00:00';
		}
		if ( empty( $postarr['post_name'] ) ) {
			$data['post_name'] = '';
		}
		$data['post_status'] = 'pending' === get_post_field( 'post_status', $post_id ) ? 'pending' : 'draft';

		add_filter(
			'redirect_post_location',
			function ( $location ) use ( $missing ) {
				// Replaces core's "Post published" message.
				return add_query_arg( 'rb4t_required', rawurlencode( implode( ',', $missing ) ), remove_query_arg( 'message', $location ) );
			}
		);

		return $data;
	}

	// ------------------------------------------------------------------------------
	// Quick and bulk edit
	// ------------------------------------------------------------------------------

	/**
	 * Stop quick edit and show the reason in the form.
	 */
	public static function check_quick_edit() {
		check_ajax_referer( 'inlineeditnonce', '_inline_edit' );

		$post_id = isset( $_POST['post_ID'] ) ? (int) $_POST['post_ID'] : 0;

		if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
			return; // Core shows the error.
		}

		$is_private = isset( $_POST['keep_private'] ) && 'private' === $_POST['keep_private'];
		$status     = isset( $_POST['_status'] ) ? sanitize_key( $_POST['_status'] ) : '';
		$missing    = self::get_missing_in_list_table( $post_id, $is_private ? 'private' : $status, false );

		if ( $missing ) {
			wp_die( esc_html( self::get_messages( $missing ) ) );
		}
	}

	/**
	 * Leave posts without a required term out of a bulk edit that publishes.
	 */
	public static function check_bulk_edit() {
		// Redirects go back to the previous address, which may still ask for an earlier notice.
		add_filter(
			'wp_redirect',
			function ( $location ) {
				return remove_query_arg( array( 'rb4t_required', 'rb4t_skipped' ), $location );
			},
			5
		);

		if ( ! isset( $_REQUEST['bulk_edit'], $_REQUEST['_status'], $_REQUEST['_wpnonce'] ) || empty( $_REQUEST['post'] ) || ! is_array( $_REQUEST['post'] ) ) {
			return;
		}

		// Core shows the error.
		if ( ! wp_verify_nonce( sanitize_key( $_REQUEST['_wpnonce'] ), 'bulk-posts' ) ) {
			return;
		}

		$status  = sanitize_key( $_REQUEST['_status'] );
		$allowed = array();
		$missing = array();
		$skipped = 0;

		foreach ( array_map( 'intval', $_REQUEST['post'] ) as $post_id ) {
			$missing_in_post = self::get_missing_in_list_table( $post_id, $status, true );

			if ( $missing_in_post ) {
				$missing += $missing_in_post;
				++$skipped;
			} else {
				$allowed[] = $post_id;
			}
		}

		if ( ! $skipped ) {
			return;
		}

		$_REQUEST['post'] = $allowed;

		add_filter(
			'wp_redirect',
			function ( $location ) use ( $missing, $skipped ) {
				return add_query_arg(
					array(
						'rb4t_required' => rawurlencode( implode( ',', array_keys( $missing ) ) ),
						'rb4t_skipped'  => $skipped,
					),
					$location
				);
			}
		);
	}

	/**
	 * Get the required taxonomies that would be left without a term.
	 *
	 * @param int    $post_id    - the post ID.
	 * @param string $new_status - the status being saved.
	 * @param bool   $is_bulk    - in bulk edit, no choice means no change.
	 * @return WP_Taxonomy[] - keyed on taxonomy name.
	 */
	private static function get_missing_in_list_table( $post_id, $new_status, $is_bulk ) {
		$missing = array();

		if ( ! self::is_publishing( $new_status, $post_id ) ) {
			return $missing;
		}

		foreach ( self::get_taxonomies( get_post_type( $post_id ) ) as $taxonomy ) {
			$name = $taxonomy->name;

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified by the callers.
			$is_unchanged = ! self::is_in_form( $name ) || ( $is_bulk && empty( $_REQUEST['radio_tax_input'][ $name ] ) );

			if ( $is_unchanged ? ! self::has_saved_term( $post_id, $name ) : ! self::has_submitted_term( $name ) ) {
				$missing[ $name ] = $taxonomy;
			}
		}

		return $missing;
	}

	// ------------------------------------------------------------------------------
	// Notices
	// ------------------------------------------------------------------------------

	/**
	 * Explain why a post was not published.
	 */
	public static function admin_notices() {
		$screen = get_current_screen();

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only chooses which message to show.
		if ( empty( $_GET['rb4t_required'] ) || ! is_string( $_GET['rb4t_required'] ) || ! $screen || ! in_array( $screen->base, array( 'post', 'edit' ), true ) ) {
			return;
		}

		$names      = array_map( 'sanitize_key', explode( ',', wp_unslash( $_GET['rb4t_required'] ) ) );
		$taxonomies = array_intersect_key( self::get_taxonomies( $screen->post_type ), array_flip( $names ) );
		$skipped    = isset( $_GET['rb4t_skipped'] ) ? absint( $_GET['rb4t_skipped'] ) : 0;
		// phpcs:enable

		if ( ! $taxonomies ) {
			return;
		}

		if ( 'edit' === $screen->base ) {
			/* translators: %s: number of posts. */
			$result = sprintf( _n( '%s post was skipped, so none of your changes were saved to it.', '%s posts were skipped, so none of your changes were saved to them.', $skipped, 'radio-buttons-for-taxonomies' ), number_format_i18n( $skipped ) );
		} else {
			$result = __( 'Your changes were saved, but this has not been published.', 'radio-buttons-for-taxonomies' );
		}

		printf( '<div class="notice notice-error is-dismissible"><p>%s</p></div>', esc_html( $result . ' ' . self::get_messages( $taxonomies ) ) );
	}

	/**
	 * Drop the notice from the address after it was shown.
	 *
	 * @param string[] $args - query args.
	 * @return string[]
	 */
	public static function removable_query_args( $args ) {
		return array_merge( $args, array( 'rb4t_required', 'rb4t_skipped' ) );
	}
}
