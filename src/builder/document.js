import { blocks as blockTypes, defaultsOf, initialOf } from '../blocks';

export const LAYOUTS = [ [ 100 ], [ 50, 50 ], [ 33, 34, 33 ], [ 33, 67 ], [ 67, 33 ], [ 25, 25, 25, 25 ] ];

export const GAP = 16;

export const uid = ( prefix ) => prefix + Math.random().toString( 16 ).slice( 2, 12 ).padEnd( 10, '0' );

const NO_CONDITION = { tag: '', op: 'filled', value: '' };

export const createBlock = ( type, attrs = {} ) => ( { id: uid( 'b' ), type, hide: '', mobile_size: 0, condition: { ...NO_CONDITION }, attrs: { ...defaultsOf( type ), ...initialOf( type ), ...attrs } } );

export const createColumn = ( width, blocks = [] ) => ( { id: uid( 'c' ), width, blocks } );

export const createRow = ( widths = [ 100 ], blocks = [] ) => ( {
	id: uid( 'r' ),
	tone: 'surface',
	bg: '',
	color: '',
	padding_y: 32,
	padding_x: 32,
	stack: true,
	hide: '',
	mobile_padding: -1,
	condition: { ...NO_CONDITION },
	columns: widths.map( ( width, index ) => createColumn( width, index === 0 ? blocks : [] ) ),
} );

// A copy of a saved or copied block or row, with new ids so it can sit next to the original.
export const cloneBlock = ( data ) => ( { hide: '', mobile_size: 0, condition: { ...NO_CONDITION }, ...data, id: uid( 'b' ), attrs: { ...defaultsOf( data.type ), ...data.attrs } } );

export const cloneRow = ( data ) => ( {
	...createRow(),
	...data,
	id: uid( 'r' ),
	columns: ( data.columns || [] ).map( ( column ) =>
		createColumn(
			column.width,
			( column.blocks || [] ).filter( ( block ) => blockTypes[ block.type ] ).map( cloneBlock )
		)
	),
} );

export function findRow( doc, rowId ) {
	const index = doc.rows.findIndex( ( row ) => row.id === rowId );
	return index < 0 ? null : { row: doc.rows[ index ], index };
}

export function findBlock( doc, blockId ) {
	for ( const row of doc.rows ) {
		for ( const column of row.columns ) {
			const index = column.blocks.findIndex( ( block ) => block.id === blockId );
			if ( index >= 0 ) {
				return { row, column, block: column.blocks[ index ], index };
			}
		}
	}
	return null;
}

const mapColumns = ( doc, fn ) => ( {
	...doc,
	rows: doc.rows.map( ( row ) => ( { ...row, columns: row.columns.map( ( column ) => fn( column, row ) ) } ) ),
} );

export const updateSettings = ( doc, patch ) => ( { ...doc, settings: { ...doc.settings, ...patch } } );

export const updateColors = ( doc, patch ) => updateSettings( doc, { look: '', colors: { ...doc.settings.colors, ...patch } } );

export const DARK_COLORS = { page: '#141716', surface: '#1c201e', tint: '#252a27', text: '#e9ece9', accent: '#8fcbb0', on_accent: '#10201a', line: '#343b37' };

const darkOf = ( doc ) => ( { on: false, ...doc.settings.dark, colors: { ...DARK_COLORS, ...( doc.settings.dark || {} ).colors } } );

export const updateDark = ( doc, patch ) => updateSettings( doc, { dark: { ...darkOf( doc ), ...patch } } );

export const updateDarkColors = ( doc, patch ) => updateSettings( doc, { dark: { ...darkOf( doc ), colors: { ...darkOf( doc ).colors, ...patch } } } );

export const updateRow = ( doc, rowId, patch ) => ( {
	...doc,
	rows: doc.rows.map( ( row ) => ( row.id === rowId ? { ...row, ...patch } : row ) ),
} );

export const updateBlock = ( doc, blockId, patch ) =>
	mapColumns( doc, ( column ) =>
		column.blocks.some( ( block ) => block.id === blockId )
			? { ...column, blocks: column.blocks.map( ( block ) => ( block.id === blockId ? { ...block, attrs: { ...block.attrs, ...patch } } : block ) ) }
			: column
	);

// Screen settings sit on the block itself, next to its attrs.
export const updateBlockMeta = ( doc, blockId, patch ) =>
	mapColumns( doc, ( column ) =>
		column.blocks.some( ( block ) => block.id === blockId ) ? { ...column, blocks: column.blocks.map( ( block ) => ( block.id === blockId ? { ...block, ...patch } : block ) ) } : column
	);

