import { __ } from '@wordpress/i18n';
import meta from '../../../includes/Blocks/footer/email-block.json';
import Editable from '../../builder/Editable';
import { AlignField, ColorField, RangeField, TextField, Toggle } from '../../design-system';
import Spacing from '../Spacing';

function Edit( { attrs, ctx, set } ) {
	const color = attrs.color || ctx.textColor;
	const line = { margin: 0, fontFamily: ctx.font, fontSize: attrs.size, lineHeight: Math.round( attrs.size * 1.6 ) + 'px', color };
	return (
		<>
			<Editable value={ attrs.html } placeholder={ __( 'Company name and address', 'smarto-email' ) } onChange={ ( html ) => set( { html }, 'html' ) } style={ { ...line, '--se-link': color } } />
			{ attrs.unsubscribe && attrs.unsubscribe_label.trim() !== '' && (
				<div style={ { ...line, paddingTop: 6 } }>
					<span style={ { textDecoration: 'underline' } }>{ attrs.unsubscribe_label }</span>
				</div>
			) }
		</>
	);
}

function Settings( { attrs, ctx, set } ) {
	return (
		<>
			<Toggle
				label={ __( 'Unsubscribe link', 'smarto-email' ) }
				help={ __( 'Shown in newsletters and automations. Emails of the site itself, such as a password reset, leave it out.', 'smarto-email' ) }
				checked={ attrs.unsubscribe }
				onChange={ ( unsubscribe ) => set( { unsubscribe } ) }
			/>
			{ attrs.unsubscribe && (
				<TextField label={ __( 'Unsubscribe label', 'smarto-email' ) } value={ attrs.unsubscribe_label } onChange={ ( label ) => set( { unsubscribe_label: label }, 'unsubscribe_label' ) } />
			) }
			<RangeField label={ __( 'Size', 'smarto-email' ) } min={ meta.attributes.size.min } max={ meta.attributes.size.max } value={ attrs.size } onChange={ ( size ) => set( { size }, 'size' ) } />
			<AlignField value={ attrs.align } onChange={ ( align ) => set( { align } ) } />
			<ColorField label={ __( 'Color', 'smarto-email' ) } value={ attrs.color } fallback={ ctx.textColor } onChange={ ( color ) => set( { color }, 'color' ) } />
			<Spacing attrs={ attrs } set={ set } />
		</>
	);
}

export default {
	name: meta.name,
	title: __( 'Footer', 'smarto-email' ),
	icon: 'footer',
	richText: true,
	mobileSize: true,
	attributes: meta.attributes,
	Edit,
	Settings,
};
