import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { Badge, Button, ConfirmDialog, Dialog, Menu, MenuItem, Segmented, TextField, useToast } from '../../design-system';
import * as api from '../../lib/api';
import config, { builderUrl } from '../../lib/config';
import './site-emails.css';

const VIEWS = [
	{ value: 'desktop', label: __( 'Desktop', 'smarto-email' ), icon: 'desktop' },
	{ value: 'mobile', label: __( 'Mobile', 'smarto-email' ), icon: 'mobile' },
	{ value: 'text', label: __( 'Plain text', 'smarto-email' ), icon: 'text' },
];

const withBase = ( html ) => ( /<head[^>]*>/i.test( html ) ? html.replace( /<head[^>]*>/i, ( head ) => head + '<base target="_blank">' ) : '<base target="_blank">' + html );

function Preview( { item, onClose } ) {
	const [ view, setView ] = useState( 'desktop' );
	const [ result, setResult ] = useState( null );
	const [ error, setError ] = useState( '' );

	useEffect( () => {
		let live = true;
		api.siteEmails
			.preview( item.key )
			.then( ( data ) => live && setResult( data ) )
			.catch( ( reason ) => live && setError( api.messageOf( reason ) ) );
		return () => {
			live = false;
		};
	}, [ item.key ] );

	let body = <div className="se-loading">{ __( 'Building the preview', 'smarto-email' ) }</div>;
	if ( error ) {
		body = <div className="se-empty">{ error }</div>;
	} else if ( result && view === 'text' ) {
		body = <pre className="se-preview-text">{ result.text }</pre>;
	} else if ( result ) {
		body = (
			<div className="se-preview-stage">
				<iframe
					className={ 'se-preview-frame' + ( view === 'mobile' ? ' is-mobile' : '' ) }
					title={ __( 'Email preview', 'smarto-email' ) }
					sandbox="allow-popups allow-popups-to-escape-sandbox"
					srcDoc={ withBase( result.html ) }
				/>
			</div>
		);
	}

	return (
		<Dialog wide title={ item.title } onClose={ onClose } actions={ <Segmented label={ __( 'View', 'smarto-email' ) } options={ VIEWS } value={ view } onChange={ setView } /> }>
			{ result && (
				<div className="se-preview-meta">
					<div>
						<span className="se-muted">{ __( 'Subject', 'smarto-email' ) }</span>
						<strong>{ result.subject || __( '(no subject)', 'smarto-email' ) }</strong>
					</div>
					<span className="se-small">{ __( 'Filled with sample values', 'smarto-email' ) }</span>
				</div>
			) }
			{ body }
		</Dialog>
	);
}

function TestDialog( { item, onClose } ) {
	const toast = useToast();
	const [ to, setTo ] = useState( config.userEmail || '' );
	const [ busy, setBusy ] = useState( false );

	const submit = () => {
		setBusy( true );
		api.siteEmails
			.test( item.key, to )
			.then( ( result ) => {
				/* translators: %s: email address. */
				toast( sprintf( __( 'Test sent to %s', 'smarto-email' ), result.to ) );
				onClose();
			} )
			.catch( ( reason ) => toast( api.messageOf( reason ), { error: true } ) )
			.finally( () => setBusy( false ) );
	};

	return (
		<Dialog
			title={ __( 'Send a test', 'smarto-email' ) }
			onClose={ onClose }
			footer={
				<>
					<Button onClick={ onClose }>{ __( 'Cancel', 'smarto-email' ) }</Button>
					<Button variant="primary" icon="send" disabled={ busy || ! to } onClick={ submit }>
						{ __( 'Send test', 'smarto-email' ) }
					</Button>
				</>
			}
		>
			<TextField
				label={ __( 'Send to', 'smarto-email' ) }
				help={ __( 'The email is filled with sample values, so no real account is touched.', 'smarto-email' ) }
				type="email"
				value={ to }
				onChange={ setTo }
			/>
		</Dialog>
	);
}

