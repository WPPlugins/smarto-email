import { __, sprintf } from '@wordpress/i18n';
import meta from '../../../includes/integrations/plugins/woocommerce/blocks/order-items/email-block.json';
import Spacing from '../../blocks/Spacing';
import { RangeField, Toggle } from '../../design-system';
import { lineStyle, sample } from './sample';

function Edit( { attrs, ctx } ) {
	const border = '1px solid ' + ctx.lineColor;
	const small = Math.max( 12, attrs.size - 2 );
	return (
		<div style={ { borderTop: border } }>
			{ sample.items.map( ( item, index ) => (
				<div key={ index } style={ { display: 'flex', gap: 12, padding: '12px 0', borderBottom: border } }>
					{ attrs.show_images && item.image && <img src={ item.image } alt="" width="48" height="48" style={ { width: 48, height: 48, borderRadius: 6, objectFit: 'cover', flex: 'none' } } /> }
					<div style={ { flex: 1, minWidth: 0 } }>
						<div style={ lineStyle( ctx, attrs.size, { fontWeight: 600 } ) }>
							{ item.name } <span style={ { fontWeight: 400 } }>&times; { item.quantity }</span>
						</div>
						{ attrs.show_sku && item.sku && (
							<div style={ lineStyle( ctx, small, { paddingTop: 2 } ) }>
								{
									/* translators: %s: product SKU */
									sprintf( __( 'SKU: %s', 'smarto-email' ), item.sku )
								}
							</div>
						) }
						{ ( item.meta || [] ).map( ( entry, at ) => (
							<div key={ at } style={ lineStyle( ctx, small, { paddingTop: 2 } ) }>
								{ entry.label }: { entry.value }
							</div>
						) ) }
					</div>
					<div style={ lineStyle( ctx, attrs.size, { whiteSpace: 'nowrap' } ) }>{ item.total }</div>
				</div>
			) ) }
		</div>
	);
}

function Settings( { attrs, set } ) {
	return (
		<>
			<p className="se-panel-hint">{ __( 'Shows the products of the order the email is about. The builder shows a sample order.', 'smarto-email' ) }</p>
			<Toggle label={ __( 'Product images', 'smarto-email' ) } checked={ attrs.show_images } onChange={ ( value ) => set( { show_images: value } ) } />
			<Toggle label={ __( 'SKU', 'smarto-email' ) } checked={ attrs.show_sku } onChange={ ( value ) => set( { show_sku: value } ) } />
			<RangeField label={ __( 'Size', 'smarto-email' ) } min={ meta.attributes.size.min } max={ meta.attributes.size.max } value={ attrs.size } onChange={ ( size ) => set( { size }, 'size' ) } />
			<Spacing attrs={ attrs } set={ set } />
		</>
	);
}

export default {
	name: meta.name,
	title: __( 'Order items', 'smarto-email' ),
	icon: 'cart',
	group: 'woocommerce',
	attributes: meta.attributes,
	Edit,
	Settings,
};
