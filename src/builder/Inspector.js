import { __ } from '@wordpress/i18n';
import { blocks } from '../blocks';
import { ColorField, Field, RangeField, Segmented, SelectField, TextField, Toggle } from '../design-system';
import config from '../lib/config';
import { missingBlock } from './Canvas';
import { rowContext } from './context';
import { BlockExtras, DarkSettings, Reuse, RowExtras, Section } from './Extras';
import { LAYOUTS, findBlock, findRow, layoutOf, sameLayout, setLayout, updateBlock, updateColors, updateRow, updateSettings } from './document';
import LayoutGlyph, { layoutLabel } from './LayoutGlyph';
import { EMAIL } from './reducer';

const COLORS = [
	[ 'page', __( 'Page background', 'smarto-email' ) ],
	[ 'surface', __( 'Content background', 'smarto-email' ) ],
	[ 'tint', __( 'Tint background', 'smarto-email' ) ],
	[ 'text', __( 'Text', 'smarto-email' ) ],
	[ 'accent', __( 'Accent', 'smarto-email' ) ],
	[ 'on_accent', __( 'Text on accent', 'smarto-email' ) ],
	[ 'line', __( 'Lines', 'smarto-email' ) ],
];

const TONES = [
	{ value: 'surface', label: __( 'Plain', 'smarto-email' ) },
	{ value: 'tint', label: __( 'Tint', 'smarto-email' ) },
	{ value: 'accent', label: __( 'Accent', 'smarto-email' ) },
	{ value: 'custom', label: __( 'Custom', 'smarto-email' ) },
];

const sameColors = ( a, b ) => COLORS.every( ( [ key ] ) => String( a[ key ] ).toLowerCase() === String( b[ key ] ).toLowerCase() );

