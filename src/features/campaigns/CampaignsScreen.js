import { useCallback, useEffect, useState } from '@wordpress/element';
import { applyFilters } from '@wordpress/hooks';
import { __, _n, sprintf } from '@wordpress/i18n';
import { Badge, Button, ConfirmDialog, Dialog, Menu, MenuItem, Pager, SelectField, TextField, usePerPage, useToast } from '../../design-system';
import * as api from '../../lib/api';
import config from '../../lib/config';
import { timeAgo } from '../../lib/format';
import ProNote from '../pro/ProNote';
import ListPicker from '../subscribers/ListPicker';
import './campaigns.css';

const STATUSES = {
	draft: __( 'Draft', 'smarto-email' ),
	scheduled: __( 'Scheduled', 'smarto-email' ),
	sending: __( 'Sending', 'smarto-email' ),
	paused: __( 'Paused', 'smarto-email' ),
	sent: __( 'Sent', 'smarto-email' ),
};
const TONES = { scheduled: 'warn', sending: 'warn', paused: 'bad', sent: 'good' };
const REFRESH = 5000;

const when = ( iso ) => ( iso ? new Date( iso ).toLocaleString( undefined, { dateStyle: 'medium', timeStyle: 'short' } ) : '' );

const people = ( count ) =>
	/* translators: %d: number of people. */
	sprintf( _n( '%d person', '%d people', count, 'smarto-email' ), count );

const share = ( part, whole ) => ( whole > 0 ? Math.round( ( part / whole ) * 100 ) + '%' : '0%' );

const SITE = config.site || { timezone: 'UTC', offset: 0 };

function siteInput( time ) {
	return new Date( time + SITE.offset * 1000 ).toISOString().slice( 0, 16 );
}

const siteTime = ( text ) => Date.parse( text + ':00Z' ) - SITE.offset * 1000;

async function allEmails() {
	const found = [];
	let page = 1;
	let pages = 1;
	while ( page <= pages ) {
		const part = await api.emails.list( { page, perPage: 100 } );
		pages = part.pages || 1;
		found.push( ...part.items );
		page++;
	}
	return found;
}

