import { __ } from '@wordpress/i18n';
import config from '../../lib/config';
import ProMark from './ProMark';
import './pro.css';

// A short line about a part of a screen that Smarto Email Pro adds. Shown only while the previews are on.
export default function ProNote( { children } ) {
	if ( ! config.pro || ! config.pro.previews ) {
		return null;
	}
	return (
		<p className="se-pro-note">
			<ProMark />
			<span>{ children }</span>
			<a href={ config.pro.url } target="_blank" rel="noopener noreferrer">
				{ __( 'See Smarto Email Pro', 'smarto-email' ) }
				<span className="screen-reader-text">{ __( '(opens in a new tab)', 'smarto-email' ) }</span>
			</a>
		</p>
	);
}
