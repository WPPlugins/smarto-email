import apiFetch from '@wordpress/api-fetch';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import meta from '../../../includes/integrations/plugins/woocommerce/blocks/products/email-block.json';
import Spacing from '../../blocks/Spacing';
import { Field, RangeField, Segmented, SelectField, TextField, Toggle } from '../../design-system';
import config from '../../lib/config';
import Picker from '../../blocks/Picker';
import { lineStyle } from './sample';

const ROUTE = '/smarto-email/v1/wc/product-cards';
const SEARCH = ROUTE + '?search=';
const woo = ( config.integrations && config.integrations.woocommerce ) || {};
const answers = new Map();

const SOURCES = [
	{ value: 'newest', label: __( 'Newest products', 'smarto-email' ) },
	{ value: 'sale', label: __( 'Products on sale', 'smarto-email' ) },
	{ value: 'featured', label: __( 'Featured products', 'smarto-email' ) },
	{ value: 'best', label: __( 'Best selling products', 'smarto-email' ) },
	{ value: 'picked', label: __( 'Products I choose', 'smarto-email' ) },
];

const COLUMNS = [
	{ value: 1, label: __( 'List', 'smarto-email' ) },
	{ value: 2, label: '2' },
	{ value: 3, label: '3' },
];

const ALIGN = [
	{ value: 'left', label: __( 'Left', 'smarto-email' ), icon: 'align-left' },
	{ value: 'center', label: __( 'Center', 'smarto-email' ), icon: 'align-center' },
];

function query( attrs ) {
	if ( attrs.source === 'picked' ) {
		return attrs.ids.length ? ROUTE + '?source=picked&include=' + attrs.ids.join( ',' ) : '';
	}
	return ROUTE + '?source=' + attrs.source + '&category=' + attrs.category + '&count=' + attrs.count;
}

// The cards the email would show right now. Asked once for each set of settings.
function useCards( attrs ) {
	const path = query( attrs );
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

function Details( { card, attrs, ctx, align } ) {
	return (
		<>
			<div style={ lineStyle( ctx, attrs.size, { fontWeight: 600, lineHeight: Math.round( attrs.size * 1.4 ) + 'px' } ) }>{ card.name }</div>
			{ attrs.show_price && card.price && (
				<div style={ lineStyle( ctx, attrs.size, { paddingTop: 2, fontWeight: card.was ? 600 : 400 } ) }>
					{ card.was && <span style={ { textDecoration: 'line-through', fontWeight: 400, marginRight: 8 } }>{ card.was }</span> }
					{ card.price }
				</div>
			) }
			{ attrs.show_button && attrs.button_label.trim() !== '' && (
				<div style={ { paddingTop: 12, textAlign: align } }>
					<span
						style={ {
							display: 'inline-block',
							padding: '9px 16px',
							borderRadius: 6,
							background: ctx.buttonBg,
							color: ctx.buttonColor,
							fontFamily: ctx.font,
							fontSize: 14,
							lineHeight: '18px',
							fontWeight: 600,
						} }
					>
						{ attrs.button_label }
					</span>
				</div>
			) }
		</>
	);
}

function Edit( { attrs, ctx } ) {
	const cards = useCards( attrs );

	if ( cards === null ) {
		return <div className="se-store-empty">{ __( 'Loading the products', 'smarto-email' ) }</div>;
	}
	if ( ! cards.length ) {
		return (
			<div className="se-store-empty">
				{ attrs.source === 'picked'
					? __( 'Choose the products to show in the settings on the right.', 'smarto-email' )
					: __( 'No product of the store fits right now. While that is so, the email is sent without this block.', 'smarto-email' ) }
			</div>
		);
	}

	if ( attrs.columns === 1 ) {
		return (
			<div>
				{ cards.map( ( card, index ) => (
					<div
						key={ card.id }
						style={ {
							display: 'flex',
							gap: 16,
							padding: ( index ? 16 : 0 ) + 'px 0 ' + ( index < cards.length - 1 ? 16 : 0 ) + 'px',
							borderBottom: index < cards.length - 1 ? '1px solid ' + ctx.lineColor : 0,
							textAlign: 'left',
						} }
					>
						{ attrs.show_image && card.image && <img src={ card.image } alt="" style={ { width: 96, height: 'auto', alignSelf: 'flex-start', borderRadius: 6, flex: 'none' } } /> }
						<div style={ { flex: 1, minWidth: 0 } }>
							<Details card={ card } attrs={ attrs } ctx={ ctx } align="left" />
						</div>
					</div>
				) ) }
			</div>
		);
	}

	return (
		<div style={ { display: 'grid', gridTemplateColumns: 'repeat(' + attrs.columns + ', minmax(0, 1fr))', columnGap: 16, rowGap: 24, textAlign: attrs.align } }>
			{ cards.map( ( card ) => (
				<div key={ card.id }>
					{ attrs.show_image && card.image && <img src={ card.image } alt="" style={ { display: 'block', width: '100%', height: 'auto', borderRadius: 6, marginBottom: 12 } } /> }
					<Details card={ card } attrs={ attrs } ctx={ ctx } align={ attrs.align } />
				</div>
			) ) }
		</div>
	);
}

function Chosen( { attrs, set } ) {
	const cards = useCards( { source: 'picked', ids: attrs.ids } );
	const known = {};
	( cards || [] ).forEach( ( card ) => {
		known[ card.id ] = card;
	} );
	const chosen = attrs.ids.map( ( id ) => known[ id ] || { id, name: cards === null ? '…' : __( 'Not in the store any more', 'smarto-email' ), image: '' } );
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
			label={ __( 'Products', 'smarto-email' ) }
			help={ full ? __( 'This is the most products one block shows. Add another block for more.', 'smarto-email' ) : __( 'Search by name or SKU. Only published products are shown in the email.', 'smarto-email' ) }
			placeholder={ __( 'Search products', 'smarto-email' ) }
			path={ SEARCH }
			chosen={ chosen }
			onPick={ ( item ) => ! full && set( { ids: [ ...attrs.ids, item.id ] } ) }
			onRemove={ ( id ) => set( { ids: attrs.ids.filter( ( one ) => one !== id ) } ) }
			onMove={ move }
		/>
	);
}

