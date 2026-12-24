import { __ } from '@wordpress/i18n';
import meta from '../../../includes/integrations/plugins/woocommerce/blocks/order-addresses/email-block.json';
import Spacing from '../../blocks/Spacing';
import { RangeField, Toggle } from '../../design-system';
import { lineStyle, lines, sample } from './sample';

function Edit( { attrs, ctx } ) {
	const parts = [];
	if ( attrs.show_billing ) {
		parts.push( [ __( 'Billing address', 'smarto-email' ), sample.billing ] );
	}
	if ( attrs.show_shipping ) {
		parts.push( [ __( 'Shipping address', 'smarto-email' ), sample.shipping ] );
	}
	if ( ! parts.length ) {
		return <div style={ lineStyle( ctx, attrs.size ) }>{ __( 'Both addresses are hidden.', 'smarto-email' ) }</div>;
	}
	return (
		<div style={ { display: 'flex', gap: 12 } }>
			{ parts.map( ( [ label, address ] ) => (
				<div key={ label } style={ { flex: 1, minWidth: 0 } }>
					<div style={ lineStyle( ctx, attrs.size, { fontWeight: 600, paddingBottom: 6 } ) }>{ label }</div>
					<div style={ { ...lineStyle( ctx, attrs.size ), lineHeight: Math.round( attrs.size * 1.6 ) + 'px' } }>{ lines( address ) }</div>
				</div>
			) ) }
		</div>
	);
}

function Settings( { attrs, set } ) {
	return (
		<>
			<Toggle label={ __( 'Billing address', 'smarto-email' ) } checked={ attrs.show_billing } onChange={ ( value ) => set( { show_billing: value } ) } />
			<Toggle
				label={ __( 'Shipping address', 'smarto-email' ) }
				help={ __( 'Left out by itself when the order needs no shipping.', 'smarto-email' ) }
				checked={ attrs.show_shipping }
				onChange={ ( value ) => set( { show_shipping: value } ) }
			/>
			<RangeField label={ __( 'Size', 'smarto-email' ) } min={ meta.attributes.size.min } max={ meta.attributes.size.max } value={ attrs.size } onChange={ ( size ) => set( { size }, 'size' ) } />
			<Spacing attrs={ attrs } set={ set } />
		</>
	);
}

export default {
	name: meta.name,
	title: __( 'Addresses', 'smarto-email' ),
	icon: 'address',
	group: 'woocommerce',
	attributes: meta.attributes,
	Edit,
	Settings,
};
