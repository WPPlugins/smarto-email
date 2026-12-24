import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { SelectField, TextField, Toggle, useToast } from '../../design-system';
import * as api from '../../lib/api';
import config from '../../lib/config';
import AiApps from './AiApps';
import ConfirmationEmail from './ConfirmationEmail';
import Untracked from './Untracked';
import UserSync from './UserSync';
import './settings.css';

const RETENTION = [
	{ value: '7', label: __( '7 days', 'smarto-email' ) },
	{ value: '14', label: __( '14 days', 'smarto-email' ) },
	{ value: '30', label: __( '30 days', 'smarto-email' ) },
	{ value: '90', label: __( '90 days', 'smarto-email' ) },
	{ value: '365', label: __( '1 year', 'smarto-email' ) },
	{ value: '0', label: __( 'Until I delete them', 'smarto-email' ) },
];

const BATCHES = [ 10, 30, 60, 120, 300 ].map( ( count ) => ( {
	value: String( count ),
	/* translators: %d: number of emails. */
	label: sprintf( __( 'Up to %d emails a minute', 'smarto-email' ), count ),
} ) );

function TextSetting( { value, onSave, ...props } ) {
	const [ draft, setDraft ] = useState( value );
	useEffect( () => setDraft( value ), [ value ] );
	return <TextField { ...props } value={ draft } onChange={ setDraft } onBlur={ () => draft.trim() !== value && onSave( draft.trim() ) } />;
}

