import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { blocks } from '../blocks';
import { Button, ConfirmDialog, Dialog, Icon, Menu, MenuItem, TextField, useToast } from '../design-system';
import * as api from '../lib/api';
import { read } from './copy-paste';
import { endDrag, startDrag } from './dnd';
import { removeItem, renameItem, useSaved } from './saved';

const GROUPS = [
	[ 'row', __( 'Rows', 'smarto-email' ) ],
	[ 'block', __( 'Blocks', 'smarto-email' ) ],
];

function iconOf( item ) {
	if ( item.kind === 'row' ) {
		return 'row';
	}
	const type = blocks[ item.data && item.data.type ];
	return type ? type.icon : 'text';
}

function Item( { item, actions, onRename, onRemove } ) {
	const insert = () => actions.insertSaved( item );
	return (
		<li className="se-saved">
			<div
				className="se-layer"
				role="button"
				tabIndex={ 0 }
				draggable
				onDragStart={ ( event ) => startDrag( event, { kind: 'saved-' + item.kind, data: item.data } ) }
				onDragEnd={ endDrag }
				onClick={ insert }
				onKeyDown={ ( event ) => {
					if ( event.key === 'Enter' || event.key === ' ' ) {
						event.preventDefault();
						insert();
					}
				} }
			>
				<Icon name={ iconOf( item ) } />
				<span>{ item.title }</span>
			</div>
			<Menu label={ __( 'Actions', 'smarto-email' ) } align="right">
				{ ( close ) => (
					<>
						<MenuItem
							onClick={ () => {
								close();
								onRename( item );
							} }
						>
							{ __( 'Rename', 'smarto-email' ) }
						</MenuItem>
						<MenuItem
							danger
							onClick={ () => {
								close();
								onRemove( item );
							} }
						>
							{ __( 'Delete', 'smarto-email' ) }
						</MenuItem>
					</>
				) }
			</Menu>
		</li>
	);
}

export default function SavedTab( { actions } ) {
	const toast = useToast();
	const items = useSaved();
	const [ renaming, setRenaming ] = useState( null );
	const [ name, setName ] = useState( '' );
	const [ removing, setRemoving ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	const copied = read();

	const run = async ( work, done ) => {
		setBusy( true );
		try {
			await work();
			done();
		} catch ( error ) {
			toast( api.messageOf( error ), { error: true } );
		}
		setBusy( false );
	};

	return (
		<>
			<Button icon="paste" disabled={ ! copied } onClick={ actions.paste }>
				{ copied && copied.kind === 'row' ? __( 'Paste the copied row', 'smarto-email' ) : __( 'Paste the copied block', 'smarto-email' ) }
			</Button>
			<p className="se-panel-hint">{ __( 'Copy a row or a block in its settings, then paste it here or with Ctrl+V.', 'smarto-email' ) }</p>
			{ items === null && <div className="se-loading">{ __( 'Loading', 'smarto-email' ) }</div> }
			{ items !== null && ! items.length && <p className="se-panel-hint">{ __( 'Nothing saved yet. Select a row or a block and choose "Save for later" in its settings.', 'smarto-email' ) }</p> }
			{ items !== null &&
				GROUPS.map( ( [ kind, label ] ) => {
					const found = items.filter( ( item ) => item.kind === kind );
					if ( ! found.length ) {
						return null;
					}
					return (
						<div key={ kind }>
							<h3 className="se-panel-label">{ label }</h3>
							<ul className="se-layers">
								{ found.map( ( item ) => (
									<Item
										key={ item.id }
										item={ item }
										actions={ actions }
										onRename={ ( one ) => {
											setName( one.title );
											setRenaming( one );
										} }
										onRemove={ setRemoving }
									/>
								) ) }
							</ul>
						</div>
					);
				} ) }
			{ items !== null && items.length > 0 && <p className="se-panel-hint">{ __( 'Click to add it below what is selected, or drag it into the email.', 'smarto-email' ) }</p> }
			{ renaming && (
				<Dialog
					title={ __( 'Rename', 'smarto-email' ) }
					onClose={ () => setRenaming( null ) }
					footer={
						<>
							<Button onClick={ () => setRenaming( null ) }>{ __( 'Cancel', 'smarto-email' ) }</Button>
							<Button variant="primary" disabled={ busy || name.trim() === '' } onClick={ () => run( () => renameItem( renaming.id, name.trim() ), () => setRenaming( null ) ) }>
								{ __( 'Save', 'smarto-email' ) }
							</Button>
						</>
					}
				>
					<TextField label={ __( 'Name', 'smarto-email' ) } value={ name } onChange={ setName } />
				</Dialog>
			) }
			{ removing && (
				<ConfirmDialog
					title={ __( 'Delete this saved item?', 'smarto-email' ) }
					message={ __( 'Emails that already use it keep their copy.', 'smarto-email' ) }
					confirmLabel={ __( 'Delete', 'smarto-email' ) }
					busy={ busy }
					onClose={ () => setRemoving( null ) }
					onConfirm={ () => run( () => removeItem( removing.id ), () => setRemoving( null ) ) }
				/>
			) }
		</>
	);
}
