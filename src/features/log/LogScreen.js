import { useCallback, useEffect, useState } from '@wordpress/element';
import { applyFilters } from '@wordpress/hooks';
import { __, _n, sprintf } from '@wordpress/i18n';
import { Badge, Button, ConfirmDialog, Dialog, Menu, MenuItem, Pager, Segmented, usePerPage, useToast } from '../../design-system';
import * as api from '../../lib/api';
import config from '../../lib/config';
import { download, toCsv } from '../../lib/csv';
import { timeAgo } from '../../lib/format';
import ProNote from '../pro/ProNote';
import './log.css';

const SOURCES = {
	site_email: __( 'WordPress email', 'smarto-email' ),
	woocommerce: __( 'WooCommerce email', 'smarto-email' ),
	wrapped: __( 'Plain email, designed', 'smarto-email' ),
	test: __( 'Test', 'smarto-email' ),
	resend: __( 'Sent again', 'smarto-email' ),
	alert: __( 'Alert', 'smarto-email' ),
	campaign: __( 'Campaign', 'smarto-email' ),
	confirm: __( 'Confirmation', 'smarto-email' ),
	automation: __( 'Automation', 'smarto-email' ),
};

const sourceOf = ( entry ) => SOURCES[ entry.source ] || __( 'Site', 'smarto-email' );
const attachmentNote = ( entry ) => {
	const total = entry.attachments.length;
	const kept = entry.attachments_kept || 0;
	if ( ! entry.has_content ) {
		return '';
	}
	if ( kept >= total ) {
		return __( 'Goes along when you send the email again.', 'smarto-email' );
	}
	if ( ! kept ) {
		return __( 'No longer on the server, so "Send again" sends the email without it.', 'smarto-email' );
	}
	/* translators: 1: number of files still there, 2: number of attachments. */
	return sprintf( __( '%1$d of %2$d are still on the server and go along when you send the email again.', 'smarto-email' ), kept, total );
};
const exactTime = ( iso ) => new Date( iso ).toLocaleString();
const withBase = ( html ) => ( /<head[^>]*>/i.test( html ) ? html.replace( /<head[^>]*>/i, ( head ) => head + '<base target="_blank">' ) : '<base target="_blank">' + html );

function Status( { entry } ) {
	return entry.status === 'failed' ? <Badge tone="bad">{ __( 'Failed', 'smarto-email' ) }</Badge> : <Badge tone="good">{ __( 'Sent', 'smarto-email' ) }</Badge>;
}

