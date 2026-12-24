import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Button, Dialog, TextField, useToast } from '../../design-system';
import * as api from '../../lib/api';

// Saves an email as a template, or renames a template when `template` is given.
export default function TemplateDialog( { emailId, template, title = '', content, onClose, onSaved } ) {
	const toast = useToast();
	const [ name, setName ] = useState( template ? template.title : title );
	const [ description, setDescription ] = useState( template ? template.description : '' );
	const [ busy, setBusy ] = useState( false );

	const submit = () => {
		if ( busy || ! name.trim() ) {
			return;
		}
		setBusy( true );
		const values = { title: name.trim(), description: description.trim() };
		const request = template ? api.templates.update( template.id, values ) : api.templates.save( { email_id: emailId, ...values, ...( content ? { document: content.doc, subject: content.subject } : {} ) } );
		request
			.then( ( saved ) => {
				toast( template ? __( 'Template saved', 'smarto-email' ) : __( 'Saved as a template. Find it under Templates.', 'smarto-email' ) );
				if ( onSaved ) {
					onSaved( saved );
				}
				onClose();
			} )
			.catch( ( err ) => {
				toast( api.messageOf( err ), { error: true } );
				setBusy( false );
			} );
	};

	return (
		<Dialog
			title={ template ? __( 'Rename template', 'smarto-email' ) : __( 'Save as template', 'smarto-email' ) }
			onClose={ onClose }
			footer={
				<>
					<Button onClick={ onClose }>{ __( 'Cancel', 'smarto-email' ) }</Button>
					<Button variant="primary" disabled={ busy || ! name.trim() } onClick={ submit }>
						{ template ? __( 'Save template', 'smarto-email' ) : __( 'Save as template', 'smarto-email' ) }
					</Button>
				</>
			}
		>
			{ ! template && <p>{ __( 'The template is a copy. Later changes to this email do not change it.', 'smarto-email' ) }</p> }
			<TextField label={ __( 'Template name', 'smarto-email' ) } value={ name } onChange={ setName } />
			<TextField label={ __( 'Short description', 'smarto-email' ) } help={ __( 'Shown under the name on the Templates screen.', 'smarto-email' ) } value={ description } onChange={ setDescription } />
		</Dialog>
	);
}
