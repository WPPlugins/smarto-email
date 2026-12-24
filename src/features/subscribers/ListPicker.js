import { __ } from '@wordpress/i18n';
import { Field } from '../../design-system';
import './list-picker.css';

export default function ListPicker( { label, help, lists, value, onChange, empty } ) {
	const toggle = ( id ) => onChange( value.includes( id ) ? value.filter( ( item ) => item !== id ) : [ ...value, id ] );
	return (
		<Field label={ label } help={ help }>
			{ lists.length === 0 && <p className="se-small se-checks-empty">{ empty || __( 'You have no lists yet.', 'smarto-email' ) }</p> }
			{ lists.length > 0 && (
				<div className="se-checks" role="group" aria-label={ label }>
					{ lists.map( ( list ) => (
						<label key={ list.id } className="se-check">
							<input type="checkbox" checked={ value.includes( list.id ) } onChange={ () => toggle( list.id ) } />
							<span>{ list.name }</span>
							<span className="se-check-count se-mono">{ list.subscribed }</span>
						</label>
					) ) }
				</div>
			) }
		</Field>
	);
}
