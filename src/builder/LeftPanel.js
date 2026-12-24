import { useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import { blockGroups, blockList, blocks } from '../blocks';
import { Icon, Segmented } from '../design-system';
import { endDrag, startDrag } from './dnd';
import { LAYOUTS, plainText } from './document';
import LayoutGlyph, { layoutLabel } from './LayoutGlyph';
import SavedTab from './SavedTab';

const TABS = [
	{ value: 'add', label: __( 'Add', 'smarto-email' ) },
	{ value: 'layers', label: __( 'Layers', 'smarto-email' ) },
	{ value: 'saved', label: __( 'Saved', 'smarto-email' ) },
];

function Tile( { payload, onPick, label, children } ) {
	return (
		<div
			className="se-tile"
			role="button"
			tabIndex={ 0 }
			aria-label={ label }
			draggable
			onDragStart={ ( event ) => startDrag( event, payload ) }
			onDragEnd={ endDrag }
			onClick={ onPick }
			onKeyDown={ ( event ) => {
				if ( event.key === 'Enter' || event.key === ' ' ) {
					event.preventDefault();
					onPick();
				}
			} }
		>
			{ children }
		</div>
	);
}

function AddTab( { actions } ) {
	return (
		<>
			<h3 className="se-panel-label">{ __( 'Blocks', 'smarto-email' ) }</h3>
			<div className="se-tiles">
				{ blockList.map( ( block ) => (
					<Tile key={ block.name } label={ block.title } payload={ { kind: 'new-block', type: block.name } } onPick={ () => actions.addBlock( block.name ) }>
						<Icon name={ block.icon } size={ 20 } />
						<span>{ block.title }</span>
					</Tile>
				) ) }
			</div>
			{ blockGroups.map( ( group ) => (
				<div key={ group.key }>
					<h3 className="se-panel-label">{ group.label }</h3>
					<div className="se-tiles">
						{ group.blocks.map( ( block ) => (
							<Tile key={ block.name } label={ block.title } payload={ { kind: 'new-block', type: block.name } } onPick={ () => actions.addBlock( block.name ) }>
								<Icon name={ block.icon } size={ 20 } />
								<span>{ block.title }</span>
							</Tile>
						) ) }
					</div>
				</div>
			) ) }
			<h3 className="se-panel-label">{ __( 'Rows', 'smarto-email' ) }</h3>
			<div className="se-tiles">
				{ LAYOUTS.map( ( widths ) => (
					<Tile key={ widths.join( '-' ) } label={ layoutLabel( widths ) } payload={ { kind: 'new-row', widths } } onPick={ () => actions.addRow( widths ) }>
						<LayoutGlyph widths={ widths } />
						<span className="se-mono">{ layoutLabel( widths ) }</span>
					</Tile>
				) ) }
			</div>
			<p className="se-panel-hint">{ __( 'Drag a tile into the email, or click it to add it below what is selected.', 'smarto-email' ) }</p>
		</>
	);
}

function snippet( block ) {
	const attrs = block.attrs;
	const text = plainText( attrs.text || attrs.html || attrs.label || attrs.alt || '' );
	return text || ( blocks[ block.type ] ? blocks[ block.type ].title : block.type );
}

function LayersTab( { doc, selection, actions } ) {
	if ( ! doc.rows.length ) {
		return <p className="se-panel-hint">{ __( 'Nothing here yet. Add a block to start.', 'smarto-email' ) }</p>;
	}
	return (
		<ul className="se-layers">
			{ doc.rows.map( ( row, index ) => (
				<li key={ row.id }>
					<button
						type="button"
						className="se-layer is-row"
						aria-current={ selection.kind === 'row' && selection.id === row.id }
						onClick={ () => actions.select( { kind: 'row', id: row.id } ) }
					>
						<Icon name="row" />
						<span>
							{ sprintf(
								/* translators: %d: position of the row in the email. */
								__( 'Row %d', 'smarto-email' ),
								index + 1
							) }
						</span>
						<small>
							{ sprintf(
								/* translators: %d: number of columns. */
								_n( '%d column', '%d columns', row.columns.length, 'smarto-email' ),
								row.columns.length
							) }
						</small>
					</button>
					<ul>
						{ row.columns.flatMap( ( column ) =>
							column.blocks.map( ( block ) => (
								<li key={ block.id }>
									<button
										type="button"
										className="se-layer"
										aria-current={ selection.kind === 'block' && selection.id === block.id }
										onClick={ () => actions.select( { kind: 'block', id: block.id } ) }
									>
										<Icon name={ blocks[ block.type ] ? blocks[ block.type ].icon : 'text' } />
										<span>{ snippet( block ) }</span>
									</button>
								</li>
							) )
						) }
					</ul>
				</li>
			) ) }
		</ul>
	);
}

export default function LeftPanel( { doc, selection, actions } ) {
	const [ tab, setTab ] = useState( 'add' );
	return (
		<aside className="se-panel is-left" aria-label={ __( 'Blocks and layers', 'smarto-email' ) }>
			<div className="se-panel-head">
				<Segmented label={ __( 'Panel', 'smarto-email' ) } options={ TABS } value={ tab } onChange={ setTab } />
			</div>
			<div className="se-panel-body">
				{ tab === 'add' && <AddTab actions={ actions } /> }
				{ tab === 'layers' && <LayersTab doc={ doc } selection={ selection } actions={ actions } /> }
				{ tab === 'saved' && <SavedTab actions={ actions } /> }
			</div>
		</aside>
	);
}
