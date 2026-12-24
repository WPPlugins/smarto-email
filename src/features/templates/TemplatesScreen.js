import { useEffect, useRef, useState } from '@wordpress/element';
import { applyFilters } from '@wordpress/hooks';
import { __ } from '@wordpress/i18n';
import { Button, ConfirmDialog, Icon, Menu, MenuItem, Pager, Segmented, usePerPage, useToast } from '../../design-system';
import * as api from '../../lib/api';
import config, { builderUrl } from '../../lib/config';
import { downloadJson, fileName, readJsonFile } from '../../lib/file';
import LibraryPreview from '../pro/LibraryPreview';
import TemplateDialog from './TemplateDialog';
import './templates.css';

const FRAME_WIDTH = 640;
const GRID_SIZES = [ 12, 24, 48, 96 ];

function ScaledFrame( { html, title } ) {
	const ref = useRef( null );
	const [ scale, setScale ] = useState( 0.4 );

	useEffect( () => {
		const node = ref.current;
		if ( ! node || ! window.ResizeObserver ) {
			return undefined;
		}
		const observer = new window.ResizeObserver( ( entries ) => {
			setScale( entries[ 0 ].contentRect.width / FRAME_WIDTH );
		} );
		observer.observe( node );
		return () => observer.disconnect();
	}, [] );

	return (
		<div className="se-thumb-frame" ref={ ref }>
			<iframe
				title={ title }
				srcDoc={ html }
				sandbox=""
				tabIndex="-1"
				loading="lazy"
				style={ { width: FRAME_WIDTH, height: Math.ceil( 280 / scale ), transform: 'scale(' + scale + ')' } }
			/>
		</div>
	);
}

