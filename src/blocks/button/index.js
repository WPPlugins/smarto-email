import { __ } from '@wordpress/i18n';
import meta from '../../../includes/Blocks/button/email-block.json';
import Editable from '../../builder/Editable';
import { AlignField, ColorField, RangeField, TextField, Toggle } from '../../design-system';
import Spacing from '../Spacing';

function Edit( { attrs, ctx, set } ) {
	return (
		<Editable
			tagName="span"
			plain
			value={ attrs.label }
			placeholder={ __( 'Button label', 'smarto-email' ) }
			onChange={ ( label ) => set( { label }, 'label' ) }
			style={ {
				display: attrs.full_width ? 'block' : 'inline-block',
				padding: '13px 26px',
				borderRadius: attrs.radius,
				background: attrs.bg || ctx.buttonBg,
				color: attrs.color || ctx.buttonColor,
				fontFamily: ctx.font,
				fontSize: 15,
				lineHeight: '20px',
				fontWeight: 600,
				textAlign: 'center',
			} }
		/>
	);
}

function Settings( { attrs, ctx, set } ) {
	return (
		<>
			<TextField label={ __( 'Label', 'smarto-email' ) } value={ attrs.label } onChange={ ( label ) => set( { label }, 'label' ) } />
			<TextField
				label={ __( 'Link', 'smarto-email' ) }
				help={ __( 'A web address, or a merge tag such as {{site_url}}.', 'smarto-email' ) }
				placeholder="https://"
				value={ attrs.url }
				onChange={ ( url ) => set( { url }, 'url' ) }
			/>
			<AlignField value={ attrs.align } onChange={ ( align ) => set( { align } ) } />
			<Toggle label={ __( 'Full width', 'smarto-email' ) } checked={ attrs.full_width } onChange={ ( value ) => set( { full_width: value } ) } />
			<RangeField label={ __( 'Corner radius', 'smarto-email' ) } min={ 0 } max={ meta.attributes.radius.max } value={ attrs.radius } onChange={ ( radius ) => set( { radius }, 'radius' ) } />
			<ColorField label={ __( 'Fill', 'smarto-email' ) } value={ attrs.bg } fallback={ ctx.buttonBg } onChange={ ( bg ) => set( { bg }, 'bg' ) } />
			<ColorField label={ __( 'Label color', 'smarto-email' ) } value={ attrs.color } fallback={ ctx.buttonColor } onChange={ ( color ) => set( { color }, 'color' ) } />
			<Spacing attrs={ attrs } set={ set } />
		</>
	);
}

export default {
	name: meta.name,
	title: __( 'Button', 'smarto-email' ),
	icon: 'button',
	attributes: meta.attributes,
	Edit,
	Settings,
};
