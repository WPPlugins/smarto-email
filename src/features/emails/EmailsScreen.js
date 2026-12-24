import { useCallback, useEffect, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import { Button, ConfirmDialog, Menu, MenuItem, Pager, usePerPage, useToast } from '../../design-system';
import * as api from '../../lib/api';
import config, { builderUrl } from '../../lib/config';
import { downloadJson, fileName } from '../../lib/file';
import { kilobytes, timeAgo } from '../../lib/format';
import TemplateDialog from '../templates/TemplateDialog';
import './emails.css';

const percent = ( part, whole ) => Math.min( 100, Math.round( ( 100 * part ) / whole ) );

function results( totals ) {
	if ( ! totals || ! totals.sent ) {
		return '';
	}
	/* translators: %s: number of emails. */
	const parts = [ sprintf( __( '%s sent', 'smarto-email' ), totals.sent.toLocaleString() ) ];
	if ( totals.tracked ) {
		/* translators: %d: percentage of the emails. */
		parts.push( sprintf( __( '%d%% opened', 'smarto-email' ), percent( totals.opened, totals.tracked ) ) );
		/* translators: %d: percentage of the emails. */
		parts.push( sprintf( __( '%d%% clicked', 'smarto-email' ), percent( totals.clicked, totals.tracked ) ) );
	}
	return parts.join( ' \u00b7 ' );
}

export default function EmailsScreen() {
	const toast = useToast();
	const [ search, setSearch ] = useState( '' );
	const [ query, setQuery ] = useState( '' );
	const [ page, setPage ] = useState( 1 );
	const [ perPage, setPerPage ] = usePerPage( 'emails', 50 );
	const [ data, setData ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ removing, setRemoving ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	const [ templating, setTemplating ] = useState( null );

	const load = useCallback( () => {
		api.emails
			.list( { search: query, page, perPage } )
			.then( ( result ) => {
				setData( result );
				setError( '' );
			} )
			.catch( ( err ) => setError( api.messageOf( err ) ) );
	}, [ query, page, perPage ] );

	useEffect( load, [ load ] );

	useEffect( () => {
		const timer = window.setTimeout( () => {
			setQuery( search.trim() );
			setPage( 1 );
		}, 300 );
		return () => window.clearTimeout( timer );
	}, [ search ] );

	const duplicate = ( email ) => {
		api.emails
			.duplicate( email.id )
			.then( () => {
				toast( __( 'Email duplicated', 'smarto-email' ) );
				load();
			} )
			.catch( ( err ) => toast( api.messageOf( err ), { error: true } ) );
	};

	const download = ( email ) => {
		api.templates
			.file( email.id )
			.then( ( file ) => downloadJson( fileName( email.title ) + '.json', file ) )
			.catch( ( err ) => toast( api.messageOf( err ), { error: true } ) );
	};

	const remove = () => {
		setBusy( true );
		api.emails
			.remove( removing.id )
			.then( () => {
				toast( __( 'Email deleted', 'smarto-email' ) );
				setRemoving( null );
				load();
			} )
			.catch( ( err ) => toast( api.messageOf( err ), { error: true } ) )
			.finally( () => setBusy( false ) );
	};

	const items = data ? data.items : [];
	const isEmpty = data && ! items.length && ! query;

	return (
		<div className="se-page">
			<div className="se-page-inner">
				<header className="se-page-head">
					<div>
						<h1 className="se-display">{ __( 'Emails', 'smarto-email' ) }</h1>
						<p>{ __( 'Every email you design is kept here.', 'smarto-email' ) }</p>
					</div>
					<Button variant="primary" size="lg" icon="plus" href={ config.urls.templates }>
						{ __( 'New email', 'smarto-email' ) }
					</Button>
				</header>

				{ ! isEmpty && (
					<div className="se-bar">
						<input
							className="se-input se-search"
							type="search"
							placeholder={ __( 'Search emails', 'smarto-email' ) }
							aria-label={ __( 'Search emails', 'smarto-email' ) }
							value={ search }
							onChange={ ( event ) => setSearch( event.target.value ) }
						/>
						{ data && (
							<span className="se-small se-push">
								{
									/* translators: %d: number of emails. */
									sprintf( _n( '%d email', '%d emails', data.total, 'smarto-email' ), data.total )
								}
							</span>
						) }
					</div>
				) }

				<div className="se-card">
					{ error && <p className="se-loading">{ error }</p> }
					{ ! data && ! error && <p className="se-loading">{ __( 'Loading emails', 'smarto-email' ) }</p> }

					{ isEmpty && (
						<div className="se-empty">
							<h2 className="se-title">{ __( 'No emails yet', 'smarto-email' ) }</h2>
							<p>{ __( 'Start from a template or a blank page. Your design saves as you work.', 'smarto-email' ) }</p>
							<Button variant="primary" size="lg" href={ config.urls.templates }>
								{ __( 'New email', 'smarto-email' ) }
							</Button>
						</div>
					) }

					{ data && ! items.length && query && (
						<div className="se-empty">
							<h2 className="se-title">{ __( 'No email matches that search', 'smarto-email' ) }</h2>
							<p>{ __( 'Search looks at email names. Try a shorter word.', 'smarto-email' ) }</p>
							<Button onClick={ () => setSearch( '' ) }>{ __( 'Clear search', 'smarto-email' ) }</Button>
						</div>
					) }

					{ items.length > 0 && (
						<table className="se-table">
							<thead>
								<tr>
									<th>{ __( 'Name', 'smarto-email' ) }</th>
									<th>{ __( 'Subject', 'smarto-email' ) }</th>
									<th>{ __( 'Results', 'smarto-email' ) }</th>
									<th>{ __( 'Edited', 'smarto-email' ) }</th>
									<th className="is-num">{ __( 'Size', 'smarto-email' ) }</th>
									<th aria-label={ __( 'Actions', 'smarto-email' ) } />
								</tr>
							</thead>
							<tbody>
								{ items.map( ( email ) => (
									<tr key={ email.id }>
										<td>
											<a className="se-table-title" href={ builderUrl( email.id ) }>
												{ email.title || __( '(no name)', 'smarto-email' ) }
											</a>
										</td>
										<td className="se-muted">{ email.subject || __( 'No subject yet', 'smarto-email' ) }</td>
										<td className="se-muted">{ results( email.totals ) || __( 'Not sent yet', 'smarto-email' ) }</td>
										<td className="se-muted">{ timeAgo( email.modified ) }</td>
										<td className="is-num se-mono">{ kilobytes( email.size ) } KB</td>
										<td className="is-actions">
											<Menu label={ __( 'Actions', 'smarto-email' ) } align="right">
												{ ( close ) => (
													<>
														<MenuItem onClick={ () => ( window.location.href = builderUrl( email.id ) ) }>
															{ __( 'Edit', 'smarto-email' ) }
														</MenuItem>
														<MenuItem
															onClick={ () => {
																close();
																duplicate( email );
															} }
														>
															{ __( 'Duplicate', 'smarto-email' ) }
														</MenuItem>
														<MenuItem
															onClick={ () => {
																close();
																setTemplating( email );
															} }
														>
															{ __( 'Save as template', 'smarto-email' ) }
														</MenuItem>
														<MenuItem
															onClick={ () => {
																close();
																download( email );
															} }
														>
															{ __( 'Download as a file', 'smarto-email' ) }
														</MenuItem>
														<MenuItem
															danger
															onClick={ () => {
																close();
																setRemoving( email );
															} }
														>
															{ __( 'Delete', 'smarto-email' ) }
														</MenuItem>
													</>
												) }
											</Menu>
										</td>
									</tr>
								) ) }
							</tbody>
						</table>
					) }
				</div>

				{ data && <Pager page={ page } pages={ data.pages } total={ data.total } perPage={ perPage } onPage={ setPage } onPerPage={ setPerPage } /> }
			</div>

			{ removing && (
				<ConfirmDialog
					title={ __( 'Delete this email?', 'smarto-email' ) }
					message={
						/* translators: %s: name of the email. */
						sprintf( __( '"%s" will be deleted for good. This cannot be undone.', 'smarto-email' ), removing.title )
					}
					confirmLabel={ __( 'Delete email', 'smarto-email' ) }
					busy={ busy }
					onConfirm={ remove }
					onClose={ () => setRemoving( null ) }
				/>
			) }

			{ templating && <TemplateDialog emailId={ templating.id } title={ templating.title } onClose={ () => setTemplating( null ) } /> }
		</div>
	);
}