function EditDialog( { campaign, lists, segments, onClose, onSaved } ) {
	const toast = useToast();
	const [ draft, setDraft ] = useState( {
		name: campaign.name || '',
		subject: campaign.subject || '',
		email_id: campaign.email_id || 0,
		lists: campaign.lists || [],
		segment_id: campaign.segment_id || 0,
	} );
	const [ emails, setEmails ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	const set = ( key ) => ( value ) => setDraft( { ...draft, [ key ]: value } );

	useEffect( () => {
		allEmails()
			.then( setEmails )
			.catch( () => setEmails( [] ) );
	}, [] );

	const save = () => {
		setBusy( true );
		( campaign.id ? api.campaigns.save( campaign.id, draft ) : api.campaigns.create( draft ) )
			.then( () => {
				toast( campaign.id ? __( 'Campaign saved', 'smarto-email' ) : __( 'Campaign added', 'smarto-email' ) );
				onSaved();
			} )
			.catch( ( err ) => toast( api.messageOf( err ), { error: true } ) )
			.finally( () => setBusy( false ) );
	};

	const options = [ { value: '0', label: emails ? __( 'Choose an email', 'smarto-email' ) : __( 'Loading emails', 'smarto-email' ) } ].concat(
		( emails || [] ).map( ( email ) => ( { value: String( email.id ), label: email.title || __( '(no name)', 'smarto-email' ) } ) )
	);

	return (
		<Dialog
			title={ campaign.id ? __( 'Edit campaign', 'smarto-email' ) : __( 'New campaign', 'smarto-email' ) }
			onClose={ onClose }
			footer={
				<>
					<Button onClick={ onClose }>{ __( 'Cancel', 'smarto-email' ) }</Button>
					<Button variant="primary" disabled={ busy || ! draft.name.trim() } onClick={ save }>
						{ campaign.id ? __( 'Save campaign', 'smarto-email' ) : __( 'Add campaign', 'smarto-email' ) }
					</Button>
				</>
			}
		>
			<TextField label={ __( 'Name', 'smarto-email' ) } help={ __( 'Only you see this.', 'smarto-email' ) } value={ draft.name } onChange={ set( 'name' ) } />
			<TextField
				label={ __( 'Subject', 'smarto-email' ) }
				help={ __( 'What people see in their inbox. Merge tags such as {{first_name}} work here.', 'smarto-email' ) }
				value={ draft.subject }
				onChange={ set( 'subject' ) }
			/>
			<SelectField
				label={ __( 'Email design', 'smarto-email' ) }
				help={ emails && ! emails.length ? __( 'You have no emails yet. Design one under Emails first.', 'smarto-email' ) : __( 'The design is read when the campaign starts, so later changes to it still count.', 'smarto-email' ) }
				options={ options }
				value={ String( draft.email_id ) }
				onChange={ ( value ) => set( 'email_id' )( Number( value ) ) }
			/>
			<ListPicker
				label={ __( 'Send to', 'smarto-email' ) }
				help={ __( 'With no list chosen, the campaign goes to every subscribed person.', 'smarto-email' ) }
				empty={ __( 'You have no lists, so the campaign goes to every subscribed person.', 'smarto-email' ) }
				lists={ lists }
				value={ draft.lists }
				onChange={ set( 'lists' ) }
			/>
			{ ( segments.length > 0 || draft.segment_id > 0 ) && (
				<SelectField
					label={ __( 'Segment', 'smarto-email' ) }
					help={ __( 'With a segment, only the people who fit its rules when the campaign starts get the email.', 'smarto-email' ) }
					options={ [ { value: '0', label: __( 'No segment', 'smarto-email' ) } ].concat(
						segments.map( ( item ) => ( {
							value: String( item.id ),
							/* translators: 1: name of the segment, 2: number of people in it. */
							label: sprintf( __( '%1$s (%2$s subscribed)', 'smarto-email' ), item.name, item.count.toLocaleString() ),
						} ) )
					) }
					value={ String( draft.segment_id ) }
					onChange={ ( value ) => set( 'segment_id' )( Number( value ) ) }
				/>
			) }
		</Dialog>
	);
}

function TestDialog( { campaign, onClose } ) {
	const toast = useToast();
	const [ to, setTo ] = useState( config.userEmail || '' );
	const [ busy, setBusy ] = useState( false );

	const send = () => {
		setBusy( true );
		api.campaigns
			.test( campaign.id, to )
			.then( ( result ) => {
				/* translators: %s: email address. */
				toast( sprintf( __( 'Test sent to %s', 'smarto-email' ), result.to ) );
				onClose();
			} )
			.catch( ( err ) => toast( api.messageOf( err ), { error: true } ) )
			.finally( () => setBusy( false ) );
	};

	return (
		<Dialog
			title={ __( 'Send a test', 'smarto-email' ) }
			onClose={ onClose }
			footer={
				<>
					<Button onClick={ onClose }>{ __( 'Cancel', 'smarto-email' ) }</Button>
					<Button variant="primary" icon="send" disabled={ busy || ! to.trim() } onClick={ send }>
						{ __( 'Send test', 'smarto-email' ) }
					</Button>
				</>
			}
		>
			<TextField
				type="email"
				label={ __( 'Send the test to', 'smarto-email' ) }
				help={ __( 'The test goes to this address only and does not count in the report.', 'smarto-email' ) }
				value={ to }
				onChange={ setTo }
			/>
		</Dialog>
	);
}

function ScheduleDialog( { campaign, onClose, onDone } ) {
	const toast = useToast();
	const [ at, setAt ] = useState( siteInput( Date.now() + 3600000 ) );
	const [ busy, setBusy ] = useState( false );
	const time = at ? siteTime( at ) : NaN;
	const valid = ! Number.isNaN( time ) && time > Date.now() + 60000;

	const schedule = () => {
		setBusy( true );
		api.campaigns
			.send( campaign.id, at )
			.then( () => {
				toast( __( 'Campaign scheduled', 'smarto-email' ) );
				onDone();
			} )
			.catch( ( err ) => toast( api.messageOf( err ), { error: true } ) )
			.finally( () => setBusy( false ) );
	};

	return (
		<Dialog
			title={ __( 'Schedule campaign', 'smarto-email' ) }
			onClose={ onClose }
			footer={
				<>
					<Button onClick={ onClose }>{ __( 'Cancel', 'smarto-email' ) }</Button>
					<Button variant="primary" disabled={ busy || ! valid } onClick={ schedule }>
						{ __( 'Schedule', 'smarto-email' ) }
					</Button>
				</>
			}
		>
			<TextField
				type="datetime-local"
				label={ __( 'Start sending at', 'smarto-email' ) }
				help={ sprintf(
					/* translators: %s: name of the time zone of the site, for example Europe/Berlin. */
					__( 'In the time of your site (%s). People who subscribe before then get it too.', 'smarto-email' ),
					SITE.timezone
				) }
				min={ siteInput( Date.now() ) }
				value={ at }
				onChange={ setAt }
			/>
		</Dialog>
	);
}

function Tile( { label, value, note } ) {
	return (
		<div className="se-camp-tile">
			<dt>{ label }</dt>
			<dd className="se-mono">{ value }</dd>
			{ note && <span className="se-small">{ note }</span> }
		</div>
	);
}

function ReportDialog( { id, tracking, onClose } ) {
	const [ campaign, setCampaign ] = useState( null );
	const [ error, setError ] = useState( '' );

	useEffect( () => {
		api.campaigns
			.get( id )
			.then( setCampaign )
			.catch( ( err ) => setError( api.messageOf( err ) ) );
	}, [ id ] );

	const stats = campaign ? campaign.stats : null;
	// An add-on shows more of the report here, such as the clicks of each link.
	const Extra = applyFilters( 'smartoEmail.campaignReport', null );

	return (
		<Dialog
			wide
			title={ campaign ? campaign.name : __( 'Report', 'smarto-email' ) }
			onClose={ onClose }
			footer={ <Button onClick={ onClose }>{ __( 'Close', 'smarto-email' ) }</Button> }
		>
			{ error && <p className="se-loading">{ error }</p> }
			{ ! campaign && ! error && <p className="se-loading">{ __( 'Loading report', 'smarto-email' ) }</p> }
			{ campaign && (
				<div className="se-camp-report">
					<dl className="se-log-meta">
						<div>
							<dt>{ __( 'Subject', 'smarto-email' ) }</dt>
							<dd>{ campaign.subject }</dd>
						</div>
						<div>
							<dt>{ __( 'Started', 'smarto-email' ) }</dt>
							<dd>{ when( campaign.started ) || __( 'Not yet', 'smarto-email' ) }</dd>
						</div>
						<div>
							<dt>{ __( 'Finished', 'smarto-email' ) }</dt>
							<dd>{ when( campaign.finished ) || __( 'Not yet', 'smarto-email' ) }</dd>
						</div>
					</dl>

					<dl className="se-camp-tiles">
						<Tile label={ __( 'Sent', 'smarto-email' ) } value={ stats.sent } note={ sprintf( /* translators: %d: number of emails. */ __( 'of %d', 'smarto-email' ), stats.total ) } />
						<Tile label={ __( 'Failed', 'smarto-email' ) } value={ stats.failed } />
						<Tile label={ __( 'Opened', 'smarto-email' ) } value={ stats.opened } note={ share( stats.opened, stats.sent ) } />
						<Tile label={ __( 'Clicked', 'smarto-email' ) } value={ stats.clicked } note={ share( stats.clicked, stats.sent ) } />
						<Tile label={ __( 'Unsubscribed', 'smarto-email' ) } value={ campaign.unsubscribes } note={ share( campaign.unsubscribes, stats.sent ) } />
					</dl>

					{ stats.skipped > 0 && (
						<p className="se-small">
							{ sprintf(
								/* translators: %s: number of people. */
								__( '%s left out because they unsubscribed or were deleted before their turn.', 'smarto-email' ),
								people( stats.skipped )
							) }
						</p>
					) }

					{ ! tracking.opens && ! tracking.clicks && (
						<p className="se-camp-note">
							{ __( 'Opens and clicks are not counted right now. Turn on the email log and tracking in Settings before you send to see them here.', 'smarto-email' ) }{ ' ' }
							<a href={ config.urls.settings }>{ __( 'Open Settings', 'smarto-email' ) }</a>
						</p>
					) }
					{ ( tracking.opens || tracking.clicks ) && (
						<p className="se-small">{ __( 'Opens are an estimate. Some mail apps hide them and others open every email on their own.', 'smarto-email' ) }</p>
					) }

					{ Extra && <Extra campaign={ campaign } /> }
					{ ! Extra && <ProNote>{ __( 'See the clicks of each link in this campaign.', 'smarto-email' ) }</ProNote> }

					{ campaign.failures.length > 0 && (
						<>
							<h3 className="se-title">{ __( 'Failed', 'smarto-email' ) }</h3>
							<table className="se-table">
								<thead>
									<tr>
										<th>{ __( 'Address', 'smarto-email' ) }</th>
										<th>{ __( 'What went wrong', 'smarto-email' ) }</th>
									</tr>
								</thead>
								<tbody>
									{ campaign.failures.map( ( failure, index ) => (
										<tr key={ index }>
											<td>{ failure.email }</td>
											<td className="se-muted">{ failure.error || __( 'The site could not send it.', 'smarto-email' ) }</td>
										</tr>
									) ) }
								</tbody>
							</table>
							{ stats.failed > campaign.failures.length && (
								<p className="se-small">
									{
										/* translators: %d: number of failed emails shown. */
										sprintf( __( 'The first %d are shown. The email log has them all.', 'smarto-email' ), campaign.failures.length )
									}
								</p>
							) }
						</>
					) }
				</div>
			) }
		</Dialog>
	);
}

function Progress( { campaign } ) {
	const { stats } = campaign;
	if ( campaign.status === 'draft' || campaign.status === 'scheduled' ) {
		return (
			<span className="se-muted">
				{ people( campaign.audience ) }
				{ campaign.segment_name && <span className="se-small se-camp-sub">{ campaign.segment_name }</span> }
			</span>
		);
	}
	const done = stats.sent + stats.failed + stats.skipped;
	return (
		<div className="se-camp-progress">
			<span className="se-mono">
				{ stats.sent } / { stats.total }
			</span>
			{ campaign.status !== 'sent' && (
				<span className="se-camp-bar" role="progressbar" aria-valuemin={ 0 } aria-valuemax={ stats.total } aria-valuenow={ done } aria-label={ __( 'Sending progress', 'smarto-email' ) }>
					<span style={ { width: share( done, stats.total ) } } />
				</span>
			) }
			{ stats.failed > 0 && (
				<span className="se-log-error">
					{
						/* translators: %d: number of emails. */
						sprintf( __( '%d failed', 'smarto-email' ), stats.failed )
					}
				</span>
			) }
		</div>
	);
}

export default function CampaignsScreen() {
	const toast = useToast();
	const [ data, setData ] = useState( null );
	const [ page, setPage ] = useState( 1 );
	const [ perPage, setPerPage ] = usePerPage( 'campaigns', 20 );
	const [ error, setError ] = useState( '' );
	const [ lists, setLists ] = useState( [] );
	const [ segments, setSegments ] = useState( [] );
	const [ tracking, setTracking ] = useState( { opens: true, clicks: true } );
	const [ dialog, setDialog ] = useState( null );
	const [ busy, setBusy ] = useState( false );

	const load = useCallback( () => {
		api.campaigns
			.list( { page, perPage } )
			.then( ( result ) => {
				setData( result );
				setError( '' );
			} )
			.catch( ( err ) => setError( api.messageOf( err ) ) );
	}, [ page, perPage ] );

	useEffect( load, [ load ] );

	useEffect( () => {
		api.lists
			.list()
			.then( ( result ) => setLists( result.items ) )
			.catch( () => {} );
		api.segments
			.list()
			.then( ( result ) => setSegments( result.items ) )
			.catch( () => {} );
		api.settings
			.get()
			.then( ( values ) => setTracking( { opens: !! values.log_enabled && !! values.track_opens, clicks: !! values.log_enabled && !! values.track_clicks } ) )
			.catch( () => {} );
	}, [] );

	const items = data ? data.items : null;
	const sending = !! items && items.some( ( item ) => item.status === 'sending' );
	useEffect( () => {
		if ( ! sending ) {
			return undefined;
		}
		const timer = window.setInterval( load, REFRESH );
		return () => window.clearInterval( timer );
	}, [ sending, load ] );

	const close = () => setDialog( null );
	const open = ( type, campaign ) => setDialog( { type, campaign } );

	const act = ( call, done ) => {
		setBusy( true );
		return call
			.then( () => {
				toast( done );
				close();
				load();
			} )
			.catch( ( err ) => toast( api.messageOf( err ), { error: true } ) )
			.finally( () => setBusy( false ) );
	};

	const ready = ( campaign ) => {
		if ( ! campaign.subject ) {
			return __( 'Add a subject first.', 'smarto-email' );
		}
		if ( ! campaign.email_id || ! campaign.email_name ) {
			return __( 'Choose an email design first.', 'smarto-email' );
		}
		if ( ! campaign.audience ) {
			return campaign.segment_id ? __( 'Nobody who is subscribed fits the lists and the segment of this campaign right now.', 'smarto-email' ) : __( 'Nobody is subscribed on the lists of this campaign yet.', 'smarto-email' );
		}
		return '';
	};

	const start = ( type, campaign ) => {
		const problem = ready( campaign );
		if ( problem ) {
			toast( problem, { error: true } );
			open( 'edit', campaign );
			return;
		}
		open( type, campaign );
	};

	const current = dialog ? dialog.campaign : null;

	return (
		<div className="se-page">
			<div className="se-page-inner">
				<header className="se-page-head">
					<div>
						<h1 className="se-display">{ __( 'Campaigns', 'smarto-email' ) }</h1>
						<p>{ __( 'Send one of your emails to your subscribers, now or at a time you choose.', 'smarto-email' ) }</p>
					</div>
					<Button variant="primary" size="lg" icon="plus" onClick={ () => open( 'edit', {} ) }>
						{ __( 'New campaign', 'smarto-email' ) }
					</Button>
				</header>

				<div className="se-card">
					{ error && <p className="se-loading">{ error }</p> }
					{ ! items && ! error && <p className="se-loading">{ __( 'Loading campaigns', 'smarto-email' ) }</p> }

					{ data && ! data.total && (
						<div className="se-empty">
							<h2 className="se-title">{ __( 'No campaigns yet', 'smarto-email' ) }</h2>
							<p>{ __( 'A campaign sends one of your email designs to your subscribers. Design the email under Emails, then set up the campaign here.', 'smarto-email' ) }</p>
							<Button variant="primary" onClick={ () => open( 'edit', {} ) }>
								{ __( 'New campaign', 'smarto-email' ) }
							</Button>
						</div>
					) }

					{ items && items.length > 0 && (
						<table className="se-table">
							<thead>
								<tr>
									<th>{ __( 'Campaign', 'smarto-email' ) }</th>
									<th>{ __( 'Status', 'smarto-email' ) }</th>
									<th>{ __( 'Sent', 'smarto-email' ) }</th>
									<th className="is-num">{ __( 'Opened', 'smarto-email' ) }</th>
									<th className="is-num">{ __( 'Clicked', 'smarto-email' ) }</th>
									<th aria-label={ __( 'Actions', 'smarto-email' ) } />
								</tr>
							</thead>
							<tbody>
								{ items.map( ( campaign ) => {
									const { status, stats } = campaign;
									const started = status !== 'draft' && status !== 'scheduled';
									return (
										<tr key={ campaign.id }>
											<td>
												<button type="button" className="se-log-open" onClick={ () => open( status === 'draft' ? 'edit' : 'report', campaign ) }>
													{ campaign.name }
												</button>
												<span className="se-small se-camp-sub">{ campaign.subject || __( 'No subject yet', 'smarto-email' ) }</span>
											</td>
											<td>
												<Badge tone={ TONES[ status ] }>{ STATUSES[ status ] || status }</Badge>
												<span className="se-small se-camp-sub">
													{ status === 'scheduled' && ( campaign.scheduled_at || when( campaign.scheduled ) ) }
													{ status === 'sent' && timeAgo( campaign.finished ) }
													{ status === 'draft' && timeAgo( campaign.created ) }
												</span>
											</td>
											<td>
												<Progress campaign={ campaign } />
											</td>
											<td className="is-num se-mono">{ started ? stats.opened : '' }</td>
											<td className="is-num se-mono">{ started ? stats.clicked : '' }</td>
											<td className="is-actions">
												<Menu label={ __( 'Actions', 'smarto-email' ) } align="right">
													{ ( shut ) => {
														const item = ( label, run, danger ) => (
															<MenuItem
																danger={ danger }
																onClick={ () => {
																	shut();
																	run();
																} }
															>
																{ label }
															</MenuItem>
														);
														return (
															<>
																{ status === 'draft' && item( __( 'Edit', 'smarto-email' ), () => open( 'edit', campaign ) ) }
																{ started && item( __( 'See report', 'smarto-email' ), () => open( 'report', campaign ) ) }
																{ item( __( 'Send a test', 'smarto-email' ), () => open( 'test', campaign ) ) }
																{ status === 'draft' && item( __( 'Send now', 'smarto-email' ), () => start( 'send', campaign ) ) }
																{ status === 'draft' && item( __( 'Schedule', 'smarto-email' ), () => start( 'schedule', campaign ) ) }
																{ status === 'scheduled' && item( __( 'Cancel schedule', 'smarto-email' ), () => act( api.campaigns.pause( campaign.id ), __( 'Schedule cancelled. The campaign is a draft again.', 'smarto-email' ) ) ) }
																{ status === 'sending' && item( __( 'Pause', 'smarto-email' ), () => act( api.campaigns.pause( campaign.id ), __( 'Campaign paused', 'smarto-email' ) ) ) }
																{ status === 'paused' && item( __( 'Go on sending', 'smarto-email' ), () => act( api.campaigns.resume( campaign.id ), __( 'Campaign is sending again', 'smarto-email' ) ) ) }
																{ status === 'sent' && stats.failed > 0 && item( __( 'Try failed again', 'smarto-email' ), () => act( api.campaigns.resume( campaign.id ), __( 'Trying the failed emails again', 'smarto-email' ) ) ) }
																{ item( __( 'Duplicate', 'smarto-email' ), () => act( api.campaigns.duplicate( campaign.id ), __( 'Campaign duplicated', 'smarto-email' ) ) ) }
																{ status !== 'sending' && item( __( 'Delete', 'smarto-email' ), () => open( 'delete', campaign ), true ) }
															</>
														);
													} }
												</Menu>
											</td>
										</tr>
									);
								} ) }
							</tbody>
						</table>
					) }
				</div>

				{ data && <Pager page={ page } pages={ data.pages } total={ data.total } perPage={ perPage } onPage={ setPage } onPerPage={ setPerPage } /> }

				{ dialog && dialog.type === 'edit' && (
					<EditDialog
						campaign={ current }
						lists={ lists }
						segments={ segments }
						onClose={ close }
						onSaved={ () => {
							close();
							load();
						} }
					/>
				) }
				{ dialog && dialog.type === 'test' && <TestDialog campaign={ current } onClose={ close } /> }
				{ dialog && dialog.type === 'schedule' && (
					<ScheduleDialog
						campaign={ current }
						onClose={ close }
						onDone={ () => {
							close();
							load();
						} }
					/>
				) }
				{ dialog && dialog.type === 'report' && <ReportDialog id={ current.id } tracking={ tracking } onClose={ close } /> }
				{ dialog && dialog.type === 'send' && (
					<ConfirmDialog
						title={ __( 'Send this campaign now?', 'smarto-email' ) }
						message={ sprintf(
							/* translators: 1: name of the campaign, 2: number of people. */
							__( '"%1$s" goes to %2$s. Sending starts within a minute and cannot be taken back for emails that already left.', 'smarto-email' ),
							current.name,
							people( current.audience )
						) }
						confirmLabel={ __( 'Send now', 'smarto-email' ) }
						busy={ busy }
						onConfirm={ () => act( api.campaigns.send( current.id ), __( 'Campaign is sending', 'smarto-email' ) ) }
						onClose={ close }
					/>
				) }
				{ dialog && dialog.type === 'delete' && (
					<ConfirmDialog
						title={ __( 'Delete this campaign?', 'smarto-email' ) }
						message={
							/* translators: %s: name of the campaign. */
							sprintf( __( '"%s" and its report will be deleted for good. Emails that were already sent stay in the email log.', 'smarto-email' ), current.name )
						}
						confirmLabel={ __( 'Delete campaign', 'smarto-email' ) }
						busy={ busy }
						onConfirm={ () => act( api.campaigns.remove( current.id ), __( 'Campaign deleted', 'smarto-email' ) ) }
						onClose={ close }
					/>
				) }
			</div>
		</div>
	);
}
