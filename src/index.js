import { createRoot } from '@wordpress/element';
import App from './app/App';
import * as designSystem from './design-system';
import ListPicker from './features/subscribers/ListPicker';
import * as api from './lib/api';
import config from './lib/config';
import * as format from './lib/format';

// What add-on scripts build their screens with, so they look and behave like the rest of the app.
window.smartoEmailKit = { ...designSystem, ListPicker, api, config, format };

// Mounting waits for the page so add-on scripts can register their hooks first.
function mount() {
	const root = document.getElementById( 'smarto-email-root' );
	if ( root ) {
		createRoot( root ).render( <App /> );
	}
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', mount );
} else {
	mount();
}