function Detail( { id, onClose, onResend, busy } ) {
	const [ entry, setEntry ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ view, setView ] = useState( 'email' );

	useEffect( () => {
		let live = true;
		api.log
			.get( id )
			.then( ( data ) => live && setEntry( data ) )
			.catch( ( reason ) => live && setError( api.messageOf( reason ) ) );
		return () => {
			live = false;
		};
	}, [ id ] );

	// An add-on shows more about the email here, such as its opens and clicks.
	const Extra = applyFilters( 'smartoEmail.logEntryDetail', null );

	const views = [ { value: 'email', label: __( 'Email', 'smarto-email' ) } ];
	if ( entry && entry.is_html && entry.text ) {
		views.push( { value: 'text', label: __( 'Plain text', 'smarto-email' ) } );
	}
	views.push( { value: 'headers', label: __( 'Headers', 'smarto-email' ) } );

	let body = <div className="se-loading">{ __( 'Loading the email', 'smarto-email' ) }</div>;
	if ( error ) {
		body = <div className="se-empty">{ error }</div>;
	} else if ( entry && view === 'headers' ) {
		body = <pre className="se-preview-text">{ entry.headers || __( 'This email has no extra headers.', 'smarto-email' ) }</pre>;
	} else if ( entry && ! entry.has_content ) {
		body = (
			<div className="se-empty se-log-nocontent">
				<h3 className="se-title">{ __( 'The content was not kept', 'smarto-email' ) }</h3>
				<p>{ __( 'The log keeps who, what subject and the result. To also see and send again the emails from now on, switch on "Keep the content of emails" in Settings.', 'smarto-email' ) }</p>
				<Button href={ config.urls.settings }>{ __( 'Open Settings', 'smarto-email' ) }</Button>
			</div>
		);
	} else if ( entry && view === 'text' ) {
		body = <pre className="se-preview-text">{ entry.text }</pre>;
	} else if ( entry && ! entry.is_html ) {
		body = <pre className="se-preview-text">{ entry.body }</pre>;
	} else if ( entry ) {
		body = (
			<div className="se-preview-stage">
				<iframe className="se-preview-frame" title={ __( 'Email content', 'smarto-email' ) } sandbox="allow-popups allow-popups-to-escape-sandbox" srcDoc={ withBase( entry.body ) } />
			</div>
		);
	}

	return (
		<Dialog
			wide
			title={ entry ? entry.subject || __( '(no subject)', 'smarto-email' ) : __( 'Email', 'smarto-email' ) }
			onClose={ onClose }
			actions={ entry && <Segmented label={ __( 'View', 'smarto-email' ) } options={ views } value={ view } onChange={ setView } /> }
			footer={
				entry &&
				entry.has_content && (
					<Button variant="primary" icon="send" disabled={ busy } onClick={ () => onResend( entry ) }>
						{ __( 'Send again', 'smarto-email' ) }
					</Button>
				)
			}
		>
			{ entry && (
				<dl className="se-log-meta">
					<div>
						<dt>{ __( 'Result', 'smarto-email' ) }</dt>
						<dd>
							<Status entry={ entry } />
						</dd>
					</div>
					<div>
						<dt>{ __( 'To', 'smarto-email' ) }</dt>
						<dd>{ entry.to }</dd>
					</div>
					{ entry.from && (
						<div>
							<dt>{ __( 'From', 'smarto-email' ) }</dt>
							<dd>{ entry.from }</dd>
						</div>
					) }
					<div>
						<dt>{ __( 'Time', 'smarto-email' ) }</dt>
						<dd>{ exactTime( entry.created ) }</dd>
					</div>
					<div>
						<dt>{ __( 'Source', 'smarto-email' ) }</dt>
						<dd>{ sourceOf( entry ) }</dd>
					</div>
					{ entry.attachments.length > 0 && (
						<div>
							<dt>{ __( 'Attachments', 'smarto-email' ) }</dt>
							<dd>
								{ entry.attachments.join( ', ' ) }
								{ attachmentNote( entry ) && <span className="se-log-sub">{ attachmentNote( entry ) }</span> }
							</dd>
						</div>
					) }
					{ entry.error && (
						<div className="is-wide">
							<dt>{ __( 'Reason', 'smarto-email' ) }</dt>
							<dd className="se-log-error">{ entry.error }</dd>
						</div>
					) }
				</dl>
			) }
			{ entry && Extra && <Extra entry={ entry } view={ view } /> }
			{ entry && ! Extra && entry.tracked && view === 'email' && <ProNote>{ __( 'See when this email was opened and which links were clicked.', 'smarto-email' ) }</ProNote> }
			{ body }
		</Dialog>
	);
}

