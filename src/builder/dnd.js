// The browser hides drag data until the drop, so the item being dragged is kept here.
let current = null;

export function startDrag( event, payload, imageNode ) {
	current = payload;
	event.dataTransfer.effectAllowed = 'copyMove';
	event.dataTransfer.setData( 'text/plain', payload.kind );
	if ( imageNode ) {
		event.dataTransfer.setDragImage( imageNode, 12, 12 );
	}
}

export const currentDrag = () => current;

export function endDrag() {
	current = null;
}

// Index at which a pointer at clientY would land among the given elements.
export function indexAt( nodes, clientY ) {
	for ( let i = 0; i < nodes.length; i++ ) {
		const box = nodes[ i ].getBoundingClientRect();
		if ( clientY < box.top + box.height / 2 ) {
			return i;
		}
	}
	return nodes.length;
}
