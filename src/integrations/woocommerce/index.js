import coupon from './coupon';
import './store.css';
import emailContent from './email-content';
import orderAddresses from './order-addresses';
import orderExtras from './order-extras';
import orderItems from './order-items';
import orderTotals from './order-totals';
import products from './products';

export default {
	key: 'woocommerce',
	label: 'WooCommerce',
	blocks: [ orderItems, orderTotals, orderAddresses, orderExtras, emailContent, products, coupon ],
};