export default function SiteEmailsScreen() {
	const toast = useToast();
	const [ data, setData ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ previewing, setPreviewing ] = useState( null );
	const [ testing, setTesting ] = useState( null );
	const [ resetting, setResetting ] = useState( null );
	const [ busy, setBusy ] = useState( '' );

	useEffect( () => {
		api.siteEmails
			.list()
			.then( setData )
			.catch( ( reason ) => setError( api.messageOf( reason ) ) );
	}, [] );

	const put = ( item ) => setData( ( current ) => ( { ...current, items: current.items.map( ( other ) => ( other.key === item.key ? item : other ) ) } ) );

	const toggle = ( item ) => {
		const enabled = ! item.enabled;
		put( { ...item, enabled } );
		api.siteEmails
			.toggle( item.key, enabled )
			.then( ( saved ) => {
				put( saved );
				toast( enabled ? __( 'Your design is now sent', 'smarto-email' ) : __( 'The default email is sent again', 'smarto-email' ) );
			} )
			.catch( ( reason ) => {
				put( item );
				toast( api.messageOf( reason ), { error: true } );
			} );
	};

	const edit = ( item ) => {
		if ( item.email_id ) {
			window.location.href = builderUrl( item.email_id );
			return;
		}
		setBusy( item.key );
		api.siteEmails
			.design( item.key )
			.then( ( saved ) => {
				window.location.href = builderUrl( saved.email_id );
			} )
			.catch( ( reason ) => {
				setBusy( '' );
				toast( api.messageOf( reason ), { error: true } );
			} );
	};

	const reset = () => {
		setBusy( resetting.key );
		api.siteEmails
			.reset( resetting.key )
			.then( ( saved ) => {
				put( saved );
				setResetting( null );
				toast( __( 'Design reset', 'smarto-email' ) );
			} )
			.catch( ( reason ) => toast( api.messageOf( reason ), { error: true } ) )
			.finally( () => setBusy( '' ) );
	};

	const groups = data ? data.groups.map( ( group ) => ( { ...group, items: data.items.filter( ( item ) => item.group === group.key ) } ) ).filter( ( group ) => group.items.length ) : [];
	const on = data ? data.items.filter( ( item ) => item.enabled ).length : 0;

	return (
		<div className="se-page">
			<div className="se-page-inner se-site-emails">
				<header className="se-page-head">
					<div>
						<h1 className="se-display">{ __( 'Site emails', 'smarto-email' ) }</h1>
						<p>{ __( 'The emails your site and its plugins send on their own. Switch one on to send your design in place of the default.', 'smarto-email' ) }</p>
					</div>
					<Button href={ config.urls.brand }>{ __( 'Edit brand', 'smarto-email' ) }</Button>
				</header>

				{ error && <p className="se-loading">{ error }</p> }
				{ ! data && ! error && <p className="se-loading">{ __( 'Loading emails', 'smarto-email' ) }</p> }

				{ data && (
					<p className="se-small se-site-count">
						{
							/* translators: 1: number of emails switched on, 2: number of emails. */
							sprintf( __( '%1$d of %2$d switched on', 'smarto-email' ), on, data.items.length )
						}
					</p>
				) }

				{ groups.map( ( group ) => (
					<section key={ group.key } className="se-site-group">
						<h2 className="se-site-group-title">{ group.label }</h2>
						<div className="se-card">
							{ group.items.map( ( item ) => (
								<div key={ item.key } className={ 'se-site-row' + ( item.enabled ? ' is-on' : '' ) }>
									<button
										type="button"
										className="se-toggle"
										aria-pressed={ item.enabled }
										aria-label={
											/* translators: %s: name of the email. */
											sprintf( __( 'Send your design for: %s', 'smarto-email' ), item.title )
										}
										onClick={ () => toggle( item ) }
									/>
									<div className="se-site-main">
										<div className="se-site-name">
											<strong>{ item.title }</strong>
											{ item.email_id > 0 && <Badge tone="good">{ __( 'Edited', 'smarto-email' ) }</Badge> }
										</div>
										<p className="se-muted">{ item.description }</p>
										{ item.notice && <p className="se-small se-site-notice">{ item.notice }</p> }
										<p className="se-small se-site-meta">
											<span>{ item.recipient }</span>
											<span className="se-mono">{ item.subject }</span>
										</p>
									</div>
									<div className="se-site-actions">
										<Button icon="eye" onClick={ () => setPreviewing( item ) }>
											{ __( 'Preview', 'smarto-email' ) }
										</Button>
										<Button variant="primary" disabled={ busy === item.key } onClick={ () => edit( item ) }>
											{ __( 'Edit design', 'smarto-email' ) }
										</Button>
										<Menu label={ __( 'More actions', 'smarto-email' ) } align="right">
											{ ( close ) => (
												<>
													<MenuItem
														onClick={ () => {
															close();
															setTesting( item );
														} }
													>
														{ __( 'Send a test', 'smarto-email' ) }
													</MenuItem>
													{ item.email_id > 0 && (
														<MenuItem
															danger
															onClick={ () => {
																close();
																setResetting( item );
															} }
														>
															{ __( 'Reset design', 'smarto-email' ) }
														</MenuItem>
													) }
												</>
											) }
										</Menu>
									</div>
								</div>
							) ) }
						</div>
					</section>
				) ) }
			</div>

			{ previewing && <Preview item={ previewing } onClose={ () => setPreviewing( null ) } /> }
			{ testing && <TestDialog item={ testing } onClose={ () => setTesting( null ) } /> }
			{ resetting && (
				<ConfirmDialog
					title={ __( 'Reset this design?', 'smarto-email' ) }
					message={
						/* translators: %s: name of the email. */
						sprintf( __( 'Your changes to "%s" are deleted and the starting design is used again. This cannot be undone.', 'smarto-email' ), resetting.title )
					}
					confirmLabel={ __( 'Reset design', 'smarto-email' ) }
					busy={ busy === resetting.key }
					onConfirm={ reset }
					onClose={ () => setResetting( null ) }
				/>
			) }
		</div>
	);
}
