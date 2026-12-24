import { __ } from '@wordpress/i18n';
import meta from '../../../includes/Blocks/video/email-block.json';
import { AlignField, Button, Field, Icon, RangeField, Segmented, TextField } from '../../design-system';
import config from '../../lib/config';
import { chooseImage } from '../media-library';
import Spacing from '../Spacing';

const PLAY = 64;

const BUTTONS = [
	{ value: 'dark', label: __( 'Dark', 'smarto-email' ) },
	{ value: 'light', label: __( 'Light', 'smarto-email' ) },
];

function Edit( { attrs, set } ) {
	if ( ! attrs.image ) {
		return (
			<button type="button" className="se-image-empty" onClick={ () => chooseImage( ( file ) => set( { image: file.url, alt: attrs.alt || file.alt } ) ) }>
				<Icon name="video" size={ 20 } />
				{ __( 'Choose a cover image', 'smarto-email' ) }
			</button>
		);
	}
	let margin = '0';
	if ( attrs.align === 'center' ) {
		margin = '0 auto';
	} else if ( attrs.align === 'right' ) {
		margin = '0 0 0 auto';
	}
	return (
		<div
			role="img"
			aria-label={ attrs.alt }
			style={ {
				display: 'flex',
				alignItems: 'center',
				justifyContent: 'center',
				width: attrs.width + '%',
				aspectRatio: '16 / 9',
				margin,
				borderRadius: attrs.radius,
				background: '#16201b url("' + encodeURI( attrs.image ) + '") center / cover no-repeat',
			} }
		>
			<img src={ config.assetsUrl + 'img/play-' + attrs.play + '.png' } alt="" width={ PLAY } height={ PLAY } draggable="false" />
		</div>
	);
}

function Settings( { attrs, set } ) {
	return (
		<>
			<TextField
				label={ __( 'Video address', 'smarto-email' ) }
				help={ __( 'Inboxes do not play videos. The cover image opens this address.', 'smarto-email' ) }
				placeholder="https://"
				value={ attrs.url }
				onChange={ ( url ) => set( { url }, 'url' ) }
			/>
			<Field label={ __( 'Cover image', 'smarto-email' ) }>
				<div className="se-row2">
					<Button onClick={ () => chooseImage( ( file ) => set( { image: file.url, alt: attrs.alt || file.alt } ) ) }>
						{ attrs.image ? __( 'Replace', 'smarto-email' ) : __( 'Choose', 'smarto-email' ) }
					</Button>
					<Button variant="quiet" disabled={ ! attrs.image } onClick={ () => set( { image: '' } ) }>
						{ __( 'Remove', 'smarto-email' ) }
					</Button>
				</div>
			</Field>
			<TextField
				label={ __( 'Description', 'smarto-email' ) }
				help={ __( 'Read aloud by screen readers and shown when images are off.', 'smarto-email' ) }
				value={ attrs.alt }
				onChange={ ( alt ) => set( { alt }, 'alt' ) }
			/>
			<Field label={ __( 'Play button', 'smarto-email' ) }>
				<Segmented label={ __( 'Play button', 'smarto-email' ) } options={ BUTTONS } value={ attrs.play } onChange={ ( play ) => set( { play } ) } />
			</Field>
			<RangeField label={ __( 'Width', 'smarto-email' ) } unit="%" min={ meta.attributes.width.min } max={ 100 } value={ attrs.width } onChange={ ( width ) => set( { width }, 'width' ) } />
			<AlignField value={ attrs.align } onChange={ ( align ) => set( { align } ) } />
			<RangeField label={ __( 'Corner radius', 'smarto-email' ) } min={ 0 } max={ meta.attributes.radius.max } value={ attrs.radius } onChange={ ( radius ) => set( { radius }, 'radius' ) } />
			<Spacing attrs={ attrs } set={ set } />
		</>
	);
}

export default {
	name: meta.name,
	title: __( 'Video', 'smarto-email' ),
	icon: 'video',
	attributes: meta.attributes,
	Edit,
	Settings,
};
