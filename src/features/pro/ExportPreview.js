import { __ } from '@wordpress/i18n';
import { Dialog, Icon } from '../../design-system';
import ProLink from './ProLink';
import ProMark from './ProMark';
import './pro.css';

const POINTS = [
	__( 'The email as HTML, MJML or plain text.', 'smarto-email' ),
	__( 'Merge tags turned into the codes of the email service you send with.', 'smarto-email' ),
	__( 'Copy the code or download it as a file.', 'smarto-email' ),
];

export default function ExportPreview( { onClose } ) {
	return (
		<Dialog title={ __( 'Export code', 'smarto-email' ) } onClose={ onClose } actions={ <ProMark /> } footer={ <ProLink /> }>
			<p>{ __( 'Take the code of this email to another tool. Export is part of Smarto Email Pro.', 'smarto-email' ) }</p>
			<ul className="se-pro-points">
				{ POINTS.map( ( point ) => (
					<li key={ point }>
						<Icon name="check" size={ 14 } />
						{ point }
					</li>
				) ) }
			</ul>
		</Dialog>
	);
}
