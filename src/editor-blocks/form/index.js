import { InspectorControls, PanelColorSettings, useBlockProps } from '@wordpress/block-editor';
import { registerBlockType } from '@wordpress/blocks';
import { CheckboxControl, Disabled, PanelBody, RangeControl, SelectControl, TextControl, TextareaControl, ToggleControl } from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';

const DATA = { lists: [], fields: [], manage: false, ...( window.smartoEmailForm || {} ) };

const icon = (
	<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false">
		<path
			d="M4 5.5h16A1.5 1.5 0 0 1 21.5 7v10a1.5 1.5 0 0 1-1.5 1.5H4A1.5 1.5 0 0 1 2.5 17V7A1.5 1.5 0 0 1 4 5.5Zm.3 1.5 7.7 5.6L19.7 7H4.3ZM20 8.6l-8 5.8-8-5.8V17h16V8.6Z"
			fill="currentColor"
		/>
	</svg>
);

function Lists( { value, onChange } ) {
	if ( ! DATA.manage ) {
		return <p>{ __( 'Only people who may manage Smarto Email can choose the lists of this form.', 'smarto-email' ) }</p>;
	}
	if ( ! DATA.lists.length ) {
		return <p>{ __( 'You have no lists yet. People who sign up are added to your subscribers without a list.', 'smarto-email' ) }</p>;
	}
	return DATA.lists.map( ( list ) => (
		<CheckboxControl
			key={ list.id }
			__nextHasNoMarginBottom
			label={ list.name }
			checked={ value.includes( list.id ) }
			onChange={ ( on ) => onChange( on ? [ ...value, list.id ] : value.filter( ( id ) => id !== list.id ) ) }
		/>
	) );
}

function Edit( { attributes, setAttributes } ) {
	const set = ( key ) => ( value ) => setAttributes( { [ key ]: value } );
	const text = ( key, label, placeholder, help ) => (
		<TextControl __nextHasNoMarginBottom __next40pxDefaultSize label={ label } placeholder={ placeholder } help={ help } value={ attributes[ key ] } onChange={ set( key ) } />
	);
	const named = attributes.names !== 'none';

	return (
		<div { ...useBlockProps() }>
			<InspectorControls>
				<PanelBody title={ __( 'Lists', 'smarto-email' ) }>
					<Lists value={ attributes.lists } onChange={ set( 'lists' ) } />
					{ attributes.lists.length > 1 && (
						<ToggleControl
							__nextHasNoMarginBottom
							label={ __( 'Let people choose the lists', 'smarto-email' ) }
							help={ __( 'Shows a tick box for each list. All are ticked at first.', 'smarto-email' ) }
							checked={ attributes.choose }
							onChange={ set( 'choose' ) }
						/>
					) }
				</PanelBody>
				<PanelBody title={ __( 'Fields', 'smarto-email' ) } initialOpen={ false }>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Fields', 'smarto-email' ) }
						value={ attributes.names }
						options={ [
							{ value: 'none', label: __( 'Email address only', 'smarto-email' ) },
							{ value: 'first', label: __( 'First name and email address', 'smarto-email' ) },
							{ value: 'both', label: __( 'First name, last name and email address', 'smarto-email' ) },
						] }
						onChange={ set( 'names' ) }
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Show labels above the fields', 'smarto-email' ) }
						checked={ attributes.labels === 'shown' }
						onChange={ ( on ) => setAttributes( { labels: on ? 'shown' : 'hidden' } ) }
					/>
					{ text( 'emailLabel', __( 'Label of the email field', 'smarto-email' ), __( 'Email address', 'smarto-email' ) ) }
					{ named && text( 'firstLabel', __( 'Label of the first name', 'smarto-email' ), __( 'First name', 'smarto-email' ) ) }
					{ attributes.names === 'both' && text( 'lastLabel', __( 'Label of the last name', 'smarto-email' ), __( 'Last name', 'smarto-email' ) ) }
					{ DATA.fields.map( ( field ) => (
						<CheckboxControl
							key={ field.key }
							__nextHasNoMarginBottom
							label={ sprintf(
								/* translators: %s: name of a field. */
								__( 'Also ask for: %s', 'smarto-email' ),
								field.label
							) }
							checked={ attributes.fields.includes( field.key ) }
							onChange={ ( on ) => setAttributes( { fields: on ? [ ...attributes.fields, field.key ] : attributes.fields.filter( ( key ) => key !== field.key ) } ) }
						/>
					) ) }
				</PanelBody>
				<PanelBody title={ __( 'Texts', 'smarto-email' ) } initialOpen={ false }>
					{ text( 'title', __( 'Title', 'smarto-email' ) ) }
					<TextareaControl __nextHasNoMarginBottom label={ __( 'Text under the title', 'smarto-email' ) } rows={ 3 } value={ attributes.text } onChange={ set( 'text' ) } />
					{ text( 'button', __( 'Button text', 'smarto-email' ), __( 'Subscribe', 'smarto-email' ) ) }
					{ text(
						'success',
						__( 'Message after signing up', 'smarto-email' ),
						'',
						__( 'Leave empty for the usual message, which says to check the inbox when a confirmation email is sent.', 'smarto-email' )
					) }
				</PanelBody>
				<PanelBody title={ __( 'Consent', 'smarto-email' ) } initialOpen={ false }>
					<TextareaControl
						__nextHasNoMarginBottom
						label={ __( 'Text of the tick box', 'smarto-email' ) }
						help={ __( 'With a text here, people must tick the box before they can subscribe. Leave empty for no tick box.', 'smarto-email' ) }
						rows={ 3 }
						value={ attributes.consent }
						onChange={ set( 'consent' ) }
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __( 'Link to the privacy policy', 'smarto-email' ) }
						help={ __( 'Uses the privacy policy page chosen under Settings, Privacy.', 'smarto-email' ) }
						checked={ attributes.privacy }
						onChange={ set( 'privacy' ) }
					/>
				</PanelBody>
				<PanelBody title={ __( 'Layout', 'smarto-email' ) } initialOpen={ false }>
					<SelectControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Layout', 'smarto-email' ) }
						value={ attributes.layout }
						options={ [
							{ value: 'inline', label: __( 'Fields and button in one row', 'smarto-email' ) },
							{ value: 'stack', label: __( 'Fields and button under each other', 'smarto-email' ) },
						] }
						onChange={ set( 'layout' ) }
					/>
					<RangeControl
						__nextHasNoMarginBottom
						__next40pxDefaultSize
						label={ __( 'Rounded corners', 'smarto-email' ) }
						min={ 0 }
						max={ 40 }
						allowReset
						value={ attributes.radius === '' ? undefined : Number( attributes.radius ) }
						onChange={ ( value ) => setAttributes( { radius: value === undefined ? '' : String( value ) } ) }
					/>
				</PanelBody>
				<PanelColorSettings
					title={ __( 'Button colors', 'smarto-email' ) }
					initialOpen={ false }
					colorSettings={ [
						{ label: __( 'Button', 'smarto-email' ), value: attributes.color, onChange: ( value ) => setAttributes( { color: value || '' } ) },
						{ label: __( 'Button text', 'smarto-email' ), value: attributes.textColor, onChange: ( value ) => setAttributes( { textColor: value || '' } ) },
					] }
				/>
			</InspectorControls>
			<Disabled>
				<ServerSideRender block={ metadata.name } attributes={ attributes } skipBlockSupportAttributes />
			</Disabled>
		</div>
	);
}

registerBlockType( metadata.name, { icon, edit: Edit, save: () => null } );
