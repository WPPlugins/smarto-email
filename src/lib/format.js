import { __, _n, sprintf } from '@wordpress/i18n';

export function kilobytes( bytes ) {
	const kb = ( bytes || 0 ) / 1024;
	return kb >= 10 ? String( Math.round( kb ) ) : kb.toFixed( 1 );
}

export function timeAgo( iso ) {
	const then = new Date( iso ).getTime();
	if ( ! then ) {
		return '';
	}
	const minutes = Math.round( ( Date.now() - then ) / 60000 );
	if ( minutes < 1 ) {
		return __( 'Just now', 'smarto-email' );
	}
	if ( minutes < 60 ) {
		/* translators: %d: number of minutes. */
		return sprintf( _n( '%d minute ago', '%d minutes ago', minutes, 'smarto-email' ), minutes );
	}
	const hours = Math.round( minutes / 60 );
	if ( hours < 24 ) {
		/* translators: %d: number of hours. */
		return sprintf( _n( '%d hour ago', '%d hours ago', hours, 'smarto-email' ), hours );
	}
	const days = Math.round( hours / 24 );
	if ( days < 30 ) {
		/* translators: %d: number of days. */
		return sprintf( _n( '%d day ago', '%d days ago', days, 'smarto-email' ), days );
	}
	return new Date( then ).toLocaleDateString();
}
