import { useEffect, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import { Button, ConfirmDialog, useToast } from '../../design-system';
import * as api from '../../lib/api';

const LIMIT = 20;
const TYPES = [
	{ value: 'text', label: __( 'Text', 'smarto-email' ) },
	{ value: 'number', label: __( 'Number', 'smarto-email' ) },
	{ value: 'date', label: __( 'Date', 'smarto-email' ) },
];

export default function SubscriberFields( { fields, onSaved } ) {
	const toast = useToast();
	const [ rows, setRows ] = useState( fields || [] );
	const [ asking, setAsking ] = useState( false );
	const [ busy, setBusy ] = useState( false );

	useEffect( () => setRows( fields || [] ), [ fields ] );

	if ( ! fields ) {
		return (
			<div className="se-card">
				<p className="se-loading">{ __( 'Loading fields', 'smarto-email' ) }</p>
			</div>
		);
	}

	const change = ( index, key, value ) => setRows( rows.map( ( row, at ) => ( at === index ? { ...row, [ key ]: value } : row ) ) );
	const add = () => setRows( [ ...rows, { key: '', label: '', type: 'text' } ] );
	const removed = fields.filter( ( field ) => ! rows.some( ( row ) => row.key === field.key ) );
	const changed = JSON.stringify( rows ) !== JSON.stringify( fields );
	const named = rows.every( ( row ) => row.label.trim() !== '' );

	const save = () => {
		setBusy( true );
		api.subscriberFields
			.save( rows )
			.then( ( result ) => {
				toast( __( 'Fields saved', 'smarto-email' ) );
				onSaved( result.items );
			} )
			.catch( ( err ) => toast( api.messageOf( err ), { error: true } ) )
			.finally( () => {
				setBusy( false );
				setAsking( false );
			} );
	};

	return (
		<>
			{ rows.length > 0 && (
				<div className="se-bar">
					<span className="se-small">{ __( 'Fields hold more about each subscriber, such as a company or a birthday. Use them in sign-up forms, segments and as merge tags in your emails.', 'smarto-email' ) }</span>
					<span className="se-push se-subs-actions">
						<Button icon="plus" disabled={ rows.length >= LIMIT } onClick={ add }>
							{ __( 'Add field', 'smarto-email' ) }
						</Button>
						<Button variant="primary" disabled={ busy || ! changed || ! named } onClick={ () => ( removed.length ? setAsking( true ) : save() ) }>
							{ __( 'Save fields', 'smarto-email' ) }
						</Button>
					</span>
				</div>
			) }
			<div className="se-card">
				{ ! rows.length && (
					<div className="se-empty">
						<h2 className="se-title">{ __( 'No fields yet', 'smarto-email' ) }</h2>
						<p>{ __( 'Every subscriber has an email address and a name. Add fields to keep more, such as a company or a birthday, and use them in sign-up forms, segments and emails.', 'smarto-email' ) }</p>
						<span className="se-subs-actions">
							{ changed && (
								<Button disabled={ busy } onClick={ () => setAsking( true ) }>
									{ __( 'Save fields', 'smarto-email' ) }
								</Button>
							) }
							<Button variant="primary" onClick={ add }>
								{ __( 'Add field', 'smarto-email' ) }
							</Button>
						</span>
					</div>
				) }
				{ rows.length > 0 && (
					<table className="se-table se-subs-fields">
						<thead>
							<tr>
								<th>{ __( 'Name', 'smarto-email' ) }</th>
								<th>{ __( 'Holds', 'smarto-email' ) }</th>
								<th>{ __( 'Merge tag', 'smarto-email' ) }</th>
								<th aria-label={ __( 'Actions', 'smarto-email' ) } />
							</tr>
						</thead>
						<tbody>
							{ rows.map( ( row, index ) => (
								<tr key={ index }>
									<td>
										<input
											className="se-input"
											type="text"
											maxLength={ 60 }
											aria-label={ __( 'Name of the field', 'smarto-email' ) }
											placeholder={ __( 'for example Company', 'smarto-email' ) }
											value={ row.label }
											onChange={ ( event ) => change( index, 'label', event.target.value ) }
										/>
									</td>
									<td>
										<select className="se-select" aria-label={ __( 'What the field holds', 'smarto-email' ) } value={ row.type } onChange={ ( event ) => change( index, 'type', event.target.value ) }>
											{ TYPES.map( ( type ) => (
												<option key={ type.value } value={ type.value }>
													{ type.label }
												</option>
											) ) }
										</select>
									</td>
									<td>{ row.key ? <code className="se-mono se-subs-tag">{ '{{field_' + row.key + '}}' }</code> : <span className="se-small">{ __( 'Made when you save', 'smarto-email' ) }</span> }</td>
									<td className="is-actions">
										<Button variant="quiet" icon="trash" iconOnly label={ __( 'Delete this field', 'smarto-email' ) } onClick={ () => setRows( rows.filter( ( item, at ) => at !== index ) ) } />
									</td>
								</tr>
							) ) }
						</tbody>
					</table>
				) }
			</div>
			{ rows.length > 0 && (
				<p className="se-small se-subs-fields-note">
					{ __( 'A number or date field only keeps values that fit, so changing what a field holds takes away the values that do not fit. The merge tag of a field stays the same when you rename it.', 'smarto-email' ) }
				</p>
			) }

			{ asking && (
				<ConfirmDialog
					title={ _n( 'Delete this field?', 'Delete these fields?', removed.length, 'smarto-email' ) }
					message={ sprintf(
						/* translators: %s: names of fields, comma separated. */
						__( 'You took away: %s. What is stored there for every subscriber is deleted for good. Forms stop asking for it and its merge tag shows nothing.', 'smarto-email' ),
						removed.map( ( field ) => field.label ).join( ', ' )
					) }
					confirmLabel={ __( 'Delete and save', 'smarto-email' ) }
					busy={ busy }
					onConfirm={ save }
					onClose={ () => setAsking( false ) }
				/>
			) }
		</>
	);
}
