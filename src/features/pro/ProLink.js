import { __ } from '@wordpress/i18n';
import { Icon } from '../../design-system';
import config from '../../lib/config';

export default function ProLink() {
	return (
		<a className="se-btn is-primary" href={ config.pro.url } target="_blank" rel="noopener noreferrer">
			{ __( 'See Smarto Email Pro', 'smarto-email' ) }
			<Icon name="external" size={ 14 } />
			<span className="screen-reader-text">{ __( '(opens in a new tab)', 'smarto-email' ) }</span>
		</a>
	);
}
