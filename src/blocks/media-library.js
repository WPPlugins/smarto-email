import { __ } from '@wordpress/i18n';

export function chooseImage( onSelect ) {
	if ( ! window.wp || ! window.wp.media ) {
		return;
	}
	const frame = window.wp.media( {
		title: __( 'Choose an image', 'smarto-email' ),
		library: { type: 'image' },
		multiple: false,
	} );
	frame.on( 'select', () => {
		const file = frame.state().get( 'selection' ).first().toJSON();
		onSelect( { url: file.url, alt: file.alt || '' } );
	} );
	frame.open();
}

// Mirrors Base_Block::is_light(), so the canvas picks the same icons as the email.
export function isLight( hex ) {
	let value = String( hex || '' ).replace( '#', '' );
	if ( value.length === 3 ) {
		value = value[ 0 ] + value[ 0 ] + value[ 1 ] + value[ 1 ] + value[ 2 ] + value[ 2 ];
	}
	if ( ! /^[0-9a-f]{6}$/i.test( value ) ) {
		return true;
	}
	return ( 299 * parseInt( value.slice( 0, 2 ), 16 ) + 587 * parseInt( value.slice( 2, 4 ), 16 ) + 114 * parseInt( value.slice( 4, 6 ), 16 ) ) / 1000 > 150;
}