function Settings( { attrs, set } ) {
	const picked = attrs.source === 'picked';
	const categories = [ { value: 0, label: __( 'All categories', 'smarto-email' ) }, ...( woo.categories || [] ) ];

	return (
		<>
			<SelectField
				label={ __( 'Show', 'smarto-email' ) }
				help={ picked ? undefined : __( 'The store fills this list when the email is sent, so it is always up to date. Products that are out of stock are left out.', 'smarto-email' ) }
				value={ attrs.source }
				options={ SOURCES }
				onChange={ ( source ) => set( { source } ) }
			/>
			{ picked && <Chosen attrs={ attrs } set={ set } /> }
			{ ! picked && (
				<>
					<SelectField label={ __( 'Category', 'smarto-email' ) } value={ attrs.category } options={ categories } onChange={ ( category ) => set( { category: Number( category ) } ) } />
					<RangeField label={ __( 'How many', 'smarto-email' ) } unit="" min={ meta.attributes.count.min } max={ meta.attributes.count.max } value={ attrs.count } onChange={ ( count ) => set( { count }, 'count' ) } />
				</>
			) }
			<Field label={ __( 'Layout', 'smarto-email' ) }>
				<Segmented label={ __( 'Layout', 'smarto-email' ) } options={ COLUMNS } value={ attrs.columns } onChange={ ( columns ) => set( { columns } ) } />
			</Field>
			{ attrs.columns > 1 && (
				<Field label={ __( 'Alignment', 'smarto-email' ) }>
					<Segmented label={ __( 'Alignment', 'smarto-email' ) } iconOnly options={ ALIGN } value={ attrs.align } onChange={ ( align ) => set( { align } ) } />
				</Field>
			) }
			<Toggle label={ __( 'Image', 'smarto-email' ) } checked={ attrs.show_image } onChange={ ( value ) => set( { show_image: value } ) } />
			<Toggle label={ __( 'Price', 'smarto-email' ) } checked={ attrs.show_price } onChange={ ( value ) => set( { show_price: value } ) } />
			<Toggle label={ __( 'Button', 'smarto-email' ) } checked={ attrs.show_button } onChange={ ( value ) => set( { show_button: value } ) } />
			{ attrs.show_button && <TextField label={ __( 'Button label', 'smarto-email' ) } value={ attrs.button_label } onChange={ ( label ) => set( { button_label: label }, 'button_label' ) } /> }
			<RangeField label={ __( 'Size', 'smarto-email' ) } min={ meta.attributes.size.min } max={ meta.attributes.size.max } value={ attrs.size } onChange={ ( size ) => set( { size }, 'size' ) } />
			<Spacing attrs={ attrs } set={ set } />
		</>
	);
}

export default {
	name: meta.name,
	title: __( 'Products', 'smarto-email' ),
	icon: 'products',
	group: 'woocommerce',
	attributes: meta.attributes,
	Edit,
	Settings,
};
