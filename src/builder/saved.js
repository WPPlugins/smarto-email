import { useEffect, useState } from '@wordpress/element';
import * as api from '../lib/api';

// Saved rows and blocks belong to the site, so every open panel shares one list.
let items = null;
let asked = false;
const listeners = new Set();

const publish = ( next ) => {
	items = next;
	listeners.forEach( ( listener ) => listener() );
};

function load() {
	if ( asked ) {
		return;
	}
	asked = true;
	api.saved
		.list()
		.then( ( result ) => publish( result.items || [] ) )
		.catch( () => {
			asked = false;
			publish( [] );
		} );
}

export function useSaved() {
	const [ , setTick ] = useState( 0 );
	useEffect( () => {
		const listener = () => setTick( ( tick ) => tick + 1 );
		listeners.add( listener );
		load();
		return () => listeners.delete( listener );
	}, [] );
	return items;
}

export async function saveItem( kind, title, data ) {
	const item = await api.saved.create( { kind, title, data } );
	publish( [ ...( items || [] ).filter( ( one ) => one.id !== item.id ), item ] );
	return item;
}

export async function renameItem( id, title ) {
	const item = await api.saved.rename( id, title );
	publish( ( items || [] ).map( ( one ) => ( one.id === id ? item : one ) ) );
}

export async function removeItem( id ) {
	await api.saved.remove( id );
	publish( ( items || [] ).filter( ( one ) => one.id !== id ) );
}
