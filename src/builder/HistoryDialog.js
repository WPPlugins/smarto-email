import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Button, Dialog } from '../design-system';
import * as api from '../lib/api';
import { timeAgo } from '../lib/format';

export default function HistoryDialog( { emailId, onRestore, onClose } ) {
	const [ items, setItems ] = useState( null );
	const [ chosen, setChosen ] = useState( 0 );
	const [ shown, setShown ] = useState( null );
	const [ error, setError ] = useState( '' );

	useEffect( () => {
		let live = true;
		api.emails
			.versions( emailId )
			.then( ( result ) => {
				if ( live ) {
					const found = result.items || [];
					setItems( found );
					setChosen( found.length ? found[ 0 ].id : 0 );
				}
			} )
			.catch( ( reason ) => live && setError( api.messageOf( reason ) ) );
		return () => {
			live = false;
		};
	}, [ emailId ] );

	useEffect( () => {
		if ( ! chosen ) {
			return undefined;
		}
		let live = true;
		setShown( null );
		api.emails
			.version( emailId, chosen )
			.then( ( version ) => api.render( { document: version.document, subject: version.subject } ).then( ( result ) => live && setShown( { version, html: result.html } ) ) )
			.catch( ( reason ) => live && setError( api.messageOf( reason ) ) );
		return () => {
			live = false;
		};
	}, [ emailId, chosen ] );

	let body = <div className="se-loading">{ __( 'Loading the versions', 'smarto-email' ) }</div>;
	if ( error ) {
		body = <div className="se-empty">{ error }</div>;
	} else if ( items && ! items.length ) {
		body = (
			<div className="se-empty">
				<strong>{ __( 'No earlier version yet', 'smarto-email' ) }</strong>
				<p className="se-muted">{ __( 'A version is kept when you press Save, and every few minutes while you work.', 'smarto-email' ) }</p>
			</div>
		);
	} else if ( items ) {
		body = (
			<div className="se-history">
				<ul className="se-layers se-history-list">
					{ items.map( ( item ) => (
						<li key={ item.id }>
							<button type="button" className="se-layer" aria-current={ item.id === chosen } onClick={ () => setChosen( item.id ) }>
								<span>{ timeAgo( item.date ) }</span>
								<small>{ item.author }</small>
							</button>
						</li>
					) ) }
				</ul>
				<div className="se-preview-stage">
					{ shown ? (
						<iframe className="se-preview-frame" title={ __( 'Version preview', 'smarto-email' ) } sandbox="" srcDoc={ shown.html } />
					) : (
						<div className="se-loading">{ __( 'Building the preview', 'smarto-email' ) }</div>
					) }
				</div>
			</div>
		);
	}

	return (
		<Dialog
			wide
			title={ __( 'Versions', 'smarto-email' ) }
			onClose={ onClose }
			footer={
				<>
					<span className="se-muted se-history-note">{ __( 'Restoring is one step. Undo brings back what you have now.', 'smarto-email' ) }</span>
					<Button onClick={ onClose }>{ __( 'Cancel', 'smarto-email' ) }</Button>
					<Button
						variant="primary"
						disabled={ ! shown || shown.version.id !== chosen }
						onClick={ () => {
							onRestore( shown.version );
							onClose();
						} }
					>
						{ __( 'Restore this version', 'smarto-email' ) }
					</Button>
				</>
			}
		>
			{ body }
		</Dialog>
	);
}
