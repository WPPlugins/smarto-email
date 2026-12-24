import { __ } from '@wordpress/i18n';
import { Icon } from '../../design-system';
import ProLink from './ProLink';
import ProMark from './ProMark';
import './pro.css';

const POINTS = [
	__( 'More templates, sorted by category, with a search.', 'smarto-email' ),
	__( 'See the whole email before you pick it.', 'smarto-email' ),
	__( 'One click opens it in the builder, with its pictures copied to your media library.', 'smarto-email' ),
];

export default function LibraryPreview() {
	return (
		<section className="se-card se-pro-library">
			<h2 className="se-title se-pro-heading">
				{ __( 'Template library', 'smarto-email' ) }
				<ProMark />
			</h2>
			<p className="se-pro-lead">
				{ __( 'A growing set of ready emails made for this builder. The library is part of Smarto Email Pro. The templates on this site stay free.', 'smarto-email' ) }
			</p>
			<ul className="se-pro-points">
				{ POINTS.map( ( point ) => (
					<li key={ point }>
						<Icon name="check" size={ 14 } />
						{ point }
					</li>
				) ) }
			</ul>
			<div className="se-pro-actions">
				<ProLink />
			</div>
		</section>
	);
}
