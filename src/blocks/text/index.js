import { __ } from '@wordpress/i18n';
import meta from '../../../includes/Blocks/text/email-block.json';
import Editable from '../../builder/Editable';
import { AlignField, ColorField, RangeField } from '../../design-system';
import Spacing from '../Spacing';

function Edit( { attrs, ctx, set } ) {
	return (
		<Editable
			value={ attrs.html }
			placeholder={ __( 'Write your message', 'smarto-email' ) }
			onChange={ ( html ) => set( { html }, 'html' ) }
			style={ {
				margin: 0,
				fontFamily: ctx.font,
				fontSize: attrs.size,
				lineHeight: Math.round( attrs.size * 1.6 ) + 'px',
				color: attrs.color || ctx.textColor,
				'--se-link': attrs.color || ctx.linkColor,
			} }
		/>
	);
}

function Settings( { attrs, ctx, set } ) {
	return (
		<>
			<RangeField label={ __( 'Size', 'smarto-email' ) } min={ meta.attributes.size.min } max={ meta.attributes.size.max } value={ attrs.size } onChange={ ( size ) => set( { size }, 'size' ) } />
			<AlignField value={ attrs.align } onChange={ ( align ) => set( { align } ) } />
			<ColorField label={ __( 'Color', 'smarto-email' ) } value={ attrs.color } fallback={ ctx.textColor } onChange={ ( color ) => set( { color }, 'color' ) } />
			<Spacing attrs={ attrs } set={ set } />
		</>
	);
}

export default {
	name: meta.name,
	title: __( 'Text', 'smarto-email' ),
	icon: 'text',
	richText: true,
	attributes: meta.attributes,
	Edit,
	Settings,
};
