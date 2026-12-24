import { useCallback, useEffect, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import { Badge, Button, ConfirmDialog, Dialog, Menu, MenuItem, Pager, Segmented, SelectField, TextField, usePerPage, useToast } from '../../design-system';
import * as api from '../../lib/api';
import { download, peopleFromCsv, toCsv } from '../../lib/csv';
import { timeAgo } from '../../lib/format';
import ListPicker from './ListPicker';
import Segments from './Segments';
import SignupForm from './SignupForm';
import SubscriberFields from './SubscriberFields';
import './subscribers.css';

const STATUSES = {
	subscribed: __( 'Subscribed', 'smarto-email' ),
	pending: __( 'Not confirmed', 'smarto-email' ),
	unsubscribed: __( 'Unsubscribed', 'smarto-email' ),
};
const TONES = { subscribed: 'good', pending: 'warn' };
const CHUNK = 500;

const nameOf = ( person ) => [ person.first_name, person.last_name ].filter( Boolean ).join( ' ' );

function PersonDialog( { person, lists, fields, onClose, onSaved } ) {
	const toast = useToast();
	const [ draft, setDraft ] = useState( {
		email: person.email || '',
		first_name: person.first_name || '',
		last_name: person.last_name || '',
		status: person.status || 'subscribed',
		lists: person.lists || [],
		fields: { ...( person.fields || {} ) },
	} );
	const [ busy, setBusy ] = useState( false );
	const set = ( key ) => ( value ) => setDraft( { ...draft, [ key ]: value } );
	const setField = ( key ) => ( value ) => setDraft( { ...draft, fields: { ...draft.fields, [ key ]: value } } );

	const save = () => {
		setBusy( true );
		( person.id ? api.subscribers.save( person.id, draft ) : api.subscribers.create( draft ) )
			.then( () => {
				toast( person.id ? __( 'Subscriber saved', 'smarto-email' ) : __( 'Subscriber added', 'smarto-email' ) );
				onSaved();
			} )
			.catch( ( err ) => toast( api.messageOf( err ), { error: true } ) )
			.finally( () => setBusy( false ) );
	};

	return (
		<Dialog
			title={ person.id ? __( 'Edit subscriber', 'smarto-email' ) : __( 'Add a subscriber', 'smarto-email' ) }
			onClose={ onClose }
			footer={
				<>
					<Button onClick={ onClose }>{ __( 'Cancel', 'smarto-email' ) }</Button>
					<Button variant="primary" disabled={ busy || ! draft.email.trim() } onClick={ save }>
						{ person.id ? __( 'Save subscriber', 'smarto-email' ) : __( 'Add subscriber', 'smarto-email' ) }
					</Button>
				</>
			}
		>
			<TextField type="email" label={ __( 'Email address', 'smarto-email' ) } value={ draft.email } onChange={ set( 'email' ) } />
			<div className="se-subs-pair">
				<TextField label={ __( 'First name', 'smarto-email' ) } value={ draft.first_name } onChange={ set( 'first_name' ) } />
				<TextField label={ __( 'Last name', 'smarto-email' ) } value={ draft.last_name } onChange={ set( 'last_name' ) } />
			</div>
			{ person.id ? (
				<SelectField
					label={ __( 'Status', 'smarto-email' ) }
					options={ Object.keys( STATUSES ).map( ( value ) => ( { value, label: STATUSES[ value ] } ) ) }
					value={ draft.status }
					onChange={ set( 'status' ) }
				/>
			) : (
				<p className="se-small se-subs-note">{ __( 'People you add here are subscribed right away, without a confirmation email. Only add people who agreed to get your emails.', 'smarto-email' ) }</p>
			) }
			{ fields.length > 0 && (
				<div className="se-subs-pair">
					{ fields.map( ( field ) => (
						<TextField
							key={ field.key }
							type={ field.type }
							step={ field.type === 'number' ? 'any' : undefined }
							label={ field.label }
							value={ draft.fields[ field.key ] || '' }
							onChange={ setField( field.key ) }
						/>
					) ) }
				</div>
			) }
			<ListPicker label={ __( 'Lists', 'smarto-email' ) } lists={ lists } value={ draft.lists } onChange={ set( 'lists' ) } />
		</Dialog>
	);
}

function ImportDialog( { lists, fields, onClose, onDone } ) {
	const toast = useToast();
	const [ text, setText ] = useState( '' );
	const [ chosen, setChosen ] = useState( [] );
	const [ progress, setProgress ] = useState( null );
	const [ result, setResult ] = useState( null );
	const people = text.trim() ? peopleFromCsv( text, fields ) : [];

	const read = ( event ) => {
		const file = event.target.files && event.target.files[ 0 ];
		if ( ! file ) {
			return;
		}
		const reader = new window.FileReader();
		reader.onload = () => setText( String( reader.result || '' ) );
		reader.readAsText( file );
	};

	const run = async () => {
		const total = { added: 0, updated: 0, skipped: 0, invalid: 0 };
		try {
			for ( let start = 0; start < people.length; start += CHUNK ) {
				setProgress( start );
				const part = await api.subscribers.import( people.slice( start, start + CHUNK ), chosen );
				Object.keys( total ).forEach( ( key ) => ( total[ key ] += part[ key ] || 0 ) );
			}
			setResult( total );
			onDone();
		} catch ( err ) {
			toast( api.messageOf( err ), { error: true } );
		}
		setProgress( null );
	};

	if ( result ) {
		return (
			<Dialog title={ __( 'Import finished', 'smarto-email' ) } onClose={ onClose } footer={ <Button variant="primary" onClick={ onClose }>{ __( 'Done', 'smarto-email' ) }</Button> }>
				<dl className="se-subs-result">
					<div>
						<dt>{ __( 'Added', 'smarto-email' ) }</dt>
						<dd className="se-mono">{ result.added }</dd>
					</div>
					<div>
						<dt>{ __( 'Already there, updated', 'smarto-email' ) }</dt>
						<dd className="se-mono">{ result.updated }</dd>
					</div>
					<div>
						<dt>{ __( 'Unsubscribed before, left alone', 'smarto-email' ) }</dt>
						<dd className="se-mono">{ result.skipped }</dd>
					</div>
					<div>
						<dt>{ __( 'Not a valid address', 'smarto-email' ) }</dt>
						<dd className="se-mono">{ result.invalid }</dd>
					</div>
				</dl>
			</Dialog>
		);
	}

	return (
		<Dialog
			title={ __( 'Import subscribers', 'smarto-email' ) }
			onClose={ onClose }
			footer={
				<>
					<Button onClick={ onClose }>{ __( 'Cancel', 'smarto-email' ) }</Button>
					<Button variant="primary" disabled={ ! people.length || progress !== null } onClick={ run }>
						{ progress !== null
							? /* translators: 1: number of people done, 2: number of people in total. */
							  sprintf( __( 'Importing %1$d of %2$d', 'smarto-email' ), progress, people.length )
							: /* translators: %d: number of people. */
							  sprintf( _n( 'Import %d person', 'Import %d people', people.length, 'smarto-email' ), people.length ) }
					</Button>
				</>
			}
		>
			<p className="se-small se-subs-note">{ __( 'Choose a CSV file or paste addresses, one per line. A file may have the columns email, first name and last name. Only import people who agreed to get your emails. Anyone who unsubscribed before stays unsubscribed.', 'smarto-email' ) }</p>
			{ fields.length > 0 && (
				<p className="se-small se-subs-note">
					{ sprintf(
						/* translators: %s: names of fields, comma separated. */
						__( 'A file may also have a column for each of your fields: %s. For people who are already there, only empty fields are filled.', 'smarto-email' ),
						fields.map( ( field ) => field.label ).join( ', ' )
					) }
				</p>
			) }
			<input className="se-subs-file" type="file" accept=".csv,.txt,text/csv,text/plain" aria-label={ __( 'CSV file', 'smarto-email' ) } onChange={ read } />
			<TextField multiline rows={ 6 } label={ __( 'Addresses', 'smarto-email' ) } value={ text } onChange={ setText } placeholder={ 'email,first name,last name\ndana@example.com,Dana,Ross' } />
			<ListPicker label={ __( 'Add them to', 'smarto-email' ) } lists={ lists } value={ chosen } onChange={ setChosen } />
		</Dialog>
	);
}

function People( { lists, segments, fields, reloadLists } ) {
	const toast = useToast();
	const [ search, setSearch ] = useState( '' );
	const [ query, setQuery ] = useState( '' );
	const [ status, setStatus ] = useState( '' );
	const [ list, setList ] = useState( 0 );
	const [ segment, setSegment ] = useState( 0 );
	const [ page, setPage ] = useState( 1 );
	const [ perPage, setPerPage ] = usePerPage( 'subscribers', 20 );
	const [ data, setData ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ editing, setEditing ] = useState( null );
	const [ importing, setImporting ] = useState( false );
	const [ removing, setRemoving ] = useState( null );
	const [ busy, setBusy ] = useState( false );

	const load = useCallback( () => {
		api.subscribers
			.list( { status, list, segment, search: query, page, per_page: perPage } )
			.then( ( result ) => {
				setData( result );
				setError( '' );
			} )
			.catch( ( err ) => setError( api.messageOf( err ) ) );
	}, [ status, list, segment, query, page, perPage ] );

	useEffect( load, [ load ] );

	useEffect( () => {
		const timer = window.setTimeout( () => {
			setQuery( search.trim() );
			setPage( 1 );
		}, 300 );
		return () => window.clearTimeout( timer );
	}, [ search ] );

	const refresh = () => {
		load();
		reloadLists();
	};

	const setStatusOf = ( person, next ) => {
		api.subscribers
			.save( person.id, { status: next } )
			.then( () => {
				toast( next === 'subscribed' ? __( 'Subscribed again', 'smarto-email' ) : __( 'Unsubscribed', 'smarto-email' ) );
				refresh();
			} )
			.catch( ( err ) => toast( api.messageOf( err ), { error: true } ) );
	};

	const remove = () => {
		setBusy( true );
		api.subscribers
			.remove( removing.id )
			.then( () => {
				toast( __( 'Subscriber deleted', 'smarto-email' ) );
				setRemoving( null );
				refresh();
			} )
			.catch( ( err ) => toast( api.messageOf( err ), { error: true } ) )
			.finally( () => setBusy( false ) );
	};

	const exportAll = async () => {
		setBusy( true );
		try {
			const names = {};
			lists.forEach( ( item ) => ( names[ item.id ] = item.name ) );
			const rows = [ [ 'email', 'first_name', 'last_name', 'status', 'lists', 'signed_up', ...fields.map( ( field ) => field.key ) ] ];
			let current = 1;
			let pages = 1;
			while ( current <= pages ) {
				const part = await api.subscribers.list( { status, list, segment, search: query, page: current, per_page: CHUNK } );
				pages = part.pages;
				part.items.forEach( ( person ) =>
					rows.push( [
						person.email,
						person.first_name,
						person.last_name,
						person.status,
						person.lists.map( ( id ) => names[ id ] || '' ).filter( Boolean ).join( '; ' ),
						person.created,
						...fields.map( ( field ) => ( person.fields && person.fields[ field.key ] ) || '' ),
					] )
				);
				current++;
			}
			download( 'subscribers.csv', toCsv( rows ) );
		} catch ( err ) {
			toast( api.messageOf( err ), { error: true } );
		}
		setBusy( false );
	};

	const items = data ? data.items : [];
	const counts = data ? data.counts : null;
	const filtered = query || status || list || segment;
	const isEmpty = data && ! items.length && ! filtered;
	const listName = ( id ) => {
		const found = lists.find( ( item ) => item.id === id );
		return found ? found.name : '';
	};

	return (
		<>
			{ ! isEmpty && (
				<div className="se-bar">
					<input
						className="se-input se-search"
						type="search"
						placeholder={ __( 'Search by address or name', 'smarto-email' ) }
						aria-label={ __( 'Search subscribers', 'smarto-email' ) }
						value={ search }
						onChange={ ( event ) => setSearch( event.target.value ) }
					/>
					<select
						className="se-select se-subs-filter"
						aria-label={ __( 'Status', 'smarto-email' ) }
						value={ status }
						onChange={ ( event ) => {
							setStatus( event.target.value );
							setPage( 1 );
						} }
					>
						<option value="">{ counts ? sprintf( '%s (%d)', __( 'Everyone', 'smarto-email' ), counts.all ) : __( 'Everyone', 'smarto-email' ) }</option>
						{ Object.keys( STATUSES ).map( ( key ) => (
							<option key={ key } value={ key }>
								{ counts ? sprintf( '%s (%d)', STATUSES[ key ], counts[ key ] ) : STATUSES[ key ] }
							</option>
						) ) }
					</select>
					{ lists.length > 0 && (
						<select
							className="se-select se-subs-filter"
							aria-label={ __( 'List', 'smarto-email' ) }
							value={ list }
							onChange={ ( event ) => {
								setList( Number( event.target.value ) );
								setPage( 1 );
							} }
						>
							<option value={ 0 }>{ __( 'All lists', 'smarto-email' ) }</option>
							{ lists.map( ( item ) => (
								<option key={ item.id } value={ item.id }>
									{ item.name }
								</option>
							) ) }
						</select>
					) }
					{ segments.length > 0 && (
						<select
							className="se-select se-subs-filter"
							aria-label={ __( 'Segment', 'smarto-email' ) }
							value={ segment }
							onChange={ ( event ) => {
								setSegment( Number( event.target.value ) );
								setPage( 1 );
							} }
						>
							<option value={ 0 }>{ __( 'No segment', 'smarto-email' ) }</option>
							{ segments.map( ( item ) => (
								<option key={ item.id } value={ item.id }>
									{ item.name }
								</option>
							) ) }
						</select>
					) }
					<span className="se-push se-subs-actions">
						<Button disabled={ busy || ! items.length } onClick={ exportAll }>
							{ __( 'Export', 'smarto-email' ) }
						</Button>
						<Button onClick={ () => setImporting( true ) }>{ __( 'Import', 'smarto-email' ) }</Button>
						<Button variant="primary" icon="plus" onClick={ () => setEditing( {} ) }>
							{ __( 'Add subscriber', 'smarto-email' ) }
						</Button>
					</span>
				</div>
			) }

			<div className="se-card">
				{ error && <p className="se-loading">{ error }</p> }
				{ ! data && ! error && <p className="se-loading">{ __( 'Loading subscribers', 'smarto-email' ) }</p> }

				{ isEmpty && (
					<div className="se-empty">
						<h2 className="se-title">{ __( 'No subscribers yet', 'smarto-email' ) }</h2>
						<p>{ __( 'Put the sign-up form on your site, import a file, or add people one by one.', 'smarto-email' ) }</p>
						<span className="se-subs-actions">
							<Button onClick={ () => setImporting( true ) }>{ __( 'Import', 'smarto-email' ) }</Button>
							<Button variant="primary" onClick={ () => setEditing( {} ) }>
								{ __( 'Add subscriber', 'smarto-email' ) }
							</Button>
						</span>
					</div>
				) }

				{ data && ! items.length && !! filtered && (
					<div className="se-empty">
						<h2 className="se-title">{ __( 'Nobody matches', 'smarto-email' ) }</h2>
						<p>{ __( 'Try another search, status, list or segment.', 'smarto-email' ) }</p>
						<Button
							onClick={ () => {
								setSearch( '' );
								setStatus( '' );
								setList( 0 );
								setSegment( 0 );
							} }
						>
							{ __( 'Show everyone', 'smarto-email' ) }
						</Button>
					</div>
				) }

				{ items.length > 0 && (
					<table className="se-table">
						<thead>
							<tr>
								<th>{ __( 'Subscriber', 'smarto-email' ) }</th>
								<th>{ __( 'Status', 'smarto-email' ) }</th>
								<th>{ __( 'Lists', 'smarto-email' ) }</th>
								<th>{ __( 'Signed up', 'smarto-email' ) }</th>
								<th aria-label={ __( 'Actions', 'smarto-email' ) } />
							</tr>
						</thead>
						<tbody>
							{ items.map( ( person ) => (
								<tr key={ person.id }>
									<td>
										<button type="button" className="se-log-open" onClick={ () => setEditing( person ) }>
											{ person.email }
										</button>
										{ nameOf( person ) && <span className="se-small se-subs-name">{ nameOf( person ) }</span> }
									</td>
									<td>
										<Badge tone={ TONES[ person.status ] }>{ STATUSES[ person.status ] || person.status }</Badge>
									</td>
									<td className="se-muted">{ person.lists.map( listName ).filter( Boolean ).join( ', ' ) || __( 'None', 'smarto-email' ) }</td>
									<td className="se-muted se-log-time">{ timeAgo( person.created ) }</td>
									<td className="is-actions">
										<Menu label={ __( 'Actions', 'smarto-email' ) } align="right">
											{ ( close ) => (
												<>
													<MenuItem
														onClick={ () => {
															close();
															setEditing( person );
														} }
													>
														{ __( 'Edit', 'smarto-email' ) }
													</MenuItem>
													{ person.status === 'unsubscribed' ? (
														<MenuItem
															onClick={ () => {
																close();
																setStatusOf( person, 'subscribed' );
															} }
														>
															{ __( 'Subscribe again', 'smarto-email' ) }
														</MenuItem>
													) : (
														<MenuItem
															onClick={ () => {
																close();
																setStatusOf( person, 'unsubscribed' );
															} }
														>
															{ __( 'Unsubscribe', 'smarto-email' ) }
														</MenuItem>
													) }
													<MenuItem
														danger
														onClick={ () => {
															close();
															setRemoving( person );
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

			{ editing && (
				<PersonDialog
					person={ editing }
					lists={ lists }
					fields={ fields }
					onClose={ () => setEditing( null ) }
					onSaved={ () => {
						setEditing( null );
						refresh();
					} }
				/>
			) }
			{ importing && <ImportDialog lists={ lists } fields={ fields } onClose={ () => setImporting( false ) } onDone={ refresh } /> }
			{ removing && (
				<ConfirmDialog
					title={ __( 'Delete this subscriber?', 'smarto-email' ) }
					message={
						/* translators: %s: email address. */
						sprintf( __( '%s will be deleted for good. If they unsubscribed, that is forgotten too, so a later import could add them again. To only stop the emails, unsubscribe them instead.', 'smarto-email' ), removing.email )
					}
					confirmLabel={ __( 'Delete subscriber', 'smarto-email' ) }
					busy={ busy }
					onConfirm={ remove }
					onClose={ () => setRemoving( null ) }
				/>
			) }
		</>
	);
}

function ListDialog( { list, onClose, onSaved } ) {
	const toast = useToast();
	const [ name, setName ] = useState( list.name || '' );
	const [ description, setDescription ] = useState( list.description || '' );
	const [ busy, setBusy ] = useState( false );

	const save = () => {
		setBusy( true );
		( list.id ? api.lists.save( list.id, { name, description } ) : api.lists.create( { name, description } ) )
			.then( ( result ) => {
				toast( list.id ? __( 'List saved', 'smarto-email' ) : __( 'List added', 'smarto-email' ) );
				onSaved( result.items );
			} )
			.catch( ( err ) => toast( api.messageOf( err ), { error: true } ) )
			.finally( () => setBusy( false ) );
	};

	return (
		<Dialog
			title={ list.id ? __( 'Edit list', 'smarto-email' ) : __( 'Add a list', 'smarto-email' ) }
			onClose={ onClose }
			footer={
				<>
					<Button onClick={ onClose }>{ __( 'Cancel', 'smarto-email' ) }</Button>
					<Button variant="primary" disabled={ busy || ! name.trim() } onClick={ save }>
						{ list.id ? __( 'Save list', 'smarto-email' ) : __( 'Add list', 'smarto-email' ) }
					</Button>
				</>
			}
		>
			<TextField label={ __( 'Name', 'smarto-email' ) } value={ name } onChange={ setName } />
			<TextField label={ __( 'Note', 'smarto-email' ) } help={ __( 'Only you see this.', 'smarto-email' ) } value={ description } onChange={ setDescription } />
		</Dialog>
	);
}

function Lists( { lists, setLists } ) {
	const toast = useToast();
	const [ editing, setEditing ] = useState( null );
	const [ removing, setRemoving ] = useState( null );
	const [ busy, setBusy ] = useState( false );

	const remove = () => {
		setBusy( true );
		api.lists
			.remove( removing.id )
			.then( ( result ) => {
				toast( __( 'List deleted', 'smarto-email' ) );
				setLists( result.items );
				setRemoving( null );
			} )
			.catch( ( err ) => toast( api.messageOf( err ), { error: true } ) )
			.finally( () => setBusy( false ) );
	};

	return (
		<>
			{ lists.length > 0 && (
				<div className="se-bar">
					<span className="se-small">{ __( 'Lists group your subscribers, so a campaign can go to some of them.', 'smarto-email' ) }</span>
					<span className="se-push">
						<Button variant="primary" icon="plus" onClick={ () => setEditing( {} ) }>
							{ __( 'Add list', 'smarto-email' ) }
						</Button>
					</span>
				</div>
			) }
			<div className="se-card">
				{ ! lists.length && (
					<div className="se-empty">
						<h2 className="se-title">{ __( 'No lists yet', 'smarto-email' ) }</h2>
						<p>{ __( 'You can send to all subscribers without lists. Add lists when different people should get different emails.', 'smarto-email' ) }</p>
						<Button variant="primary" onClick={ () => setEditing( {} ) }>
							{ __( 'Add list', 'smarto-email' ) }
						</Button>
					</div>
				) }
				{ lists.length > 0 && (
					<table className="se-table">
						<thead>
							<tr>
								<th>{ __( 'List', 'smarto-email' ) }</th>
								<th>{ __( 'Note', 'smarto-email' ) }</th>
								<th className="is-num">{ __( 'Subscribed', 'smarto-email' ) }</th>
								<th className="is-num">{ __( 'Everyone', 'smarto-email' ) }</th>
								<th aria-label={ __( 'Actions', 'smarto-email' ) } />
							</tr>
						</thead>
						<tbody>
							{ lists.map( ( list ) => (
								<tr key={ list.id }>
									<td>
										<button type="button" className="se-log-open" onClick={ () => setEditing( list ) }>
											{ list.name }
										</button>
									</td>
									<td className="se-muted">{ list.description }</td>
									<td className="is-num se-mono">{ list.subscribed }</td>
									<td className="is-num se-mono">{ list.total }</td>
									<td className="is-actions">
										<Menu label={ __( 'Actions', 'smarto-email' ) } align="right">
											{ ( close ) => (
												<>
													<MenuItem
														onClick={ () => {
															close();
															setEditing( list );
														} }
													>
														{ __( 'Edit', 'smarto-email' ) }
													</MenuItem>
													<MenuItem
														danger
														onClick={ () => {
															close();
															setRemoving( list );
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

			{ editing && (
				<ListDialog
					list={ editing }
					onClose={ () => setEditing( null ) }
					onSaved={ ( items ) => {
						setLists( items );
						setEditing( null );
					} }
				/>
			) }
			{ removing && (
				<ConfirmDialog
					title={ __( 'Delete this list?', 'smarto-email' ) }
					message={
						/* translators: %s: name of the list. */
						sprintf( __( 'The list "%s" will be deleted. The people on it stay in your subscribers.', 'smarto-email' ), removing.name )
					}
					confirmLabel={ __( 'Delete list', 'smarto-email' ) }
					busy={ busy }
					onConfirm={ remove }
					onClose={ () => setRemoving( null ) }
				/>
			) }
		</>
	);
}

const VIEWS = [
	{ value: 'people', label: __( 'Subscribers', 'smarto-email' ) },
	{ value: 'lists', label: __( 'Lists', 'smarto-email' ) },
	{ value: 'segments', label: __( 'Segments', 'smarto-email' ) },
	{ value: 'fields', label: __( 'Fields', 'smarto-email' ) },
	{ value: 'form', label: __( 'Sign-up form', 'smarto-email' ) },
];

export default function SubscribersScreen() {
	const [ view, setView ] = useState( 'people' );
	const [ lists, setLists ] = useState( [] );
	const [ segments, setSegments ] = useState( null );
	const [ fields, setFields ] = useState( null );

	const reloadLists = useCallback( () => {
		api.lists
			.list()
			.then( ( result ) => setLists( result.items ) )
			.catch( () => {} );
		api.segments
			.list()
			.then( setSegments )
			.catch( () => setSegments( { items: [], sources: [] } ) );
		api.subscriberFields
			.list()
			.then( ( result ) => setFields( result.items ) )
			.catch( () => setFields( [] ) );
	}, [] );

	useEffect( reloadLists, [ reloadLists ] );

	return (
		<div className="se-page">
			<div className="se-page-inner">
				<header className="se-page-head">
					<div>
						<h1 className="se-display">{ __( 'Subscribers', 'smarto-email' ) }</h1>
						<p>{ __( 'The people who get your campaigns.', 'smarto-email' ) }</p>
					</div>
					<Segmented label={ __( 'View', 'smarto-email' ) } options={ VIEWS } value={ view } onChange={ setView } />
				</header>

				{ view === 'people' && <People lists={ lists } segments={ segments ? segments.items : [] } fields={ fields || [] } reloadLists={ reloadLists } /> }
				{ view === 'lists' && <Lists lists={ lists } setLists={ setLists } /> }
				{ view === 'segments' && <Segments lists={ lists } segments={ segments ? segments.items : null } sources={ segments ? segments.sources : [] } fields={ fields || [] } setSegments={ setSegments } /> }
				{ view === 'fields' && (
					<SubscriberFields
						fields={ fields }
						onSaved={ ( items ) => {
							setFields( items );
							reloadLists();
						} }
					/>
				) }
				{ view === 'form' && <SignupForm lists={ lists } fields={ fields || [] } /> }
			</div>
		</div>
	);
}
