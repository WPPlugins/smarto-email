const HISTORY_LIMIT = 100;
const COALESCE_MS = 1200;

export const EMAIL = { kind: 'email' };

export function init( email ) {
	return {
		content: { title: email.title, subject: email.subject, doc: email.document },
		past: [],
		future: [],
		selection: EMAIL,
		revision: 0,
		last: null,
	};
}

// "change" carries a function from the old content to the new one. Changes that share a
// coalesce key and follow each other quickly (typing, dragging a slider) are one undo step.
export function reducer( state, action ) {
	switch ( action.type ) {
		case 'change': {
			const content = action.update( state.content );
			if ( content === state.content ) {
				return action.select ? { ...state, selection: action.select } : state;
			}
			const merge = action.coalesce && state.last && state.last.key === action.coalesce && action.at - state.last.at < COALESCE_MS;
			return {
				content,
				past: merge ? state.past : [ ...state.past.slice( -HISTORY_LIMIT + 1 ), state.content ],
				future: [],
				selection: action.select || state.selection,
				revision: state.revision + 1,
				last: action.coalesce ? { key: action.coalesce, at: action.at } : null,
			};
		}
		case 'select':
			return { ...state, selection: action.selection, last: null };
		case 'undo':
			if ( ! state.past.length ) {
				return state;
			}
			return {
				...state,
				content: state.past[ state.past.length - 1 ],
				past: state.past.slice( 0, -1 ),
				future: [ state.content, ...state.future ],
				revision: state.revision + 1,
				last: null,
			};
		case 'redo':
			if ( ! state.future.length ) {
				return state;
			}
			return {
				...state,
				content: state.future[ 0 ],
				past: [ ...state.past, state.content ],
				future: state.future.slice( 1 ),
				revision: state.revision + 1,
				last: null,
			};
		default:
			return state;
	}
}
