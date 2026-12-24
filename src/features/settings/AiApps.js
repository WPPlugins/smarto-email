import { __ } from '@wordpress/i18n';
import { Button } from '../../design-system';
import config from '../../lib/config';

// How to design emails from an AI app: Smarto Email's abilities reach AI apps through an MCP server such as Smart MCP.
export default function AiApps() {
	const ai = config.ai;
	if ( ! ai ) {
		return null;
	}

	let text = __( 'Install Smart MCP, a free plugin by the same team, to connect Claude, ChatGPT, Cursor and other AI apps. They can then design emails and templates in the builder format, manage subscribers and prepare campaigns. Risky steps, like sending a campaign, wait for your approval.', 'smarto-email' );
	let action = ai.install ? (
		<Button href={ ai.install }>{ __( 'Install Smart MCP', 'smarto-email' ) }</Button>
	) : null;

	if ( ai.server ) {
		text = __( 'Smart MCP is active, so the AI apps you connect there can design emails and templates, manage subscribers and prepare campaigns. Risky steps, like sending a campaign, wait for your approval.', 'smarto-email' );
		action = <Button href={ ai.connect }>{ __( 'Connect an AI app', 'smarto-email' ) }</Button>;
	}

	return (
		<section className="se-card se-settings-card">
			<h2 className="se-title">{ __( 'Design emails with AI apps', 'smarto-email' ) }</h2>
			<p className="se-small">{ text }</p>
			{ action && <div className="se-settings-actions">{ action }</div> }
		</section>
	);
}
