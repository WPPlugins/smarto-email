import { __ } from '@wordpress/i18n';
import { Button, Field } from '../design-system';

// A short list of items that can be added to, removed from and put in order.
// "children" draws the fields of one item and gets ( item, change, index ).
export default function ItemList( { label, help, items, max, addLabel, create, onChange, children } ) {
	const change = ( index, patch ) => onChange( items.map( ( item, at ) => ( at === index ? { ...item, ...patch } : item ) ), 'item:' + index );
	const move = ( index, by ) => {
		const next = items.slice();
		next.splice( index + by, 0, next.splice( index, 1 )[ 0 ] );
		onChange( next );
	};

	return (
		<Field label={ label } help={ help }>
			<div className="se-items">
				{ items.map( ( item, index ) => (
					<div key={ index } className="se-item">
						<div className="se-item-fields">{ children( item, ( patch ) => change( index, patch ), index ) }</div>
						<div className="se-item-tools">
							<Button variant="quiet" icon="up" iconOnly label={ __( 'Move up', 'smarto-email' ) } disabled={ index === 0 } onClick={ () => move( index, -1 ) } />
							<Button variant="quiet" icon="down" iconOnly label={ __( 'Move down', 'smarto-email' ) } disabled={ index === items.length - 1 } onClick={ () => move( index, 1 ) } />
							<Button variant="quiet" icon="trash" iconOnly label={ __( 'Remove', 'smarto-email' ) } onClick={ () => onChange( items.filter( ( one, at ) => at !== index ) ) } />
						</div>
					</div>
				) ) }
				<Button icon="plus" disabled={ items.length >= max } onClick={ () => onChange( [ ...items, create() ] ) }>
					{ addLabel }
				</Button>
			</div>
		</Field>
	);
}