export default function LogScreen() {
	const toast = useToast();
	const [ data, setData ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ status, setStatus ] = useState( '' );
	const [ search, setSearch ] = useState( '' );
	const [ query, setQuery ] = useState( '' );
	const [ page, setPage ] = useState( 1 );
	const [ perPage, setPerPage ] = usePerPage( 'log', 20 );
	const [ viewing, setViewing ] = useState( 0 );
	const [ removing, setRemoving ] = useState( null );
	const [ clearing, setClearing ] = useState( false );
	const [ busy, setBusy ] = useState( false );

	useEffect( () => {
		const timer = setTimeout( () => {
			setQuery( search.trim() );
			setPage( 1 );
		}, 300 );
		return () => clearTimeout( timer );
	}, [ search ] );

	const load = useCallback( () => {
		api.log
			.list( { status, search: query, page, perPage } )
			.then( ( result ) => {
				setData( result );
				setError( '' );
			} )
			.catch( ( reason ) => setError( api.messageOf( reason ) ) );
	}, [ status, query, page, perPage ] );

	useEffect( load, [ load ] );

	const run = ( request, message, after ) => {
		setBusy( true );
		request
			.then( ( result ) => {
				toast( typeof message === 'function' ? message( result ) : message );
				if ( after ) {
					after();
				}
				load();
			} )
			.catch( ( reason ) => {
				toast( api.messageOf( reason ), { error: true } );
				load();
			} )
			.finally( () => setBusy( false ) );
	};

	const resend = ( entry ) =>
		run( api.log.resend( entry.id ), ( result ) =>
			result && result.missing
				? sprintf(
						/* translators: 1: recipient addresses, 2: number of attachments. */
						_n( 'Sent again to %1$s, without %2$d attachment that is no longer on the server', 'Sent again to %1$s, without %2$d attachments that are no longer on the server', result.missing, 'smarto-email' ),
						entry.to,
						result.missing
				  )
				: /* translators: %s: recipient addresses. */
				  sprintf( __( 'Sent again to %s', 'smarto-email' ), entry.to )
		);

	const exportLog = () => {
		setBusy( true );
		api.log
			.exportAll( { status, search: query } )
			.then( ( result ) => {
				// An add-on adds its own columns to the file here: { label, value( entry ) }.
				const extra = applyFilters( 'smartoEmail.logCsvColumns', [] );
				const rows = result.items.map( ( entry ) => [
					entry.created,
					entry.status === 'failed' ? __( 'Failed', 'smarto-email' ) : __( 'Sent', 'smarto-email' ),
					entry.to,
					entry.subject,
					entry.from,
					sourceOf( entry ),
					entry.error,
					entry.attachments.join( ', ' ),
					...extra.map( ( column ) => column.value( entry ) ),
				] );
				rows.unshift( [
					__( 'Time (UTC)', 'smarto-email' ),
					__( 'Result', 'smarto-email' ),
					__( 'To', 'smarto-email' ),
					__( 'Subject', 'smarto-email' ),
					__( 'From', 'smarto-email' ),
					__( 'Source', 'smarto-email' ),
					__( 'Reason', 'smarto-email' ),
					__( 'Attachments', 'smarto-email' ),
					...extra.map( ( column ) => column.label ),
				] );
				download( 'email-log-' + new Date().toISOString().slice( 0, 10 ) + '.csv', toCsv( rows ) );
				toast(
					result.items.length >= result.limit
						? /* translators: %d: number of log entries. */
						  sprintf( __( 'Downloaded the newest %d entries', 'smarto-email' ), result.items.length )
						: /* translators: %d: number of log entries. */
						  sprintf( _n( 'Downloaded %d entry', 'Downloaded %d entries', result.items.length, 'smarto-email' ), result.items.length )
				);
			} )
			.catch( ( reason ) => toast( api.messageOf( reason ), { error: true } ) )
			.finally( () => setBusy( false ) );
	};

	const counts = data ? data.counts : { all: 0, sent: 0, failed: 0 };
	const filters = [
		{ value: '', label: __( 'All', 'smarto-email' ) + ' ' + counts.all },
		{ value: 'sent', label: __( 'Sent', 'smarto-email' ) + ' ' + counts.sent },
		{ value: 'failed', label: __( 'Failed', 'smarto-email' ) + ' ' + counts.failed },
	];
	const items = data ? data.items : [];
	// An add-on adds columns to the table here: { key, label, cell( entry ) }.
	const columns = data ? applyFilters( 'smartoEmail.logColumns', [], data ) : [];
	const isEmpty = data && counts.all === 0;

	return (
		<div className="se-page">
			<div className="se-page-inner">
				<header className="se-page-head">
					<div>
						<h1 className="se-display">{ __( 'Email log', 'smarto-email' ) }</h1>
						<p>{ __( 'Every email this site sends, and whether it went out.', 'smarto-email' ) }</p>
					</div>
					{ data && counts.all > 0 && (
						<div className="se-log-actions">
							<Button icon="down" disabled={ busy || ! data.total } onClick={ exportLog }>
								{ __( 'Download as CSV', 'smarto-email' ) }
							</Button>
							<Button onClick={ () => setClearing( true ) }>{ __( 'Delete all entries', 'smarto-email' ) }</Button>
						</div>
					) }
				</header>

				{ data && ! data.enabled && (
					<div className="se-card se-log-notice">
						<p>
							<strong>{ __( 'The log is switched off.', 'smarto-email' ) }</strong> { __( 'New emails are not written down until you switch it on in Settings.', 'smarto-email' ) }
						</p>
						<Button href={ config.urls.settings }>{ __( 'Open Settings', 'smarto-email' ) }</Button>
					</div>
				) }

				{ ! isEmpty && (
					<div className="se-bar">
						<Segmented
							label={ __( 'Result', 'smarto-email' ) }
							options={ filters }
							value={ status }
							onChange={ ( value ) => {
								setStatus( value );
								setPage( 1 );
							} }
						/>
						<input
							className="se-input se-search"
							type="search"
							placeholder={ __( 'Search subject or recipient', 'smarto-email' ) }
							aria-label={ __( 'Search subject or recipient', 'smarto-email' ) }
							value={ search }
							onChange={ ( event ) => setSearch( event.target.value ) }
						/>
						{ data && (
							<span className="se-small se-push">
								{
									/* translators: %d: number of log entries. */
									sprintf( _n( '%d entry', '%d entries', data.total, 'smarto-email' ), data.total )
								}
							</span>
						) }
					</div>
				) }

				<div className="se-card">
					{ error && <p className="se-loading">{ error }</p> }
					{ ! data && ! error && <p className="se-loading">{ __( 'Loading the log', 'smarto-email' ) }</p> }

					{ isEmpty && (
						<div className="se-empty">
							<h2 className="se-title">{ __( 'No emails logged yet', 'smarto-email' ) }</h2>
							<p>
								{ data.enabled
									? __( 'The next email this site sends shows up here: a password reset, a comment notice, an order email or a test.', 'smarto-email' )
									: __( 'Switch the log on in Settings to see what your site sends.', 'smarto-email' ) }
							</p>
						</div>
					) }

					{ data && ! isEmpty && ! items.length && (
						<div className="se-empty">
							<h2 className="se-title">{ __( 'No entry matches', 'smarto-email' ) }</h2>
							<p>{ __( 'Search looks at subjects and recipient addresses. Try a shorter word or another filter.', 'smarto-email' ) }</p>
							<Button
								onClick={ () => {
									setSearch( '' );
									setStatus( '' );
								} }
							>
								{ __( 'Show all entries', 'smarto-email' ) }
							</Button>
						</div>
					) }

					{ items.length > 0 && (
						<table className="se-table se-log-table">
							<thead>
								<tr>
									<th>{ __( 'Result', 'smarto-email' ) }</th>
									<th>{ __( 'Subject', 'smarto-email' ) }</th>
									<th>{ __( 'To', 'smarto-email' ) }</th>
									<th>{ __( 'Source', 'smarto-email' ) }</th>
									{ columns.map( ( column ) => (
										<th key={ column.key }>{ column.label }</th>
									) ) }
									<th>{ __( 'Time', 'smarto-email' ) }</th>
									<th aria-label={ __( 'Actions', 'smarto-email' ) } />
								</tr>
							</thead>
							<tbody>
								{ items.map( ( entry ) => (
									<tr key={ entry.id }>
										<td>
											<Status entry={ entry } />
										</td>
										<td>
											<button type="button" className="se-table-title se-log-open" onClick={ () => setViewing( entry.id ) }>
												{ entry.subject || __( '(no subject)', 'smarto-email' ) }
											</button>
											{ entry.error && <span className="se-log-error">{ entry.error }</span> }
										</td>
										<td className="se-muted se-log-to">{ entry.to }</td>
										<td className="se-muted">{ sourceOf( entry ) }</td>
										{ columns.map( ( column ) => (
											<td key={ column.key } className="se-muted se-log-time">
												{ column.cell( entry ) }
											</td>
										) ) }
										<td className="se-muted se-log-time" title={ exactTime( entry.created ) }>
											{ timeAgo( entry.created ) }
										</td>
										<td className="is-actions">
											<Menu label={ __( 'Actions', 'smarto-email' ) } align="right">
												{ ( close ) => (
													<>
														<MenuItem
															onClick={ () => {
																close();
																setViewing( entry.id );
															} }
														>
															{ __( 'View', 'smarto-email' ) }
														</MenuItem>
														{ entry.has_content && (
															<MenuItem
																onClick={ () => {
																	close();
																	resend( entry );
																} }
															>
																{ __( 'Send again', 'smarto-email' ) }
															</MenuItem>
														) }
														<MenuItem
															danger
															onClick={ () => {
																close();
																setRemoving( entry );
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

			{ viewing > 0 && <Detail id={ viewing } busy={ busy } onClose={ () => setViewing( 0 ) } onResend={ resend } /> }

			{ removing && (
				<ConfirmDialog
					title={ __( 'Delete this entry?', 'smarto-email' ) }
					message={ __( 'Only the log entry is deleted. The email itself was already handled.', 'smarto-email' ) }
					confirmLabel={ __( 'Delete entry', 'smarto-email' ) }
					busy={ busy }
					onClose={ () => setRemoving( null ) }
					onConfirm={ () => run( api.log.remove( removing.id ), __( 'Entry deleted', 'smarto-email' ), () => setRemoving( null ) ) }
				/>
			) }

			{ clearing && (
				<ConfirmDialog
					title={ __( 'Delete all entries?', 'smarto-email' ) }
					message={
						/* translators: %d: number of log entries. */
						sprintf( _n( 'This deletes %d entry of the log. It cannot be undone.', 'This deletes all %d entries of the log. It cannot be undone.', counts.all, 'smarto-email' ), counts.all )
					}
					confirmLabel={ __( 'Delete all entries', 'smarto-email' ) }
					busy={ busy }
					onClose={ () => setClearing( false ) }
					onConfirm={ () =>
						run( api.log.clear(), __( 'All entries deleted', 'smarto-email' ), () => {
							setClearing( false );
							setPage( 1 );
						} )
					}
				/>
			) }
		</div>
	);
}
