( function ( $ ) {
	/*
	 * Quick Edit
	 */

	$( '#the-list' ).on( 'click', '.editinline', function () {
		// reset
		inlineEditPost.revert();

		// get the post ID
		var post_id = inlineEditPost.getId( this );

		rowData = $( '#inline_' + post_id );

		// hierarchical taxonomies (we're treating all radio taxes as hierarchical)
		$( '.post_category', rowData ).each( function () {
			var taxonomy;
			var term_ids = $( this ).text();

			term_ids = term_ids.trim() !== '' ? term_ids.trim() : '0';

			// protect against multiple taxonomies (which are separated with a comma , )
			// this should be overkill, but just in case
			var term_id = term_ids.split( ',' );
			term_id = term_id ? term_id[ 0 ] : '0';

			taxonomy = $( this )
				.attr( 'id' )
				.replace( '_' + post_id, '' );

			$( 'li#' + taxonomy + '-' + term_id )
				.find( 'input:radio' )
				.first()
				.prop( 'checked', true );
		} );
	} );

	/*
	 * Bulk Edit
	 */
	$( '#doaction, #doaction2' ).on( 'click', function ( e ) {
		var n = $( this ).attr( 'id' ).substr( 2 );
		if ( 'edit' === $( 'select[name="' + n + '"]' ).val() ) {
			e.preventDefault();
			$( '.cat-checklist' ).each( function () {
				if ( $( this ).find( 'input[type="radio"]' ).length ) {
					$( this )
						.find( 'input[type="radio"]' )
						.prop( 'checked', false );
					$( this ).prev( 'input' ).remove(); // Remove the hidden tax_input input, prevents WP from running its default save routine.
				}
			} );
		}
	} );

	/*
	 * SINGLE POST SCREEN
	 */

	// taxonomy metaboxes
	$( '.radio-buttons-for-taxonomies' ).each( function () {
		var this_id = $( this ).attr( 'id' ),
			taxonomyParts,
			taxonomy;

		taxonomyParts = this_id.split( '-' );
		taxonomyParts.shift();
		taxonomy = taxonomyParts.join( '-' );

		// Fix for radio buttons- if click on popular select on all and vice versa.
		$(
			'#' + taxonomy + '-all li :radio, #' + taxonomy + '-pop li :radio'
		).on( 'click', function () {
			var t = $( this ),
				c = t.is( ':checked' ),
				id = t.val();
			$(
				'#' +
					taxonomy +
					'-all li :radio, #' +
					taxonomy +
					'-pop li :radio'
			).prop( 'checked', false );
			$(
				'#' +
					taxonomy +
					'-all li :radio[value="' +
					id +
					'"], #' +
					taxonomy +
					'-pop li :radio[value="' +
					id +
					'"]'
			).prop( 'checked', c );
		} ); // End on radio click.
	} ); // end taxonomy metaboxes

	// Don't publish until the required terms are chosen.
	$( '#publish' ).on( 'click', function ( e ) {
		var required = window.RB4TRequired || [],
			$first = null;

		$( '.rb4t-required-notice' ).remove();

		$.each( required, function ( i, item ) {
			var $box = $( '#taxonomy-' + item.taxonomy ),
				$radios = $box.find( 'input:radio' ).filter( function () {
					return (
						this.name === 'radio_tax_input[' + item.taxonomy + '][]'
					);
				} );

			// "No term" has a value of 0.
			if (
				! $box.length ||
				parseInt( $radios.filter( ':checked' ).val(), 10 ) > 0
			) {
				return;
			}

			$(
				'<div class="notice notice-error inline rb4t-required-notice" role="alert"></div>'
			)
				.append( $( '<p></p>' ).text( item.message ) )
				.prependTo( $box );

			// The box may be collapsed, or hidden in Screen Options.
			$box.closest( '.postbox' ).removeClass( 'closed' ).show();

			$first = $first || $box;
		} );

		if ( $first ) {
			e.preventDefault();
			$first[ 0 ].scrollIntoView( { block: 'center' } );
			$first.find( '.category-tabs a' ).first().trigger( 'focus' );
		}
	} );
} )( jQuery );
