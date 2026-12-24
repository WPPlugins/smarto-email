import { __ } from '@wordpress/i18n';
import meta from '../../../includes/Blocks/heading/email-block.json';
import Editable from '../../builder/Editable';
import { AlignField, ColorField, Field, RangeField, Segmented } from '../../design-system';
import Spacing from '../Spacing';

const LEVELS = [
	{ value: 'h1', label: 'H1' },
	{ value: 'h2', label: 'H2' },
	{ value: 'h3', label: 'H3' },
];

function Edit( { attrs, ctx, set } ) {
	const color = attrs.color || ctx.textColor;
	return (
		<Editable
			tagName={ attrs.level }
			value={ attrs.text }
			placeholder={ __( 'Write a heading', 'smarto-email' ) }
			onChange={ ( text ) => set( { text }, 'text' ) }
			style={ {
				margin: 0,
				fontFamily: ctx.font,
				fontSize: attrs.size,
				lineHeight: Math.round( attrs.size * 1.22 ) + 'px',
				fontWeight: 700,
				letterSpacing: '-0.01em',
				color,
				'--se-link': color,
			} }
		/>
	);
}

function Settings( { attrs, ctx, set } ) {
	return (
		<>
			<Field label={ __( 'Level', 'smarto-email' ) } help={ __( 'Tells screen readers how the email is ordered. It does not change the size.', 'smarto-email' ) }>
				<Segmented label={ __( 'Level', 'smarto-email' ) } options={ LEVELS } value={ attrs.level } onChange={ ( level ) => set( { level } ) } />
			</Field>
			<RangeField label={ __( 'Size', 'smarto-email' ) } min={ meta.attributes.size.min } max={ meta.attributes.size.max } value={ attrs.size } onChange={ ( size ) => set( { size }, 'size' ) } />
			<AlignField value={ attrs.align } onChange={ ( align ) => set( { align } ) } />
			<ColorField label={ __( 'Color', 'smarto-email' ) } value={ attrs.color } fallback={ ctx.textColor } onChange={ ( color ) => set( { color }, 'color' ) } />
			<Spacing attrs={ attrs } set={ set } />
		</>
	);
}

export default {
	name: meta.name,
	title: __( 'Heading', 'smarto-email' ),
	icon: 'heading',
	richText: true,
	attributes: meta.attributes,
	Edit,
	Settings,
};
