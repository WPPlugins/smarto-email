import { __ } from '@wordpress/i18n';
import { Icon } from '../../design-system';
import config from '../../lib/config';
import ProLink from './ProLink';
import ProMark from './ProMark';
import './pro.css';

const PARTS = [
	{
		term: __( 'Starts', 'smarto-email' ),
		text: __( 'Someone subscribes or leaves a list, a user registers or gets a role, a link is clicked, a date is reached, someone matches a segment.', 'smarto-email' ),
	},
	{
		term: __( 'Steps', 'smarto-email' ),
		text: __( 'Send an email, wait for a time or until a day and hour, check a condition, split test two paths, add to or take off a list, call a webhook.', 'smarto-email' ),
	},
	{
		term: __( 'Goals', 'smarto-email' ),
		text: __( 'The automation ends early for a person who opened, clicked or joined a list.', 'smarto-email' ),
	},
	{
		term: __( 'Report', 'smarto-email' ),
		text: __( 'Sent, opened and clicked for every email, and how many people are at each step.', 'smarto-email' ),
	},
	{
		term: __( 'Your plugins', 'smarto-email' ),
		text: __( 'More starts for your store, forms, bookings, members and courses when their plugins are active.', 'smarto-email' ),
	},
];

function Node( { icon, kind, title, tone } ) {
	return (
		<div className={ 'se-pro-node' + ( tone ? ' is-' + tone : '' ) }>
			<span className="se-pro-node-icon">
				<Icon name={ icon } />
			</span>
			<span className="se-pro-node-text">
				<span className="se-pro-node-kind">{ kind }</span>
				<strong>{ title }</strong>
			</span>
		</div>
	);
}

function Flow() {
	const send = __( 'Send an email', 'smarto-email' );
	return (
		<div
			className="se-pro-flow"
			role="img"
			aria-label={ __(
				'Example of an automation: someone subscribes and gets a welcome email. Two days later, people who opened it get a getting started email and the others get a reminder.',
				'smarto-email'
			) }
		>
			<span className="se-pro-flow-tag se-mono">{ __( 'Example', 'smarto-email' ) }</span>
			<div className="se-pro-flow-steps" aria-hidden="true">
				<Node icon="bolt" tone="start" kind={ __( 'Start', 'smarto-email' ) } title={ __( 'Someone subscribes', 'smarto-email' ) } />
				<Node icon="send" kind={ send } title={ __( 'Welcome', 'smarto-email' ) } />
				<Node icon="clock" kind={ __( 'Wait', 'smarto-email' ) } title={ __( '2 days', 'smarto-email' ) } />
				<Node icon="branch" kind={ __( 'Condition', 'smarto-email' ) } title={ __( 'Opened "Welcome"', 'smarto-email' ) } />
				<div className="se-pro-paths">
					<div className="se-pro-path">
						<span className="se-pro-path-name">{ __( 'Yes', 'smarto-email' ) }</span>
						<Node icon="send" kind={ send } title={ __( 'Getting started', 'smarto-email' ) } />
					</div>
					<div className="se-pro-path">
						<span className="se-pro-path-name">{ __( 'No', 'smarto-email' ) }</span>
						<Node icon="send" kind={ send } title={ __( 'A short reminder', 'smarto-email' ) } />
					</div>
				</div>
			</div>
		</div>
	);
}

export default function AutomationsPreview() {
	return (
		<div className="se-page">
			<div className="se-page-inner">
				<header className="se-page-head">
					<div>
						<h1 className="se-display se-pro-heading">
							{ __( 'Automations', 'smarto-email' ) }
							<ProMark />
						</h1>
						<p>{ __( 'Emails that go out on their own when something happens on your site.', 'smarto-email' ) }</p>
					</div>
				</header>

				<section className="se-card se-pro-preview">
					<div className="se-pro-copy">
						<h2 className="se-title">{ __( 'Set it up once, it runs for every person', 'smarto-email' ) }</h2>
						<p className="se-pro-lead">
							{ __( 'An automation is a start and the steps that follow it. Automations are part of Smarto Email Pro and use the emails, lists and segments you already have here.', 'smarto-email' ) }
						</p>
						<dl className="se-pro-parts">
							{ PARTS.map( ( part ) => (
								<div key={ part.term }>
									<dt>{ part.term }</dt>
									<dd>{ part.text }</dd>
								</div>
							) ) }
						</dl>
						<div className="se-pro-actions">
							<ProLink />
							<a className="se-pro-hide" href={ config.urls.settings }>
								{ __( 'Hide this page in Settings', 'smarto-email' ) }
							</a>
						</div>
					</div>
					<Flow />
				</section>
			</div>
		</div>
	);
}
