import { useEffect, useState } from '@wordpress/element';
import { applyFilters } from '@wordpress/hooks';
import { __, _n, sprintf } from '@wordpress/i18n';
import { Button, ConfirmDialog, Dialog, Field, Menu, MenuItem, Segmented, TextField, useToast } from '../../design-system';
import * as api from '../../lib/api';
import './segments.css';

const MAX_RULES = 20;

async function allCampaigns() {
	const found = [];
	let page = 1;
	let pages = 1;
	while ( page <= pages ) {
		const part = await api.campaigns.list( { page, perPage: 100 } );
		pages = part.pages || 1;
		found.push( ...part.items );
		page++;
	}
	return found;
}

const MATCH = [
	{ value: 'all', label: __( 'Every rule fits', 'smarto-email' ) },
	{ value: 'any', label: __( 'At least one rule fits', 'smarto-email' ) },
];

const FIELDS = {
	list: {
		label: __( 'List', 'smarto-email' ),
		input: 'list',
		ops: { in: __( 'is on', 'smarto-email' ), not_in: __( 'is not on', 'smarto-email' ) },
	},
	signed_up: {
		label: __( 'Signed up', 'smarto-email' ),
		input: ( op ) => ( op === 'after' || op === 'before' ? 'date' : 'days' ),
		ops: {
			within: __( 'in the last', 'smarto-email' ),
			not_within: __( 'more than', 'smarto-email' ),
			after: __( 'after', 'smarto-email' ),
			before: __( 'before', 'smarto-email' ),
		},
		after: { within: __( 'days', 'smarto-email' ), not_within: __( 'days ago', 'smarto-email' ) },
	},
	campaign: {
		label: __( 'One campaign', 'smarto-email' ),
		input: 'campaign',
		ops: {
			sent: __( 'got', 'smarto-email' ),
			not_sent: __( 'did not get', 'smarto-email' ),
		},
	},
	source: {
		label: __( 'Came from', 'smarto-email' ),
		input: 'source',
		ops: { is: __( 'is', 'smarto-email' ), is_not: __( 'is not', 'smarto-email' ) },
	},
	email: {
		label: __( 'Email address', 'smarto-email' ),
		input: 'text',
		ops: { contains: __( 'contains', 'smarto-email' ), not_contains: __( 'does not contain', 'smarto-email' ) },
	},
	name: {
		label: __( 'Name', 'smarto-email' ),
		input: 'none',
		ops: { has: __( 'is filled in', 'smarto-email' ), missing: __( 'is empty', 'smarto-email' ) },
	},
};

const CUSTOM = 'cf_';
const FILLED = { filled: __( 'is filled in', 'smarto-email' ), empty: __( 'is empty', 'smarto-email' ) };
const CUSTOM_OPS = {
	text: {
		is: __( 'is', 'smarto-email' ),
		is_not: __( 'is not', 'smarto-email' ),
		contains: __( 'contains', 'smarto-email' ),
		not_contains: __( 'does not contain', 'smarto-email' ),
		...FILLED,
	},
	number: {
		is: __( 'is', 'smarto-email' ),
		is_not: __( 'is not', 'smarto-email' ),
		more: __( 'is more than', 'smarto-email' ),
		less: __( 'is less than', 'smarto-email' ),
		...FILLED,
	},
	date: {
		is: __( 'is', 'smarto-email' ),
		after: __( 'after', 'smarto-email' ),
		before: __( 'before', 'smarto-email' ),
		...FILLED,
	},
};

const custom = ( label, type ) => ( {
	label,
	input: ( op ) => ( op === 'filled' || op === 'empty' ? 'none' : type ),
	ops: CUSTOM_OPS[ type ],
} );

// The built in rules, the rules an add-on adds, and one for each custom field of the subscribers.
const defsOf = ( fields ) => {
	const defs = applyFilters( 'smartoEmail.segmentRules', { ...FIELDS } );
	fields.forEach( ( field ) => ( defs[ CUSTOM + field.key ] = custom( field.label, field.type ) ) );
	return defs;
};

// A rule on a field that was deleted stays as it is. It fits nobody.
const defOf = ( defs, field ) => defs[ field ] || ( field.indexOf( CUSTOM ) === 0 ? custom( __( 'A deleted field', 'smarto-email' ), 'text' ) : null );

// A rule of an add-on that is not active stays as it is and fits nobody, until the add-on is back.
const ruleDef = ( defs, rule ) => {
	const def = defOf( defs, rule.field );
	if ( def && def.ops[ rule.op ] ) {
		return def;
	}
	return {
		label: __( 'A rule of Smarto Email Pro', 'smarto-email' ),
		input: 'none',
		ops: { [ rule.op ]: __( 'fits nobody while Pro is not active', 'smarto-email' ) },
	};
};

