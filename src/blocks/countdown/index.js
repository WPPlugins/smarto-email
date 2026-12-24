import { useId } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import meta from '../../../includes/Blocks/countdown/email-block.json';
import { AlignField, ColorField, Field, RangeField, SelectField, TextField, Toggle } from '../../design-system';
import Spacing from '../Spacing';

const EXPIRED = [
	{ value: 'hide', label: __( 'Leave the block out', 'smarto-email' ) },
	{ value: 'text', label: __( 'Show a line of text', 'smarto-email' ) },
];

const two = ( value ) => String( value ).padStart( 2, '0' );

// What is left until the date. The email counts in the time zone of the site, so this can differ by a few hours.
function left( date ) {
	if ( ! date ) {
		return [ 3, 4, 20, 45 ];
	}
	const seconds = Math.floor( ( new Date( date ).getTime() - Date.now() ) / 1000 );
	const minutes = Math.floor( seconds / 60 );
	if ( ! ( minutes > 0 ) ) {
		return null;
	}
	return [ Math.floor( minutes / 1440 ), Math.floor( ( minutes % 1440 ) / 60 ), minutes % 60, seconds % 60 ];
}

function Edit( { attrs, ctx } ) {
	const parts = left( attrs.date );
	if ( ! parts ) {
		if ( attrs.expired === 'text' && attrs.expired_text.trim() !== '' ) {
			return <div style={ { margin: 0, fontFamily: ctx.font, fontSize: 15, lineHeight: '23px', fontWeight: 600, color: ctx.textColor } }>{ attrs.expired_text }</div>;
		}
		return <div className="se-block-empty">{ __( 'This date has passed. The email is sent without this block.', 'smarto-email' ) }</div>;
	}
	const size = attrs.size;
	const small = Math.max( 10, Math.round( size * 0.4 ) );
	const labels = [ __( 'days', 'smarto-email' ), __( 'hours', 'smarto-email' ), __( 'minutes', 'smarto-email' ), __( 'seconds', 'smarto-email' ) ];
	const live = attrs.live && attrs.date;
	const label = { display: 'block', fontSize: small, lineHeight: 1.4, letterSpacing: '0.06em', textTransform: 'uppercase' };

	return (
		<div style={ { fontSize: 0 } }>
			{ parts.slice( 0, live ? 4 : 3 ).map( ( value, index ) => (
				<span key={ index } style={ { display: 'inline-block', marginLeft: index ? 10 : 0, verticalAlign: 'top', textAlign: 'center', fontFamily: ctx.font } }>
				<span
					style={ {
						display: 'block',
						width: Math.round( size * 2.3 ),
						padding: Math.round( size * 0.35 ) + 'px 4px',
						borderRadius: attrs.radius,
						background: attrs.bg || ctx.buttonBg,
						color: attrs.color || ctx.buttonColor,
						fontFamily: ctx.font,
						textAlign: 'center',
						verticalAlign: 'top',
					} }
				>
					<span style={ { display: 'block', fontSize: size, lineHeight: 1.1, fontWeight: 700 } }>{ two( value ) }</span>
					{ ! live && <span style={ label }>{ labels[ index ] }</span> }
				</span>
				{ live && <span style={ { ...label, marginTop: 6, color: ctx.textColor } }>{ labels[ index ] }</span> }
				</span>
			) ) }
		</div>
	);
}

function Settings( { attrs, ctx, set } ) {
	const id = useId();
	return (
		<>
			<Field label={ __( 'Counts down to', 'smarto-email' ) } help={ __( 'In the time zone of the site. The numbers are worked out when each email is sent and stay as they are in the inbox.', 'smarto-email' ) } htmlFor={ id }>
				<input id={ id } className="se-input" type="datetime-local" value={ attrs.date } onChange={ ( event ) => set( { date: event.target.value.slice( 0, 16 ) } ) } />
			</Field>
			<Toggle
				label={ __( 'Count live in the inbox', 'smarto-email' ) }
				help={ __( 'The email shows a picture that counts down with seconds from the moment it is opened. The numbers look a little different there. Some inboxes keep the picture they loaded first, and a server without the GD image library sends the still numbers.', 'smarto-email' ) }
				checked={ attrs.live }
				onChange={ ( live ) => set( { live } ) }
			/>
			<SelectField label={ __( 'After the date', 'smarto-email' ) } value={ attrs.expired } options={ EXPIRED } onChange={ ( expired ) => set( { expired } ) } />
			{ attrs.expired === 'text' && <TextField label={ __( 'Text after the date', 'smarto-email' ) } value={ attrs.expired_text } onChange={ ( text ) => set( { expired_text: text }, 'expired_text' ) } /> }
			<RangeField label={ __( 'Size', 'smarto-email' ) } min={ meta.attributes.size.min } max={ meta.attributes.size.max } value={ attrs.size } onChange={ ( size ) => set( { size }, 'size' ) } />
			<AlignField value={ attrs.align } onChange={ ( align ) => set( { align } ) } />
			<RangeField label={ __( 'Corner radius', 'smarto-email' ) } min={ 0 } max={ meta.attributes.radius.max } value={ attrs.radius } onChange={ ( radius ) => set( { radius }, 'radius' ) } />
			<ColorField label={ __( 'Fill', 'smarto-email' ) } value={ attrs.bg } fallback={ ctx.buttonBg } onChange={ ( bg ) => set( { bg }, 'bg' ) } />
			<ColorField label={ __( 'Number color', 'smarto-email' ) } value={ attrs.color } fallback={ ctx.buttonColor } onChange={ ( color ) => set( { color }, 'color' ) } />
			<Spacing attrs={ attrs } set={ set } />
		</>
	);
}

export default {
	name: meta.name,
	title: __( 'Countdown', 'smarto-email' ),
	icon: 'clock',
	attributes: meta.attributes,
	Edit,
	Settings,
};