function EmailSettings( { content, actions } ) {
	const settings = content.doc.settings;
	const sender = { name: '', email: '', reply_to: '', ...( settings.sender || {} ) };
	const setSender = ( patch ) => actions.changeDoc( ( doc ) => updateSettings( doc, { sender: { ...sender, ...patch } } ), { coalesce: 'sender-' + Object.keys( patch )[ 0 ] } );
	const looks = config.looks || [];
	const fonts = Object.keys( config.fonts || {} ).map( ( key ) => ( { value: key, label: config.fonts[ key ].label } ) );

	return (
		<>
			<Section title={ __( 'Inbox', 'smarto-email' ) }>
				<TextField
					label={ __( 'Subject', 'smarto-email' ) }
					value={ content.subject }
					onChange={ ( subject ) => actions.change( ( current ) => ( { ...current, subject } ), { coalesce: 'subject' } ) }
				/>
				<TextField
					multiline
					label={ __( 'Preview text', 'smarto-email' ) }
					help={ __( 'Shown after the subject in most inboxes.', 'smarto-email' ) }
					value={ settings.preheader }
					onChange={ ( preheader ) => actions.changeDoc( ( doc ) => updateSettings( doc, { preheader } ), { coalesce: 'preheader' } ) }
				/>
			</Section>
			<Section title={ __( 'Sender', 'smarto-email' ) }>
				<TextField label={ __( 'From name', 'smarto-email' ) } value={ sender.name } onChange={ ( name ) => setSender( { name } ) } />
				<TextField label={ __( 'From address', 'smarto-email' ) } value={ sender.email } onChange={ ( email ) => setSender( { email } ) } />
				<TextField
					label={ __( 'Reply-to address', 'smarto-email' ) }
					help={ __( 'Only for this email. Leave a field empty to use the sender from Settings. An address that is not complete is not saved.', 'smarto-email' ) }
					value={ sender.reply_to }
					onChange={ ( reply_to ) => setSender( { reply_to } ) }
				/>
			</Section>
			<Section title={ __( 'Tracking', 'smarto-email' ) }>
				<Toggle
					label={ __( 'Count opens and clicks', 'smarto-email' ) }
					help={ __( 'Switch this off for an email that should go out untouched. Counting itself is switched on under Settings.', 'smarto-email' ) }
					checked={ settings.tracking !== 'off' }
					onChange={ ( on ) => actions.changeDoc( ( doc ) => updateSettings( doc, { tracking: on ? 'on' : 'off' } ) ) }
				/>
			</Section>
			<Section title={ __( 'Look', 'smarto-email' ) }>
				<div className="se-looks">
					{ looks.map( ( look ) => (
						<button
							key={ look.slug }
							type="button"
							className="se-look"
							aria-pressed={ sameColors( look.colors, settings.colors ) }
							onClick={ () => actions.changeDoc( ( doc ) => updateSettings( doc, { look: look.slug, colors: { ...look.colors } } ) ) }
						>
							<span className="se-look-chip" style={ { background: look.colors.page } }>
								<i style={ { background: look.colors.surface } } />
								<i style={ { background: look.colors.accent } } />
								<i style={ { background: look.colors.tint } } />
							</span>
							{ look.title }
						</button>
					) ) }
				</div>
				<p className="se-field-help">{ __( 'A look sets all seven colors at once. You can still change each one below.', 'smarto-email' ) }</p>
			</Section>
			<Section title={ __( 'Type and size', 'smarto-email' ) }>
				<SelectField label={ __( 'Font', 'smarto-email' ) } options={ fonts } value={ settings.font } onChange={ ( font ) => actions.changeDoc( ( doc ) => updateSettings( doc, { font } ) ) } />
				<RangeField
					label={ __( 'Email width', 'smarto-email' ) }
					min={ 480 }
					max={ 720 }
					step={ 10 }
					value={ settings.width }
					onChange={ ( width ) => actions.changeDoc( ( doc ) => updateSettings( doc, { width } ), { coalesce: 'width' } ) }
				/>
			</Section>
			<Section title={ __( 'Colors', 'smarto-email' ) }>
				{ COLORS.map( ( [ key, label ] ) => (
					<ColorField
						key={ key }
						label={ label }
						value={ settings.colors[ key ] }
						onChange={ ( value ) => actions.changeDoc( ( doc ) => updateColors( doc, { [ key ]: value } ), { coalesce: 'color:' + key } ) }
					/>
				) ) }
			</Section>
			<DarkSettings settings={ settings } labels={ COLORS } actions={ actions } />
		</>
	);
}

