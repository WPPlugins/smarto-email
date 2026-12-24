import { __ } from '@wordpress/i18n';
import meta from '../../../includes/Blocks/social/email-block.json';
import { AlignField, ColorField, Field, RangeField, Segmented } from '../../design-system';
import config from '../../lib/config';
import ItemList from '../ItemList';
import { isLight } from '../media-library';
import Spacing from '../Spacing';

export const NETWORKS = [
	[ 'facebook', 'Facebook' ],
	[ 'instagram', 'Instagram' ],
	[ 'x', 'X' ],
	[ 'linkedin', 'LinkedIn' ],
	[ 'youtube', 'YouTube' ],
	[ 'tiktok', 'TikTok' ],
	[ 'pinterest', 'Pinterest' ],
	[ 'whatsapp', 'WhatsApp' ],
	[ 'telegram', 'Telegram' ],
	[ 'threads', 'Threads' ],
	[ 'github', 'GitHub' ],
	[ 'discord', 'Discord' ],
	[ 'reddit', 'Reddit' ],
	[ 'snapchat', 'Snapchat' ],
	[ 'vimeo', 'Vimeo' ],
	[ 'spotify', 'Spotify' ],
	[ 'medium', 'Medium' ],
	[ 'mastodon', 'Mastodon' ],
	[ 'rss', 'RSS' ],
	[ 'website', __( 'Website', 'smarto-email' ) ],
	[ 'email', __( 'Email', 'smarto-email' ) ],
];

const NAMES = Object.fromEntries( NETWORKS );

const STYLES = [
	{ value: 'solid', label: __( 'Filled', 'smarto-email' ) },
	{ value: 'plain', label: __( 'Icon only', 'smarto-email' ) },
];

const SHAPES = [
	{ value: 'circle', label: __( 'Circle', 'smarto-email' ) },
	{ value: 'rounded', label: __( 'Rounded', 'smarto-email' ) },
	{ value: 'square', label: __( 'Square', 'smarto-email' ) },
];

function Edit( { attrs, ctx } ) {
	if ( ! attrs.items.length ) {
		return <div className="se-block-empty">{ __( 'Add your social profiles in the settings on the right.', 'smarto-email' ) }</div>;
	}
	const solid = attrs.style === 'solid';
	const bg = attrs.bg || ctx.buttonBg;
	const set = isLight( solid ? bg : ctx.textColor ) === solid ? 'dark' : 'light';
	const size = attrs.size;
	const glyph = solid ? Math.round( size * 0.5 ) : size;
	const pad = Math.floor( ( size - glyph ) / 2 );
	let radius = 0;
	if ( attrs.shape === 'circle' ) {
		radius = size;
	} else if ( attrs.shape === 'rounded' ) {
		radius = Math.round( size * 0.25 );
	}

	return (
		<div style={ { fontSize: 0, lineHeight: 0 } }>
			{ attrs.items.map( ( item, index ) => (
				<span
					key={ index }
					title={ item.url ? NAMES[ item.network ] : __( 'No address yet. It is left out of the email.', 'smarto-email' ) }
					style={ {
						display: 'inline-block',
						marginLeft: index ? attrs.gap : 0,
						padding: pad,
						borderRadius: radius,
						background: solid ? bg : 'transparent',
						opacity: item.url ? 1 : 0.35,
						verticalAlign: 'middle',
					} }
				>
					<img src={ config.assetsUrl + 'social/' + set + '/' + item.network + '.png' } alt={ NAMES[ item.network ] } width={ glyph } height={ glyph } draggable="false" style={ { display: 'block' } } />
				</span>
			) ) }
		</div>
	);
}

function Settings( { attrs, ctx, set } ) {
	const options = NETWORKS.map( ( [ value, label ] ) => ( { value, label } ) );
	return (
		<>
			<ItemList
				label={ __( 'Profiles', 'smarto-email' ) }
				help={ __( 'A profile without an address is left out of the email.', 'smarto-email' ) }
				items={ attrs.items }
				max={ meta.attributes.items.max }
				addLabel={ __( 'Add a profile', 'smarto-email' ) }
				create={ () => ( { network: ( options.find( ( option ) => ! attrs.items.some( ( item ) => item.network === option.value ) ) || options[ 0 ] ).value, url: '' } ) }
				onChange={ ( items, key ) => set( { items }, key ) }
			>
				{ ( item, change ) => (
					<>
						<select className="se-select" aria-label={ __( 'Network', 'smarto-email' ) } value={ item.network } onChange={ ( event ) => change( { network: event.target.value } ) }>
							{ options.map( ( option ) => (
								<option key={ option.value } value={ option.value }>
									{ option.label }
								</option>
							) ) }
						</select>
						<input className="se-input" type="text" aria-label={ __( 'Address', 'smarto-email' ) } placeholder="https://" value={ item.url } onChange={ ( event ) => change( { url: event.target.value } ) } />
					</>
				) }
			</ItemList>
			<Field label={ __( 'Style', 'smarto-email' ) }>
				<Segmented label={ __( 'Style', 'smarto-email' ) } options={ STYLES } value={ attrs.style } onChange={ ( style ) => set( { style } ) } />
			</Field>
			{ attrs.style === 'solid' && (
				<>
					<Field label={ __( 'Shape', 'smarto-email' ) }>
						<Segmented label={ __( 'Shape', 'smarto-email' ) } options={ SHAPES } value={ attrs.shape } onChange={ ( shape ) => set( { shape } ) } />
					</Field>
					<ColorField label={ __( 'Fill', 'smarto-email' ) } value={ attrs.bg } fallback={ ctx.buttonBg } onChange={ ( bg ) => set( { bg }, 'bg' ) } />
				</>
			) }
			<div className="se-row2">
				<RangeField label={ __( 'Size', 'smarto-email' ) } min={ meta.attributes.size.min } max={ meta.attributes.size.max } value={ attrs.size } onChange={ ( size ) => set( { size }, 'size' ) } />
				<RangeField label={ __( 'Space between', 'smarto-email' ) } min={ meta.attributes.gap.min } max={ meta.attributes.gap.max } value={ attrs.gap } onChange={ ( gap ) => set( { gap }, 'gap' ) } />
			</div>
			<AlignField value={ attrs.align } onChange={ ( align ) => set( { align } ) } />
			<Spacing attrs={ attrs } set={ set } />
		</>
	);
}

export default {
	name: meta.name,
	title: __( 'Social links', 'smarto-email' ),
	icon: 'social',
	attributes: meta.attributes,
	initial: () => {
		const links = ( config.brand && config.brand.social ) || [];
		return links.length ? { items: links.map( ( link ) => ( { ...link } ) ) } : {};
	},
	Edit,
	Settings,
};
