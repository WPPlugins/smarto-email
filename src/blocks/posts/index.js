import apiFetch from '@wordpress/api-fetch';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import meta from '../../../includes/Blocks/posts/email-block.json';
import { Field, RangeField, Segmented, SelectField, TextField, Toggle } from '../../design-system';
import Picker from '../Picker';
import Spacing from '../Spacing';

const ROUTE = '/smarto-email/v1/posts/cards';
const SEARCH = ROUTE + '?search=';
const CATEGORIES = '/smarto-email/v1/posts/categories';
const GAP = 16;
const THUMB = 120;
const answers = new Map();

const SOURCES = [
	{ value: 'latest', label: __( 'Latest posts', 'smarto-email' ) },
	{ value: 'category', label: __( 'Latest posts of a category', 'smarto-email' ) },
	{ value: 'picked', label: __( 'Posts I choose', 'smarto-email' ) },
];

const COLUMNS = [
	{ value: 0, label: __( 'List', 'smarto-email' ) },
	{ value: 1, label: '1' },
	{ value: 2, label: '2' },
	{ value: 3, label: '3' },
];

function query( attrs ) {
	if ( attrs.source === 'picked' ) {
		return attrs.ids.length ? ROUTE + '?source=picked&include=' + attrs.ids.join( ',' ) : '';
	}
	return ROUTE + '?source=' + attrs.source + '&category=' + ( attrs.source === 'category' ? attrs.category : 0 ) + '&count=' + attrs.count;
}

// Answers of the site, asked once for each address.
function useAnswer( path ) {
	const [ , setTick ] = useState( 0 );

	useEffect( () => {
		if ( ! path || answers.has( path ) ) {
			return;
		}
		let live = true;
		const done = ( items ) => {
			answers.set( path, items );
			if ( live ) {
				setTick( ( tick ) => tick + 1 );
			}
		};
		apiFetch( { path } )
			.then( ( result ) => done( result.items || [] ) )
			.catch( () => done( [] ) );
		return () => {
			live = false;
		};
	}, [ path ] );

	if ( ! path ) {
		return [];
	}
	return answers.has( path ) ? answers.get( path ) : null;
}

const cut = ( text, words ) => {
	const parts = String( text ).split( /\s+/ ).filter( Boolean );
	return parts.length > words ? parts.slice( 0, words ).join( ' ' ) + '…' : parts.join( ' ' );
};

function Details( { card, attrs, ctx } ) {
	const size = attrs.size;
	const line = { margin: 0, fontFamily: ctx.font, color: ctx.textColor };
	return (
		<>
			{ attrs.show_date && card.date && <div style={ { ...line, fontSize: Math.max( 11, size - 2 ), lineHeight: Math.round( Math.max( 11, size - 2 ) * 1.5 ) + 'px', paddingBottom: 4 } }>{ card.date }</div> }
			<div style={ { ...line, fontSize: attrs.title_size, lineHeight: Math.round( attrs.title_size * 1.3 ) + 'px', fontWeight: 700 } }>{ card.name }</div>
			{ attrs.show_excerpt && card.excerpt && <div style={ { ...line, fontSize: size, lineHeight: Math.round( size * 1.6 ) + 'px', paddingTop: 6 } }>{ cut( card.excerpt, attrs.excerpt_words ) }</div> }
			{ attrs.link_label.trim() !== '' && (
				<div style={ { ...line, fontSize: size, lineHeight: Math.round( size * 1.5 ) + 'px', paddingTop: 8, fontWeight: 600, color: ctx.linkColor, textDecoration: 'underline' } }>{ attrs.link_label }</div>
			) }
		</>
	);
}

function Edit( { attrs, ctx } ) {
	const cards = useAnswer( query( attrs ) );

	if ( cards === null ) {
		return <div className="se-block-empty">{ __( 'Loading the posts', 'smarto-email' ) }</div>;
	}
	if ( ! cards.length ) {
		return (
			<div className="se-block-empty">
				{ attrs.source === 'picked'
					? __( 'Choose the posts to show in the settings on the right.', 'smarto-email' )
					: __( 'No published post fits right now. While that is so, the email is sent without this block.', 'smarto-email' ) }
			</div>
		);
	}

	if ( attrs.columns === 0 ) {
		return (
			<div>
				{ cards.map( ( card, index ) => (
					<div
						key={ card.id }
						style={ {
							display: 'flex',
							gap: GAP,
							padding: ( index ? 16 : 0 ) + 'px 0 ' + ( index < cards.length - 1 ? 16 : 0 ) + 'px',
							borderBottom: index < cards.length - 1 ? '1px solid ' + ctx.lineColor : 0,
							textAlign: 'left',
						} }
					>
						{ attrs.show_image && card.image && <img src={ card.image } alt="" draggable="false" style={ { width: THUMB, height: 'auto', alignSelf: 'flex-start', borderRadius: 6, flex: 'none' } } /> }
						<div style={ { flex: 1, minWidth: 0 } }>
							<Details card={ card } attrs={ attrs } ctx={ ctx } />
						</div>
					</div>
				) ) }
			</div>
		);
	}

	return (
		<div style={ { display: 'grid', gridTemplateColumns: 'repeat(' + attrs.columns + ', minmax(0, 1fr))', columnGap: GAP, rowGap: 28, textAlign: 'left' } }>
			{ cards.map( ( card ) => (
				<div key={ card.id }>
					{ attrs.show_image && card.image && <img src={ card.image } alt="" draggable="false" style={ { display: 'block', width: '100%', height: 'auto', borderRadius: 6, marginBottom: 12 } } /> }
					<Details card={ card } attrs={ attrs } ctx={ ctx } />
				</div>
			) ) }
		</div>
	);
}

