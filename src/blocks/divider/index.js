import { __ } from '@wordpress/i18n';
import meta from '../../../includes/Blocks/divider/email-block.json';
import { ColorField, RangeField } from '../../design-system';
import Spacing from '../Spacing';

function Edit( { attrs, ctx } ) {
	return <div style={ { borderTop: attrs.thickness + 'px solid ' + ( attrs.color || ctx.lineColor ) } } />;
}

function Settings( { attrs, ctx, set } ) {
	return (
		<>
			<RangeField label={ __( 'Thickness', 'smarto-email' ) } min={ 1 } max={ meta.attributes.thickness.max } value={ attrs.thickness } onChange={ ( thickness ) => set( { thickness }, 'thickness' ) } />
			<ColorField label={ __( 'Color', 'smarto-email' ) } value={ attrs.color } fallback={ ctx.lineColor } onChange={ ( color ) => set( { color }, 'color' ) } />
			<Spacing attrs={ attrs } set={ set } />
		</>
	);
}

export default {
	name: meta.name,
	title: __( 'Divider', 'smarto-email' ),
	icon: 'divider',
	attributes: meta.attributes,
	Edit,
	Settings,
};