const inputOf = ( rule, defs ) => {
	const input = ruleDef( defs, rule ).input;
	return typeof input === 'function' ? input( rule.op ) : input;
};

const START = { list: '', days: 30, date: '', campaign: '', source: '', text: '', number: '', none: '' };

const blank = ( field, defs, op ) => {
	const rule = { field, op: op || Object.keys( defs[ field ].ops )[ 0 ], value: '' };
	rule.value = START[ inputOf( rule, defs ) ];
	return rule;
};

const isComplete = ( rule, defs ) => {
	const input = inputOf( rule, defs );
	return input === 'none' || ( rule.value !== '' && ( input === 'number' || ( rule.value !== 0 && rule.value !== '0' ) ) );
};

function describe( rule, names, defs ) {
	const field = ruleDef( defs, rule );
	const input = inputOf( rule, defs );
	let value = String( rule.value );
	if ( input === 'list' ) {
		value = names.lists[ rule.value ] || __( 'a deleted list', 'smarto-email' );
	} else if ( input === 'campaign' ) {
		value = names.campaigns[ rule.value ] || __( 'a deleted campaign', 'smarto-email' );
	} else if ( input === 'none' ) {
		value = '';
	}
	const after = field.after && field.after[ rule.op ] ? field.after[ rule.op ] : '';
	return [ field.label, field.ops[ rule.op ], value, after ].filter( Boolean ).join( ' ' );
}

function RuleValue( { rule, defs, lists, campaigns, sources, onChange } ) {
	const input = inputOf( rule, defs );
	const label = __( 'Value', 'smarto-email' );

	if ( input === 'none' ) {
		return <span className="se-seg-value" />;
	}
	if ( input === 'list' || input === 'campaign' || input === 'source' ) {
		let options = [];
		let first = '';
		if ( input === 'list' ) {
			options = lists.map( ( item ) => ( { value: item.id, label: item.name } ) );
			first = lists.length ? __( 'Choose a list', 'smarto-email' ) : __( 'You have no lists yet', 'smarto-email' );
		} else if ( input === 'campaign' ) {
			options = campaigns.map( ( item ) => ( { value: item.id, label: item.name } ) );
			first = campaigns.length ? __( 'Choose a campaign', 'smarto-email' ) : __( 'You have no campaigns yet', 'smarto-email' );
		} else {
			const known = sources.includes( rule.value ) || ! rule.value ? sources : [ ...sources, rule.value ];
			options = known.map( ( item ) => ( { value: item, label: item } ) );
			first = known.length ? __( 'Choose where from', 'smarto-email' ) : __( 'Nothing to choose from yet', 'smarto-email' );
		}
		return (
			<select
				className="se-select se-seg-value"
				aria-label={ label }
				value={ rule.value }
				onChange={ ( event ) => onChange( input === 'source' ? event.target.value : Number( event.target.value ) || '' ) }
			>
				<option value="">{ first }</option>
				{ options.map( ( option ) => (
					<option key={ option.value } value={ option.value }>
						{ option.label }
					</option>
				) ) }
			</select>
		);
	}
	if ( input === 'days' ) {
		const after = ruleDef( defs, rule ).after[ rule.op ];
		return (
			<span className="se-seg-value se-seg-days">
				<input
					className="se-input"
					type="number"
					min="1"
					max="3650"
					aria-label={ __( 'Number of days', 'smarto-email' ) }
					value={ rule.value }
					onChange={ ( event ) => onChange( event.target.value === '' ? '' : Math.max( 1, Math.min( 3650, parseInt( event.target.value, 10 ) || 1 ) ) ) }
				/>
				<span className="se-small">{ after }</span>
			</span>
		);
	}
	return (
		<input
			className="se-input se-seg-value"
			type={ input === 'date' || input === 'number' ? input : 'text' }
			step={ input === 'number' ? 'any' : undefined }
			aria-label={ label }
			placeholder={ rule.field === 'email' ? __( 'for example @company.com', 'smarto-email' ) : undefined }
			value={ rule.value }
			onChange={ ( event ) => onChange( event.target.value ) }
		/>
	);
}