function RowSettings( { doc, row, actions } ) {
	const colors = doc.settings.colors;
	const layout = layoutOf( row );
	const set = ( patch, coalesce ) => actions.changeDoc( ( current ) => updateRow( current, row.id, patch ), { coalesce: coalesce ? row.id + ':' + coalesce : undefined } );

	return (
		<>
			<Section title={ __( 'Background', 'smarto-email' ) }>
				<Field label={ __( 'Style', 'smarto-email' ) }>
					<Segmented label={ __( 'Style', 'smarto-email' ) } options={ TONES } value={ row.tone } onChange={ ( tone ) => set( { tone } ) } />
				</Field>
				{ row.tone === 'custom' && (
					<>
						<ColorField label={ __( 'Background', 'smarto-email' ) } value={ row.bg } fallback={ colors.surface } onChange={ ( bg ) => set( { bg }, 'bg' ) } />
						<ColorField label={ __( 'Text', 'smarto-email' ) } value={ row.color } fallback={ colors.text } onChange={ ( color ) => set( { color }, 'color' ) } />
					</>
				) }
			</Section>
			<Section title={ __( 'Columns', 'smarto-email' ) }>
				<div className="se-layouts">
					{ LAYOUTS.map( ( widths ) => (
						<button
							key={ widths.join( '-' ) }
							type="button"
							className="se-layout"
							aria-pressed={ sameLayout( widths, layout ) }
							aria-label={ layoutLabel( widths ) }
							title={ layoutLabel( widths ) }
							onClick={ () => actions.changeDoc( ( current ) => setLayout( current, row.id, widths ) ) }
						>
							<LayoutGlyph widths={ widths } />
						</button>
					) ) }
				</div>
				{ row.columns.length === 2 && (
					<RangeField
						label={ __( 'First column width', 'smarto-email' ) }
						unit="%"
						min={ 20 }
						max={ 80 }
						value={ layout[ 0 ] }
						onChange={ ( width ) => actions.changeDoc( ( current ) => setLayout( current, row.id, [ width, 100 - width ] ), { coalesce: row.id + ':split' } ) }
					/>
				) }
				{ row.columns.length > 1 && (
					<Toggle
						label={ __( 'Stack on small screens', 'smarto-email' ) }
						help={ __( 'Columns go below each other on phones.', 'smarto-email' ) }
						checked={ row.stack }
						onChange={ ( stack ) => set( { stack } ) }
					/>
				) }
			</Section>
			<Section title={ __( 'Spacing', 'smarto-email' ) }>
				<RangeField label={ __( 'Above and below', 'smarto-email' ) } min={ 0 } max={ 96 } value={ row.padding_y } onChange={ ( value ) => set( { padding_y: value }, 'padding_y' ) } />
				<RangeField
					label={ __( 'Left and right', 'smarto-email' ) }
					help={ __( 'Phones use at most 20 px.', 'smarto-email' ) }
					min={ 0 }
					max={ 96 }
					value={ row.padding_x }
					onChange={ ( value ) => set( { padding_x: value }, 'padding_x' ) }
				/>
			</Section>
			<RowExtras row={ row } set={ set } />
			<Reuse kind="row" data={ row } actions={ actions } />
		</>
	);
}

function Crumbs( { items, actions } ) {
	return (
		<nav className="se-crumbs" aria-label={ __( 'Selection', 'smarto-email' ) }>
			{ items.map( ( item, index ) =>
				index === items.length - 1 ? (
					<strong key={ index }>{ item.label }</strong>
				) : (
					<button key={ index } type="button" onClick={ () => actions.select( item.selection ) }>
						{ item.label }
					</button>
				)
			) }
		</nav>
	);
}

export default function Inspector( { content, selection, actions } ) {
	const doc = content.doc;
	const crumbs = [ { label: __( 'Email', 'smarto-email' ), selection: EMAIL } ];
	let body;

	if ( selection.kind === 'block' ) {
		const found = findBlock( doc, selection.id );
		const type = blocks[ found.block.type ] || missingBlock;
		const id = found.block.id;
		crumbs.push( { label: __( 'Row', 'smarto-email' ), selection: { kind: 'row', id: found.row.id } }, { label: type.title } );
		body = (
			<>
			<section className="se-section">
				<type.Settings
					attrs={ found.block.attrs }
					ctx={ rowContext( doc.settings, found.row ) }
					set={ ( patch, coalesce ) => actions.changeDoc( ( current ) => updateBlock( current, id, patch ), { coalesce: coalesce ? id + ':' + coalesce : undefined } ) }
				/>
			</section>
			<BlockExtras block={ found.block } type={ type } actions={ actions } />
			<Reuse key={ id } kind="block" data={ found.block } actions={ actions } />
			</>
		);
	} else if ( selection.kind === 'row' ) {
		crumbs.push( { label: __( 'Row', 'smarto-email' ) } );
		body = <RowSettings key={ selection.id } doc={ doc } row={ findRow( doc, selection.id ).row } actions={ actions } />;
	} else {
		body = <EmailSettings content={ content } actions={ actions } />;
	}

	return (
		<aside className="se-panel is-right" aria-label={ __( 'Settings', 'smarto-email' ) }>
			<div className="se-panel-head">
				<Crumbs items={ crumbs } actions={ actions } />
			</div>
			<div className="se-panel-body">{ body }</div>
		</aside>
	);
}
