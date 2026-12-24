import { useCallback, useEffect, useMemo, useReducer, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Button, useToast } from '../design-system';
import * as api from '../lib/api';
import config from '../lib/config';
import Canvas from './Canvas';
import { blocks } from '../blocks';
import * as clipboard from './copy-paste';
import { cloneBlock, cloneRow, createBlock, createRow, duplicateBlock, duplicateRow, findBlock, findRow, insertBlock, insertRow, removeBlock, removeRow } from './document';
import { isEditing } from './Editable';
import HistoryDialog from './HistoryDialog';
import Inspector from './Inspector';
import LeftPanel from './LeftPanel';
import PreviewDialog from './PreviewDialog';
import { EMAIL, init, reducer } from './reducer';
import Toolbar from './Toolbar';
import './builder.css';

const AUTOSAVE_MS = 2000;

function resolve( doc, selection ) {
	if ( selection.kind === 'block' && findBlock( doc, selection.id ) ) {
		return selection;
	}
	if ( selection.kind === 'row' && findRow( doc, selection.id ) ) {
		return selection;
	}
	return EMAIL;
}

function Editor( { email } ) {
	const toast = useToast();
	const [ state, dispatch ] = useReducer( reducer, email, init );
	const [ device, setDevice ] = useState( 'desktop' );
	const [ status, setStatus ] = useState( 'saved' );
	const [ size, setSize ] = useState( email.size || 0 );
	const [ previewing, setPreviewing ] = useState( false );
	const [ history, setHistory ] = useState( false );

	const content = state.content;
	const doc = content.doc;
	const selection = resolve( doc, state.selection );

	const live = useRef( {} );
	live.current = { content, revision: state.revision, selection };
	const saved = useRef( 0 );
	const saving = useRef( false );
	const failed = useRef( -1 );

	// Pressing Save always keeps a version. Autosave keeps one every few minutes.
	const save = useCallback(
		async ( manual ) => {
		const checkpoint = manual === true;
		if ( saving.current || ( ! checkpoint && live.current.revision === saved.current ) ) {
			return;
		}
		const { revision, content: current } = live.current;
		saving.current = true;
		setStatus( 'saving' );
		try {
			const result = await api.emails.save( email.id, { title: current.title, subject: current.subject, document: current.doc, ...( checkpoint ? { checkpoint: true } : {} ) } );
			saved.current = revision;
			setSize( result.size || 0 );
			setStatus( live.current.revision === revision ? 'saved' : 'dirty' );
		} catch ( error ) {
			failed.current = revision;
			setStatus( 'error' );
			toast( api.messageOf( error ), { error: true } );
		}
		saving.current = false;
		},
		[ email.id, toast ]
	);

	useEffect( () => {
		if ( state.revision === saved.current || state.revision === failed.current || status === 'saving' ) {
			return undefined;
		}
		setStatus( 'dirty' );
		const timer = window.setTimeout( () => save(), AUTOSAVE_MS );
		return () => window.clearTimeout( timer );
	}, [ state.revision, status, save ] );

	const actions = useMemo( () => {
		const change = ( update, options = {} ) => dispatch( { type: 'change', update, coalesce: options.coalesce, select: options.select, at: Date.now() } );
		const changeDoc = ( update, options ) =>
			change( ( current ) => {
				const next = update( current.doc );
				return next === current.doc ? current : { ...current, doc: next };
			}, options );
		const select = ( next ) => dispatch( { type: 'select', selection: next } );

		// New blocks and rows go below what is selected.
		const placeBlock = ( block ) => {
			const at = live.current.selection;
			changeDoc(
				( current ) => {
					if ( at.kind === 'block' ) {
						const found = findBlock( current, at.id );
						return insertBlock( current, block, found.column.id, found.index + 1 );
					}
					if ( at.kind === 'row' ) {
						return insertBlock( current, block, findRow( current, at.id ).row.columns[ 0 ].id );
					}
					return insertRow( current, createRow( [ 100 ], [ block ] ) );
				},
				{ select: { kind: 'block', id: block.id } }
			);
		};
		const placeRow = ( row ) => {
			const at = live.current.selection;
			changeDoc(
				( current ) => {
					let index;
					if ( at.kind === 'row' ) {
						index = findRow( current, at.id ).index + 1;
					} else if ( at.kind === 'block' ) {
						index = findRow( current, findBlock( current, at.id ).row.id ).index + 1;
					}
					return insertRow( current, row, index );
				},
				{ select: { kind: 'row', id: row.id } }
			);
		};
		const place = ( item ) => {
			if ( item.kind === 'row' ) {
				placeRow( cloneRow( item.data ) );
			} else if ( blocks[ item.data.type ] ) {
				placeBlock( cloneBlock( item.data ) );
			} else {
				toast( __( 'This block needs a plugin that is not active on this site.', 'smarto-email' ), { error: true } );
			}
		};

		return {
			change,
			changeDoc,
			select,
			save,
			setDevice,
			undo: () => dispatch( { type: 'undo' } ),
			redo: () => dispatch( { type: 'redo' } ),
			preview: () => setPreviewing( true ),
			history: () => setHistory( true ),
			getContent: () => live.current.content,
			addBlock: ( type ) => placeBlock( createBlock( type ) ),
			addRow: ( widths ) => placeRow( createRow( widths ) ),
			insertSaved: place,
			copy( target ) {
				const current = live.current.content.doc;
				const found = target.kind === 'block' ? findBlock( current, target.id ) : findRow( current, target.id );
				if ( found ) {
					clipboard.copy( target.kind, target.kind === 'block' ? found.block : found.row );
					toast( target.kind === 'block' ? __( 'Block copied. Paste it with Ctrl+V.', 'smarto-email' ) : __( 'Row copied. Paste it with Ctrl+V.', 'smarto-email' ) );
				}
			},
			paste() {
				const item = clipboard.read();
				if ( item ) {
					place( item );
				}
				return !! item;
			},
			restore( version ) {
				change( ( current ) => ( { ...current, subject: version.subject, doc: version.document } ), { select: EMAIL } );
				toast( __( 'Version restored. Undo brings back what you had.', 'smarto-email' ) );
			},
			duplicate( target ) {
				const current = live.current.content.doc;
				const result = target.kind === 'block' ? duplicateBlock( current, target.id ) : duplicateRow( current, target.id );
				if ( result.id ) {
					changeDoc( () => result.doc, { select: { kind: target.kind, id: result.id } } );
				}
			},
			remove( target ) {
				if ( target.kind === 'block' ) {
					changeDoc( ( current ) => removeBlock( current, target.id ) );
				} else if ( target.kind === 'row' ) {
					changeDoc( ( current ) => removeRow( current, target.id ) );
				}
			},
			selectParent() {
				const at = live.current.selection;
				if ( at.kind === 'block' ) {
					const found = findBlock( live.current.content.doc, at.id );
					select( { kind: 'row', id: found.row.id } );
				} else {
					select( EMAIL );
				}
			},
		};
	}, [ save, toast ] );

	useEffect( () => {
		const onKey = ( event ) => {
			if ( event.target.closest && event.target.closest( 'dialog, .media-modal' ) ) {
				return;
			}
			const mod = event.ctrlKey || event.metaKey;
			const key = event.key.toLowerCase();
			if ( mod && key === 's' ) {
				event.preventDefault();
				actions.save( true );
			} else if ( mod && ( ( key === 'z' && event.shiftKey ) || key === 'y' ) ) {
				event.preventDefault();
				actions.redo();
			} else if ( mod && key === 'z' ) {
				event.preventDefault();
				actions.undo();
			} else if ( mod && key === 'c' && ! isEditing() && live.current.selection.kind !== 'email' && ! String( window.getSelection() ) ) {
				event.preventDefault();
				actions.copy( live.current.selection );
			} else if ( mod && key === 'v' && ! isEditing() ) {
				if ( actions.paste() ) {
					event.preventDefault();
				}
			} else if ( ( key === 'delete' || key === 'backspace' ) && ! isEditing() && live.current.selection.kind !== 'email' ) {
				event.preventDefault();
				actions.remove( live.current.selection );
			} else if ( key === 'escape' && live.current.selection.kind !== 'email' ) {
				if ( document.activeElement && document.activeElement.blur ) {
					document.activeElement.blur();
				}
				actions.selectParent();
			}
		};
		document.addEventListener( 'keydown', onKey );
		return () => document.removeEventListener( 'keydown', onKey );
	}, [ actions ] );

	useEffect( () => {
		const warn = ( event ) => {
			if ( live.current.revision !== saved.current ) {
				event.preventDefault();
				event.returnValue = '';
			}
		};
		window.addEventListener( 'beforeunload', warn );
		return () => window.removeEventListener( 'beforeunload', warn );
	}, [] );

	return (
		<div className="se-builder">
			<Toolbar content={ content } status={ status } size={ size } device={ device } canUndo={ state.past.length > 0 } canRedo={ state.future.length > 0 } actions={ actions } />
			<div className="se-workspace">
				<LeftPanel doc={ doc } selection={ selection } actions={ actions } />
				<Canvas doc={ doc } selection={ selection } device={ device } actions={ actions } />
				<Inspector content={ content } selection={ selection } actions={ actions } />
			</div>
			{ previewing && <PreviewDialog content={ content } onClose={ () => setPreviewing( false ) } /> }
			{ history && <HistoryDialog emailId={ email.id } onRestore={ actions.restore } onClose={ () => setHistory( false ) } /> }
		</div>
	);
}

export default function Builder() {
	const [ email, setEmail ] = useState( null );
	const [ error, setError ] = useState( '' );

	useEffect( () => {
		api.emails
			.get( config.emailId )
			.then( setEmail )
			.catch( ( reason ) => setError( api.messageOf( reason ) ) );
	}, [] );

	if ( error ) {
		return (
			<div className="se-builder is-message">
				<div className="se-empty">
					<h2 className="se-title">{ __( 'This email could not be opened', 'smarto-email' ) }</h2>
					<p className="se-muted">{ error }</p>
					<Button href={ config.urls.emails }>{ __( 'Back to all emails', 'smarto-email' ) }</Button>
				</div>
			</div>
		);
	}
	if ( ! email ) {
		return (
			<div className="se-builder is-message">
				<div className="se-loading">{ __( 'Opening the email', 'smarto-email' ) }</div>
			</div>
		);
	}
	return <Editor email={ email } />;
}
