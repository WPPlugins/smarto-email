import { __, sprintf } from '@wordpress/i18n';
import meta from '../../../includes/Blocks/table/email-block.json';
import Editable from '../../builder/Editable';
import { Field, RangeField, Segmented, Toggle } from '../../design-system';
import ItemList from '../ItemList';
import Spacing from '../Spacing';

const COLUMNS = [ 2, 3, 4 ].map( ( value ) => ( { value, label: String( value ) } ) );

const BORDERS = [
	{ value: 'none', label: __( 'None', 'smarto-email' ) },
	{ value: 'rows', label: __( 'Rows', 'smarto-email' ) },
	{ value: 'all', label: __( 'All', 'smarto-email' ) },
];

const blank = () => ( { c1: '', c2: '', c3: '', c4: '' } );

function Edit( { attrs, ctx, set } ) {
	const columns = Math.max( 2, Math.min( 4, attrs.columns ) );
	const keys = [ 'c1', 'c2', 'c3', 'c4' ].slice( 0, columns );
	if ( ! attrs.rows.length ) {
		return <div className="se-block-empty">{ __( 'Add the rows of this table in the settings on the right.', 'smarto-email' ) }</div>;
	}
	const line = '1px solid ' + ctx.lineColor;
	const change = ( at, key, value ) => set( { rows: attrs.rows.map( ( row, index ) => ( index === at ? { ...row, [ key ]: value } : row ) ) }, 'cell:' + at + key );

	return (
		<table style={ { width: '100%', borderCollapse: 'collapse', border: attrs.border === 'all' ? line : 0, fontFamily: ctx.font, fontSize: attrs.size, lineHeight: Math.round( attrs.size * 1.5 ) + 'px', color: ctx.textColor } }>
			<tbody>
				{ attrs.rows.map( ( row, at ) => {
					const head = attrs.header && at === 0;
					const body = attrs.header ? at - 1 : at;
					const last = at === attrs.rows.length - 1;
					let bottom = 0;
					if ( attrs.border === 'all' ) {
						bottom = line;
					} else if ( attrs.border === 'rows' && ! last ) {
						bottom = head ? '2px solid ' + ctx.lineColor : line;
					}
					return (
						<tr key={ at } style={ { background: attrs.striped && ! head && body % 2 === 1 && ctx.stripeColor ? ctx.stripeColor : 'transparent' } }>
							{ keys.map( ( key, index ) => (
								<td
									key={ key }
									style={ {
										padding: '9px 10px',
										borderBottom: bottom,
										borderRight: attrs.border === 'all' && index < columns - 1 ? line : 0,
										fontWeight: head ? 700 : 400,
										textAlign: attrs.last_right && index === columns - 1 ? 'right' : 'left',
										verticalAlign: 'top',
									} }
								>
									<Editable plain value={ row[ key ] } placeholder="…" onChange={ ( value ) => change( at, key, value ) } style={ { margin: 0 } } />
								</td>
							) ) }
						</tr>
					);
				} ) }
			</tbody>
		</table>
	);
}

function Settings( { attrs, set } ) {
	const columns = Math.max( 2, Math.min( 4, attrs.columns ) );
	const keys = [ 'c1', 'c2', 'c3', 'c4' ].slice( 0, columns );
	return (
		<>
			<Field label={ __( 'Columns', 'smarto-email' ) }>
				<Segmented label={ __( 'Columns', 'smarto-email' ) } options={ COLUMNS } value={ columns } onChange={ ( value ) => set( { columns: value } ) } />
			</Field>
			<ItemList
				label={ __( 'Rows', 'smarto-email' ) }
				help={ __( 'You can also type right in the table. A row with no text is left out of the email.', 'smarto-email' ) }
				items={ attrs.rows }
				max={ meta.attributes.rows.max }
				addLabel={ __( 'Add a row', 'smarto-email' ) }
				create={ blank }
				onChange={ ( rows, key ) => set( { rows }, key ) }
			>
				{ ( row, change ) => (
					<div className="se-item-cells">
						{ keys.map( ( key, index ) => (
							<input
								key={ key }
								className="se-input"
								type="text"
								/* translators: %d: number of the column. */
								aria-label={ sprintf( __( 'Column %d', 'smarto-email' ), index + 1 ) }
								value={ row[ key ] }
								onChange={ ( event ) => change( { [ key ]: event.target.value } ) }
							/>
						) ) }
					</div>
				) }
			</ItemList>
			<Toggle label={ __( 'First row is a heading', 'smarto-email' ) } checked={ attrs.header } onChange={ ( header ) => set( { header } ) } />
			<Toggle label={ __( 'Shade every second row', 'smarto-email' ) } checked={ attrs.striped } onChange={ ( striped ) => set( { striped } ) } />
			<Toggle label={ __( 'Last column on the right', 'smarto-email' ) } help={ __( 'Good for prices and numbers.', 'smarto-email' ) } checked={ attrs.last_right } onChange={ ( value ) => set( { last_right: value } ) } />
			<Field label={ __( 'Lines', 'smarto-email' ) }>
				<Segmented label={ __( 'Lines', 'smarto-email' ) } options={ BORDERS } value={ attrs.border } onChange={ ( border ) => set( { border } ) } />
			</Field>
			<RangeField label={ __( 'Size', 'smarto-email' ) } min={ meta.attributes.size.min } max={ meta.attributes.size.max } value={ attrs.size } onChange={ ( size ) => set( { size }, 'size' ) } />
			<Spacing attrs={ attrs } set={ set } />
		</>
	);
}

export default {
	name: meta.name,
	title: __( 'Table', 'smarto-email' ),
	icon: 'table',
	mobileSize: true,
	attributes: meta.attributes,
	Edit,
	Settings,
};
