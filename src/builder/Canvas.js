import { useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { blocks } from '../blocks';
import { Button, Icon, Menu, MenuItem } from '../design-system';
import config from '../lib/config';
import { rowContext } from './context';
import { currentDrag, endDrag, indexAt, startDrag } from './dnd';
import {
	GAP,
	cloneBlock,
	cloneRow,
	createBlock,
	createRow,
	findBlock,
	insertBlock,
	insertRow,
	moveBlock,
	moveRow,
	removeBlock,
	shiftBlock,
	shiftRow,
	updateBlock,
} from './document';
import { command, restoreRange, saveRange } from './Editable';
import { EMAIL } from './reducer';

const MOBILE_WIDTH = 375;

const keepFocus = ( event ) => event.preventDefault();

const BLOCK_DRAGS = [ 'new-block', 'block', 'saved-block' ];

const hiddenOn = ( item, mobile ) => ( mobile ? item.hide === 'mobile' : item.hide === 'desktop' );

function Flags( { item, mobile } ) {
	const conditional = !! ( item.condition && item.condition.tag );
	if ( ! item.hide && ! conditional ) {
		return null;
	}
	return (
		<span className="se-flags">
			{ item.hide === 'mobile' && <i className={ mobile ? 'is-on' : '' }>{ __( 'Not on phones', 'smarto-email' ) }</i> }
			{ item.hide === 'desktop' && <i className={ mobile ? '' : 'is-on' }>{ __( 'Only on phones', 'smarto-email' ) }</i> }
			{ conditional && <i>{ __( 'Conditional', 'smarto-email' ) }</i> }
		</span>
	);
}

// Stands in for a block whose plugin is not active on this site. The block stays in the email as it is.
export const missingBlock = {
	title: __( 'Block of an inactive plugin', 'smarto-email' ),
	icon: 'text',
	attributes: {},
	Edit: () => (
		<div className="se-block-missing">
			<strong>{ __( 'This block belongs to a plugin that is not active', 'smarto-email' ) }</strong>
			<span>{ __( 'It is not sent. Activate the plugin to use it again, or delete the block.', 'smarto-email' ) }</span>
		</div>
	),
	Settings: () => <p className="se-field-help">{ __( 'The settings of this block come back when its plugin is active again. Until then the block stays in the email and is left out when the email is sent.', 'smarto-email' ) }</p>,
};

const sameDrop = ( a, b ) => ( ! a && ! b ) || ( !! a && !! b && a.kind === b.kind && a.index === b.index && a.columnId === b.columnId );

function Grip( { label, payload } ) {
	return (
		<span
			className="se-grip"
			draggable
			title={ label }
			onDragStart={ ( event ) => {
				event.stopPropagation();
				startDrag( event, payload, event.currentTarget.closest( '[data-block-id], [data-row-id]' ) );
			} }
			onDragEnd={ endDrag }
		>
			<Icon name="grip" />
		</span>
	);
}

function ToolButton( { icon, label, onClick, disabled } ) {
	return <Button variant="quiet" icon={ icon } iconOnly label={ label } disabled={ disabled } onMouseDown={ keepFocus } onClick={ onClick } />;
}

function LinkForm( { range, close } ) {
	const [ url, setUrl ] = useState( () => {
		const node = range && range.startContainer;
		const element = node && ( node.nodeType === 1 ? node : node.parentElement );
		const link = element && element.closest( 'a' );
		return link ? link.getAttribute( 'href' ) : '';
	} );

	const apply = ( value ) => {
		if ( range ) {
			const node = range.startContainer.nodeType === 1 ? range.startContainer : range.startContainer.parentElement;
			const host = node && node.closest( '[contenteditable]' );
			if ( host ) {
				host.focus();
				restoreRange( range );
				command( value ? 'createLink' : 'unlink', value || undefined );
			}
		}
		close();
	};

	return (
		<form
			className="se-link-form"
			onSubmit={ ( event ) => {
				event.preventDefault();
				apply( url.trim() );
			} }
		>
			<label className="se-field-label" htmlFor="se-link-url">
				<span>{ __( 'Link address', 'smarto-email' ) }</span>
			</label>
			{ /* eslint-disable-next-line jsx-a11y/no-autofocus */ }
			<input id="se-link-url" className="se-input" type="text" placeholder="https://" autoFocus value={ url } onChange={ ( event ) => setUrl( event.target.value ) } />
			<p className="se-field-help">{ __( 'Select the words first, then add the link. Merge tags such as {{site_url}} work too.', 'smarto-email' ) }</p>
			<div className="se-link-actions">
				<Button variant="quiet" onClick={ () => apply( '' ) }>
					{ __( 'Remove link', 'smarto-email' ) }
				</Button>
				<Button variant="primary" type="submit">
					{ __( 'Apply', 'smarto-email' ) }
				</Button>
			</div>
		</form>
	);
}

function MergeTagMenu() {
	const tags = config.mergeTags || [];
	if ( ! tags.length ) {
		return null;
	}
	let group = null;
	return (
		<Menu icon="tag" label={ __( 'Insert a merge tag', 'smarto-email' ) } align="right" keepFocus>
			{ ( close ) =>
				tags.map( ( item ) => {
					const name = String( item.tag ).replace( /[{}]/g, '' );
					const heading = item.group !== group ? <div className="se-menu-group">{ item.group }</div> : null;
					group = item.group;
					return (
						<div key={ name }>
							{ heading }
							<MenuItem
								keepFocus
								onClick={ () => {
									command( 'insertText', '{{' + name + '}}' );
									close();
								} }
							>
								<span>{ item.label }</span>
								<code className="se-mono">{ name }</code>
							</MenuItem>
						</div>
					);
				} )
			}
		</Menu>
	);
}

function RichTools() {
	const range = useRef( null );
	return (
		<>
			<ToolButton icon="bold" label={ __( 'Bold', 'smarto-email' ) } onClick={ () => command( 'bold' ) } />
			<ToolButton icon="italic" label={ __( 'Italic', 'smarto-email' ) } onClick={ () => command( 'italic' ) } />
			<Menu
				icon="link"
				label={ __( 'Link', 'smarto-email' ) }
				align="right"
				wide
				keepFocus
				onOpen={ () => {
					range.current = saveRange();
				} }
			>
				{ ( close ) => <LinkForm range={ range.current } close={ close } /> }
			</Menu>
			<MergeTagMenu />
			<span className="se-tool-sep" />
		</>
	);
}

function BlockFrame( { block, ctx, mobile, selected, actions } ) {
	const type = blocks[ block.type ] || missingBlock;
	const attrs = block.attrs;
	const id = block.id;
	const select = { kind: 'block', id };
	const ownSize = mobile && type.mobileSize && block.mobile_size > 0;
	const set = ( patch, coalesceKey ) => actions.changeDoc( ( doc ) => updateBlock( doc, id, patch ), { coalesce: coalesceKey ? id + ':' + coalesceKey : undefined } );

	return (
		// eslint-disable-next-line jsx-a11y/click-events-have-key-events, jsx-a11y/no-static-element-interactions
		<div
			data-block-id={ id }
			className={ 'se-block' + ( selected ? ' is-selected' : '' ) + ( hiddenOn( block, mobile ) ? ' is-hidden' : '' ) }
			style={ { padding: ( attrs.padding_top || 0 ) + 'px 0 ' + ( attrs.padding_bottom || 0 ) + 'px 0', textAlign: attrs.align } }
			onClick={ ( event ) => {
				event.stopPropagation();
				if ( ! selected ) {
					actions.select( select );
				}
			} }
			onFocus={ () => {
				if ( ! selected ) {
					actions.select( select );
				}
			} }
		>
			{ selected && (
				<>
					<span className="se-tag">{ type.title }</span>
					<div className="se-tools" role="toolbar" aria-label={ type.title }>
						<Grip label={ __( 'Drag to move', 'smarto-email' ) } payload={ { kind: 'block', id } } />
						<span className="se-tool-sep" />
						{ type.richText && <RichTools /> }
						<ToolButton icon="up" label={ __( 'Move up', 'smarto-email' ) } onClick={ () => actions.changeDoc( ( doc ) => shiftBlock( doc, id, -1 ) ) } />
						<ToolButton icon="down" label={ __( 'Move down', 'smarto-email' ) } onClick={ () => actions.changeDoc( ( doc ) => shiftBlock( doc, id, 1 ) ) } />
						<ToolButton icon="copy" label={ __( 'Duplicate', 'smarto-email' ) } onClick={ () => actions.duplicate( select ) } />
						<ToolButton icon="trash" label={ __( 'Delete', 'smarto-email' ) } onClick={ () => actions.remove( select ) } />
					</div>
				</>
			) }
			<Flags item={ block } mobile={ mobile } />
			<div className={ 'se-block-body' + ( ownSize ? ' se-ms' : '' ) } style={ ownSize ? { '--se-ms': block.mobile_size + 'px' } : undefined }>
				<type.Edit attrs={ attrs } ctx={ ctx } set={ set } />
			</div>
		</div>
	);
}

function DropLine() {
	return <div className="se-drop-line" />;
}

function Column( { column, ctx, mobile, selection, drop, actions, onDragOver, onDrop } ) {
	const line = drop && drop.kind === 'block' && drop.columnId === column.id ? drop.index : -1;
	return (
		<div className="se-col" style={ { flex: column.width + ' 1 0' } } onDragOver={ ( event ) => onDragOver( event, column ) } onDrop={ ( event ) => onDrop( event, column ) }>
			{ column.blocks.map( ( block, index ) => (
				<div key={ block.id } className="se-slot">
					{ line === index && <DropLine /> }
					<BlockFrame block={ block } ctx={ ctx } mobile={ mobile } selected={ selection.kind === 'block' && selection.id === block.id } actions={ actions } />
				</div>
			) ) }
			{ line === column.blocks.length && <DropLine /> }
			{ ! column.blocks.length && <div className="se-col-empty">{ __( 'Drop a block here', 'smarto-email' ) }</div> }
		</div>
	);
}

function RowFrame( { row, settings, mobile, selection, drop, actions, onDragOver, onDrop } ) {
	const ctx = rowContext( settings, row );
	const selected = selection.kind === 'row' && selection.id === row.id;
	const select = { kind: 'row', id: row.id };
	const side = mobile && row.padding_x > 20 ? 20 : row.padding_x;
	const edge = mobile && row.mobile_padding >= 0 ? row.mobile_padding : row.padding_y;

	return (
		// eslint-disable-next-line jsx-a11y/click-events-have-key-events, jsx-a11y/no-static-element-interactions
		<div
			data-row-id={ row.id }
			className={ 'se-rowframe' + ( selected ? ' is-selected' : '' ) + ( hiddenOn( row, mobile ) ? ' is-hidden' : '' ) }
			style={ { background: ctx.background, color: ctx.textColor, padding: edge + 'px ' + side + 'px' } }
			onClick={ ( event ) => {
				event.stopPropagation();
				actions.select( select );
			} }
		>
			{ selected && (
				<>
					<span className="se-tag">{ __( 'Row', 'smarto-email' ) }</span>
					<div className="se-tools is-row" role="toolbar" aria-label={ __( 'Row', 'smarto-email' ) }>
						<Grip label={ __( 'Drag to move', 'smarto-email' ) } payload={ { kind: 'row', id: row.id } } />
						<ToolButton icon="up" label={ __( 'Move up', 'smarto-email' ) } onClick={ () => actions.changeDoc( ( doc ) => shiftRow( doc, row.id, -1 ) ) } />
						<ToolButton icon="down" label={ __( 'Move down', 'smarto-email' ) } onClick={ () => actions.changeDoc( ( doc ) => shiftRow( doc, row.id, 1 ) ) } />
						<ToolButton icon="copy" label={ __( 'Duplicate', 'smarto-email' ) } onClick={ () => actions.duplicate( select ) } />
						<ToolButton icon="trash" label={ __( 'Delete', 'smarto-email' ) } onClick={ () => actions.remove( select ) } />
					</div>
				</>
			) }
			<Flags item={ row } mobile={ mobile } />
			<div className="se-cols" style={ { gap: GAP, flexDirection: mobile && row.stack ? 'column' : 'row' } }>
				{ row.columns.map( ( column ) => (
					<Column key={ column.id } column={ column } ctx={ ctx } mobile={ mobile } selection={ selection } drop={ drop } actions={ actions } onDragOver={ onDragOver } onDrop={ onDrop } />
				) ) }
			</div>
		</div>
	);
}

export default function Canvas( { doc, selection, device, actions } ) {
	const [ drop, setDropState ] = useState( null );
	const stage = useRef( null );
	const settings = doc.settings;
	const mobile = device === 'mobile';
	const width = mobile ? MOBILE_WIDTH : settings.width + 24;

	const setDrop = ( next ) => setDropState( ( previous ) => ( sameDrop( previous, next ) ? previous : next ) );

	useEffect( () => {
		const clear = () => {
			endDrag();
			setDropState( null );
		};
		window.addEventListener( 'dragend', clear );
		window.addEventListener( 'drop', clear );
		return () => {
			window.removeEventListener( 'dragend', clear );
			window.removeEventListener( 'drop', clear );
		};
	}, [] );

	const overColumn = ( event, column ) => {
		const drag = currentDrag();
		if ( ! drag || ! BLOCK_DRAGS.includes( drag.kind ) ) {
			return;
		}
		event.preventDefault();
		event.stopPropagation();
		const index = indexAt( event.currentTarget.querySelectorAll( ':scope > .se-slot > [data-block-id]' ), event.clientY );
		setDrop( { kind: 'block', columnId: column.id, index } );
	};

	const dropColumn = ( event, column ) => {
		const drag = currentDrag();
		if ( ! drag || ! BLOCK_DRAGS.includes( drag.kind ) ) {
			return;
		}
		event.preventDefault();
		event.stopPropagation();
		const index = indexAt( event.currentTarget.querySelectorAll( ':scope > .se-slot > [data-block-id]' ), event.clientY );
		if ( drag.kind !== 'block' ) {
			const block = drag.kind === 'saved-block' ? cloneBlock( drag.data ) : createBlock( drag.type );
			actions.changeDoc( ( current ) => insertBlock( current, block, column.id, index ), { select: { kind: 'block', id: block.id } } );
		} else {
			actions.changeDoc( ( current ) => moveBlock( current, drag.id, column.id, index ), { select: { kind: 'block', id: drag.id } } );
		}
		endDrag();
		setDropState( null );
	};

	const rowIndexAt = ( event ) => indexAt( stage.current.querySelectorAll( '[data-row-id]' ), event.clientY );

	const overStage = ( event ) => {
		if ( ! currentDrag() ) {
			return;
		}
		event.preventDefault();
		setDrop( { kind: 'row', index: rowIndexAt( event ) } );
	};

	const dropStage = ( event ) => {
		const drag = currentDrag();
		if ( ! drag ) {
			return;
		}
		event.preventDefault();
		const index = rowIndexAt( event );
		if ( drag.kind === 'new-row' || drag.kind === 'saved-row' ) {
			const row = drag.kind === 'saved-row' ? cloneRow( drag.data ) : createRow( drag.widths );
			actions.changeDoc( ( current ) => insertRow( current, row, index ), { select: { kind: 'row', id: row.id } } );
		} else if ( drag.kind === 'row' ) {
			actions.changeDoc( ( current ) => moveRow( current, drag.id, index ) );
		} else if ( drag.kind === 'new-block' || drag.kind === 'saved-block' ) {
			const block = drag.kind === 'saved-block' ? cloneBlock( drag.data ) : createBlock( drag.type );
			const row = createRow( [ 100 ], [ block ] );
			actions.changeDoc( ( current ) => insertRow( current, row, index ), { select: { kind: 'block', id: block.id } } );
		} else if ( drag.kind === 'block' ) {
			const row = createRow( [ 100 ] );
			actions.changeDoc( ( current ) => {
				const found = findBlock( current, drag.id );
				if ( ! found ) {
					return current;
				}
				const filled = { ...row, columns: [ { ...row.columns[ 0 ], blocks: [ found.block ] } ] };
				return insertRow( removeBlock( current, drag.id ), filled, index );
			} );
		}
		endDrag();
		setDropState( null );
	};

	const rowLine = drop && drop.kind === 'row' ? drop.index : -1;

	return (
		// eslint-disable-next-line jsx-a11y/click-events-have-key-events, jsx-a11y/no-static-element-interactions
		<main className="se-canvas" onClick={ () => actions.select( EMAIL ) }>
			<div className="se-ruler" style={ { width } }>
				<span className="se-mono">{ ( mobile ? MOBILE_WIDTH : settings.width ) + ' px' }</span>
			</div>
			<div
				ref={ stage }
				className={ 'se-email' + ( mobile ? ' is-mobile' : '' ) + ( selection.kind === 'email' ? ' is-selected' : '' ) }
				style={ { width, background: settings.colors.page } }
				onDragOver={ overStage }
				onDrop={ dropStage }
			>
				<div className="se-email-body" style={ { maxWidth: settings.width } }>
					{ doc.rows.map( ( row, index ) => (
						<div key={ row.id } className="se-rowslot">
							{ rowLine === index && <DropLine /> }
							<RowFrame row={ row } settings={ settings } mobile={ mobile } selection={ selection } drop={ drop } actions={ actions } onDragOver={ overColumn } onDrop={ dropColumn } />
						</div>
					) ) }
					{ rowLine === doc.rows.length && <DropLine /> }
					{ ! doc.rows.length && (
						<div className="se-email-empty" style={ { background: settings.colors.surface, color: settings.colors.text } }>
							<strong>{ __( 'This email is empty', 'smarto-email' ) }</strong>
							<span>{ __( 'Drag a block or a row here, or click one in the left panel.', 'smarto-email' ) }</span>
						</div>
					) }
				</div>
			</div>
		</main>
	);
}
