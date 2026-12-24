import { useEffect, useRef } from '@wordpress/element';

const INLINE = { A: 'a', STRONG: 'strong', B: 'strong', EM: 'em', I: 'em', U: 'u', S: 's' };
const BLOCKS = [ 'DIV', 'P', 'LI', 'H1', 'H2', 'H3', 'H4' ];

const escapeText = ( text ) => text.replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' );
const escapeAttr = ( text ) => escapeText( text ).replace( /"/g, '&quot;' );

// Keeps the tags the server keeps (links, bold, italic, underline, strike, line breaks) and drops the rest.
function clean( node ) {
	let out = '';
	node.childNodes.forEach( ( child ) => {
		if ( child.nodeType === 3 ) {
			out += escapeText( child.nodeValue.replace( / /g, ' ' ) );
			return;
		}
		if ( child.nodeType !== 1 ) {
			return;
		}
		if ( child.tagName === 'BR' ) {
			out += '<br>';
			return;
		}
		const inner = clean( child );
		const tag = INLINE[ child.tagName ];
		if ( tag === 'a' ) {
			const href = child.getAttribute( 'href' ) || '';
			out += /^javascript:/i.test( href.trim() ) ? inner : '<a href="' + escapeAttr( href ) + '">' + inner + '</a>';
		} else if ( tag ) {
			out += inner ? '<' + tag + '>' + inner + '</' + tag + '>' : '';
		} else if ( BLOCKS.includes( child.tagName ) ) {
			out += ( out && ! out.endsWith( '<br>' ) ? '<br>' : '' ) + inner;
		} else {
			out += inner;
		}
	} );
	return out;
}

const trimBreaks = ( html ) => html.replace( /(<br>)+$/, '' );

export default function Editable( { tagName: Tag = 'div', value, onChange, plain, placeholder, className, style } ) {
	const ref = useRef( null );
	const emitted = useRef( null );

	useEffect( () => {
		const node = ref.current;
		if ( node && value !== emitted.current ) {
			if ( plain ) {
				node.textContent = value;
			} else {
				node.innerHTML = value;
			}
			emitted.current = value;
		}
	}, [ value, plain ] );

	const emit = () => {
		const node = ref.current;
		const next = plain ? node.textContent.replace( /\s+/g, ' ' ) : trimBreaks( clean( node ) );
		if ( next !== emitted.current ) {
			emitted.current = next;
			onChange( next );
		}
	};

	const onKeyDown = ( event ) => {
		if ( event.key === 'Enter' ) {
			event.preventDefault();
			if ( ! plain ) {
				document.execCommand( 'insertLineBreak' );
			}
		}
	};

	const onPaste = ( event ) => {
		event.preventDefault();
		const text = ( event.clipboardData || window.clipboardData ).getData( 'text/plain' );
		document.execCommand( 'insertText', false, plain ? text.replace( /\s+/g, ' ' ) : text );
	};

	return (
		<Tag
			ref={ ref }
			className={ 'se-editable' + ( className ? ' ' + className : '' ) }
			style={ style }
			contentEditable
			suppressContentEditableWarning
			role="textbox"
			aria-multiline={ ! plain }
			data-placeholder={ placeholder }
			spellCheck
			onInput={ emit }
			onBlur={ emit }
			onKeyDown={ onKeyDown }
			onPaste={ onPaste }
			onDrop={ ( event ) => event.preventDefault() }
		/>
	);
}

export const isEditing = () => {
	const node = document.activeElement;
	return !! node && ( node.isContentEditable || [ 'INPUT', 'TEXTAREA', 'SELECT' ].includes( node.tagName ) );
};

export function command( name, value ) {
	document.execCommand( name, false, value );
}

export function saveRange() {
	const selection = window.getSelection();
	return selection && selection.rangeCount ? selection.getRangeAt( 0 ).cloneRange() : null;
}

export function restoreRange( range ) {
	if ( ! range ) {
		return;
	}
	const selection = window.getSelection();
	selection.removeAllRanges();
	selection.addRange( range );
}
