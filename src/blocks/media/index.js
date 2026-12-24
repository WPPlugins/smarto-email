import { __ } from '@wordpress/i18n';
import meta from '../../../includes/Blocks/media/email-block.json';
import Editable from '../../builder/Editable';
import { Button, Field, Icon, RangeField, Segmented, TextField, Toggle } from '../../design-system';
import { chooseImage } from '../media-library';
import Spacing from '../Spacing';

const GAP = 20;

const SIDES = [
	{ value: 'left', label: __( 'Image left', 'smarto-email' ) },
	{ value: 'right', label: __( 'Image right', 'smarto-email' ) },
];

const VALIGN = [
	{ value: 'top', label: __( 'Top', 'smarto-email' ) },
	{ value: 'middle', label: __( 'Middle', 'smarto-email' ) },
];

function Edit( { attrs, ctx, set } ) {
	const picture = attrs.image ? (
		<img src={ attrs.image } alt={ attrs.alt } draggable="false" style={ { display: 'block', width: '100%', height: 'auto', borderRadius: attrs.radius } } />
	) : (
		<button type="button" className="se-image-empty" onClick={ () => chooseImage( ( file ) => set( { image: file.url, alt: attrs.alt || file.alt } ) ) }>
			<Icon name="image" size={ 20 } />
			{ __( 'Choose an image', 'smarto-email' ) }
		</button>
	);

	return (
		<div style={ { display: 'flex', flexDirection: attrs.side === 'right' ? 'row-reverse' : 'row', alignItems: attrs.valign === 'middle' ? 'center' : 'flex-start', gap: GAP, textAlign: 'left' } }>
			<div style={ { flex: 'none', width: 'calc(' + attrs.image_width + '% - ' + GAP / 2 + 'px)' } }>{ picture }</div>
			<div style={ { flex: 1, minWidth: 0 } }>
				<Editable
					plain
					value={ attrs.title }
					placeholder={ __( 'Headline', 'smarto-email' ) }
					onChange={ ( title ) => set( { title }, 'title' ) }
					style={ {
						margin: 0,
						paddingBottom: 6,
						fontFamily: ctx.font,
						fontSize: attrs.title_size,
						lineHeight: Math.round( attrs.title_size * 1.25 ) + 'px',
						fontWeight: 700,
						color: ctx.textColor,
					} }
				/>
				<Editable
					value={ attrs.html }
					placeholder={ __( 'Write a few words', 'smarto-email' ) }
					onChange={ ( html ) => set( { html }, 'html' ) }
					style={ {
						margin: 0,
						fontFamily: ctx.font,
						fontSize: attrs.size,
						lineHeight: Math.round( attrs.size * 1.6 ) + 'px',
						color: ctx.textColor,
						'--se-link': ctx.linkColor,
					} }
				/>
				{ attrs.label.trim() !== '' && (
					<div style={ { paddingTop: 14 } }>
						<span
							style={ {
								display: 'inline-block',
								padding: '13px 26px',
								borderRadius: 6,
								background: ctx.buttonBg,
								color: ctx.buttonColor,
								fontFamily: ctx.font,
								fontSize: 15,
								lineHeight: '20px',
								fontWeight: 600,
							} }
						>
							{ attrs.label }
						</span>
					</div>
				) }
			</div>
		</div>
	);
}

function Settings( { attrs, set } ) {
	return (
		<>
			<Field label={ __( 'Image', 'smarto-email' ) }>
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
			<Field label={ __( 'Layout', 'smarto-email' ) }>
				<Segmented label={ __( 'Layout', 'smarto-email' ) } options={ SIDES } value={ attrs.side } onChange={ ( side ) => set( { side } ) } />
			</Field>
			<Field label={ __( 'Line up', 'smarto-email' ) }>
				<Segmented label={ __( 'Line up', 'smarto-email' ) } options={ VALIGN } value={ attrs.valign } onChange={ ( valign ) => set( { valign } ) } />
			</Field>
			<RangeField
				label={ __( 'Image width', 'smarto-email' ) }
				unit="%"
				min={ meta.attributes.image_width.min }
				max={ meta.attributes.image_width.max }
				value={ attrs.image_width }
				onChange={ ( width ) => set( { image_width: width }, 'image_width' ) }
			/>
			<RangeField label={ __( 'Corner radius', 'smarto-email' ) } min={ 0 } max={ meta.attributes.radius.max } value={ attrs.radius } onChange={ ( radius ) => set( { radius }, 'radius' ) } />
			<div className="se-row2">
				<RangeField
					label={ __( 'Headline size', 'smarto-email' ) }
					min={ meta.attributes.title_size.min }
					max={ meta.attributes.title_size.max }
					value={ attrs.title_size }
					onChange={ ( size ) => set( { title_size: size }, 'title_size' ) }
				/>
				<RangeField label={ __( 'Text size', 'smarto-email' ) } min={ meta.attributes.size.min } max={ meta.attributes.size.max } value={ attrs.size } onChange={ ( size ) => set( { size }, 'size' ) } />
			</div>
			<TextField
				label={ __( 'Button label', 'smarto-email' ) }
				help={ __( 'Leave empty for no button.', 'smarto-email' ) }
				value={ attrs.label }
				onChange={ ( label ) => set( { label }, 'label' ) }
			/>
			<TextField
				label={ __( 'Link', 'smarto-email' ) }
				help={ __( 'Opened by the button and the image.', 'smarto-email' ) }
				placeholder="https://"
				value={ attrs.url }
				onChange={ ( url ) => set( { url }, 'url' ) }
			/>
			<Toggle
				label={ __( 'Stack on small screens', 'smarto-email' ) }
				help={ __( 'The image goes above the text on phones.', 'smarto-email' ) }
				checked={ attrs.stack }
				onChange={ ( stack ) => set( { stack } ) }
			/>
			<Spacing attrs={ attrs } set={ set } />
		</>
	);
}

export default {
	name: meta.name,
	title: __( 'Image and text', 'smarto-email' ),
	icon: 'media',
	richText: true,
	attributes: meta.attributes,
	Edit,
	Settings,
};
