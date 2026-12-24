import { __ } from '@wordpress/i18n';
import meta from '../../../includes/Blocks/image/email-block.json';
import { AlignField, Button, Field, Icon, RangeField, TextField } from '../../design-system';
import config from '../../lib/config';
import { chooseImage } from '../media-library';
import Spacing from '../Spacing';

function Edit( { attrs, set } ) {
	if ( ! attrs.url ) {
		return (
			<button type="button" className="se-image-empty" onClick={ () => chooseImage( ( file ) => set( file ) ) }>
				<Icon name="image" size={ 20 } />
				{ __( 'Choose an image', 'smarto-email' ) }
			</button>
		);
	}
	let margin = '0';
	if ( attrs.align === 'center' ) {
		margin = '0 auto';
	} else if ( attrs.align === 'right' ) {
		margin = '0 0 0 auto';
	}
	return <img src={ attrs.url } alt={ attrs.alt } draggable="false" style={ { display: 'block', width: attrs.width + '%', height: 'auto', margin, borderRadius: attrs.radius } } />;
}

function Settings( { attrs, set } ) {
	const brand = config.brand || {};
	return (
		<>
			<Field label={ __( 'Image', 'smarto-email' ) }>
				<div className="se-row2">
					<Button onClick={ () => chooseImage( ( file ) => set( attrs.alt ? { url: file.url } : file ) ) }>
						{ attrs.url ? __( 'Replace', 'smarto-email' ) : __( 'Choose', 'smarto-email' ) }
					</Button>
					<Button variant="quiet" disabled={ ! attrs.url } onClick={ () => set( { url: '' } ) }>
						{ __( 'Remove', 'smarto-email' ) }
					</Button>
				</div>
				{ brand.logo_url && attrs.url !== brand.logo_url && (
					<Button variant="quiet" onClick={ () => set( { url: brand.logo_url, alt: brand.logo_alt || attrs.alt } ) }>
						{ __( 'Use the brand logo', 'smarto-email' ) }
					</Button>
				) }
			</Field>
			<TextField label={ __( 'Image address', 'smarto-email' ) } placeholder="https://" value={ attrs.url } onChange={ ( url ) => set( { url }, 'url' ) } />
			<TextField
				label={ __( 'Description', 'smarto-email' ) }
				help={ __( 'Read aloud by screen readers and shown when images are off.', 'smarto-email' ) }
				value={ attrs.alt }
				onChange={ ( alt ) => set( { alt }, 'alt' ) }
			/>
			<TextField label={ __( 'Link', 'smarto-email' ) } placeholder="https://" value={ attrs.link } onChange={ ( link ) => set( { link }, 'link' ) } />
			<RangeField label={ __( 'Width', 'smarto-email' ) } unit="%" min={ meta.attributes.width.min } max={ 100 } value={ attrs.width } onChange={ ( width ) => set( { width }, 'width' ) } />
			<AlignField value={ attrs.align } onChange={ ( align ) => set( { align } ) } />
			<RangeField label={ __( 'Corner radius', 'smarto-email' ) } min={ 0 } max={ meta.attributes.radius.max } value={ attrs.radius } onChange={ ( radius ) => set( { radius }, 'radius' ) } />
			<Spacing attrs={ attrs } set={ set } />
		</>
	);
}

export default {
	name: meta.name,
	title: __( 'Image', 'smarto-email' ),
	icon: 'image',
	attributes: meta.attributes,
	Edit,
	Settings,
};
