import { __ } from '@wordpress/i18n';
import meta from '../../../includes/Blocks/spacer/email-block.json';
import { RangeField } from '../../design-system';

function Edit( { attrs } ) {
	return <div className="se-spacer" style={ { height: attrs.height } } />;
}

function Settings( { attrs, set } ) {
	return <RangeField label={ __( 'Height', 'smarto-email' ) } min={ meta.attributes.height.min } max={ meta.attributes.height.max } value={ attrs.height } onChange={ ( height ) => set( { height }, 'height' ) } />;
}

export default {
	name: meta.name,
	title: __( 'Spacer', 'smarto-email' ),
	icon: 'spacer',
	attributes: meta.attributes,
	Edit,
	Settings,
};
