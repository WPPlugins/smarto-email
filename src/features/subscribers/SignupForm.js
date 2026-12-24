import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Button, ColorField, Field, RangeField, Segmented, SelectField, TextField, Toggle, useToast } from '../../design-system';
import * as api from '../../lib/api';
import config from '../../lib/config';
import ListPicker from './ListPicker';
import './signup-form.css';

const NAMES = [
	{ value: 'none', label: __( 'Email address only', 'smarto-email' ) },
	{ value: 'first', label: __( 'First name and email address', 'smarto-email' ) },
	{ value: 'both', label: __( 'First name, last name and email address', 'smarto-email' ) },
];
const LAYOUTS = [
	{ value: 'inline', label: __( 'One row', 'smarto-email' ) },
	{ value: 'stack', label: __( 'Under each other', 'smarto-email' ) },
];
const START = {
	lists: [],
	names: 'none',
	layout: 'inline',
	labels: false,
	title: '',
	text: '',
	button: '',
	email_label: '',
	first_label: '',
	last_label: '',
	fields: [],
	choose: false,
	consent: '',
	privacy: false,
	success: '',
	color: '',
	text_color: '',
	radius: 6,
};
const TEXTS = [ 'title', 'text', 'button', 'email_label', 'first_label', 'last_label', 'consent', 'success' ];
const STORE = 'smarto-email-signup-form';