function SegmentDialog( { segment, defs, lists, campaigns, sources, onClose, onSaved } ) {
	const toast = useToast();
	const [ name, setName ] = useState( segment.name || '' );
	const [ match, setMatch ] = useState( segment.match || 'all' );
	const [ rules, setRules ] = useState( segment.rules && segment.rules.length ? segment.rules : [ blank( 'list', defs ) ] );
	const [ count, setCount ] = useState( null );
	const [ busy, setBusy ] = useState( false );

	const complete = rules.filter( ( rule ) => isComplete( rule, defs ) );
	const key = JSON.stringify( [ match, complete ] );

	useEffect( () => {
		if ( ! complete.length ) {
			setCount( null );
			return undefined;
		}
		let live = true;
		const timer = window.setTimeout( () => {
			api.segments
				.count( { match, rules: complete } )
				.then( ( result ) => live && setCount( result ) )
				.catch( () => live && setCount( null ) );
		}, 350 );
		return () => {
			live = false;
			window.clearTimeout( timer );
		};
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ key ] );

	const change = ( index, next ) => setRules( rules.map( ( rule, at ) => ( at === index ? next : rule ) ) );

	const save = () => {
		setBusy( true );
		const data = { name, match, rules: complete };
		( segment.id ? api.segments.save( segment.id, data ) : api.segments.create( data ) )
			.then( ( result ) => {
				toast( segment.id ? __( 'Segment saved', 'smarto-email' ) : __( 'Segment added', 'smarto-email' ) );
				onSaved( result );
			} )
			.catch( ( err ) => toast( api.messageOf( err ), { error: true } ) )
			.finally( () => setBusy( false ) );
	};

	return (
		<Dialog
			wide
			title={ segment.id ? __( 'Edit segment', 'smarto-email' ) : __( 'New segment', 'smarto-email' ) }
			onClose={ onClose }
			footer={
				<>
					<span className="se-seg-count" aria-live="polite">
						{ count
							? sprintf(
									/* translators: 1: number of people who fit, 2: number of all subscribed people. */
									__( '%1$s of %2$s subscribed people fit', 'smarto-email' ),
									count.count.toLocaleString(),
									count.total.toLocaleString()
							  )
							: __( 'Finish a rule to see how many people fit', 'smarto-email' ) }
					</span>
					<Button onClick={ onClose }>{ __( 'Cancel', 'smarto-email' ) }</Button>
					<Button variant="primary" disabled={ busy || ! name.trim() || ! complete.length } onClick={ save }>
						{ segment.id ? __( 'Save segment', 'smarto-email' ) : __( 'Add segment', 'smarto-email' ) }
					</Button>
				</>
			}
		>
			<TextField label={ __( 'Name', 'smarto-email' ) } help={ __( 'Only you see this.', 'smarto-email' ) } value={ name } onChange={ setName } />
			<Field label={ __( 'A person is in this segment when', 'smarto-email' ) }>
				<Segmented label={ __( 'How the rules count', 'smarto-email' ) } options={ MATCH } value={ match } onChange={ setMatch } />
			</Field>

			<div className="se-seg-rules">
				{ rules.map( ( rule, index ) => (
					<div className="se-seg-rule" key={ index }>
						<select
							className="se-select se-seg-field"
							aria-label={ __( 'What to look at', 'smarto-email' ) }
							value={ rule.field }
							onChange={ ( event ) => change( index, blank( event.target.value, defs ) ) }
						>
							{ ! defs[ rule.field ] && <option value={ rule.field }>{ ruleDef( defs, rule ).label }</option> }
							{ Object.keys( defs ).map( ( field ) => (
								<option key={ field } value={ field }>
									{ defs[ field ].label }
								</option>
							) ) }
						</select>
						<select
							className="se-select se-seg-op"
							aria-label={ __( 'How to compare', 'smarto-email' ) }
							value={ rule.op }
							onChange={ ( event ) => {
								const next = { ...rule, op: event.target.value };
								change( index, inputOf( next, defs ) === inputOf( rule, defs ) ? next : blank( rule.field, defs, event.target.value ) );
							} }
						>
							{ Object.keys( ruleDef( defs, rule ).ops ).map( ( op ) => (
								<option key={ op } value={ op }>
									{ ruleDef( defs, rule ).ops[ op ] }
								</option>
							) ) }
						</select>
						<RuleValue rule={ rule } defs={ defs } lists={ lists } campaigns={ campaigns } sources={ sources } onChange={ ( value ) => change( index, { ...rule, value } ) } />
						<Button
							variant="quiet"
							icon="trash"
							iconOnly
							label={ __( 'Remove this rule', 'smarto-email' ) }
							disabled={ rules.length === 1 }
							onClick={ () => setRules( rules.filter( ( item, at ) => at !== index ) ) }
						/>
					</div>
				) ) }
			</div>
			<Button icon="plus" disabled={ rules.length >= MAX_RULES } onClick={ () => setRules( [ ...rules, blank( 'signed_up', defs ) ] ) }>
				{ __( 'Add rule', 'smarto-email' ) }
			</Button>
			<p className="se-small se-seg-note">
				{ __( 'A segment is worked out again each time it is used, so people move in and out of it by themselves. Only subscribed people get a campaign.', 'smarto-email' ) }
			</p>
		</Dialog>
	);
}

