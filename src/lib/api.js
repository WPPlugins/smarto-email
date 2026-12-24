import apiFetch from '@wordpress/api-fetch';
import { __ } from '@wordpress/i18n';

const BASE = '/smarto-email/v1';

const get = ( path ) => apiFetch( { path: BASE + path } );
const send = ( path, data = {}, method = 'POST' ) => apiFetch( { path: BASE + path, method, data } );

export const emails = {
	list: ( { search = '', page = 1, perPage = 0 } = {} ) => get( '/emails?' + query( { page, per_page: perPage, search } ) ),
	get: ( id ) => get( '/emails/' + id ),
	create: ( data ) => send( '/emails', data ),
	save: ( id, data ) => send( '/emails/' + id, data, 'PUT' ),
	remove: ( id ) => send( '/emails/' + id, {}, 'DELETE' ),
	duplicate: ( id ) => send( '/emails/' + id + '/duplicate' ),
	test: ( id, data ) => send( '/emails/' + id + '/test', data ),
	versions: ( id ) => get( '/emails/' + id + '/versions' ),
	version: ( id, version ) => get( '/emails/' + id + '/versions/' + version ),
};

export const saved = {
	list: () => get( '/saved' ),
	create: ( data ) => send( '/saved', data ),
	rename: ( id, title ) => send( '/saved/' + id, { title }, 'PUT' ),
	remove: ( id ) => send( '/saved/' + id, {}, 'DELETE' ),
};

export const render = ( data ) => send( '/render', data );

export const templates = {
	list: ( { category = '', page = 1, perPage = 0 } = {} ) => get( '/templates?' + query( { category, page, per_page: perPage } ) ),
	save: ( data ) => send( '/templates', data ),
	import: ( file ) => send( '/templates/import', { file } ),
	update: ( id, data ) => send( '/templates/' + id, data, 'PUT' ),
	remove: ( id ) => send( '/templates/' + id, {}, 'DELETE' ),
	file: ( id ) => get( '/templates/' + id + '/file' ),
};

export const siteEmails = {
	list: () => get( '/site-emails' ),
	toggle: ( key, enabled ) => send( '/site-emails/' + key, { enabled } ),
	design: ( key ) => send( '/site-emails/' + key + '/design' ),
	reset: ( key ) => send( '/site-emails/' + key + '/design', {}, 'DELETE' ),
	preview: ( key ) => get( '/site-emails/' + key + '/preview' ),
	test: ( key, to ) => send( '/site-emails/' + key + '/test', { to } ),
};

export const brand = {
	get: () => get( '/brand' ),
	save: ( data ) => send( '/brand', data ),
	counts: () => get( '/brand/apply' ),
	apply: ( data ) => send( '/brand/apply', data ),
};

export const log = {
	list: ( { status = '', search = '', page = 1, perPage = 0 } = {} ) => get( '/log?' + query( { page, per_page: perPage, status, search } ) ),
	get: ( id ) => get( '/log/' + id ),
	exportAll: ( { status = '', search = '' } = {} ) => get( '/log/export?status=' + status + '&search=' + encodeURIComponent( search ) ),
	resend: ( id ) => send( '/log/' + id + '/resend' ),
	remove: ( id ) => send( '/log/' + id, {}, 'DELETE' ),
	clear: () => send( '/log', {}, 'DELETE' ),
};

export const tracking = {
	optouts: ( { search = '', page = 1 } = {} ) => get( '/tracking/optouts?page=' + page + '&search=' + encodeURIComponent( search ) ),
	addOptout: ( email ) => send( '/tracking/optouts', { email } ),
	removeOptout: ( email ) => send( '/tracking/optouts?email=' + encodeURIComponent( email ), {}, 'DELETE' ),
};

const query = ( params ) =>
	Object.keys( params )
		.filter( ( key ) => params[ key ] !== '' && params[ key ] !== 0 && params[ key ] !== undefined )
		.map( ( key ) => key + '=' + encodeURIComponent( params[ key ] ) )
		.join( '&' );

export const subscribers = {
	list: ( params = {} ) => get( '/subscribers?' + query( params ) ),
	create: ( data ) => send( '/subscribers', data ),
	save: ( id, data ) => send( '/subscribers/' + id, data, 'PUT' ),
	remove: ( id ) => send( '/subscribers/' + id, {}, 'DELETE' ),
	import: ( rows, lists ) => send( '/subscribers/import', { rows, lists } ),
};

export const subscriberFields = {
	list: () => get( '/subscriber-fields' ),
	save: ( items ) => send( '/subscriber-fields', { items } ),
};

export const lists = {
	list: () => get( '/lists' ),
	create: ( data ) => send( '/lists', data ),
	save: ( id, data ) => send( '/lists/' + id, data, 'PUT' ),
	remove: ( id ) => send( '/lists/' + id, {}, 'DELETE' ),
};

export const form = {
	preview: ( data ) => send( '/form/preview', data ),
};

export const confirmation = {
	get: () => get( '/confirmation' ),
	start: () => send( '/confirmation', {} ),
};

export const userSync = {
	get: () => get( '/user-sync' ),
	run: ( offset ) => send( '/user-sync', { offset } ),
};

export const segments = {
	list: () => get( '/segments' ),
	create: ( data ) => send( '/segments', data ),
	save: ( id, data ) => send( '/segments/' + id, data, 'PUT' ),
	remove: ( id ) => send( '/segments/' + id, {}, 'DELETE' ),
	count: ( data ) => send( '/segments/count', data ),
};

export const campaigns = {
	list: ( { page = 1, perPage = 0 } = {} ) => get( '/campaigns?' + query( { page, per_page: perPage } ) ),
	get: ( id ) => get( '/campaigns/' + id ),
	create: ( data ) => send( '/campaigns', data ),
	save: ( id, data ) => send( '/campaigns/' + id, data, 'PUT' ),
	remove: ( id ) => send( '/campaigns/' + id, {}, 'DELETE' ),
	send: ( id, at = '' ) => send( '/campaigns/' + id + '/send', at ? { at } : {} ),
	pause: ( id ) => send( '/campaigns/' + id + '/pause' ),
	resume: ( id ) => send( '/campaigns/' + id + '/resume' ),
	test: ( id, to ) => send( '/campaigns/' + id + '/test', { to } ),
	duplicate: ( id ) => send( '/campaigns/' + id + '/duplicate' ),
};

export const settings = {
	get: () => get( '/settings' ),
	save: ( data ) => send( '/settings', data ),
};

export function messageOf( error ) {
	return error && error.message ? error.message : __( 'Something went wrong. Try again.', 'smarto-email' );
}
