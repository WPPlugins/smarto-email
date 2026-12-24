import { __ } from '@wordpress/i18n';
import './pro.css';

export default function ProMark() {
	return (
		<span className="se-pro-mark">
			{ __( 'Pro', 'smarto-email' ) }
		</span>
	);
}
