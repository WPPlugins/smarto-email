import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Button, useToast } from '../../design-system';
import * as api from '../../lib/api';
import { builderUrl } from '../../lib/config';

export default function ConfirmationEmail( { mail, chosen, onStart, onReset } ) {
	const toast = useToast();
	const [ busy, setBusy ] = useState( false );
	const own = !! chosen && !! mail.email_id;

	const start = () => {
		setBusy( true );
		api.confirmation
			.start()
			.then( ( state ) => {
				onStart( state );
				window.location.href = builderUrl( state.email_id );
			} )
			.catch( ( err ) => {
				setBusy( false );
				toast( api.messageOf( err ), { error: true } );
			} );
	};

	return (
		<div className="se-confirm">
			<p className="se-confirm-title">{ __( 'Confirmation email', 'smarto-email' ) }</p>
			{ ! own && (
				<>
					<p className="se-small">{ __( 'The built-in email is sent: a short text with a confirm button, in the look of your brand kit.', 'smarto-email' ) }</p>
					<Button onClick={ start } disabled={ busy }>
						{ __( 'Design my own', 'smarto-email' ) }
					</Button>
				</>
			) }
			{ own && (
				<>
					<p className="se-small">
						{ __( 'Your own design is sent:', 'smarto-email' ) } <strong>{ mail.title }</strong>
					</p>
					{ ! mail.ready && (
						<p className="se-confirm-warn">
							{ __( 'This design has no confirmation link, or it is not published. Until a button or link in it leads to {{confirm_url}}, the built-in email is sent so nobody gets stuck.', 'smarto-email' ) }
						</p>
					) }
					<div className="se-confirm-actions">
						<Button onClick={ () => ( window.location.href = builderUrl( mail.email_id ) ) }>{ __( 'Edit the design', 'smarto-email' ) }</Button>
						<Button variant="ghost" onClick={ onReset }>
							{ __( 'Use the built-in email', 'smarto-email' ) }
						</Button>
					</div>
				</>
			) }
		</div>
	);
}