const plain = ( value ) => String( value ).replace( /["\[\]<>]/g, '' ).trim();

function remembered() {
	try {
		const saved = JSON.parse( window.localStorage.getItem( STORE ) );
		return saved && typeof saved === 'object' ? { ...START, ...saved } : START;
	} catch ( error ) {
		return START;
	}
}

function attributes( draft, lists, fields ) {
	const known = draft.lists.filter( ( id ) => lists.some( ( list ) => list.id === id ) );
	const extra = fields.filter( ( field ) => draft.fields.includes( field.key ) ).map( ( field ) => field.key );
	const atts = {};
	if ( known.length ) {
		atts.lists = known.join( ',' );
	}
	if ( known.length > 1 && draft.choose ) {
		atts.choose = 'yes';
	}
	if ( draft.names !== 'none' ) {
		atts.names = draft.names;
	}
	if ( extra.length ) {
		atts.fields = extra.join( ',' );
	}
	if ( draft.layout !== 'inline' ) {
		atts.layout = draft.layout;
	}
	if ( draft.labels ) {
		atts.labels = 'shown';
	}
	TEXTS.forEach( ( key ) => {
		const value = plain( draft[ key ] );
		const used = ( key !== 'first_label' || draft.names !== 'none' ) && ( key !== 'last_label' || draft.names === 'both' );
		if ( value && used ) {
			atts[ key ] = value;
		}
	} );
	if ( draft.privacy ) {
		atts.privacy = 'yes';
	}
	if ( draft.color ) {
		atts.color = draft.color;
	}
	if ( draft.text_color ) {
		atts.text_color = draft.text_color;
	}
	if ( draft.radius !== START.radius ) {
		atts.radius = String( draft.radius );
	}
	return atts;
}

function useFormStyle() {
	useEffect( () => {
		const id = 'smarto-email-form-css';
		if ( document.getElementById( id ) ) {
			return;
		}
		const link = document.createElement( 'link' );
		link.id = id;
		link.rel = 'stylesheet';
		link.href = config.assetsUrl + 'css/form.css';
		document.head.appendChild( link );
	}, [] );
}

export default function SignupForm( { lists, fields } ) {
	const toast = useToast();
	const [ draft, setDraft ] = useState( remembered );
	const [ html, setHtml ] = useState( '' );
	const set = ( key ) => ( value ) => setDraft( ( current ) => ( { ...current, [ key ]: value } ) );
	useFormStyle();

	const atts = attributes( draft, lists, fields );
	const toggleField = ( key ) => set( 'fields' )( draft.fields.includes( key ) ? draft.fields.filter( ( item ) => item !== key ) : [ ...draft.fields, key ] );
	const shortcode =
		'[smarto_email_form' +
		Object.keys( atts )
			.map( ( key ) => ' ' + key + '="' + atts[ key ] + '"' )
			.join( '' ) +
		']';

	useEffect( () => {
		try {
			window.localStorage.setItem( STORE, JSON.stringify( draft ) );
		} catch ( error ) {}
	}, [ draft ] );

	useEffect( () => {
		let live = true;
		const timer = setTimeout( () => {
			api.form
				.preview( atts )
				.then( ( result ) => live && setHtml( result.html ) )
				.catch( () => {} );
		}, 250 );
		return () => {
			live = false;
			clearTimeout( timer );
		};
		// The shortcode holds everything the preview depends on.
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ shortcode ] );

	const copy = () => {
		const failed = () => toast( __( 'Could not copy. Select the shortcode and copy it by hand.', 'smarto-email' ), { error: true } );
		if ( window.navigator.clipboard && window.navigator.clipboard.writeText ) {
			window.navigator.clipboard.writeText( shortcode ).then( () => toast( __( 'Shortcode copied', 'smarto-email' ) ), failed );
		} else {
			failed();
		}
	};

	return (
		<div className="se-signup">
			<div className="se-signup-setup">
				<section className="se-card se-settings-card">
					<h2 className="se-title">{ __( 'Fields', 'smarto-email' ) }</h2>
					<SelectField label={ __( 'Fields', 'smarto-email' ) } options={ NAMES } value={ draft.names } onChange={ set( 'names' ) } />
					<Toggle
						label={ __( 'Show labels above the fields', 'smarto-email' ) }
						help={ __( 'When off, the label is shown inside each field until someone types.', 'smarto-email' ) }
						checked={ draft.labels }
						onChange={ set( 'labels' ) }
					/>
					<div className="se-signup-pair">
						<TextField
							label={ __( 'Label of the email field', 'smarto-email' ) }
							placeholder={ __( 'Email address', 'smarto-email' ) }
							value={ draft.email_label }
							onChange={ set( 'email_label' ) }
						/>
						{ draft.names !== 'none' && (
							<TextField
								label={ __( 'Label of the first name', 'smarto-email' ) }
								placeholder={ __( 'First name', 'smarto-email' ) }
								value={ draft.first_label }
								onChange={ set( 'first_label' ) }
							/>
						) }
						{ draft.names === 'both' && (
							<TextField
								label={ __( 'Label of the last name', 'smarto-email' ) }
								placeholder={ __( 'Last name', 'smarto-email' ) }
								value={ draft.last_label }
								onChange={ set( 'last_label' ) }
							/>
						) }
					</div>
					<Field label={ __( 'Also ask for', 'smarto-email' ) } help={ fields.length ? __( 'These are filled in by choice. Add more under Fields.', 'smarto-email' ) : undefined }>
						{ fields.length === 0 && <p className="se-small se-checks-empty">{ __( 'Add your own fields, such as a company or a birthday, under Fields. Then you can ask for them here.', 'smarto-email' ) }</p> }
						{ fields.length > 0 && (
							<div className="se-checks" role="group" aria-label={ __( 'Also ask for', 'smarto-email' ) }>
								{ fields.map( ( field ) => (
									<label key={ field.key } className="se-check">
										<input type="checkbox" checked={ draft.fields.includes( field.key ) } onChange={ () => toggleField( field.key ) } />
										<span>{ field.label }</span>
									</label>
								) ) }
							</div>
						) }
					</Field>
				</section>

				<section className="se-card se-settings-card">
					<h2 className="se-title">{ __( 'Texts', 'smarto-email' ) }</h2>
					<TextField label={ __( 'Title', 'smarto-email' ) } value={ draft.title } onChange={ set( 'title' ) } />
					<TextField label={ __( 'Text under the title', 'smarto-email' ) } multiline rows={ 2 } value={ draft.text } onChange={ set( 'text' ) } />
					<div className="se-signup-pair">
						<TextField label={ __( 'Button text', 'smarto-email' ) } placeholder={ __( 'Subscribe', 'smarto-email' ) } value={ draft.button } onChange={ set( 'button' ) } />
						<TextField
							label={ __( 'Message after signing up', 'smarto-email' ) }
							placeholder={ __( 'The usual message', 'smarto-email' ) }
							value={ draft.success }
							onChange={ set( 'success' ) }
						/>
					</div>
				</section>

				<section className="se-card se-settings-card">
					<h2 className="se-title">{ __( 'Lists', 'smarto-email' ) }</h2>
					<ListPicker
						label={ __( 'Add people who sign up to', 'smarto-email' ) }
						help={ __( 'With no list chosen, people are added to your subscribers without a list.', 'smarto-email' ) }
						lists={ lists }
						value={ draft.lists }
						onChange={ set( 'lists' ) }
					/>
					{ draft.lists.length > 1 && (
						<Toggle
							label={ __( 'Let people choose the lists', 'smarto-email' ) }
							help={ __( 'Shows a tick box for each list. All are ticked at first.', 'smarto-email' ) }
							checked={ draft.choose }
							onChange={ set( 'choose' ) }
						/>
					) }
				</section>

				<section className="se-card se-settings-card">
					<h2 className="se-title">{ __( 'Consent', 'smarto-email' ) }</h2>
					<TextField
						label={ __( 'Text of the tick box', 'smarto-email' ) }
						help={ __( 'With a text here, people must tick the box before they can subscribe. Leave empty for no tick box.', 'smarto-email' ) }
						placeholder={ __( 'I agree to get emails from this site.', 'smarto-email' ) }
						multiline
						rows={ 2 }
						value={ draft.consent }
						onChange={ set( 'consent' ) }
					/>
					<Toggle
						label={ __( 'Link to the privacy policy', 'smarto-email' ) }
						help={ __( 'Uses the privacy policy page chosen under Settings, Privacy in WordPress.', 'smarto-email' ) }
						checked={ draft.privacy }
						onChange={ set( 'privacy' ) }
					/>
				</section>

				<section className="se-card se-settings-card">
					<h2 className="se-title">{ __( 'Design', 'smarto-email' ) }</h2>
					<div className="se-field">
						<span className="se-field-label">{ __( 'Layout', 'smarto-email' ) }</span>
						<Segmented label={ __( 'Layout', 'smarto-email' ) } options={ LAYOUTS } value={ draft.layout } onChange={ set( 'layout' ) } />
					</div>
					<div className="se-signup-pair">
						<ColorField label={ __( 'Button', 'smarto-email' ) } value={ draft.color } fallback="#16181d" onChange={ set( 'color' ) } />
						<ColorField label={ __( 'Button text', 'smarto-email' ) } value={ draft.text_color } fallback="#ffffff" onChange={ set( 'text_color' ) } />
					</div>
					<RangeField label={ __( 'Rounded corners', 'smarto-email' ) } min={ 0 } max={ 40 } value={ draft.radius } onChange={ set( 'radius' ) } />
				</section>
			</div>

			<div className="se-signup-side">
				<section className="se-card se-settings-card">
					<div className="se-signup-head">
						<h2 className="se-title">{ __( 'Preview', 'smarto-email' ) }</h2>
						<Button size="small" variant="ghost" onClick={ () => setDraft( START ) }>
							{ __( 'Start over', 'smarto-email' ) }
						</Button>
					</div>
					{ /* The markup comes from the site itself, the same the visitor gets. */ }
					<div className="se-signup-preview" inert="" dangerouslySetInnerHTML={ { __html: html } } />
					<p className="se-small">{ __( 'The form takes the fonts and text colors of your theme, so it can look a little different on the site.', 'smarto-email' ) }</p>
				</section>
				<section className="se-card se-settings-card">
					<h2 className="se-title">{ __( 'Shortcode', 'smarto-email' ) }</h2>
					<p className="se-settings-lead">
						{ __( 'Paste it into any page, post or widget. In the block editor you can add the block "Newsletter sign-up form" instead.', 'smarto-email' ) }
					</p>
					<div className="se-subs-code">
						<code className="se-mono">{ shortcode }</code>
						<Button icon="copy" onClick={ copy }>
							{ __( 'Copy', 'smarto-email' ) }
						</Button>
					</div>
					<p className="se-small">
						{ __( 'Whether new people get a confirmation email first is set under Newsletter in Settings.', 'smarto-email' ) }{ ' ' }
						<a href={ config.urls.settings }>{ __( 'Open Settings', 'smarto-email' ) }</a>
					</p>
				</section>
			</div>
		</div>
	);
}
