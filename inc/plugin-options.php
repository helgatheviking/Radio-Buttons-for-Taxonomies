<?php
/**
 * Settings page.
 *
 * @package Radio Buttons for Taxonomies
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$rb4t                = Radio_Buttons_For_Taxonomies::instance();
$taxonomies          = $rb4t->get_all_taxonomies();
$active_in_code      = $rb4t->get_values_set_in_code( 'taxonomies' );
$required_in_code    = $rb4t->get_values_set_in_code( 'required_taxonomies' );
$has_active_taxonomy = (bool) array_filter( array_keys( $taxonomies ), array( $rb4t, 'is_radio_tax' ) );
?>
<div class="wrap">
	<style>
		.rb4t-intro {
			font-size: 14px;
			max-width: 68ch;
		}
		.rb4t-table {
			max-width: 820px;
			margin-top: 16px;
		}
		.rb4t-table .rb4t-enable {
			width: 66px;
			text-align: center;
		}
		.rb4t-table td.rb4t-enable input {
			margin: 3px 0 0;
		}
		.rb4t-table tbody th {
			width: 52%;
		}
		.rb4t-table tbody th label {
			font-size: 14px;
			font-weight: 600;
		}
		.rb4t-slug,
		.rb4t-off {
			color: #646970;
		}
		.rb4t-locked {
			padding: 1px 6px 1px 3px;
			border-radius: 2px;
			background: #e4e4e6;
			color: #1e1e1e;
			font-size: 12px;
			font-weight: 500;
			white-space: nowrap;
		}
		.rb4t-locked .dashicons {
			width: 14px;
			height: 14px;
			font-size: 14px;
			vertical-align: -2px;
		}
		.rb4t-table .description {
			margin: 4px 0 0;
		}
		@media screen and (min-width: 783px) {
			.rb4t-required-text {
				position: absolute;
				width: 1px;
				height: 1px;
				overflow: hidden;
				clip-path: inset(50%);
			}
		}
		@media screen and (max-width: 782px) {
			.rb4t-table,
			.rb4t-table tbody {
				display: block;
			}
			.rb4t-table thead {
				position: absolute;
				width: 1px;
				height: 1px;
				overflow: hidden;
				clip-path: inset(50%);
			}
			.rb4t-table tr {
				display: grid;
				grid-template-columns: 49px 1fr;
				padding: 8px 0;
				border-bottom: 1px solid #dcdcde;
			}
			.rb4t-table.widefat tbody th,
			.rb4t-table.widefat tbody td {
				width: auto;
				padding: 6px 12px 6px 0;
			}
			.rb4t-table.widefat tbody td.rb4t-enable {
				padding-left: 12px;
				text-align: left;
			}
			.rb4t-table.widefat tbody td.rb4t-required {
				grid-column: 2;
				margin-top: 6px;
				padding-top: 10px;
				border-top: 1px solid #dcdcde;
			}
			.rb4t-table td.rb4t-required::before {
				content: attr(data-label);
				display: block;
				margin-bottom: 4px;
				font-weight: 600;
			}
		}
	</style>

	<h1><?php esc_html_e( 'Radio Buttons for Taxonomies', 'radio-buttons-for-taxonomies' ); ?></h1>

	<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>">
		<?php settings_fields( 'radio_button_for_taxonomies_options' ); ?>

		<h2><?php esc_html_e( 'Taxonomies that use radio buttons', 'radio-buttons-for-taxonomies' ); ?></h2>
		<p class="rb4t-intro">
			<?php echo wp_kses( __( 'Authors can choose only one term in the taxonomies you turn on. <strong>Required</strong> means a post can’t be published until a term is chosen.', 'radio-buttons-for-taxonomies' ), array( 'strong' => array() ) ); ?>
		</p>

		<?php if ( ! $has_active_taxonomy ) : ?>
			<div class="notice notice-info inline">
				<p>
					<strong><?php esc_html_e( 'No taxonomies use radio buttons yet.', 'radio-buttons-for-taxonomies' ); ?></strong>
					<?php esc_html_e( 'Turn one on below, then save your changes.', 'radio-buttons-for-taxonomies' ); ?>
				</p>
			</div>
		<?php endif; ?>

		<?php if ( $taxonomies ) : ?>
			<?php // The roles keep this a table for screen readers when small screens change its display. ?>
			<table class="widefat striped rb4t-table" role="table">
				<thead role="rowgroup">
					<tr role="row">
						<th scope="col" role="columnheader" class="rb4t-enable"><?php esc_html_e( 'Enable', 'radio-buttons-for-taxonomies' ); ?></th>
						<th scope="col" role="columnheader"><?php esc_html_e( 'Taxonomy', 'radio-buttons-for-taxonomies' ); ?></th>
						<th scope="col" role="columnheader"><?php esc_html_e( 'Required', 'radio-buttons-for-taxonomies' ); ?></th>
					</tr>
				</thead>
				<tbody role="rowgroup">
					<?php
					foreach ( $taxonomies as $name => $taxonomy ) :
						$is_active          = $rb4t->is_radio_tax( $name );
						$is_active_locked   = isset( $active_in_code[ $name ] );
						$is_required_locked = isset( $required_in_code[ $name ] );
						$is_locked          = $is_active_locked || $is_required_locked;

						// Categories and product categories always fall back to their default, so Required has no effect.
						$fallback_id = intval( get_option( 'default_' . $name, 0 ) );
						$fallback    = $fallback_id ? get_term( $fallback_id, $name ) : null;
						$default_id  = $fallback_id ? 0 : $rb4t->get_default_term( $name );
						$default     = $default_id ? get_term( $default_id, $name ) : null;
						$details     = array();
						$post_types  = array();

						foreach ( (array) $taxonomy->object_type as $post_type ) {
							$post_type_object = get_post_type_object( $post_type );
							if ( $post_type_object ) {
								$post_types[] = $post_type_object->labels->name;
							}
						}

						if ( count( $post_types ) > 1 ) {
							/* translators: %s: list of post types, ex: Books, Posts. */
							$details[] = sprintf( __( 'Used by %s.', 'radio-buttons-for-taxonomies' ), implode( wp_get_list_item_separator(), $post_types ) );
						}

						if ( $default instanceof WP_Term ) {
							/* translators: %s: term name. */
							$details[] = sprintf( __( 'Default term: %s.', 'radio-buttons-for-taxonomies' ), $default->name );
						}

						if ( $is_active_locked && $is_required_locked ) {
							$locked_text = __( 'Enable and Required are set by filters, so they can’t be changed here.', 'radio-buttons-for-taxonomies' );
						} elseif ( $is_active_locked ) {
							$locked_text = __( 'Enable is set by a filter, so it can’t be changed here.', 'radio-buttons-for-taxonomies' );
						} else {
							$locked_text = __( 'Required is set by a filter, so it can’t be changed here.', 'radio-buttons-for-taxonomies' );
						}
						?>
						<tr role="row">
							<td role="cell" class="rb4t-enable">
								<input type="checkbox"
									name="radio_button_for_taxonomies_options[taxonomies][]"
									value="<?php echo esc_attr( $name ); ?>"
									id="<?php echo esc_attr( "rbt_$name" ); ?>"
									<?php if ( $is_active_locked ) : ?>
										aria-describedby="<?php echo esc_attr( "rbt_code_$name" ); ?>"
									<?php endif; ?>
									<?php checked( $is_active ); ?>
									<?php disabled( $is_active_locked ); ?>
								/>
							</td>
							<th scope="row" role="rowheader">
								<label for="<?php echo esc_attr( "rbt_$name" ); ?>"><?php echo esc_html( $taxonomy->labels->name ); ?></label>
								<span class="rb4t-slug">(<?php echo esc_html( $name ); ?>)</span>
								<?php if ( $is_locked ) : ?>
									<span class="rb4t-locked"><span class="dashicons dashicons-lock" aria-hidden="true"></span><?php esc_html_e( 'Set in code', 'radio-buttons-for-taxonomies' ); ?></span>
									<p class="description" id="<?php echo esc_attr( "rbt_code_$name" ); ?>"><?php echo esc_html( $locked_text ); ?></p>
								<?php endif; ?>
								<?php if ( $details ) : ?>
									<p class="description"><?php echo esc_html( implode( ' ', $details ) ); ?></p>
								<?php endif; ?>
							</th>
							<td role="cell" class="rb4t-required" data-label="<?php esc_attr_e( 'Required', 'radio-buttons-for-taxonomies' ); ?>">
								<?php if ( $fallback instanceof WP_Term ) : ?>
									<span class="<?php echo $is_active ? '' : 'rb4t-off'; ?>">
										<?php
										/* translators: %s: term name. */
										echo esc_html( sprintf( __( 'Not needed, the default is %s', 'radio-buttons-for-taxonomies' ), $fallback->name ) );
										?>
									</span>
								<?php else : ?>
									<label for="<?php echo esc_attr( "rbt_required_$name" ); ?>">
										<input type="checkbox"
											name="radio_button_for_taxonomies_options[required_taxonomies][]"
											value="<?php echo esc_attr( $name ); ?>"
											id="<?php echo esc_attr( "rbt_required_$name" ); ?>"
											<?php if ( $is_required_locked ) : ?>
												aria-describedby="<?php echo esc_attr( "rbt_code_$name" ); ?>"
											<?php else : ?>
												data-rb4t-enable="<?php echo esc_attr( "rbt_$name" ); ?>"
											<?php endif; ?>
											<?php checked( $rb4t->is_required_tax( $name ) ); ?>
											<?php disabled( $is_required_locked ); ?>
										/>
										<span class="rb4t-required-text">
											<?php esc_html_e( 'A term must be chosen', 'radio-buttons-for-taxonomies' ); ?>
											<span class="screen-reader-text">(<?php echo esc_html( $taxonomy->labels->name ); ?>)</span>
										</span>
									</label>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<h2><?php esc_html_e( 'Uninstall', 'radio-buttons-for-taxonomies' ); ?></h2>
		<p>
			<label for="rbt_delete">
				<input type="checkbox"
					name="radio_button_for_taxonomies_options[delete]"
					id="rbt_delete"
					value="1"
					<?php checked( ! empty( $rb4t->get_options( 'delete' ) ) ); ?>
				/>
				<?php esc_html_e( 'Delete these settings when the plugin is deleted', 'radio-buttons-for-taxonomies' ); ?>
			</label>
		</p>

		<?php submit_button(); ?>
	</form>

	<script>
		// Required only matters while Enable is on. The saved value is kept.
		document.querySelectorAll( '[data-rb4t-enable]' ).forEach( function ( required ) {
			var enable = document.getElementById( required.dataset.rb4tEnable );
			function sync() {
				required.disabled = ! enable.checked;
			}
			enable.addEventListener( 'change', sync );
			sync();
		} );
	</script>
</div>
