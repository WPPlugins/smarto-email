import config from '../lib/config';
import woocommerce from '../integrations/woocommerce';
import button from './button';
import countdown from './countdown';
import divider from './divider';
import footer from './footer';
import heading from './heading';
import image from './image';
import media from './media';
import menu from './menu';
import posts from './posts';
import social from './social';
import spacer from './spacer';
import table from './table';
import text from './text';
import video from './video';

const core = { heading, text, button, image, divider, spacer, media, video, social, menu, posts, table, countdown, footer };

// Blocks of a supported plugin show only while that plugin is active on the site.
const active = config.integrations || {};
export const blockGroups = [ woocommerce ].filter( ( group ) => active[ group.key ] );

export const blocks = { ...core };
blockGroups.forEach( ( group ) => {
	group.blocks.forEach( ( block ) => {
		blocks[ block.name ] = block;
	} );
} );

export const blockList = Object.values( core );

// What a new block starts with on top of its defaults, such as the links of the brand.
export function initialOf( type ) {
	const block = blocks[ type ];
	return block && block.initial ? block.initial() : {};
}

export function defaultsOf( type ) {
	const block = blocks[ type ];
	const defaults = {};
	if ( block ) {
		Object.keys( block.attributes ).forEach( ( key ) => {
			defaults[ key ] = block.attributes[ key ].default;
		} );
	}
	return defaults;
}
