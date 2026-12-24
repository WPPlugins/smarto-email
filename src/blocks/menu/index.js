import { Fragment } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import meta from '../../../includes/Blocks/menu/email-block.json';
import { AlignField, ColorField, Field, RangeField, Segmented, Toggle } from '../../design-system';
import ItemList from '../ItemList';
import Spacing from '../Spacing';

const SEPARATORS = [
	{ value: 'none', label: __( 'None', 'smarto-email' ) },
	{ value: 'dot', label: '·' },
	{ value: 'bar', label: '|' },
];

const MARKS = { dot: '·', bar: '|' };

function Edit( { attrs, ctx } ) {
	const items = attrs.items.filter( ( item ) => item.label.trim() !== '' );
	if ( ! items.length ) {
		return <div className="se-block-empty">{ __( 'Add the links of this menu in the settings on the right.', 'smarto-email' ) }</div>;
	}
	const color = attrs.color || ctx.textColor;
	const mark = MARKS[ attrs.separator ];
	const gap = <span style={ { display: 'inline-block', width: attrs.gap } } />;

	return (
		<div style={ { fontFamily: ctx.font, fontSize: attrs.size, lineHeight: Math.round( attrs.size * 1.9 ) + 'px', color } }>
			{ items.map( ( item, index ) => (
				<Fragment key={ index }>
					{ index > 0 && gap }
					{ index > 0 && mark && (
						<>
							<span style={ { opacity: 0.5 } }>{ mark }</span>
							{ gap }
						</>
					) }
					<span style={ { whiteSpace: 'nowrap', fontWeight: attrs.bold ? 600 : 400, textDecoration: attrs.underline ? 'underline' : 'none' } }>{ item.label }</span>
				</Fragment>
			) ) }
		</div>
	);
}

function Settings( { attrs, ctx, set } ) {
	return (
		<>
			<ItemList
				label={ __( 'Links', 'smarto-email' ) }
				help={ __( 'An address can be a merge tag such as {{site_url}}.', 'smarto-email' ) }
				items={ attrs.items }
				max={ meta.attributes.items.max }
				addLabel={ __( 'Add a link', 'smarto-email' ) }
				create={ () => ( { label: __( 'Link', 'smarto-email' ), url: '{{site_url}}' } ) }
				onChange={ ( items, key ) => set( { items }, key ) }
			>
				{ ( item, change ) => (
					<>
						<input className="se-input" type="text" aria-label={ __( 'Label', 'smarto-email' ) } placeholder={ __( 'Label', 'smarto-email' ) } value={ item.label } onChange={ ( event ) => change( { label: event.target.value } ) } />
						<input className="se-input" type="text" aria-label={ __( 'Address', 'smarto-email' ) } placeholder="https://" value={ item.url } onChange={ ( event ) => change( { url: event.target.value } ) } />
					</>
				) }
			</ItemList>
			<Field label={ __( 'Mark between links', 'smarto-email' ) }>
				<Segmented label={ __( 'Mark between links', 'smarto-email' ) } options={ SEPARATORS } value={ attrs.separator } onChange={ ( separator ) => set( { separator } ) } />
			</Field>
			<div className="se-row2">
				<RangeField label={ __( 'Size', 'smarto-email' ) } min={ meta.attributes.size.min } max={ meta.attributes.size.max } value={ attrs.size } onChange={ ( size ) => set( { size }, 'size' ) } />
				<RangeField label={ __( 'Space between', 'smarto-email' ) } min={ meta.attributes.gap.min } max={ meta.attributes.gap.max } value={ attrs.gap } onChange={ ( gap ) => set( { gap }, 'gap' ) } />
			</div>
			<AlignField value={ attrs.align } onChange={ ( align ) => set( { align } ) } />
			<Toggle label={ __( 'Bold', 'smarto-email' ) } checked={ attrs.bold } onChange={ ( bold ) => set( { bold } ) } />
			<Toggle label={ __( 'Underline', 'smarto-email' ) } checked={ attrs.underline } onChange={ ( underline ) => set( { underline } ) } />
			<ColorField label={ __( 'Color', 'smarto-email' ) } value={ attrs.color } fallback={ ctx.textColor } onChange={ ( color ) => set( { color }, 'color' ) } />
			<Spacing attrs={ attrs } set={ set } />
		</>
	);
}

export default {
	name: meta.name,
	title: __( 'Menu', 'smarto-email' ),
	icon: 'menu',
	mobileSize: true,
	attributes: meta.attributes,
	Edit,
	Settings,
};
