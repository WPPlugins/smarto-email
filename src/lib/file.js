export function fileName( title, fallback = 'email' ) {
	const slug = String( title || '' )
		.toLowerCase()
		.replace( /[^a-z0-9]+/g, '-' )
		.replace( /^-+|-+$/g, '' )
		.slice( 0, 60 );
	return slug || fallback;
}

export function downloadJson( name, data ) {
	const url = URL.createObjectURL( new Blob( [ JSON.stringify( data, null, 2 ) ], { type: 'application/json' } ) );
	const link = document.createElement( 'a' );
	link.href = url;
	link.download = name;
	document.body.appendChild( link );
	link.click();
	link.remove();
	window.setTimeout( () => URL.revokeObjectURL( url ), 1000 );
}

export function readJsonFile( file ) {
	return file.text().then( ( text ) => JSON.parse( text ) );
}
