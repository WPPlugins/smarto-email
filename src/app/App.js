import { applyFilters } from '@wordpress/hooks';
import { ToastProvider } from '../design-system';
import Builder from '../builder/Builder';
import BrandScreen from '../features/brand/BrandScreen';
import CampaignsScreen from '../features/campaigns/CampaignsScreen';
import EmailsScreen from '../features/emails/EmailsScreen';
import LogScreen from '../features/log/LogScreen';
import AutomationsPreview from '../features/pro/AutomationsPreview';
import SettingsScreen from '../features/settings/SettingsScreen';
import SiteEmailsScreen from '../features/site-emails/SiteEmailsScreen';
import SubscribersScreen from '../features/subscribers/SubscribersScreen';
import TemplatesScreen from '../features/templates/TemplatesScreen';
import config from '../lib/config';

const SCREENS = {
	emails: EmailsScreen,
	builder: Builder,
	'site-emails': SiteEmailsScreen,
	templates: TemplatesScreen,
	campaigns: CampaignsScreen,
	subscribers: SubscribersScreen,
	brand: BrandScreen,
	log: LogScreen,
	automations: AutomationsPreview,
	settings: SettingsScreen,
};

export default function App() {
	// Add-ons bring their own screens through this filter. Pro puts its Automations screen in place of the preview.
	const screens = applyFilters( 'smartoEmail.screens', SCREENS );
	const Screen = screens[ config.screen ] || EmailsScreen;
	return (
		<ToastProvider>
			<Screen />
		</ToastProvider>
	);
}
