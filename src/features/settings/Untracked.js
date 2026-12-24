import { useCallback, useEffect, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import { Button, useToast } from '../../design-system';
import * as api from '../../lib/api';

const PER_PAGE = 20;

export default function Untracked() {
	const toast = useToast();
	const [ data, setData ] = useState( null );
	const [ draft, setDraft ] = useState( '' );
	const [ search, setSearch ] = useState( '' );
	const [ query, setQuery ] = useState( '' );
	const [ page, setPage ] = useState( 1 );
	const [ busy, setBusy ] = useState( false );

	const load = useCallback( () => {
		api.tracking
			.optouts( { search: query, page } )
			.then( setData )
			.catch( ( err ) => toast( api.messageOf( err ), { error: true } ) );
	}, [ query, page, toast ] );

	useEffect( load, [ load ] );

	useEffect( () => {
		const timer = window.setTimeout( () => {
			setQuery( search.trim() );
			setPage( 1 );
		}, 300 );
		return () => window.clearTimeout( timer );
	}, [ search ] );

	const add = ( event ) => {
		event.preventDefault();
		if ( ! draft.trim() ) {
			return;
		}
		setBusy( true );
		api.tracking
			.addOptout( draft.trim() )
			.then( () => {
				toast( __( 'Address added', 'smarto-email' ) );
				setDraft( '' );
				setSearch( '' );
				setPage( 1 );
				load();
			} )
			.catch( ( err ) => toast( api.messageOf( err ), { error: true } ) )
			.finally( () => setBusy( false ) );
	};

	const remove = ( email ) => {
		api.tracking
			.removeOptout( email )
			.then( () => {
				toast( __( 'Address removed', 'smarto-email' ) );
				load();
			} )
			.catch( ( err ) => toast( api.messageOf( err ), { error: true } ) );
	};

	const items = data ? data.items : [];

	return (
		<div className="se-untracked">
			<h3 className="se-untracked-title">{ __( 'People who are not tracked', 'smarto-email' ) }</h3>
			<p className="se-field-help">
				{ __( 'Emails to these addresses go out without the open image and with their links unchanged. Subscribers can add themselves on the unsubscribe page.', 'smarto-email' ) }
			</p>

			<form className="se-untracked-add" onSubmit={ add }>
				<input
					className="se-input"
					type="email"
					placeholder={ __( 'name@example.com', 'smarto-email' ) }
					aria-label={ __( 'Email address to leave untracked', 'smarto-email' ) }
					value={ draft }
					onChange={ ( event ) => setDraft( event.target.value ) }
				/>
				<Button type="submit" disabled={ busy || ! draft.trim() }>
					{ __( 'Add address', 'smarto-email' ) }
				</Button>
			</form>

			{ data && ( data.total > PER_PAGE || query ) && (
				<input
					className="se-input se-untracked-search"
					type="search"
					placeholder={ __( 'Search addresses', 'smarto-email' ) }
					aria-label={ __( 'Search addresses', 'smarto-email' ) }
					value={ search }
					onChange={ ( event ) => setSearch( event.target.value ) }
				/>
			) }

			{ data && ! items.length && <p className="se-small">{ query ? __( 'No address matches that search.', 'smarto-email' ) : __( 'Nobody is on this list yet.', 'smarto-email' ) }</p> }

			{ items.length > 0 && (
				<ul className="se-untracked-list">
					{ items.map( ( item ) => (
						<li key={ item.email }>
							<span className="se-untracked-email">{ item.email }</span>
							<span className="se-small">{ item.origin === 'person' ? __( 'Asked for it', 'smarto-email' ) : __( 'Added here', 'smarto-email' ) }</span>
							<Button size="sm" onClick={ () => remove( item.email ) }>
								{ __( 'Remove', 'smarto-email' ) }
							</Button>
						</li>
					) ) }
				</ul>
			) }

			{ data && data.total > 0 && (
				<p className="se-small se-untracked-count">
					{
						/* translators: %d: number of addresses. */
						sprintf( _n( '%d address', '%d addresses', data.total, 'smarto-email' ), data.total )
					}
				</p>
			) }

			{ data && data.pages > 1 && (
				<div className="se-pager">
					<Button disabled={ page <= 1 } onClick={ () => setPage( page - 1 ) }>
						{ __( 'Previous', 'smarto-email' ) }
					</Button>
					<span className="se-small">
						{
							/* translators: 1: current page, 2: number of pages. */
							sprintf( __( 'Page %1$d of %2$d', 'smarto-email' ), page, data.pages )
						}
					</span>
					<Button disabled={ page >= data.pages } onClick={ () => setPage( page + 1 ) }>
						{ __( 'Next', 'smarto-email' ) }
					</Button>
				</div>
			) }
		</div>
	);
}
