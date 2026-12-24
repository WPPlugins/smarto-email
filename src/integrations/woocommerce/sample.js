import config from '../../lib/config';

const woo = ( config.integrations && config.integrations.woocommerce ) || {};

// The sample order the PHP preview uses, so the canvas and the preview show the same thing.
export const sample = woo.sample || { items: [], totals: [], billing: '', shipping: '' };

export const lineStyle = ( ctx, size, extra ) => ( {
	margin: 0,
	fontFamily: ctx.font,
	fontSize: size,
	lineHeight: Math.round( size * 1.5 ) + 'px',
	color: ctx.textColor,
	...extra,
} );

export const lines = ( text ) =>
	String( text || '' )
		.split( '\n' )
		.map( ( line, index ) => <div key={ index }>{ line }</div> );
