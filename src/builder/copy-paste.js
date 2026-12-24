const KEY = 'smartoEmailClipboard';

// Kept in the browser, so a copied row or block can be pasted into another email.
let memory = null;

export function copy( kind, data ) {
	memory = { kind, data };
	try {
		window.localStorage.setItem( KEY, JSON.stringify( memory ) );
	} catch ( error ) {
		// Storage can be off or full. The copy still works inside this email.
	}
}

export function read() {
	try {
		const stored = JSON.parse( window.localStorage.getItem( KEY ) );
		if ( stored && ( stored.kind === 'row' || stored.kind === 'block' ) && stored.data ) {
			return stored;
		}
	} catch ( error ) {
		// Fall back to what was copied in this email.
	}
	return memory;
}