function Chosen( { attrs, set } ) {
	const cards = useAnswer( query( { source: 'picked', ids: attrs.ids } ) );
	const known = {};
	( cards || [] ).forEach( ( card ) => {
		known[ card.id ] = card;
	} );
	const chosen = attrs.ids.map( ( id ) => known[ id ] || { id, name: cards === null ? '…' : __( 'Not published any more', 'smarto-email' ), image: '' } );
	const full = attrs.ids.length >= meta.attributes.ids.max;

	const move = ( id, by ) => {
		const ids = attrs.ids.slice();
		const from = ids.indexOf( id );
		const to = from + by;
		if ( from < 0 || to < 0 || to >= ids.length ) {
			return;
		}
		ids.splice( to, 0, ids.splice( from, 1 )[ 0 ] );
		set( { ids } );
	};

	return (
		<Picker
			label={ __( 'Posts', 'smarto-email' ) }
			help={ full ? __( 'This is the most posts one block shows. Add another block for more.', 'smarto-email' ) : __( 'Search by title. Only published posts are shown in the email.', 'smarto-email' ) }
			placeholder={ __( 'Search posts', 'smarto-email' ) }
			path={ SEARCH }
			chosen={ chosen }
			onPick={ ( item ) => ! full && ! attrs.ids.includes( item.id ) && set( { ids: [ ...attrs.ids, item.id ] } ) }
			onRemove={ ( id ) => set( { ids: attrs.ids.filter( ( one ) => one !== id ) } ) }
			onMove={ move }
		/>
	);
}

function Settings( { attrs, set } ) {
	const picked = attrs.source === 'picked';
	const found = useAnswer( attrs.source === 'category' ? CATEGORIES : '' );
	const categories = [ { value: 0, label: __( 'Choose a category', 'smarto-email' ) }, ...( found || [] ) ];

	return (
		<>
			<SelectField
				label={ __( 'Show', 'smarto-email' ) }
				help={ picked ? undefined : __( 'The site fills this list when the email is sent, so it is always up to date.', 'smarto-email' ) }
				value={ attrs.source }
				options={ SOURCES }
				onChange={ ( source ) => set( { source } ) }
			/>
			{ picked && <Chosen attrs={ attrs } set={ set } /> }
			{ attrs.source === 'category' && <SelectField label={ __( 'Category', 'smarto-email' ) } value={ attrs.category } options={ categories } onChange={ ( category ) => set( { category: Number( category ) } ) } /> }
			{ ! picked && <RangeField label={ __( 'How many', 'smarto-email' ) } unit="" min={ meta.attributes.count.min } max={ meta.attributes.count.max } value={ attrs.count } onChange={ ( count ) => set( { count }, 'count' ) } /> }
			<Field label={ __( 'Columns', 'smarto-email' ) }>
				<Segmented label={ __( 'Columns', 'smarto-email' ) } options={ COLUMNS } value={ attrs.columns } onChange={ ( columns ) => set( { columns } ) } />
			</Field>
			<Toggle label={ __( 'Image', 'smarto-email' ) } checked={ attrs.show_image } onChange={ ( value ) => set( { show_image: value } ) } />
			<Toggle label={ __( 'Date', 'smarto-email' ) } checked={ attrs.show_date } onChange={ ( value ) => set( { show_date: value } ) } />
			<Toggle label={ __( 'Excerpt', 'smarto-email' ) } checked={ attrs.show_excerpt } onChange={ ( value ) => set( { show_excerpt: value } ) } />
			{ attrs.show_excerpt && (
				<RangeField
					label={ __( 'Words in the excerpt', 'smarto-email' ) }
					unit=""
					min={ meta.attributes.excerpt_words.min }
					max={ meta.attributes.excerpt_words.max }
					value={ attrs.excerpt_words }
					onChange={ ( words ) => set( { excerpt_words: words }, 'excerpt_words' ) }
				/>
			) }
			<TextField label={ __( 'Link label', 'smarto-email' ) } help={ __( 'Leave empty for no link below the post. The title always opens the post.', 'smarto-email' ) } value={ attrs.link_label } onChange={ ( label ) => set( { link_label: label }, 'link_label' ) } />
			<div className="se-row2">
				<RangeField
					label={ __( 'Title size', 'smarto-email' ) }
					min={ meta.attributes.title_size.min }
					max={ meta.attributes.title_size.max }
					value={ attrs.title_size }
					onChange={ ( size ) => set( { title_size: size }, 'title_size' ) }
				/>
				<RangeField label={ __( 'Text size', 'smarto-email' ) } min={ meta.attributes.size.min } max={ meta.attributes.size.max } value={ attrs.size } onChange={ ( size ) => set( { size }, 'size' ) } />
			</div>
			<Spacing attrs={ attrs } set={ set } />
		</>
	);
}

export default {
	name: meta.name,
	title: __( 'Posts', 'smarto-email' ),
	icon: 'posts',
	attributes: meta.attributes,
	Edit,
	Settings,
};
