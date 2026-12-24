import { useEffect, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import ItemList from '../../blocks/ItemList';
import { NETWORKS } from '../../blocks/social';
import { Button, ColorField, Dialog, Field, RangeField, SelectField, TextField, Toggle, useToast } from '../../design-system';
import * as api from '../../lib/api';
import config from '../../lib/config';
import './brand.css';

const COLORS = [
	[ 'page', __( 'Page background', 'smarto-email' ) ],
	[ 'surface', __( 'Content background', 'smarto-email' ) ],
	[ 'tint', __( 'Tint background', 'smarto-email' ) ],
	[ 'text', __( 'Text', 'smarto-email' ) ],
	[ 'accent', __( 'Accent', 'smarto-email' ) ],
	[ 'on_accent', __( 'Text on accent', 'smarto-email' ) ],
	[ 'line', __( 'Lines', 'smarto-email' ) ],
];

function chooseLogo( onSelect ) {
	if ( ! window.wp || ! window.wp.media ) {
		return;
	}
	const frame = window.wp.media( {
		title: __( 'Choose a logo', 'smarto-email' ),
		library: { type: 'image' },
		multiple: false,
	} );
	frame.on( 'select', () => {
		const file = frame.state().get( 'selection' ).first().toJSON();
		onSelect( { logo_url: file.url, logo_alt: file.alt || '' } );
	} );
	frame.open();
}

const NETWORK_OPTIONS = NETWORKS.map( ( [ value, label ] ) => ( { value, label } ) );
const MAX_SOCIAL = 12;

/* translators: %d: number of emails. */
const emailCount = ( number ) => sprintf( _n( '%d email', '%d emails', number, 'smarto-email' ), number );

function ApplyDialog( { hasSocial, onClose } ) {
	const toast = useToast();
	const [ counts, setCounts ] = useState( null );
	const [ scope, setScope ] = useState( 'brand' );
	const [ social, setSocial ] = useState( false );
	const [ busy, setBusy ] = useState( false );

	useEffect( () => {
		api.brand
			.counts()
			.then( ( result ) => {
				setCounts( result );
				setScope( result.brand > 0 ? 'brand' : 'all' );
			} )
			.catch( ( reason ) => toast( api.messageOf( reason ), { error: true } ) );
	}, [ toast ] );

	const apply = () => {
		setBusy( true );
		api.brand
			.apply( { scope, social } )
			.then( ( result ) => {
				/* translators: %d: number of emails. */
				toast( sprintf( _n( 'Brand applied to %d email', 'Brand applied to %d emails', result.changed, 'smarto-email' ), result.changed ) );
				onClose();
			} )
			.catch( ( reason ) => {
				toast( api.messageOf( reason ), { error: true } );
				setBusy( false );
			} );
	};

	return (
		<Dialog
			title={ __( 'Apply the brand to emails', 'smarto-email' ) }
			onClose={ onClose }
			footer={
				<>
					<Button onClick={ onClose }>{ __( 'Cancel', 'smarto-email' ) }</Button>
					<Button variant="primary" disabled={ busy || ! counts || ! counts[ scope ] } onClick={ apply }>
						{ busy ? __( 'Applying', 'smarto-email' ) : __( 'Apply brand', 'smarto-email' ) }
					</Button>
				</>
			}
		>
			<p>{ __( 'Sets the saved colors and font, and swaps an earlier logo for the current one. Each changed email keeps a version from before, so you can go back in the builder.', 'smarto-email' ) }</p>
			{ ! counts && <p className="se-loading">{ __( 'Counting emails', 'smarto-email' ) }</p> }
			{ counts && (
				<>
					<SelectField
						label={ __( 'Which emails', 'smarto-email' ) }
						value={ scope }
						onChange={ setScope }
						options={ [
							{ value: 'brand', label: __( 'Emails that use the look "Your brand"', 'smarto-email' ) + ' (' + emailCount( counts.brand ) + ')' },
							{ value: 'all', label: __( 'All emails and site email designs', 'smarto-email' ) + ' (' + emailCount( counts.all ) + ')' },
						] }
					/>
					{ hasSocial && (
						<Toggle
							label={ __( 'Also replace the links of Social links blocks', 'smarto-email' ) }
							help={ __( 'Every Social links block in these emails gets the links saved here.', 'smarto-email' ) }
							checked={ social }
							onChange={ setSocial }
						/>
					) }
				</>
			) }
		</Dialog>
	);
}

function Sample( { kit } ) {
	const fonts = config.fonts || {};
	const colors = kit.colors;
	const name = kit.company_name || __( 'Your company', 'smarto-email' );
	return (
		<div className="se-brand-sample" style={ { background: colors.page, fontFamily: fonts[ kit.font ] ? fonts[ kit.font ].stack : undefined } }>
			<div className="se-brand-sample-body" style={ { background: colors.surface, color: colors.text } }>
				{ kit.logo_url ? <img src={ kit.logo_url } alt={ kit.logo_alt } style={ { width: kit.logo_width + '%' } } /> : <strong className="se-brand-sample-name">{ name }</strong> }
				<hr style={ { borderColor: colors.line } } />
				<h3 style={ { color: colors.text } }>{ __( 'Reset your password', 'smarto-email' ) }</h3>
				<p>{ __( 'Someone asked for a new password for your account.', 'smarto-email' ) }</p>
				<span className="se-brand-sample-button" style={ { background: colors.accent, color: colors.on_accent } }>
					{ __( 'Choose a new password', 'smarto-email' ) }
				</span>
			</div>
			<div className="se-brand-sample-foot" style={ { background: colors.tint, color: colors.text } }>
				<span>{ name }</span>
				{ kit.address && <span className="se-brand-sample-address">{ kit.address }</span> }
			</div>
		</div>
	);
}

export default function BrandScreen() {
	const toast = useToast();
	const [ kit, setKit ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ dirty, setDirty ] = useState( false );
	const [ busy, setBusy ] = useState( false );
	const [ applying, setApplying ] = useState( false );

	useEffect( () => {
		api.brand
			.get()
			.then( setKit )
			.catch( ( reason ) => setError( api.messageOf( reason ) ) );
	}, [] );

	const set = ( values ) => {
		setKit( ( current ) => ( { ...current, ...values } ) );
		setDirty( true );
	};

	const save = () => {
		setBusy( true );
		api.brand
			.save( kit )
			.then( ( saved ) => {
				setKit( saved );
				setDirty( false );
				toast( __( 'Brand saved', 'smarto-email' ) );
			} )
			.catch( ( reason ) => toast( api.messageOf( reason ), { error: true } ) )
			.finally( () => setBusy( false ) );
	};

	const fonts = Object.keys( config.fonts || {} ).map( ( key ) => ( { value: key, label: config.fonts[ key ].label } ) );

	return (
		<div className="se-page">
			<div className="se-page-inner se-brand">
				<header className="se-page-head">
					<div>
						<h1 className="se-display">{ __( 'Brand', 'smarto-email' ) }</h1>
						<p>{ __( 'Set your logo, colors and company details once. Site emails and new emails start from them.', 'smarto-email' ) }</p>
					</div>
					<div className="se-brand-actions">
						<Button size="lg" disabled={ ! kit || dirty || busy } title={ dirty ? __( 'Save the brand first', 'smarto-email' ) : undefined } onClick={ () => setApplying( true ) }>
							{ __( 'Apply to emails', 'smarto-email' ) }
						</Button>
						<Button variant="primary" size="lg" disabled={ ! kit || ! dirty || busy } onClick={ save }>
							{ __( 'Save brand', 'smarto-email' ) }
						</Button>
					</div>
				</header>

				{ error && <p className="se-loading">{ error }</p> }
				{ ! kit && ! error && <p className="se-loading">{ __( 'Loading your brand', 'smarto-email' ) }</p> }

				{ kit && (
					<div className="se-brand-layout">
						<div className="se-brand-form">
							<section className="se-card se-brand-card">
								<h2 className="se-title">{ __( 'Company', 'smarto-email' ) }</h2>
								<TextField
									label={ __( 'Company name', 'smarto-email' ) }
									help={ __( 'Left empty, the site name is used.', 'smarto-email' ) }
									value={ kit.company_name }
									onChange={ ( value ) => set( { company_name: value } ) }
								/>
								<TextField
									multiline
									label={ __( 'Postal address', 'smarto-email' ) }
									help={ __( 'Shown in the footer. Marketing emails must carry one in many countries.', 'smarto-email' ) }
									value={ kit.address }
									onChange={ ( value ) => set( { address: value } ) }
								/>
							</section>

							<section className="se-card se-brand-card">
								<h2 className="se-title">{ __( 'Logo', 'smarto-email' ) }</h2>
								<Field label={ __( 'Image', 'smarto-email' ) }>
									<div className="se-brand-logo">
										{ kit.logo_url && <img src={ kit.logo_url } alt={ kit.logo_alt } /> }
										<Button icon="image" onClick={ () => chooseLogo( set ) }>
											{ kit.logo_url ? __( 'Replace logo', 'smarto-email' ) : __( 'Choose a logo', 'smarto-email' ) }
										</Button>
										{ kit.logo_url && (
											<Button variant="quiet" onClick={ () => set( { logo_url: '', logo_alt: '' } ) }>
												{ __( 'Remove logo', 'smarto-email' ) }
											</Button>
										) }
									</div>
								</Field>
								{ kit.logo_url && (
									<>
										<RangeField label={ __( 'Logo width', 'smarto-email' ) } min={ 10 } max={ 100 } unit="%" value={ kit.logo_width } onChange={ ( value ) => set( { logo_width: value } ) } />
										<TextField
											label={ __( 'Text for when the image is not shown', 'smarto-email' ) }
											value={ kit.logo_alt }
											onChange={ ( value ) => set( { logo_alt: value } ) }
										/>
									</>
								) }
							</section>

							<section className="se-card se-brand-card">
								<h2 className="se-title">{ __( 'Colors and type', 'smarto-email' ) }</h2>
								<div className="se-brand-colors">
									{ COLORS.map( ( [ key, label ] ) => (
										<ColorField key={ key } label={ label } value={ kit.colors[ key ] } onChange={ ( value ) => set( { colors: { ...kit.colors, [ key ]: value } } ) } />
									) ) }
								</div>
								<SelectField label={ __( 'Font', 'smarto-email' ) } options={ fonts } value={ kit.font } onChange={ ( value ) => set( { font: value } ) } />
							</section>

							<section className="se-card se-brand-card">
								<h2 className="se-title">{ __( 'Social links', 'smarto-email' ) }</h2>
								<ItemList
									label={ __( 'Profiles', 'smarto-email' ) }
									help={ __( 'A new Social links block starts with these.', 'smarto-email' ) }
									items={ kit.social || [] }
									max={ MAX_SOCIAL }
									addLabel={ __( 'Add a profile', 'smarto-email' ) }
									create={ () => ( { network: ( NETWORK_OPTIONS.find( ( option ) => ! ( kit.social || [] ).some( ( item ) => item.network === option.value ) ) || NETWORK_OPTIONS[ 0 ] ).value, url: '' } ) }
									onChange={ ( social ) => set( { social } ) }
								>
									{ ( item, change ) => (
										<>
											<select className="se-select" aria-label={ __( 'Network', 'smarto-email' ) } value={ item.network } onChange={ ( event ) => change( { network: event.target.value } ) }>
												{ NETWORK_OPTIONS.map( ( option ) => (
													<option key={ option.value } value={ option.value }>
														{ option.label }
													</option>
												) ) }
											</select>
											<input className="se-input" type="text" aria-label={ __( 'Address', 'smarto-email' ) } placeholder="https://" value={ item.url } onChange={ ( event ) => change( { url: event.target.value } ) } />
										</>
									) }
								</ItemList>
							</section>
						</div>

						<aside className="se-brand-aside">
							<p className="se-brand-aside-label">{ __( 'Sample', 'smarto-email' ) }</p>
							<Sample kit={ kit } />
							<p className="se-small">{ __( 'Emails you already designed keep their own colors until you choose "Apply to emails", or pick "Your brand" in the builder.', 'smarto-email' ) }</p>
						</aside>
					</div>
				) }

				{ applying && <ApplyDialog hasSocial={ ( kit.social || [] ).length > 0 } onClose={ () => setApplying( false ) } /> }
			</div>
		</div>
	);
}
