import { createContext, useCallback, useContext, useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { Button } from './controls';

export function Menu( { label, icon = 'more', iconOnly = true, variant = 'quiet', align, wide, children, onOpen, keepFocus } ) {
	const [ open, setOpen ] = useState( false );
	const ref = useRef( null );

	useEffect( () => {
		if ( ! open ) {
			return undefined;
		}
		const onDown = ( event ) => {
			if ( ref.current && ! ref.current.contains( event.target ) ) {
				setOpen( false );
			}
		};
		const onKey = ( event ) => {
			if ( event.key === 'Escape' ) {
				event.stopPropagation();
				setOpen( false );
			}
		};
		document.addEventListener( 'mousedown', onDown );
		document.addEventListener( 'keydown', onKey, true );
		return () => {
			document.removeEventListener( 'mousedown', onDown );
			document.removeEventListener( 'keydown', onKey, true );
		};
	}, [ open ] );

	const close = () => setOpen( false );

	return (
		<div className="se-menu" ref={ ref }>
			<Button
				variant={ variant }
				icon={ icon }
				iconOnly={ iconOnly }
				label={ label }
				aria-haspopup="true"
				aria-expanded={ open }
				onMouseDown={ keepFocus ? ( event ) => event.preventDefault() : undefined }
				onClick={ () => {
					if ( ! open && onOpen ) {
						onOpen();
					}
					setOpen( ! open );
				} }
			/>
			{ open && (
				<div className={ 'se-menu-panel' + ( align === 'right' ? ' is-right' : '' ) + ( wide ? ' is-wide' : '' ) }>
					{ typeof children === 'function' ? children( close ) : children }
				</div>
			) }
		</div>
	);
}

export function MenuItem( { danger, onClick, children, keepFocus, ...props } ) {
	return (
		<button
			type="button"
			className={ 'se-menu-item' + ( danger ? ' is-danger' : '' ) }
			onMouseDown={ keepFocus ? ( event ) => event.preventDefault() : undefined }
			onClick={ onClick }
			{ ...props }
		>
			{ children }
		</button>
	);
}

export function Dialog( { title, onClose, wide, actions, footer, children } ) {
	const ref = useRef( null );

	useEffect( () => {
		const node = ref.current;
		if ( node && ! node.open ) {
			node.showModal();
		}
	}, [] );

	return (
		<dialog
			ref={ ref }
			className={ 'se-dialog' + ( wide ? ' is-wide' : '' ) }
			onClose={ onClose }
			onClick={ ( event ) => {
				if ( event.target === ref.current ) {
					onClose();
				}
			} }
		>
			<div className="se-dialog-inner">
				<div className="se-dialog-head">
					<h2 className="se-title">{ title }</h2>
					{ actions }
					<Button variant="quiet" icon="close" iconOnly label={ __( 'Close', 'smarto-email' ) } onClick={ onClose } />
				</div>
				<div className="se-dialog-body">{ children }</div>
				{ footer && <div className="se-dialog-foot">{ footer }</div> }
			</div>
		</dialog>
	);
}

export function ConfirmDialog( { title, message, confirmLabel, onConfirm, onClose, busy } ) {
	return (
		<Dialog
			title={ title }
			onClose={ onClose }
			footer={
				<>
					<Button onClick={ onClose }>{ __( 'Cancel', 'smarto-email' ) }</Button>
					<Button variant="danger" disabled={ busy } onClick={ onConfirm }>
						{ confirmLabel }
					</Button>
				</>
			}
		>
			<p>{ message }</p>
		</Dialog>
	);
}

const ToastContext = createContext( () => {} );

export const useToast = () => useContext( ToastContext );

export function ToastProvider( { children } ) {
	const [ toasts, setToasts ] = useState( [] );
	const next = useRef( 0 );

	const toast = useCallback( ( message, options = {} ) => {
		const id = ++next.current;
		setToasts( ( list ) => [ ...list.slice( -2 ), { id, message, ...options } ] );
		window.setTimeout( () => setToasts( ( list ) => list.filter( ( item ) => item.id !== id ) ), options.error ? 7000 : 4000 );
	}, [] );

	return (
		<ToastContext.Provider value={ toast }>
			{ children }
			<div className="se-toasts" role="status" aria-live="polite">
				{ toasts.map( ( item ) => (
					<div key={ item.id } className={ 'se-toast' + ( item.error ? ' is-bad' : '' ) }>
						<span>{ item.message }</span>
						{ item.action && (
							<button type="button" onClick={ item.action.onClick }>
								{ item.action.label }
							</button>
						) }
					</div>
				) ) }
			</div>
		</ToastContext.Provider>
	);
}
