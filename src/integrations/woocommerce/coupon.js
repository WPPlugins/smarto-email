import { __ } from '@wordpress/i18n';
import meta from '../../../includes/integrations/plugins/woocommerce/blocks/coupon/email-block.json';
import Spacing from '../../blocks/Spacing';
import Editable from '../../builder/Editable';
import { AlignField, ColorField, RangeField, SelectField, TextField } from '../../design-system';
import Picker from '../../blocks/Picker';
import { lineStyle } from './sample';

const COUPONS = '/smarto-email/v1/wc/coupons?search=';

const FRAMES = [
	{ value: 'dashed', label: __( 'Dashed line', 'smarto-email' ) },
	{ value: 'solid', label: __( 'Thin line', 'smarto-email' ) },
	{ value: 'filled', label: __( 'Filled', 'smarto-email' ) },
];

function look( attrs, ctx ) {
	const bg = attrs.bg || ( attrs.frame === 'filled' ? ctx.tintColor : '' );
	const text = bg ? ctx.baseTextColor : ctx.textColor;
	let border = '1px solid ' + ctx.lineColor;
	if ( attrs.frame === 'dashed' ) {
		border = '2px dashed ' + ctx.linkColor;
	} else if ( attrs.frame === 'filled' ) {
		border = 0;
	}
	return { bg, text, border };
}

function Edit( { attrs, ctx, set } ) {
	const { bg, text, border } = look( attrs, ctx );
	return (
		<div style={ { padding: 24, border, borderRadius: attrs.radius, background: bg || undefined, textAlign: attrs.align } }>
			<Editable
				tagName="div"
				plain
				value={ attrs.label }
				placeholder={ __( 'Line above the code', 'smarto-email' ) }
				onChange={ ( label ) => set( { label }, 'label' ) }
				style={ lineStyle( ctx, 14, { paddingBottom: 6, color: text } ) }
			/>
			<Editable
				tagName="div"
				plain
				value={ attrs.code }
				placeholder={ __( 'CODE', 'smarto-email' ) }
				onChange={ ( code ) => set( { code }, 'code' ) }
				style={ {
					margin: 0,
					fontFamily: 'Consolas, Menlo, Monaco, monospace',
					fontSize: attrs.code_size,
					lineHeight: Math.round( attrs.code_size * 1.3 ) + 'px',
					fontWeight: 700,
					letterSpacing: '0.06em',
					color: attrs.color || text,
				} }
			/>
			<Editable
				tagName="div"
				plain
				value={ attrs.note }
				placeholder={ __( 'Line below the code', 'smarto-email' ) }
				onChange={ ( note ) => set( { note }, 'note' ) }
				style={ lineStyle( ctx, 14, { paddingTop: 8, color: text } ) }
			/>
			{ attrs.button_label.trim() !== '' && (
				<div style={ { paddingTop: 16 } }>
					<Editable
						tagName="span"
						plain
						value={ attrs.button_label }
						placeholder={ __( 'Button label', 'smarto-email' ) }
						onChange={ ( label ) => set( { button_label: label }, 'button_label' ) }
						style={ {
							display: 'inline-block',
							padding: '11px 22px',
							borderRadius: 6,
							background: bg ? ctx.accentColor : ctx.buttonBg,
							color: bg ? ctx.onAccentColor : ctx.buttonColor,
							fontFamily: ctx.font,
							fontSize: 15,
							lineHeight: '20px',
							fontWeight: 600,
						} }
					/>
				</div>
			) }
		</div>
	);
}

function Settings( { attrs, ctx, set } ) {
	const { bg, text } = look( attrs, ctx );
	return (
		<>
			<Picker
				label={ __( 'Use a coupon of the store', 'smarto-email' ) }
				help={ __( 'Fills in the code and what it gives. Everybody who gets the email sees this same code.', 'smarto-email' ) }
				placeholder={ __( 'Search coupons', 'smarto-email' ) }
				path={ COUPONS }
				closeOnPick
				onPick={ ( item ) => set( { code: item.name, note: item.note || attrs.note } ) }
			/>
			<TextField
				label={ __( 'Code', 'smarto-email' ) }
				help={ __( 'A code, or a merge tag that holds one. The block is left out of the email when this is empty.', 'smarto-email' ) }
				value={ attrs.code }
				onChange={ ( code ) => set( { code }, 'code' ) }
			/>
			<TextField label={ __( 'Line above the code', 'smarto-email' ) } value={ attrs.label } onChange={ ( label ) => set( { label }, 'label' ) } />
			<TextField label={ __( 'Line below the code', 'smarto-email' ) } value={ attrs.note } onChange={ ( note ) => set( { note }, 'note' ) } />
			<TextField
				label={ __( 'Button label', 'smarto-email' ) }
				help={ __( 'Leave empty for no button.', 'smarto-email' ) }
				value={ attrs.button_label }
				onChange={ ( label ) => set( { button_label: label }, 'button_label' ) }
			/>
			{ attrs.button_label.trim() !== '' && (
				<TextField
					label={ __( 'Button link', 'smarto-email' ) }
					help={ __( 'A web address, or a merge tag such as {{site_url}}.', 'smarto-email' ) }
					placeholder="https://"
					value={ attrs.url }
					onChange={ ( url ) => set( { url }, 'url' ) }
				/>
			) }
			<SelectField label={ __( 'Frame', 'smarto-email' ) } value={ attrs.frame } options={ FRAMES } onChange={ ( frame ) => set( { frame } ) } />
			<AlignField value={ attrs.align } onChange={ ( align ) => set( { align } ) } />
			<RangeField label={ __( 'Code size', 'smarto-email' ) } min={ meta.attributes.code_size.min } max={ meta.attributes.code_size.max } value={ attrs.code_size } onChange={ ( size ) => set( { code_size: size }, 'code_size' ) } />
			<RangeField label={ __( 'Corner radius', 'smarto-email' ) } min={ 0 } max={ meta.attributes.radius.max } value={ attrs.radius } onChange={ ( radius ) => set( { radius }, 'radius' ) } />
			<ColorField label={ __( 'Fill', 'smarto-email' ) } value={ attrs.bg } fallback={ bg || ctx.background } onChange={ ( value ) => set( { bg: value }, 'bg' ) } />
			<ColorField label={ __( 'Code color', 'smarto-email' ) } value={ attrs.color } fallback={ text } onChange={ ( color ) => set( { color }, 'color' ) } />
			<Spacing attrs={ attrs } set={ set } />
		</>
	);
}

export default {
	name: meta.name,
	title: __( 'Coupon', 'smarto-email' ),
	icon: 'coupon',
	group: 'woocommerce',
	attributes: meta.attributes,
	Edit,
	Settings,
};
