import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Button, ColorField, RangeField, SelectField, TextField, Toggle, useToast } from '../design-system';
import * as api from '../lib/api';
import config from '../lib/config';
import { DARK_COLORS, updateBlockMeta, updateDark, updateDarkColors } from './document';
import { saveItem } from './saved';

const SHOW = [
	{ value: '', label: __( 'On every screen', 'smarto-email' ) },
	{ value: 'mobile', label: __( 'Not on phones', 'smarto-email' ) },
	{ value: 'desktop', label: __( 'Only on phones', 'smarto-email' ) },
];

const OPS = [
	{ value: 'filled', label: __( 'has a value', 'smarto-email' ) },
	{ value: 'empty', label: __( 'is empty', 'smarto-email' ) },
	{ value: 'is', label: __( 'is', 'smarto-email' ) },
	{ value: 'is_not', label: __( 'is not', 'smarto-email' ) },
	{ value: 'contains', label: __( 'contains', 'smarto-email' ) },
];

const NEEDS_VALUE = [ 'is', 'is_not', 'contains' ];

const NO_CONDITION = { tag: '', op: 'filled', value: '' };

export function Section( { title, children } ) {
	return (
		<section className="se-section">
			<h3 className="se-panel-label">{ title }</h3>
			{ children }
		</section>
	);
}

export function DarkSettings( { settings, labels, actions } ) {
	const dark = settings.dark || { on: false, colors: DARK_COLORS };
	const colors = { ...DARK_COLORS, ...dark.colors };
	return (
		<Section title={ __( 'Dark mode', 'smarto-email' ) }>
			<Toggle
				label={ __( 'Own colors in dark mode', 'smarto-email' ) }
				help={ __( 'Inboxes that support it use these colors when the reader has dark mode on. Other inboxes keep the normal colors.', 'smarto-email' ) }
				checked={ dark.on }
				onChange={ ( on ) => actions.changeDoc( ( doc ) => updateDark( doc, { on } ) ) }
			/>
			{ dark.on &&
				labels.map( ( [ key, label ] ) => (
					<ColorField
						key={ key }
						label={ label }
						value={ colors[ key ] }
						onChange={ ( value ) => actions.changeDoc( ( doc ) => updateDarkColors( doc, { [ key ]: value } ), { coalesce: 'dark:' + key } ) }
					/>
				) ) }
		</Section>
	);
}

function ConditionFields( { item, set, label, help } ) {
	const condition = { ...NO_CONDITION, ...item.condition };
	const tags = [
		{ value: '', label: __( 'Always', 'smarto-email' ) },
		...( config.mergeTags || [] ).map( ( item ) => ( { value: String( item.tag ).replace( /[{}]/g, '' ), label: item.label } ) ),
	];
	const change = ( patch, key ) => set( { condition: { ...condition, ...patch } }, key );

	return (
		<Section title={ __( 'Condition', 'smarto-email' ) }>
			<SelectField label={ label } help={ help } value={ condition.tag } options={ tags } onChange={ ( tag ) => change( { tag } ) } />
			{ condition.tag !== '' && <SelectField label={ __( 'When it', 'smarto-email' ) } value={ condition.op } options={ OPS } onChange={ ( op ) => change( { op } ) } /> }
			{ condition.tag !== '' && NEEDS_VALUE.includes( condition.op ) && (
				<TextField label={ __( 'Value', 'smarto-email' ) } help={ __( 'Upper and lower case count as the same.', 'smarto-email' ) } value={ condition.value } onChange={ ( value ) => change( { value }, 'condition' ) } />
			) }
		</Section>
	);
}

export function RowExtras( { row, set } ) {
	return (
		<>
			<Section title={ __( 'Screens', 'smarto-email' ) }>
				<SelectField label={ __( 'Show this row', 'smarto-email' ) } value={ row.hide || '' } options={ SHOW } onChange={ ( hide ) => set( { hide } ) } />
				<Toggle
					label={ __( 'Own spacing on phones', 'smarto-email' ) }
					help={ __( 'A different space above and below this row on small screens.', 'smarto-email' ) }
					checked={ row.mobile_padding >= 0 }
					onChange={ ( on ) => set( { mobile_padding: on ? Math.min( row.padding_y, 20 ) : -1 } ) }
				/>
				{ row.mobile_padding >= 0 && (
					<RangeField label={ __( 'Above and below on phones', 'smarto-email' ) } min={ 0 } max={ 96 } value={ row.mobile_padding } onChange={ ( value ) => set( { mobile_padding: value }, 'mobile_padding' ) } />
				) }
			</Section>
			<ConditionFields
				item={ row }
				set={ set }
				label={ __( 'Send this row', 'smarto-email' ) }
				help={ __( 'Choose a merge tag to send the row only to some people. The preview always shows it.', 'smarto-email' ) }
			/>
		</>
	);
}

