import { useState } from '@wordpress/element';
import { applyFilters } from '@wordpress/hooks';
import { __, sprintf } from '@wordpress/i18n';
import { Button, Menu, MenuItem, Segmented, useToast } from '../design-system';
import * as api from '../lib/api';
import config from '../lib/config';
import ExportPreview from '../features/pro/ExportPreview';
import ProMark from '../features/pro/ProMark';
import TemplateDialog from '../features/templates/TemplateDialog';
import { kilobytes } from '../lib/format';

const DEVICES = [
	{ value: 'desktop', label: __( 'Desktop', 'smarto-email' ), icon: 'desktop' },
	{ value: 'mobile', label: __( 'Mobile', 'smarto-email' ), icon: 'mobile' },
];

const STATUS = {
	saved: __( 'Saved', 'smarto-email' ),
	saving: __( 'Saving', 'smarto-email' ),
	dirty: __( 'Unsaved changes', 'smarto-email' ),
	error: __( 'Could not save', 'smarto-email' ),
};

function TestForm( { content, close } ) {
	const toast = useToast();
	const [ to, setTo ] = useState( config.userEmail || '' );
	const [ busy, setBusy ] = useState( false );

	const submit = async ( event ) => {
		event.preventDefault();
		setBusy( true );
		try {
			await api.emails.test( config.emailId, { to, document: content.doc, subject: content.subject } );
			/* translators: %s: email address. */
			toast( sprintf( __( 'Test sent to %s', 'smarto-email' ), to ) );
			close();
		} catch ( error ) {
			toast( api.messageOf( error ), { error: true } );
			setBusy( false );
		}
	};

	return (
		<form className="se-link-form" onSubmit={ submit }>
			<label className="se-field-label" htmlFor="se-test-to">
				<span>{ __( 'Send a test to', 'smarto-email' ) }</span>
			</label>
			<input id="se-test-to" className="se-input" type="email" required value={ to } onChange={ ( event ) => setTo( event.target.value ) } />
			<p className="se-field-help">{ __( 'Merge tags are filled with sample values. The email goes out as it looks now, saved or not.', 'smarto-email' ) }</p>
			<div className="se-link-actions">
				<Button variant="primary" type="submit" icon="send" disabled={ busy }>
					{ busy ? __( 'Sending', 'smarto-email' ) : __( 'Send test', 'smarto-email' ) }
				</Button>
			</div>
		</form>
	);
}

export default function Toolbar( { content, status, size, device, canUndo, canRedo, actions } ) {
	const toast = useToast();
	const limit = config.sizeLimit || 0;
	const over = limit > 0 && size > limit;
	const [ templating, setTemplating ] = useState( false );
	const extras = applyFilters( 'smartoEmail.builderActions', [], { emailId: config.emailId, getContent: actions.getContent, notify: toast } );
	const [ exporting, setExporting ] = useState( false );
	const locked = !! ( config.pro && config.pro.previews ) && ! extras.some( ( item ) => item.key === 'export-code' );

	return (
		<header className="se-topbar">
			<div className="se-topbar-side">
				<Button variant="quiet" icon="back" iconOnly label={ config.siteEmail ? __( 'Back to site emails', 'smarto-email' ) : __( 'Back to all emails', 'smarto-email' ) } href={ config.urls.back || config.urls.emails } />
				<input
					className="se-title-input"
					type="text"
					aria-label={ __( 'Email name', 'smarto-email' ) }
					placeholder={ __( 'Untitled email', 'smarto-email' ) }
					value={ content.title }
					onChange={ ( event ) => actions.change( ( current ) => ( { ...current, title: event.target.value } ), { coalesce: 'title' } ) }
				/>
				<span className={ 'se-save-status is-' + status } role="status">
					{ STATUS[ status ] }
				</span>
			</div>
			<Segmented label={ __( 'Screen size', 'smarto-email' ) } options={ DEVICES } value={ device } onChange={ actions.setDevice } iconOnly />
			<div className="se-topbar-side is-end">
				<Button variant="quiet" icon="undo" iconOnly label={ __( 'Undo', 'smarto-email' ) } disabled={ ! canUndo } onClick={ actions.undo } />
				<Button variant="quiet" icon="redo" iconOnly label={ __( 'Redo', 'smarto-email' ) } disabled={ ! canRedo } onClick={ actions.redo } />
				{ size > 0 && (
					<span className={ 'se-weight se-mono' + ( over ? ' is-over' : '' ) } title={ __( 'Size of the email as last saved. Some inboxes cut off emails above the limit.', 'smarto-email' ) }>
						{ kilobytes( size ) + ' / ' + kilobytes( limit ) + ' KB' }
					</span>
				) }
				<Button variant="quiet" icon="history" iconOnly label={ __( 'Versions', 'smarto-email' ) } onClick={ actions.history } />
				<Button icon="eye" onClick={ actions.preview }>
					{ __( 'Preview', 'smarto-email' ) }
				</Button>
				<Menu icon="send" iconOnly={ false } variant="" label={ __( 'Send test', 'smarto-email' ) } align="right" wide>
					{ ( close ) => <TestForm content={ content } close={ close } /> }
				</Menu>
				<Button variant="primary" disabled={ status === 'saving' } title={ __( 'Saves and keeps a version you can go back to', 'smarto-email' ) } onClick={ () => actions.save( true ) }>
					{ __( 'Save', 'smarto-email' ) }
				</Button>
				<Menu label={ __( 'More actions', 'smarto-email' ) } align="right">
					{ ( close ) => (
						<>
							<MenuItem
								onClick={ () => {
									close();
									setTemplating( true );
								} }
							>
								{ __( 'Save as template', 'smarto-email' ) }
							</MenuItem>
							{ extras.map( ( item ) => (
								<MenuItem
									key={ item.key }
									onClick={ () => {
										close();
										item.onClick();
									} }
								>
									{ item.label }
								</MenuItem>
							) ) }
							{ locked && (
								<MenuItem
									onClick={ () => {
										close();
										setExporting( true );
									} }
								>
									{ __( 'Export code', 'smarto-email' ) }
									<ProMark />
								</MenuItem>
							) }
						</>
					) }
				</Menu>
			</div>
			{ exporting && <ExportPreview onClose={ () => setExporting( false ) } /> }
			{ templating &&<TemplateDialog emailId={ config.emailId } title={ content.title } content={ content } onClose={ () => setTemplating( false ) } /> }
		</header>
	);
}
