import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { Button, Field, SelectField, Toggle, useToast } from '../../design-system';
import * as api from '../../lib/api';
import '../subscribers/list-picker.css';

export default function UserSync( { values, change } ) {
	const toast = useToast();
	const [ state, setState ] = useState( null );
	const [ lists, setLists ] = useState( [] );
	const [ progress, setProgress ] = useState( null );
	const [ result, setResult ] = useState( null );

	useEffect( () => {
		api.userSync
			.get()
			.then( setState )
			.catch( () => {} );
		api.lists
			.list()
			.then( ( data ) => setLists( data.items || [] ) )
			.catch( () => {} );
	}, [] );

	const roles = values.sync_roles || [];
	const toggle = ( slug ) => change( 'sync_roles', roles.includes( slug ) ? roles.filter( ( role ) => role !== slug ) : [ ...roles, slug ] );
	const options = [ { value: '0', label: __( 'No list', 'smarto-email' ) }, ...lists.map( ( list ) => ( { value: String( list.id ), label: list.name } ) ) ];

	const run = async () => {
		const sum = { added: 0, kept: 0, skipped: 0 };
		setResult( null );
		setProgress( { next: 0, total: 0 } );
		try {
			let offset = 0;
			let done = false;
			while ( ! done ) {
				const step = await api.userSync.run( offset );
				sum.added += step.added;
				sum.kept += step.kept;
				sum.skipped += step.skipped;
				offset = step.next;
				done = step.done;
				setProgress( { next: step.next, total: step.total } );
			}
			setResult( sum );
		} catch ( err ) {
			toast( api.messageOf( err ), { error: true } );
		}
		setProgress( null );
	};

	return (
		<section className="se-card se-settings-card">
			<h2 className="se-title">{ __( 'WordPress users', 'smarto-email' ) }</h2>
			<Toggle
				label={ __( 'Add the users of this site to my subscribers', 'smarto-email' ) }
				help={ __( 'New users are added as they register, without a confirmation email. Someone who unsubscribed is never added again. Check that you are allowed to email your users before you switch this on.', 'smarto-email' ) }
				checked={ !! values.sync_users }
				onChange={ ( value ) => change( 'sync_users', value ) }
			/>
			{ values.sync_users && (
				<>
					{ state && (
						<Field label={ __( 'Roles', 'smarto-email' ) } help={ __( 'With no role ticked, users of every role are added.', 'smarto-email' ) }>
							<div className="se-checks" role="group" aria-label={ __( 'Roles', 'smarto-email' ) }>
								{ state.roles.map( ( role ) => (
									<label key={ role.slug } className="se-check">
										<input type="checkbox" checked={ roles.includes( role.slug ) } onChange={ () => toggle( role.slug ) } />
										<span>{ role.name }</span>
										<span className="se-check-count se-mono">{ role.count }</span>
									</label>
								) ) }
							</div>
						</Field>
					) }
					<SelectField
						label={ __( 'Put them on the list', 'smarto-email' ) }
						options={ options }
						value={ String( values.sync_list || 0 ) }
						onChange={ ( value ) => change( 'sync_list', Number( value ) ) }
					/>
					<div className="se-confirm">
						<p className="se-confirm-title">{ __( 'Users you already have', 'smarto-email' ) }</p>
						<p className="se-small">{ __( 'Adds the users with the roles above who are not on your subscribers yet. You can run it again at any time.', 'smarto-email' ) }</p>
						<Button onClick={ run } disabled={ !! progress }>
							{ progress
								? sprintf(
										/* translators: 1: users done, 2: all users. */
										__( 'Adding, %1$d of %2$d', 'smarto-email' ),
										progress.next,
										progress.total
								  )
								: __( 'Add them now', 'smarto-email' ) }
						</Button>
						{ result && (
							<p className="se-small se-sync-result" role="status">
								{ sprintf(
									/* translators: 1: added users, 2: users who were subscribers already, 3: users left out. */
									__( 'Added: %1$d. Subscribed already: %2$d. Left out (unsubscribed, waiting to confirm or no valid address): %3$d.', 'smarto-email' ),
									result.added,
									result.kept,
									result.skipped
								) }
							</p>
						) }
					</div>
				</>
			) }
		</section>
	);
}
