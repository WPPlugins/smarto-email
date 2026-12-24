import { useEffect, useId, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import Icon from './Icon';

const cx = ( ...names ) => names.filter( Boolean ).join( ' ' );

export function Button( { variant, size, icon, iconOnly, label, children, className, href, ...props } ) {
	const classes = cx(
		'se-btn',
		variant && 'is-' + variant,
		size && 'is-' + size,
		iconOnly && 'is-icon',
		className
	);
	const content = (
		<>
			{ icon && <Icon name={ icon } /> }
			{ ! iconOnly && ( children || label ) }
		</>
	);
	const a11y = iconOnly ? { 'aria-label': label, title: label } : {};

	if ( href ) {
		return (
			<a className={ classes } href={ href } { ...a11y } { ...props }>
				{ content }
			</a>
		);
	}
	return (
		<button type="button" className={ classes } { ...a11y } { ...props }>
			{ content }
		</button>
	);
}

export function Segmented( { options, value, onChange, label, iconOnly } ) {
	return (
		<div className="se-seg" role="group" aria-label={ label }>
			{ options.map( ( option ) => (
				<button
					key={ option.value }
					type="button"
					aria-pressed={ option.value === value }
					aria-label={ iconOnly ? option.label : undefined }
					title={ iconOnly ? option.label : undefined }
					onClick={ () => onChange( option.value ) }
				>
					{ option.icon && <Icon name={ option.icon } /> }
					{ ! iconOnly && option.label }
				</button>
			) ) }
		</div>
	);
}

export function Field( { label, value, help, htmlFor, children } ) {
	return (
		<div className="se-field">
			<label className="se-field-label" htmlFor={ htmlFor }>
				<span>{ label }</span>
				{ value !== undefined && <output>{ value }</output> }
			</label>
			{ children }
			{ help && <p className="se-field-help">{ help }</p> }
		</div>
	);
}

export function TextField( { label, help, value, onChange, multiline, ...props } ) {
	const id = useId();
	const Tag = multiline ? 'textarea' : 'input';
	return (
		<Field label={ label } help={ help } htmlFor={ id }>
			<Tag
				id={ id }
				className={ multiline ? 'se-textarea' : 'se-input' }
				type={ multiline ? undefined : 'text' }
				rows={ multiline ? 3 : undefined }
				value={ value }
				onChange={ ( event ) => onChange( event.target.value ) }
				{ ...props }
			/>
		</Field>
	);
}

export function SelectField( { label, help, value, onChange, options } ) {
	const id = useId();
	return (
		<Field label={ label } help={ help } htmlFor={ id }>
			<select id={ id } className="se-select" value={ value } onChange={ ( event ) => onChange( event.target.value ) }>
				{ options.map( ( option ) => (
					<option key={ option.value } value={ option.value }>
						{ option.label }
					</option>
				) ) }
			</select>
		</Field>
	);
}

export function RangeField( { label, help, value, onChange, min = 0, max = 100, step = 1, unit = 'px' } ) {
	const id = useId();
	return (
		<Field label={ label } help={ help } htmlFor={ id } value={ value + ( unit ? ' ' + unit : '' ) }>
			<input
				id={ id }
				className="se-range"
				type="range"
				min={ min }
				max={ max }
				step={ step }
				value={ value }
				onChange={ ( event ) => onChange( Number( event.target.value ) ) }
			/>
		</Field>
	);
}

const HEX = /^#[0-9a-f]{6}$/i;

export function ColorField( { label, help, value, onChange, fallback } ) {
	const id = useId();
	const [ draft, setDraft ] = useState( value );
	useEffect( () => setDraft( value ), [ value ] );
	const shown = HEX.test( value ) ? value : '';
	const type = ( text ) => {
		setDraft( text );
		if ( HEX.test( text ) || ( text === '' && fallback !== undefined ) ) {
			onChange( text );
		}
	};
	return (
		<Field label={ label } help={ help } htmlFor={ id }>
			<div className="se-color">
				<div className="se-color-well">
					<span style={ { background: shown || fallback || 'transparent' } } />
					<input
						type="color"
						aria-label={ label }
						value={ shown || ( HEX.test( fallback ) ? fallback : '#000000' ) }
						onChange={ ( event ) => onChange( event.target.value ) }
					/>
				</div>
				<input
					id={ id }
					className="se-input"
					type="text"
					spellCheck="false"
					maxLength="7"
					placeholder={ fallback !== undefined ? __( 'Automatic', 'smarto-email' ) : '#000000' }
					value={ draft }
					onChange={ ( event ) => type( event.target.value.trim() ) }
					onBlur={ () => setDraft( value ) }
				/>
				{ fallback !== undefined && value !== '' && (
					<Button variant="quiet" icon="close" iconOnly label={ __( 'Use the automatic color', 'smarto-email' ) } onClick={ () => onChange( '' ) } />
				) }
			</div>
		</Field>
	);
}

export function Toggle( { label, help, checked, onChange } ) {
	const id = useId();
	return (
		<div className="se-toggle-row">
			<div>
				<strong id={ id }>{ label }</strong>
				{ help && <p className="se-field-help">{ help }</p> }
			</div>
			<button type="button" className="se-toggle" aria-pressed={ !! checked } aria-labelledby={ id } onClick={ () => onChange( ! checked ) } />
		</div>
	);
}

export function Badge( { tone, children } ) {
	return <span className={ cx( 'se-badge', tone && 'is-' + tone ) }>{ children }</span>;
}

export const ALIGN_OPTIONS = [
	{ value: 'left', label: __( 'Left', 'smarto-email' ), icon: 'align-left' },
	{ value: 'center', label: __( 'Center', 'smarto-email' ), icon: 'align-center' },
	{ value: 'right', label: __( 'Right', 'smarto-email' ), icon: 'align-right' },
];

export function AlignField( { value, onChange } ) {
	return (
		<Field label={ __( 'Alignment', 'smarto-email' ) }>
			<Segmented label={ __( 'Alignment', 'smarto-email' ) } options={ ALIGN_OPTIONS } value={ value } onChange={ onChange } iconOnly />
		</Field>
	);
}
