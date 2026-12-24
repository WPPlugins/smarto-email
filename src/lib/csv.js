export function parseCsv( text ) {
	const rows = [];
	let row = [];
	let cell = '';
	let quoted = false;
	const source = text.replace( /^﻿/, '' );
	const first = source.split( /\r?\n/ )[ 0 ] || '';
	const comma = ( first.match( /,/g ) || [] ).length;
	const semicolon = ( first.match( /;/g ) || [] ).length;
	const tab = ( first.match( /\t/g ) || [] ).length;
	let delimiter = ',';
	if ( semicolon > comma && semicolon >= tab ) {
		delimiter = ';';
	} else if ( tab > comma ) {
		delimiter = '\t';
	}

	for ( let i = 0; i < source.length; i++ ) {
		const char = source[ i ];
		if ( quoted ) {
			if ( char === '"' && source[ i + 1 ] === '"' ) {
				cell += '"';
				i++;
			} else if ( char === '"' ) {
				quoted = false;
			} else {
				cell += char;
			}
		} else if ( char === '"' && cell === '' ) {
			quoted = true;
		} else if ( char === delimiter ) {
			row.push( cell );
			cell = '';
		} else if ( char === '\n' || char === '\r' ) {
			if ( char === '\r' && source[ i + 1 ] === '\n' ) {
				i++;
			}
			row.push( cell );
			rows.push( row );
			row = [];
			cell = '';
		} else {
			cell += char;
		}
	}
	if ( cell !== '' || row.length ) {
		row.push( cell );
		rows.push( row );
	}
	return rows.filter( ( cells ) => cells.some( ( value ) => value.trim() !== '' ) );
}

const COLUMNS = {
	email: [ 'email', 'e-mail', 'email address', 'e-mail address', 'mail' ],
	first_name: [ 'first_name', 'first name', 'firstname', 'given name', 'name' ],
	last_name: [ 'last_name', 'last name', 'lastname', 'surname', 'family name' ],
};

export function peopleFromCsv( text, fields = [] ) {
	const rows = parseCsv( text );
	if ( ! rows.length ) {
		return [];
	}
	const head = rows[ 0 ].map( ( value ) => value.trim().toLowerCase() );
	const map = {};
	Object.keys( COLUMNS ).forEach( ( key ) => {
		const index = head.findIndex( ( value ) => COLUMNS[ key ].includes( value ) );
		if ( index > -1 ) {
			map[ key ] = index;
		}
	} );

	const extra = {};
	let body = rows;
	if ( map.email !== undefined ) {
		body = rows.slice( 1 );
		const taken = Object.values( map );
		fields.forEach( ( field ) => {
			const names = [ field.key, field.label.trim().toLowerCase(), 'field_' + field.key ];
			const index = head.findIndex( ( value, at ) => names.includes( value ) && ! taken.includes( at ) );
			if ( index > -1 ) {
				extra[ field.key ] = index;
			}
		} );
	} else {
		const index = rows[ 0 ].findIndex( ( value ) => value.includes( '@' ) );
		if ( index < 0 ) {
			return [];
		}
		map.email = index;
		delete map.first_name;
		delete map.last_name;
	}

	const keys = Object.keys( extra );
	return body
		.map( ( cells ) => {
			const person = {
				email: ( cells[ map.email ] || '' ).trim(),
				first_name: map.first_name !== undefined ? ( cells[ map.first_name ] || '' ).trim() : '',
				last_name: map.last_name !== undefined ? ( cells[ map.last_name ] || '' ).trim() : '',
			};
			if ( keys.length ) {
				person.fields = {};
				keys.forEach( ( key ) => ( person.fields[ key ] = ( cells[ extra[ key ] ] || '' ).trim() ) );
			}
			return person;
		} )
		.filter( ( person ) => person.email !== '' );
}

const cellOf = ( value ) => {
	let text = String( value === null || value === undefined ? '' : value );
	if ( /^[=+\-@\t\r]/.test( text ) ) {
		text = "'" + text;
	}
	return /[",\r\n]/.test( text ) ? '"' + text.replace( /"/g, '""' ) + '"' : text;
};

export function toCsv( rows ) {
	return rows.map( ( row ) => row.map( cellOf ).join( ',' ) ).join( '\r\n' );
}

export function download( name, text ) {
	const url = URL.createObjectURL( new Blob( [ '﻿' + text ], { type: 'text/csv;charset=utf-8' } ) );
	const link = document.createElement( 'a' );
	link.href = url;
	link.download = name;
	document.body.appendChild( link );
	link.click();
	link.remove();
	window.setTimeout( () => URL.revokeObjectURL( url ), 1000 );
}
