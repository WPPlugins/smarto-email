import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { Button } from './controls';

export const PAGE_SIZES = [ 10, 20, 50, 100 ];

const storageKey = ( name ) => 'smartoEmail.perPage.' + name;

// The per page choice of a screen, kept in this browser.
export function usePerPage( name, fallback, sizes = PAGE_SIZES ) {
	const [ size, setSize ] = useState( () => {
		try {
			const saved = Number( window.localStorage.getItem( storageKey( name ) ) );
			return sizes.includes( saved ) ? saved : fallback;
		} catch ( err ) {
			return fallback;
		}
	} );

	const choose = ( next ) => {
		setSize( next );
		try {
			window.localStorage.setItem( storageKey( name ), String( next ) );
		} catch ( err ) {}
	};

	return [ size, choose ];
}

// First, last and the pages around the current one. A gap of one page shows that page instead of dots.
function pageList( page, pages ) {
	const numbers = [ ...new Set( [ 1, page - 1, page, page + 1, pages ] ) ].filter( ( n ) => n >= 1 && n <= pages ).sort( ( a, b ) => a - b );
	const list = [];
	numbers.forEach( ( n, index ) => {
		const gap = index ? n - numbers[ index - 1 ] : 0;
		if ( gap === 2 ) {
			list.push( n - 1 );
		} else if ( gap > 2 ) {
			list.push( 'gap-' + n );
		}
		list.push( n );
	} );
	return list;
}

export function Pager( { page, pages, total, perPage, sizes = PAGE_SIZES, onPage, onPerPage } ) {
	useEffect( () => {
		if ( pages > 0 && page > pages ) {
			onPage( pages );
		}
	}, [ page, pages ] ); // eslint-disable-line react-hooks/exhaustive-deps

	if ( ! total || total <= sizes[ 0 ] ) {
		return null;
	}

	const first = ( page - 1 ) * perPage + 1;
	const last = Math.min( total, page * perPage );

	const resize = ( next ) => {
		onPerPage( next );
		onPage( Math.floor( ( first - 1 ) / next ) + 1 );
	};

	return (
		<nav className="se-pager" aria-label={ __( 'Pages', 'smarto-email' ) }>
			<span className="se-small se-pager-range">
				{ sprintf(
					/* translators: 1: number of the first item shown, 2: number of the last item shown, 3: number of all items. */
					__( '%1$s to %2$s of %3$s', 'smarto-email' ),
					first.toLocaleString(),
					last.toLocaleString(),
					total.toLocaleString()
				) }
			</span>
			<label className="se-pager-size">
				<span className="se-small">{ __( 'Per page', 'smarto-email' ) }</span>
				<select className="se-select" value={ perPage } onChange={ ( event ) => resize( Number( event.target.value ) ) }>
					{ sizes.map( ( size ) => (
						<option key={ size } value={ size }>
							{ size }
						</option>
					) ) }
				</select>
			</label>
			{ pages > 1 && (
				<div className="se-pager-pages">
					<Button iconOnly icon="back" label={ __( 'Previous page', 'smarto-email' ) } disabled={ page <= 1 } onClick={ () => onPage( page - 1 ) } />
					{ pageList( page, pages ).map( ( item ) =>
						typeof item === 'string' ? (
							<span key={ item } className="se-pager-gap" aria-hidden="true">
								...
							</span>
						) : (
							<button
								key={ item }
								type="button"
								className="se-pager-num"
								aria-current={ item === page ? 'page' : undefined }
								aria-label={
									/* translators: %d: page number. */
									sprintf( __( 'Page %d', 'smarto-email' ), item )
								}
								onClick={ () => onPage( item ) }
							>
								{ item.toLocaleString() }
							</button>
						)
					) }
					<Button iconOnly icon="forward" label={ __( 'Next page', 'smarto-email' ) } disabled={ page >= pages } onClick={ () => onPage( page + 1 ) } />
				</div>
			) }
		</nav>
	);
}
