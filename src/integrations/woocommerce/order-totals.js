import { __ } from '@wordpress/i18n';
import meta from '../../../includes/integrations/plugins/woocommerce/blocks/order-totals/email-block.json';
import Spacing from '../../blocks/Spacing';
import { RangeField } from '../../design-system';
import { lineStyle, lines, sample } from './sample';

function Edit( { attrs, ctx } ) {
	return (
		<div>
			{ sample.totals.map( ( total, index ) => {
				const style = lineStyle( ctx, total.main ? attrs.size + 2 : attrs.size, total.main ? { fontWeight: 700 } : {} );
				const row = total.main ? { paddingTop: 12, borderTop: '1px solid ' + ctx.lineColor } : { paddingBottom: 8 };
				return (
					<div key={ index } style={ { display: 'flex', justifyContent: 'space-between', gap: 12, ...row } }>
						<div style={ style }>{ total.label }</div>
						<div style={ { ...style, textAlign: 'right' } }>{ lines( total.value ) }</div>
					</div>
				);
			} ) }
		</div>
	);
}

function Settings( { attrs, set } ) {
	return (
		<>
			<p className="se-panel-hint">{ __( 'Shows the totals WooCommerce lists for the order: subtotal, shipping, taxes, payment method and total.', 'smarto-email' ) }</p>
			<RangeField label={ __( 'Size', 'smarto-email' ) } min={ meta.attributes.size.min } max={ meta.attributes.size.max } value={ attrs.size } onChange={ ( size ) => set( { size }, 'size' ) } />
			<Spacing attrs={ attrs } set={ set } />
		</>
	);
}

export default {
	name: meta.name,
	title: __( 'Order totals', 'smarto-email' ),
	icon: 'totals',
	group: 'woocommerce',
	attributes: meta.attributes,
	Edit,
	Settings,
};