export default function TemplatesScreen() {
	const toast = useToast();
	const [ data, setData ] = useState( null );
	const [ error, setError ] = useState( '' );
	const [ category, setCategory ] = useState( '' );
	const [ page, setPage ] = useState( 1 );
	const [ perPage, setPerPage ] = usePerPage( 'templates', 24, GRID_SIZES );
	const [ reloads, setReloads ] = useState( 0 );
	const [ creating, setCreating ] = useState( null );
	const [ renaming, setRenaming ] = useState( null );
	const [ removing, setRemoving ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	const [ view, setView ] = useState( 'site' );
	const fileInput = useRef( null );

	// An add-on gives the screen of the template library here.
	const Library = applyFilters( 'smartoEmail.templateLibrary', null );
	const hasLibrary = Boolean( Library ) || Boolean( config.pro && config.pro.previews );

	useEffect( () => {
		if ( view !== 'site' ) {
			return;
		}
		api.templates
			.list( { category, page, perPage } )
			.then( ( result ) => {
				setData( result );
				setError( '' );
			} )
			.catch( ( err ) => setError( api.messageOf( err ) ) );
	}, [ view, category, page, perPage, reloads ] );

	useEffect( () => {
		if ( data && category && ! data.categories.includes( category ) ) {
			setCategory( '' );
			setPage( 1 );
		}
	}, [ data, category ] );

	const reload = () => setReloads( ( count ) => count + 1 );

	const pickCategory = ( value ) => {
		setCategory( value );
		setPage( 1 );
	};

	const failed = ( err ) => toast( api.messageOf( err ), { error: true } );

	const importFile = ( event ) => {
		const file = event.target.files[ 0 ];
		event.target.value = '';
		if ( ! file ) {
			return;
		}
		readJsonFile( file )
			.catch( () => Promise.reject( new Error( __( 'That file could not be read. Choose a template file saved from Smarto Email.', 'smarto-email' ) ) ) )
			.then( ( data ) => api.templates.import( data ) )
			.then( () => {
				pickCategory( '' );
				reload();
				toast( __( 'Template imported', 'smarto-email' ) );
			} )
			.catch( failed );
	};

	const download = ( template ) => {
		api.templates
			.file( template.id )
			.then( ( data ) => downloadJson( fileName( template.title, 'template' ) + '.json', data ) )
			.catch( failed );
	};

	const remove = () => {
		setBusy( true );
		api.templates
			.remove( removing.id )
			.then( () => {
				reload();
				setRemoving( null );
				toast( __( 'Template deleted', 'smarto-email' ) );
			} )
			.catch( failed )
			.finally( () => setBusy( false ) );
	};

	const create = ( slug ) => {
		if ( creating !== null ) {
			return;
		}
		setCreating( slug );
		api.emails
			.create( slug ? { template: slug } : { title: __( 'Untitled email', 'smarto-email' ) } )
			.then( ( email ) => {
				window.location.href = builderUrl( email.id );
			} )
			.catch( ( err ) => {
				setCreating( null );
				toast( api.messageOf( err ), { error: true } );
			} );
	};

	const items = data ? data.items : null;
	const categories = data ? data.categories : [];

	return (
		<div className="se-page">
			<div className="se-page-inner">
				<header className="se-page-head">
					<div>
						<h1 className="se-display">{ __( 'Templates', 'smarto-email' ) }</h1>
						<p>{ __( 'Pick a starting point. Every part can be changed in the builder.', 'smarto-email' ) }</p>
					</div>
					<Button size="lg" icon="plus" onClick={ () => fileInput.current && fileInput.current.click() }>
						{ __( 'Import a template', 'smarto-email' ) }
					</Button>
					<input ref={ fileInput } type="file" accept=".json,application/json" hidden onChange={ importFile } />
				</header>

				{ hasLibrary && (
					<div className="se-bar">
						<Segmented
							label={ __( 'Show', 'smarto-email' ) }
							value={ view }
							onChange={ setView }
							options={ [
								{ value: 'site', label: __( 'On this site', 'smarto-email' ) },
								{ value: 'library', label: __( 'Library', 'smarto-email' ) },
							] }
						/>
					</div>
				) }

				{ view === 'library' && ( Library ? <Library /> : <LibraryPreview /> ) }

				{ view === 'site' && categories.length > 1 && (
					<div className="se-bar">
						<Segmented
							label={ __( 'Category', 'smarto-email' ) }
							value={ category }
							onChange={ pickCategory }
							options={ [ { value: '', label: __( 'All', 'smarto-email' ) }, ...categories.map( ( name ) => ( { value: name, label: name } ) ) ] }
						/>
					</div>
				) }

				{ view === 'site' && error && <p className="se-loading">{ error }</p> }
				{ view === 'site' && ! items && ! error && <p className="se-loading">{ __( 'Loading templates', 'smarto-email' ) }</p> }

				{ view === 'site' && items && (
					<ul className="se-tgrid">
						{ ! category && page === 1 && (
							<li>
								<button type="button" className="se-tcard" disabled={ creating !== null } onClick={ () => create( '' ) }>
									<span className="se-thumb is-blank">
										<Icon name="plus" size={ 24 } />
									</span>
									<span className="se-tmeta">
										<strong>{ creating === '' ? __( 'Creating', 'smarto-email' ) : __( 'Blank email', 'smarto-email' ) }</strong>
										<span>{ __( 'Start with an empty page.', 'smarto-email' ) }</span>
									</span>
								</button>
							</li>
						) }
						{ items.map( ( template ) => (
							<li key={ template.slug } className="se-titem">
								<button type="button" className="se-tcard" disabled={ creating !== null } onClick={ () => create( template.slug ) }>
									<span className="se-thumb">
										<ScaledFrame html={ template.preview_html } title={ template.title } />
									</span>
									<span className="se-tmeta">
										<strong>{ creating === template.slug ? __( 'Creating', 'smarto-email' ) : template.title }</strong>
										<span>{ template.description }</span>
									</span>
								</button>
								{ template.own && (
									<div className="se-titem-menu">
										<Menu label={ __( 'Template actions', 'smarto-email' ) } align="right">
											{ ( close ) => (
												<>
													<MenuItem
														onClick={ () => {
															close();
															setRenaming( template );
														} }
													>
														{ __( 'Rename', 'smarto-email' ) }
													</MenuItem>
													<MenuItem
														onClick={ () => {
															close();
															download( template );
														} }
													>
														{ __( 'Download as a file', 'smarto-email' ) }
													</MenuItem>
													<MenuItem
														danger
														onClick={ () => {
															close();
															setRemoving( template );
														} }
													>
														{ __( 'Delete', 'smarto-email' ) }
													</MenuItem>
												</>
											) }
										</Menu>
									</div>
								) }
							</li>
						) ) }
					</ul>
				) }

				{ view === 'site' && data && (
					<Pager page={ page } pages={ data.pages } total={ data.total } perPage={ perPage } sizes={ GRID_SIZES } onPage={ setPage } onPerPage={ setPerPage } />
				) }

				{ renaming && (
					<TemplateDialog
						template={ renaming }
						onClose={ () => setRenaming( null ) }
						onSaved={ ( saved ) => setData( ( current ) => ( { ...current, items: current.items.map( ( item ) => ( item.slug === saved.slug ? saved : item ) ) } ) ) }
					/>
				) }
				{ removing && (
					<ConfirmDialog
						title={ __( 'Delete this template?', 'smarto-email' ) }
						message={ __( 'Emails made from it stay as they are.', 'smarto-email' ) }
						confirmLabel={ __( 'Delete template', 'smarto-email' ) }
						busy={ busy }
						onConfirm={ remove }
						onClose={ () => setRemoving( null ) }
					/>
				) }
			</div>
		</div>
	);
}