export function BlockExtras( { block, type, actions } ) {
	const set = ( patch, key ) => actions.changeDoc( ( doc ) => updateBlockMeta( doc, block.id, patch ), { coalesce: key ? block.id + ':' + key : undefined } );
	return (
		<>
		<Section title={ __( 'Screens', 'smarto-email' ) }>
			<SelectField label={ __( 'Show this block', 'smarto-email' ) } value={ block.hide || '' } options={ SHOW } onChange={ ( hide ) => set( { hide } ) } />
			{ type.mobileSize && (
				<>
					<Toggle label={ __( 'Own text size on phones', 'smarto-email' ) } checked={ block.mobile_size > 0 } onChange={ ( on ) => set( { mobile_size: on ? 14 : 0 } ) } />
					{ block.mobile_size > 0 && (
						<RangeField
							label={ __( 'Text size on phones', 'smarto-email' ) }
							help={ __( 'Switch the canvas to the phone size to see it.', 'smarto-email' ) }
							min={ 10 }
							max={ 40 }
							value={ block.mobile_size }
							onChange={ ( size ) => set( { mobile_size: size }, 'mobile_size' ) }
						/>
					) }
				</>
			) }
		</Section>
		<ConditionFields
			item={ block }
			set={ set }
			label={ __( 'Send this block', 'smarto-email' ) }
			help={ __( 'Choose a merge tag to send the block only to some people. The preview always shows it.', 'smarto-email' ) }
		/>
		</>
	);
}

function SaveForm( { kind, data, close } ) {
	const toast = useToast();
	const [ title, setTitle ] = useState( '' );
	const [ busy, setBusy ] = useState( false );

	const submit = async ( event ) => {
		event.preventDefault();
		setBusy( true );
		try {
			await saveItem( kind, title.trim(), data );
			toast( __( 'Saved. It is in the Saved tab on the left.', 'smarto-email' ) );
			close();
		} catch ( error ) {
			toast( api.messageOf( error ), { error: true } );
			setBusy( false );
		}
	};

	return (
		<form className="se-link-form" onSubmit={ submit }>
			<label className="se-field-label" htmlFor="se-save-name">
				<span>{ __( 'Name', 'smarto-email' ) }</span>
			</label>
			{ /* eslint-disable-next-line jsx-a11y/no-autofocus */ }
			<input id="se-save-name" className="se-input" type="text" autoFocus maxLength={ 80 } placeholder={ kind === 'row' ? __( 'Footer row', 'smarto-email' ) : __( 'Main button', 'smarto-email' ) } value={ title } onChange={ ( event ) => setTitle( event.target.value ) } />
			<p className="se-field-help">{ __( 'Saved for every email of this site. Later changes here do not change the saved copy.', 'smarto-email' ) }</p>
			<div className="se-link-actions">
				<Button variant="primary" type="submit" disabled={ busy }>
					{ busy ? __( 'Saving', 'smarto-email' ) : __( 'Save', 'smarto-email' ) }
				</Button>
			</div>
		</form>
	);
}

export function Reuse( { kind, data, actions } ) {
	const [ naming, setNaming ] = useState( false );
	return (
		<Section title={ __( 'Reuse', 'smarto-email' ) }>
			<div className="se-reuse">
				<Button icon="bookmark" aria-expanded={ naming } onClick={ () => setNaming( ! naming ) }>
					{ __( 'Save for later', 'smarto-email' ) }
				</Button>
				<Button icon="copy" onClick={ () => actions.copy( { kind, id: data.id } ) }>
					{ __( 'Copy', 'smarto-email' ) }
				</Button>
			</div>
			{ naming ? (
				<SaveForm kind={ kind } data={ data } close={ () => setNaming( false ) } />
			) : (
				<p className="se-field-help">{ __( 'Paste a copy with Ctrl+V or from the Saved tab, in this email or another one.', 'smarto-email' ) }</p>
			) }
		</Section>
	);
}
