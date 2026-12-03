/** Format a price with the store's currency settings (mirrors wc_price()). */
export function formatPrice( value, c ) {
	const fixed = Number( value ).toFixed( c.decimals );
	const parts = fixed.split( '.' );
	parts[ 0 ] = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, c.thousands );
	const number = parts.join( c.decimal );
	return c.format.replace( '%1$s', c.symbol ).replace( '%2$s', number ).replace( /&nbsp;/g, ' ' );
}

/** Encode / decode a design for shareable links. */
export const encodeDesign = ( selection ) => btoa( unescape( encodeURIComponent( JSON.stringify( selection ) ) ) );
export function decodeDesign( hash ) {
	try {
		return JSON.parse( decodeURIComponent( escape( atob( hash ) ) ) );
	} catch ( e ) {
		return null;
	}
}