export const insertBlock = ( doc, block, columnId, index ) =>
	mapColumns( doc, ( column ) => {
		if ( column.id !== columnId ) {
			return column;
		}
		const blocks = [ ...column.blocks ];
		blocks.splice( index === undefined ? blocks.length : index, 0, block );
		return { ...column, blocks };
	} );

export const removeBlock = ( doc, blockId ) =>
	mapColumns( doc, ( column ) => ( { ...column, blocks: column.blocks.filter( ( block ) => block.id !== blockId ) } ) );

export function moveBlock( doc, blockId, columnId, index ) {
	const found = findBlock( doc, blockId );
	if ( ! found ) {
		return doc;
	}
	let target = index;
	if ( found.column.id === columnId && found.index < index ) {
		target = index - 1;
	}
	if ( found.column.id === columnId && found.index === target ) {
		return doc;
	}
	return insertBlock( removeBlock( doc, blockId ), found.block, columnId, target );
}

export function shiftBlock( doc, blockId, step ) {
	const found = findBlock( doc, blockId );
	if ( ! found ) {
		return doc;
	}
	const target = found.index + step;
	if ( target < 0 || target >= found.column.blocks.length ) {
		return doc;
	}
	return insertBlock( removeBlock( doc, blockId ), found.block, found.column.id, target );
}

export function duplicateBlock( doc, blockId ) {
	const found = findBlock( doc, blockId );
	if ( ! found ) {
		return { doc, id: null };
	}
	const copy = { ...found.block, id: uid( 'b' ), attrs: { ...found.block.attrs } };
	return { doc: insertBlock( doc, copy, found.column.id, found.index + 1 ), id: copy.id };
}

export function insertRow( doc, row, index ) {
	const rows = [ ...doc.rows ];
	rows.splice( index === undefined ? rows.length : index, 0, row );
	return { ...doc, rows };
}

export const removeRow = ( doc, rowId ) => ( { ...doc, rows: doc.rows.filter( ( row ) => row.id !== rowId ) } );

export function moveRow( doc, rowId, index ) {
	const found = findRow( doc, rowId );
	if ( ! found ) {
		return doc;
	}
	const target = found.index < index ? index - 1 : index;
	if ( target === found.index ) {
		return doc;
	}
	return insertRow( removeRow( doc, rowId ), found.row, target );
}

export function shiftRow( doc, rowId, step ) {
	const found = findRow( doc, rowId );
	if ( ! found ) {
		return doc;
	}
	const target = found.index + step;
	if ( target < 0 || target >= doc.rows.length ) {
		return doc;
	}
	return insertRow( removeRow( doc, rowId ), found.row, target );
}

export function duplicateRow( doc, rowId ) {
	const found = findRow( doc, rowId );
	if ( ! found ) {
		return { doc, id: null };
	}
	const copy = {
		...found.row,
		id: uid( 'r' ),
		columns: found.row.columns.map( ( column ) => ( {
			...column,
			id: uid( 'c' ),
			blocks: column.blocks.map( ( block ) => ( { ...block, id: uid( 'b' ), attrs: { ...block.attrs } } ) ),
		} ) ),
	};
	return { doc: insertRow( doc, copy, found.index + 1 ), id: copy.id };
}

// Changing the layout keeps every block: blocks of removed columns move into the last column that stays.
export function setLayout( doc, rowId, widths ) {
	const found = findRow( doc, rowId );
	if ( ! found ) {
		return doc;
	}
	const old = found.row.columns;
	const columns = widths.map( ( width, index ) => ( old[ index ] ? { ...old[ index ], width } : createColumn( width ) ) );
	const extra = old.slice( widths.length ).flatMap( ( column ) => column.blocks );
	if ( extra.length ) {
		const last = columns[ columns.length - 1 ];
		columns[ columns.length - 1 ] = { ...last, blocks: [ ...last.blocks, ...extra ] };
	}
	return updateRow( doc, rowId, { columns } );
}

export const layoutOf = ( row ) => row.columns.map( ( column ) => column.width );

export const sameLayout = ( a, b ) => a.length === b.length && a.every( ( width, index ) => width === b[ index ] );

export function plainText( html ) {
	const node = document.createElement( 'div' );
	node.innerHTML = String( html || '' ).replace( /<br\s*\/?>/gi, ' ' );
	return node.textContent.trim();
}
