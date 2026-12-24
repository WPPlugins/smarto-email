import { __ } from '@wordpress/i18n';
import meta from '../../../includes/integrations/plugins/woocommerce/blocks/email-content/email-block.json';
import Spacing from '../../blocks/Spacing';
import { lineStyle } from './sample';

function Edit( { ctx } ) {
	return (
		<div style={ { ...lineStyle( ctx, 15 ), padding: '10px 12px', border: '1px dashed ' + ctx.lineColor, borderRadius: 6 } }>
			{ __( 'The content WooCommerce wrote for this email shows here.', 'smarto-email' ) }
		</div>
	);
}

function Settings( { attrs, set } ) {
	return (
		<>
			<p className="se-panel-hint">{ __( 'Shows what WooCommerce or one of its extensions wrote for this email, in the look of your design. Use it for emails that have no blocks of their own.', 'smarto-email' ) }</p>
			<Spacing attrs={ attrs } set={ set } />
		</>
	);
}

export default {
	name: meta.name,
	title: __( 'Original content', 'smarto-email' ),
	icon: 'text',
	group: 'woocommerce',
	attributes: meta.attributes,
	Edit,
	Settings,
};