export default function SettingsScreen() {
	const toast = useToast();
	const [ values, setValues ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ mail, setMail ] = useState( null );

	useEffect( () => {
		api.confirmation
			.get()
			.then( setMail )
			.catch( () => {} );
		api.settings
			.get()
			.then( setValues )
			.catch( ( err ) => setError( api.messageOf( err ) ) );
	}, [] );

	const change = ( key, value ) => {
		const previous = values;
		setValues( { ...values, [ key ]: value } );
		api.settings
			.save( { [ key ]: value } )
			.then( ( saved ) => {
				setValues( saved );
				toast( __( 'Settings saved', 'smarto-email' ) );
			} )
			.catch( ( err ) => {
				setValues( previous );
				toast( api.messageOf( err ), { error: true } );
			} );
	};

	const retention = RETENTION.some( ( option ) => option.value === String( values ? values.log_retention_days : '' ) )
		? RETENTION
		: [
				...RETENTION,
				{
					value: String( values ? values.log_retention_days : '' ),
					/* translators: %d: number of days. */
					label: sprintf( __( '%d days', 'smarto-email' ), values ? values.log_retention_days : 0 ),
				},
		  ];

	const batch = String( values ? values.campaign_batch : '' );
	const batches = BATCHES.some( ( option ) => option.value === batch )
		? BATCHES
		: [
				...BATCHES,
				{
					value: batch,
					/* translators: %d: number of emails. */
					label: sprintf( __( 'Up to %d emails a minute', 'smarto-email' ), values ? values.campaign_batch : 0 ),
				},
		  ];

	return (
		<div className="se-page">
			<div className="se-page-inner se-settings">
				<header className="se-page-head">
					<div>
						<h1 className="se-display">{ __( 'Settings', 'smarto-email' ) }</h1>
						<p>{ __( 'Changes save as you make them.', 'smarto-email' ) }</p>
					</div>
				</header>

				{ error && <p className="se-loading">{ error }</p> }
				{ ! values && ! error && <p className="se-loading">{ __( 'Loading settings', 'smarto-email' ) }</p> }

				{ values && (
					<>
						<section className="se-card se-settings-card">
							<h2 className="se-title">{ __( 'Sender', 'smarto-email' ) }</h2>
							<p className="se-settings-lead">{ __( 'Who the emails of this site come from. Left empty, nothing changes.', 'smarto-email' ) }</p>
							<TextSetting label={ __( 'From name', 'smarto-email' ) } value={ values.from_name } onSave={ ( value ) => change( 'from_name', value ) } />
							<TextSetting
								type="email"
								label={ __( 'From email', 'smarto-email' ) }
								help={ __( 'Use an address on the domain of this site, or one your mail service is allowed to send from. Other addresses often land in spam.', 'smarto-email' ) }
								value={ values.from_email }
								onSave={ ( value ) => change( 'from_email', value ) }
							/>
							<Toggle
								label={ __( 'Use this sender for every email', 'smarto-email' ) }
								help={ __( 'When this is off, only the WordPress default sender is replaced and a sender another plugin set stays. When it is on, every email of the site comes from the name and address above.', 'smarto-email' ) }
								checked={ !! values.force_from }
								onChange={ ( value ) => change( 'force_from', value ) }
							/>
							<TextSetting
								type="email"
								label={ __( 'Reply-to email', 'smarto-email' ) }
								help={ __( 'Where replies go. Added to emails that do not set a reply address themselves.', 'smarto-email' ) }
								value={ values.reply_to }
								onSave={ ( value ) => change( 'reply_to', value ) }
							/>
						</section>

						<section className="se-card se-settings-card">
							<h2 className="se-title">{ __( 'Email log', 'smarto-email' ) }</h2>
							<Toggle
								label={ __( 'Keep a log of every email', 'smarto-email' ) }
								help={ __( 'Writes down the recipient, subject, time and result of each email this site sends.', 'smarto-email' ) }
								checked={ !! values.log_enabled }
								onChange={ ( value ) => change( 'log_enabled', value ) }
							/>
							{ values.log_enabled && (
								<>
									<Toggle
										label={ __( 'Keep the content of emails', 'smarto-email' ) }
										help={ __( 'Lets you read an email in the log and send it again. Emails can hold password reset links and personal details, and they are stored in your database as they were sent.', 'smarto-email' ) }
										checked={ !! values.log_content }
										onChange={ ( value ) => change( 'log_content', value ) }
									/>
									<SelectField
										label={ __( 'Keep entries for', 'smarto-email' ) }
										help={ __( 'Older entries are deleted once a day.', 'smarto-email' ) }
										options={ retention }
										value={ String( values.log_retention_days ) }
										onChange={ ( value ) => change( 'log_retention_days', Number( value ) ) }
									/>
								</>
							) }
							<Toggle
								label={ __( 'Email me when an email fails', 'smarto-email' ) }
								help={ __( 'One alert an hour at most. It goes through the mail setup of this site, so it cannot arrive when the site cannot send any email at all.', 'smarto-email' ) }
								checked={ !! values.failure_alert }
								onChange={ ( value ) => change( 'failure_alert', value ) }
							/>
							{ values.failure_alert && (
								<TextSetting
									type="email"
									label={ __( 'Send the alert to', 'smarto-email' ) }
									help={ __( 'Left empty, the admin email of the site gets it.', 'smarto-email' ) }
									value={ values.failure_alert_to }
									onSave={ ( value ) => change( 'failure_alert_to', value ) }
								/>
							) }
						</section>

						<section className="se-card se-settings-card">
							<h2 className="se-title">{ __( 'Tracking', 'smarto-email' ) }</h2>
							<p className="se-settings-lead">
								{ values.log_enabled
									? __( 'Off by default. Tracking tells you what recipients do with an email, so check what the privacy rules that apply to you ask for, such as consent or a line in your privacy policy. Only counts and times are stored, nothing about the person or their device.', 'smarto-email' )
									: __( 'Tracking shows its numbers in the email log. Switch the log on above to use it.', 'smarto-email' ) }
							</p>
							{ values.log_enabled && (
								<>
									<Toggle
										label={ __( 'Count opens', 'smarto-email' ) }
										help={ __( 'Adds a tiny invisible image to HTML emails. Some mail apps block images and others load them on their own, so read opens as an estimate.', 'smarto-email' ) }
										checked={ !! values.track_opens }
										onChange={ ( value ) => change( 'track_opens', value ) }
									/>
									<Toggle
										label={ __( 'Count clicks', 'smarto-email' ) }
										help={ __( 'Links in HTML emails pass through this site on the way to their address. Sign-in, password and other private links are never changed.', 'smarto-email' ) }
										checked={ !! values.track_clicks }
										onChange={ ( value ) => change( 'track_clicks', value ) }
									/>
									<Untracked />
								</>
							) }
						</section>

						<section className="se-card se-settings-card">
							<h2 className="se-title">{ __( 'Newsletter', 'smarto-email' ) }</h2>
							<Toggle
								label={ __( 'Ask new subscribers to confirm', 'smarto-email' ) }
								help={ __( 'Someone who signs up through the form gets an email with a confirm button first and is only subscribed after pressing it. This keeps mistyped and unwanted addresses off your lists.', 'smarto-email' ) }
								checked={ !! values.double_opt_in }
								onChange={ ( value ) => change( 'double_opt_in', value ) }
							/>
							{ values.double_opt_in && mail && (
								<ConfirmationEmail
									mail={ mail }
									chosen={ values.confirm_email_id }
									onStart={ ( state ) => {
										setMail( state );
										setValues( ( current ) => ( { ...current, confirm_email_id: state.email_id } ) );
									} }
									onReset={ () => change( 'confirm_email_id', 0 ) }
								/>
							) }
							<SelectField
								label={ __( 'Campaign sending speed', 'smarto-email' ) }
								help={ __( 'Many hosts limit how many emails a site may send in an hour. Choose a speed that stays below the limit of yours.', 'smarto-email' ) }
								options={ batches }
								value={ batch }
								onChange={ ( value ) => change( 'campaign_batch', Number( value ) ) }
							/>
						</section>

						<section className="se-card se-settings-card">
							<h2 className="se-title">{ __( 'Newsletter pages', 'smarto-email' ) }</h2>
							<p className="se-settings-lead">
								{ __( 'The pages people see after they press the confirm button or the unsubscribe link in an email.', 'smarto-email' ) }
							</p>
							<Toggle
								label={ __( 'Use the look of my brand kit', 'smarto-email' ) }
								help={ __( 'Shows your logo and uses the colors of the brand kit. When off, the pages keep their plain look.', 'smarto-email' ) }
								checked={ !! values.pages_brand }
								onChange={ ( value ) => change( 'pages_brand', value ) }
							/>
							<TextSetting
								label={ __( 'Text after confirming', 'smarto-email' ) }
								placeholder={ __( 'Thank you for confirming. You are on the list now.', 'smarto-email' ) }
								maxLength={ 300 }
								value={ values.page_confirmed_text }
								onSave={ ( value ) => change( 'page_confirmed_text', value ) }
							/>
							<TextSetting
								label={ __( 'Text before unsubscribing', 'smarto-email' ) }
								placeholder={
									/* translators: %s: site name. */
									sprintf( __( 'You will stop getting emails from %s.', 'smarto-email' ), config.site && config.site.name ? config.site.name : __( 'this site', 'smarto-email' ) )
								}
								maxLength={ 300 }
								value={ values.page_unsubscribe_text }
								onSave={ ( value ) => change( 'page_unsubscribe_text', value ) }
							/>
							<TextSetting
								label={ __( 'Text after unsubscribing', 'smarto-email' ) }
								help={ __( 'Left empty, the usual text is shown. A button to subscribe again follows this text.', 'smarto-email' ) }
								placeholder={ __( 'You will not get these emails anymore. Changed your mind?', 'smarto-email' ) }
								maxLength={ 300 }
								value={ values.page_unsubscribed_text }
								onSave={ ( value ) => change( 'page_unsubscribed_text', value ) }
							/>
							{ mail && (
								<p className="se-small se-confirm-links">
									{ __( 'Look at a page:', 'smarto-email' ) }{ ' ' }
									<a href={ mail.pages.confirm } target="_blank" rel="noreferrer">
										{ __( 'After confirming', 'smarto-email' ) }
									</a>
									<a href={ mail.pages.unsubscribe } target="_blank" rel="noreferrer">
										{ __( 'Unsubscribe', 'smarto-email' ) }
									</a>
								</p>
							) }
						</section>

						<UserSync values={ values } change={ change } />

						<AiApps />

						<section className="se-card se-settings-card">
							<h2 className="se-title">{ __( 'Data', 'smarto-email' ) }</h2>
							<Toggle
								label={ __( 'Delete all data on uninstall', 'smarto-email' ) }
								help={ __( 'When this is on, deleting the plugin also deletes every email, the log and every setting. When it is off, they stay in the database.', 'smarto-email' ) }
								checked={ !! values.delete_on_uninstall }
								onChange={ ( value ) => change( 'delete_on_uninstall', value ) }
							/>
						</section>

						{ config.pro && ! config.pro.active && (
							<section className="se-card se-settings-card">
								<h2 className="se-title">{ __( 'Smarto Email Pro', 'smarto-email' ) }</h2>
								<Toggle
									label={ __( 'Show previews of Pro features', 'smarto-email' ) }
									help={ __( 'Shows the Automations page, the "Export code" item of the builder, the Library on the Templates screen and short notes in the email log and campaign reports, each about what Pro adds. The menu changes the next time a page loads.', 'smarto-email' ) }
									checked={ !! values.pro_previews }
									onChange={ ( value ) => change( 'pro_previews', value ) }
								/>
							</section>
						) }
					</>
				) }

				<p className="se-small se-settings-version">
					{
						/* translators: %s: version number. */
						sprintf( __( 'Smarto Email %s', 'smarto-email' ), config.version )
					}
				</p>
			</div>
		</div>
	);
}
