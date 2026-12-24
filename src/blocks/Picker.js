import apiFetch from '@wordpress/api-fetch';
import { useEffect, useId, useRef, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { Field, Icon } from '../design-system';
import './picker.css';

// A search field over a route of the site. What is found is added with a click.
// With "chosen" it also keeps a list that can be put in order.
export default function Picker( { label, help, placeholder, path, chosen, onPick, onRemove, onMove, closeOnPick } ) {
	const id = useId();
	const [ term, setTerm ] = useState( '' );
	const [ found, setFound ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	const [ open, setOpen ] = useState( false );
	const asked = useRef( 0 );
	const list = chosen || [];
	const taken = list.map( ( item ) => item.id );

	useEffect( () => {
		if ( ! open ) {
			return;
		}
		const turn = ++asked.current;
		setBusy( true );
		const timer = setTimeout( () => {
			apiFetch( { path: path + encodeURIComponent( term.trim() ) } )
				.then( ( result ) => {
					if ( turn === asked.current ) {
						setFound( result.items || [] );
						setBusy( false );
					}
				} )
				.catch( () => {
					if ( turn === asked.current ) {
						setFound( [] );
						setBusy( false );
					}
				} );
		}, 250 );
		return () => clearTimeout( timer );
	}, [ term, open, path ] );

	const results = ( found || [] ).filter( ( item ) => ! taken.includes( item.id ) );
	const pick = ( item ) => {
		onPick( item );
		if ( closeOnPick ) {
			setOpen( false );
			setTerm( '' );
		}
	};

	return (
		<Field label={ label } help={ help } htmlFor={ id }>
			{ list.length > 0 && (
				<ol className="se-pick-list">
					{ list.map( ( item, index ) => (
						<li key={ item.id } className="se-pick-row">
							{ item.image ? <img className="se-pick-thumb" src={ item.image } alt="" /> : <span className="se-pick-thumb" aria-hidden="true" /> }
							<span className="se-pick-name">{ item.name }</span>
							{ onMove && (
								<>
									<button
										type="button"
										className="se-pick-act"
										disabled={ index === 0 }
										aria-label={ sprintf( /* translators: %s: name of a product. */ __( 'Move %s up', 'smarto-email' ), item.name ) }
										onClick={ () => onMove( item.id, -1 ) }
									>
										<Icon name="up" />
									</button>
									<button
										type="button"
										className="se-pick-act"
										disabled={ index === list.length - 1 }
										aria-label={ sprintf( /* translators: %s: name of a product. */ __( 'Move %s down', 'smarto-email' ), item.name ) }
										onClick={ () => onMove( item.id, 1 ) }
									>
										<Icon name="down" />
									</button>
								</>
							) }
							<button
								type="button"
								className="se-pick-act se-pick-remove"
								aria-label={ sprintf( /* translators: %s: name of a product. */ __( 'Remove %s', 'smarto-email' ), item.name ) }
								onClick={ () => onRemove( item.id ) }
							>
								<Icon name="close" />
							</button>
						</li>
					) ) }
				</ol>
			) }
			<div className="se-pick-find">
				<span className="se-pick-find-icon" aria-hidden="true">
					<Icon name="search" />
				</span>
				<input
					id={ id }
					className="se-input"
					type="search"
					autoComplete="off"
					placeholder={ placeholder }
					value={ term }
					onFocus={ () => setOpen( true ) }
					onChange={ ( event ) => {
						setTerm( event.target.value );
						setOpen( true );
					} }
					onKeyDown={ ( event ) => {
						if ( event.key === 'Escape' && open ) {
							event.stopPropagation();
							setOpen( false );
						}
					} }
				/>
			</div>
			{ open && (
				<div className="se-pick-found" role="group" aria-label={ label } aria-busy={ busy }>
					{ results.map( ( item ) => (
						<button key={ item.id } type="button" className="se-pick-found-item" onClick={ () => pick( item ) }>
							{ item.image && <img className="se-pick-thumb" src={ item.image } alt="" /> }
							<span className="se-pick-name">{ item.name }</span>
							{ ( item.price || item.note ) && <span className="se-pick-note">{ item.price || item.note }</span> }
						</button>
					) ) }
					{ found !== null && ! busy && results.length === 0 && (
						<p className="se-small se-pick-empty">{ found.length ? __( 'Everything found here is already chosen.', 'smarto-email' ) : __( 'Nothing found. Try another word.', 'smarto-email' ) }</p>
					) }
					{ found === null && <p className="se-small se-pick-empty">{ __( 'Searching', 'smarto-email' ) }</p> }
				</div>
			) }
		</Field>
	);
}
