/* global RB4Tl18n */

/**
 * WordPress dependencies
 */
import { dispatch, select } from '@wordpress/data';
import { store as editorStore } from '@wordpress/editor';
import { store as noticesStore } from '@wordpress/notices';

const LIVE_STATUSES = [ 'publish', 'private', 'future' ];

/**
 * Stop the editor from publishing a post without a required term.
 *
 * WordPress 6.7 and up. The server makes the same check, which covers older versions.
 *
 * @param {Object} edits   Edits about to be saved.
 * @param {Object} options Save options.
 * @return {Object} Unchanged edits.
 */
export function checkRequiredTerms( edits, options ) {
	const { getCurrentPost, getEditedPostAttribute } = select( editorStore );
	const { status } = getCurrentPost();

	if (
		options?.isAutosave ||
		LIVE_STATUSES.includes( status ) ||
		! LIVE_STATUSES.includes( getEditedPostAttribute( 'status' ) )
	) {
		return edits;
	}

	const missing = ( RB4Tl18n.required_taxonomies || [] ).filter(
		( taxonomy ) =>
			getEditedPostAttribute( taxonomy.rest_base )?.length === 0
	);

	if ( missing.length ) {
		// The Publish button has already changed the status. Undo that, so "Save draft" stays available.
		dispatch( editorStore ).editPost(
			{ status: 'auto-draft' === status ? 'draft' : status },
			{ undoIgnore: true }
		);

		const text = missing.map( ( { message } ) => message ).join( ' ' );

		// The editor only says that publishing failed. Replace its notice, which has the same ID, with the reason.
		setTimeout( () => {
			dispatch( noticesStore ).createErrorNotice( text, {
				id: 'editor-save',
			} );
		} );

		throw new Error( text );
	}

	return edits;
}
