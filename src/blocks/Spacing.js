import { __ } from '@wordpress/i18n';
import { RangeField } from '../design-system';

export default function Spacing( { attrs, set } ) {
	return (
		<div className="se-row2">
			<RangeField label={ __( 'Space above', 'smarto-email' ) } min={ 0 } max={ 80 } value={ attrs.padding_top } onChange={ ( value ) => set( { padding_top: value }, 'padding_top' ) } />
			<RangeField label={ __( 'Space below', 'smarto-email' ) } min={ 0 } max={ 80 } value={ attrs.padding_bottom } onChange={ ( value ) => set( { padding_bottom: value }, 'padding_bottom' ) } />
		</div>
	);
}
