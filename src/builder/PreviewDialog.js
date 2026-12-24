import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { Badge, Dialog, Segmented } from '../design-system';
import * as api from '../lib/api';
import { kilobytes } from '../lib/format';

const VIEWS = [
	{ value: 'desktop', label: __( 'Desktop', 'smarto-email' ), icon: 'desktop' },
	{ value: 'mobile', label: __( 'Mobile', 'smarto-email' ), icon: 'mobile' },
	{ value: 'dark', label: __( 'Dark', 'smarto-email' ), icon: 'moon' },
	{ value: 'text', label: __( 'Plain text', 'smarto-email' ), icon: 'text' },
];

// Links in the preview open in a new tab, so the builder is never replaced.
const withBase = ( html ) => ( /<head[^>]*>/i.test( html ) ? html.replace( /<head[^>]*>/i, ( head ) => head + '<base target="_blank">' ) : '<base target="_blank">' + html );

export default function PreviewDialog( { content, onClose } ) {
	const [ view, setView ] = useState( 'desktop' );
	const [ result, setResult ] = useState( null );
	const [ error, setError ] = useState( '' );

	const dark = view === 'dark';
	const darkOn = !! ( content.doc.settings.dark && content.doc.settings.dark.on );

	useEffect( () => {
		let live = true;
		setResult( null );
		api.render( { document: content.doc, subject: content.subject, ...( dark ? { dark: true } : {} ) } )
			.then( ( data ) => live && setResult( data ) )
			.catch( ( reason ) => live && setError( api.messageOf( reason ) ) );
		return () => {
			live = false;
		};
	}, [ content, dark ] );

	let body = <div className="se-loading">{ __( 'Building the preview', 'smarto-email' ) }</div>;
	if ( error ) {
		body = <div className="se-empty">{ error }</div>;
	} else if ( result && view === 'text' ) {
		body = <pre className="se-preview-text">{ result.text }</pre>;
	} else if ( result ) {
		body = (
			<div className="se-preview-stage">
				<iframe
					className={ 'se-preview-frame' + ( view === 'mobile' ? ' is-mobile' : '' ) }
					title={ __( 'Email preview', 'smarto-email' ) }
					sandbox="allow-popups allow-popups-to-escape-sandbox"
					srcDoc={ withBase( result.html ) }
				/>
			</div>
		);
	}

	return (
		<Dialog wide title={ __( 'Preview', 'smarto-email' ) } onClose={ onClose } actions={ <Segmented label={ __( 'View', 'smarto-email' ) } options={ VIEWS } value={ view } onChange={ setView } /> }>
			{ result && (
				<div className="se-preview-meta">
					<div>
						<span className="se-muted">{ __( 'Subject', 'smarto-email' ) }</span>
						<strong>{ result.subject || __( '(no subject)', 'smarto-email' ) }</strong>
					</div>
					<Badge tone={ result.size.over ? 'warn' : 'good' }>
						{ sprintf(
							/* translators: 1: size of the email in kilobytes, 2: size limit in kilobytes. */
							__( '%1$s of %2$s KB', 'smarto-email' ),
							kilobytes( result.size.bytes ),
							kilobytes( result.size.limit )
						) }
					</Badge>
				</div>
			) }
			{ dark && (
				<p className="se-panel-hint">
					{ darkOn
						? __( 'How the email looks in an inbox that uses your dark colors. Some inboxes change colors on their own.', 'smarto-email' )
						: __( 'This email has no own dark colors yet. Turn on "Dark mode" in the email settings to choose them.', 'smarto-email' ) }
				</p>
			) }
			{ body }
		</Dialog>
	);
}