export default function Segments( { lists, segments, sources, fields, setSegments } ) {
	const toast = useToast();
	const [ campaigns, setCampaigns ] = useState( [] );
	const [ editing, setEditing ] = useState( null );
	const [ removing, setRemoving ] = useState( null );
	const [ busy, setBusy ] = useState( false );

	useEffect( () => {
		allCampaigns()
			.then( setCampaigns )
			.catch( () => {} );
	}, [] );

	const defs = defsOf( fields );
	const names = { lists: {}, campaigns: {} };
	lists.forEach( ( item ) => ( names.lists[ item.id ] = item.name ) );
	campaigns.forEach( ( item ) => ( names.campaigns[ item.id ] = item.name ) );

	const remove = () => {
		setBusy( true );
		api.segments
			.remove( removing.id )
			.then( ( result ) => {
				toast( __( 'Segment deleted', 'smarto-email' ) );
				setSegments( result );
				setRemoving( null );
			} )
			.catch( ( err ) => {
				toast( api.messageOf( err ), { error: true } );
				setRemoving( null );
			} )
			.finally( () => setBusy( false ) );
	};

	if ( ! segments ) {
		return (
			<div className="se-card">
				<p className="se-loading">{ __( 'Loading segments', 'smarto-email' ) }</p>
			</div>
		);
	}

	return (
		<>
			{ segments.length > 0 && (
				<div className="se-bar">
					<span className="se-small">{ __( 'A segment picks people by rules, such as everyone who signed up this month. Choose it when you set up a campaign.', 'smarto-email' ) }</span>
					<span className="se-push">
						<Button variant="primary" icon="plus" onClick={ () => setEditing( {} ) }>
							{ __( 'New segment', 'smarto-email' ) }
						</Button>
					</span>
				</div>
			) }
			<div className="se-card">
				{ ! segments.length && (
					<div className="se-empty">
						<h2 className="se-title">{ __( 'No segments yet', 'smarto-email' ) }</h2>
						<p>{ __( 'A segment picks people by rules, such as everyone who signed up this month or everyone who got your last campaign. It keeps itself up to date.', 'smarto-email' ) }</p>
						<Button variant="primary" onClick={ () => setEditing( {} ) }>
							{ __( 'New segment', 'smarto-email' ) }
						</Button>
					</div>
				) }
				{ segments.length > 0 && (
					<table className="se-table">
						<thead>
							<tr>
								<th>{ __( 'Segment', 'smarto-email' ) }</th>
								<th>{ __( 'Rules', 'smarto-email' ) }</th>
								<th className="is-num">{ __( 'Subscribed people', 'smarto-email' ) }</th>
								<th aria-label={ __( 'Actions', 'smarto-email' ) } />
							</tr>
						</thead>
						<tbody>
							{ segments.map( ( segment ) => (
								<tr key={ segment.id }>
									<td>
										<button type="button" className="se-log-open" onClick={ () => setEditing( segment ) }>
											{ segment.name }
										</button>
									</td>
									<td className="se-muted">
										<ul className="se-seg-summary">
											{ segment.rules.slice( 0, 3 ).map( ( rule, index ) => (
												<li key={ index }>{ describe( rule, names, defs ) }</li>
											) ) }
											{ segment.rules.length > 3 && (
												<li>
													{
														/* translators: %d: number of rules. */
														sprintf( _n( 'and %d more rule', 'and %d more rules', segment.rules.length - 3, 'smarto-email' ), segment.rules.length - 3 )
													}
												</li>
											) }
										</ul>
										{ segment.rules.length > 1 && <span className="se-small">{ segment.match === 'any' ? __( 'At least one rule fits', 'smarto-email' ) : __( 'Every rule fits', 'smarto-email' ) }</span> }
									</td>
									<td className="is-num se-mono">{ segment.count.toLocaleString() }</td>
									<td className="is-actions">
										<Menu label={ __( 'Actions', 'smarto-email' ) } align="right">
											{ ( close ) => (
												<>
													<MenuItem
														onClick={ () => {
															close();
															setEditing( segment );
														} }
													>
														{ __( 'Edit', 'smarto-email' ) }
													</MenuItem>
													<MenuItem
														danger
														onClick={ () => {
															close();
															setRemoving( segment );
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
				<SegmentDialog
					segment={ editing }
					defs={ defs }
					lists={ lists }
					campaigns={ campaigns }
					sources={ sources }
					onClose={ () => setEditing( null ) }
					onSaved={ ( result ) => {
						setSegments( result );
						setEditing( null );
					} }
				/>
			) }
			{ removing && (
				<ConfirmDialog
					title={ __( 'Delete this segment?', 'smarto-email' ) }
					message={
						/* translators: %s: name of the segment. */
						sprintf( __( 'The segment "%s" will be deleted. The people in it stay in your subscribers.', 'smarto-email' ), removing.name )
					}
					confirmLabel={ __( 'Delete segment', 'smarto-email' ) }
					busy={ busy }
					onConfirm={ remove }
					onClose={ () => setRemoving( null ) }
				/>
			) }
		</>
	);
}
