/**
 * Copy private utility functions from Gutenberg to avoid adding it as a dependency.
 */

const ALL_UNICODE_DASH_CHARACTERS =
	/[\u007e\u00ad\u2053\u207b\u208b\u2212\p{Pd}]/gu;

/**
 * Normalize a string for comparison: no accents, lower case, plain dashes.
 *
 * @see https://github.com/WordPress/gutenberg/blob/609cd09f308a2420eb049b38d800e2570a0ea592/packages/components/src/utils/strings.ts#L21
 *
 * @param {string} value String to normalize.
 * @return {string} Normalized string.
 */
export const normalizeTextString = ( value ) => {
	return value
		.normalize( 'NFD' )
		.replace( /\p{M}/gu, '' )
		.normalize( 'NFKC' )
		.toLocaleLowerCase()
		.replace( ALL_UNICODE_DASH_CHARACTERS, '-' );
};
