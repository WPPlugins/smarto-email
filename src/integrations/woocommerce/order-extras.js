import { __ } from '@wordpress/i18n';
import meta from '../../../includes/integrations/plugins/woocommerce/blocks/order-extras/email-block.json';
import Spacing from '../../blocks/Spacing';
import { SelectField } from '../../design-system';
import { lineStyle } from './sample';

const PARTS = [
	{ value: 'before', label: __( 'Pay instructions, such as bank details', 'smarto-email' ) },
	{ value: 'after', label: __( 'Download links and extra order details', 'smarto-email' ) },
];

function Edit( { attrs, ctx } ) {
	const text =
		attrs.part === 'before'
			? __( 'Pay instructions of the payment method show here, such as bank details for a bank transfer.', 'smarto-email' )
			: __( 'Download links and details that other plugins add to the order show here. Empty when there are none.', 'smarto-email' );
	return <div style={ { ...lineStyle( ctx, 15 ), padding: '10px 12px', border: '1px dashed ' + ctx.lineColor, borderRadius: 6 } }>{ text }</div>;
}

function Settings( { attrs, set } ) {
	return (
		<>
			<p className="se-panel-hint">{ __( 'Keeps what payment methods and other plugins add to order emails. It takes no room when they add nothing.', 'smarto-email' ) }</p>
			<SelectField label={ __( 'Show', 'smarto-email' ) } value={ attrs.part } options={ PARTS } onChange={ ( part ) => set( { part } ) } />
			<Spacing attrs={ attrs } set={ set } />
		</>
	);
}

export default {
	name: meta.name,
	title: __( 'Payment and extras', 'smarto-email' ),
	icon: 'card',
	group: 'woocommerce',
	attributes: meta.attributes,
	Edit,
	Settings,
};
