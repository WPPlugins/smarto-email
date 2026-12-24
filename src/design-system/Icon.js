const dots = { strokeWidth: 2 };

const ICONS = {
	back: <path d="M9.5 3.5 5 8l4.5 4.5" />,
	forward: <path d="M6.5 3.5 11 8l-4.5 4.5" />,
	undo: <path d="M5.5 3 2.5 6l3 3M2.5 6h6.5a4 4 0 0 1 0 8H6" />,
	redo: <path d="M10.5 3l3 3-3 3M13.5 6H7a4 4 0 0 0 0 8h3" />,
	image: (
		<>
			<rect x="2" y="3" width="12" height="10" rx="1.5" />
			<path d="m2.5 11 3.5-3 3 2.5 2-1.5 2.5 2" />
			<circle cx="10.5" cy="6" r="1" />
		</>
	),
	button: (
		<>
			<rect x="2" y="5" width="12" height="6" rx="3" />
			<path d="M6 8h4" />
		</>
	),
	text: <path d="M3.5 4.5v-1h9v1M8 3.5v9M6.5 12.5h3" />,
	heading: <path d="M4 3.5v9M12 3.5v9M4 8h8" />,
	divider: <path d="M2 8h12M5 4.5h6M5 11.5h6" />,
	spacer: <path d="M2 3.5h12M2 12.5h12M8 6v4M6.5 7.5 8 6l1.5 1.5M6.5 8.5 8 10l1.5-1.5" />,
	tag: (
		<path d="M5.5 3C4 3 4.5 5.5 4 7c-.3.7-1 1-1.5 1 .5 0 1.2.3 1.5 1 .5 1.5 0 4 1.5 4M10.5 3c1.5 0 1 2.5 1.5 4 .3.7 1 1 1.5 1-.5 0-1.2.3-1.5 1-.5 1.5 0 4-1.5 4" />
	),
	grip: <path { ...dots } d="M6 4h.01M10 4h.01M6 8h.01M10 8h.01M6 12h.01M10 12h.01" />,
	more: <path { ...dots } d="M3.5 8h.01M8 8h.01M12.5 8h.01" />,
	plus: <path d="M8 3.5v9M3.5 8h9" />,
	minus: <path d="M3.5 8h9" />,
	eye: (
		<>
			<path d="M1.5 8S4 3.5 8 3.5 14.5 8 14.5 8 12 12.5 8 12.5 1.5 8 1.5 8z" />
			<circle cx="8" cy="8" r="2" />
		</>
	),
	send: <path d="M14 2 7 9M14 2l-4.5 12L7 9 2 6.5z" />,
	up: <path d="M8 12.5v-9M4 7l4-3.5L12 7" />,
	down: <path d="M8 3.5v9M4 9l4 3.5L12 9" />,
	copy: (
		<>
			<rect x="5.5" y="5.5" width="8" height="8" rx="1.5" />
			<path d="M10.5 5.5v-2a1 1 0 0 0-1-1h-6a1 1 0 0 0-1 1v6a1 1 0 0 0 1 1h2" />
		</>
	),
	trash: <path d="M2.5 4.5h11M6 4.5v-2h4v2M4 4.5l.5 9h7l.5-9M6.5 7v4M9.5 7v4" />,
	link: <path d="M6.5 9.5a2.5 2.5 0 0 0 3.5 0l2.5-2.5A2.5 2.5 0 0 0 9 3.5l-1 1M9.5 6.5a2.5 2.5 0 0 0-3.5 0L3.5 9A2.5 2.5 0 0 0 7 12.5l1-1" />,
	bold: <path d="M4.5 3h4a2.5 2.5 0 0 1 0 5h-4zM4.5 8h4.5a2.5 2.5 0 0 1 0 5H4.5z" />,
	italic: <path d="M7 3h5M4 13h5M9.5 3l-3 10" />,
	close: <path d="m4 4 8 8M12 4l-8 8" />,
	search: (
		<>
			<circle cx="7" cy="7" r="4" />
			<path d="m10 10 3.5 3.5" />
		</>
	),
	desktop: (
		<>
			<rect x="2" y="3" width="12" height="8" rx="1" />
			<path d="M6 13.5h4M8 11v2.5" />
		</>
	),
	mobile: (
		<>
			<rect x="4.5" y="2" width="7" height="12" rx="1.5" />
			<path d="M7.5 11.5h1" />
		</>
	),
	'align-left': <path d="M2.5 4h11M2.5 8h7M2.5 12h9" />,
	'align-center': <path d="M2.5 4h11M4.5 8h7M3.5 12h9" />,
	'align-right': <path d="M2.5 4h11M6.5 8h7M4.5 12h9" />,
	check: <path d="m3.5 8.5 3 3 6-7" />,
	cart: (
		<>
			<path d="M1.5 2.5h2l1.6 7.5h7l1.4-5.5H4.2" />
			<circle cx="6" cy="13" r="1" />
			<circle cx="11.5" cy="13" r="1" />
		</>
	),
	totals: (
		<>
			<rect x="3" y="2" width="10" height="12" rx="1.5" />
			<path d="M5.5 5.5h5M5.5 8.5h2M9.5 8.5h1M5.5 11h2M9.5 11h1" />
		</>
	),
	address: (
		<>
			<path d="M8 14.5s4.5-4 4.5-7.5a4.5 4.5 0 0 0-9 0c0 3.5 4.5 7.5 4.5 7.5Z" />
			<circle cx="8" cy="7" r="1.5" />
		</>
	),
	card: (
		<>
			<rect x="2" y="3.5" width="12" height="9" rx="1.5" />
			<path d="M2 6.5h12M4.5 10h2.5" />
		</>
	),
	products: (
		<>
			<rect x="2" y="2" width="5" height="5" rx="1" />
			<rect x="9" y="2" width="5" height="5" rx="1" />
			<path d="M2 10h5M2 13h3M9 10h5M9 13h3" />
		</>
	),
	coupon: (
		<>
			<path d="M2 5a1.5 1.5 0 0 1 1.5-1.5h9A1.5 1.5 0 0 1 14 5v1.5a1.5 1.5 0 0 0 0 3V11a1.5 1.5 0 0 1-1.5 1.5h-9A1.5 1.5 0 0 1 2 11V9.5a1.5 1.5 0 0 0 0-3Z" />
			<path d="M9.5 6v.5M9.5 9.5v.5" />
		</>
	),
	row: (
		<>
			<rect x="2" y="3" width="12" height="4" rx="1" />
			<rect x="2" y="9" width="12" height="4" rx="1" />
		</>
	),
	social: (
		<>
			<circle cx="4" cy="8" r="1.75" />
			<circle cx="11.5" cy="4" r="1.75" />
			<circle cx="11.5" cy="12" r="1.75" />
			<path d="m5.6 7.2 4.3-2.4M5.6 8.8l4.3 2.4" />
		</>
	),
	menu: (
		<>
			<rect x="1.5" y="5" width="13" height="6" rx="1.5" />
			<path d="M4 8h1.5M7.25 8h1.5M10.5 8H12" />
		</>
	),
	media: (
		<>
			<rect x="2" y="4" width="5.5" height="8" rx="1" />
			<path d="M10 5.5h4M10 8h4M10 10.5h2.5" />
		</>
	),
	video: (
		<>
			<rect x="2" y="3" width="12" height="10" rx="1.5" />
			<path d="m7 6 3 2-3 2z" />
		</>
	),
	footer: (
		<>
			<rect x="2" y="2.5" width="12" height="11" rx="1.5" />
			<path d="M2 10h12M5 12h6" />
		</>
	),
	posts: (
		<>
			<rect x="2" y="2.5" width="12" height="11" rx="1.5" />
			<path d="M4.5 5.5h3v3h-3zM9.5 5.5h2M9.5 8.5h2M4.5 11h7" />
		</>
	),
	clock: (
		<>
			<circle cx="8" cy="8" r="5.5" />
			<path d="M8 5v3l2 1.5" />
		</>
	),
	table: (
		<>
			<rect x="2" y="3" width="12" height="10" rx="1.5" />
			<path d="M2 6.5h12M2 9.75h12M8 3v10" />
		</>
	),
	history: <path d="M2.5 8a5.5 5.5 0 1 0 1.7-4M2.5 3v3h3M8 5.5V8l1.8 1.2" />,
	bookmark: <path d="M4.5 2.5h7v11L8 11l-3.5 2.5z" />,
	paste: (
		<>
			<rect x="3.5" y="3.5" width="9" height="10" rx="1.5" />
			<path d="M6 3.5v-1h4v1M6 7.5h4M6 10h2.5" />
		</>
	),
	moon: <path d="M13 9.5A5.5 5.5 0 0 1 6.5 3a5.5 5.5 0 1 0 6.5 6.5z" />,
	filter: <path d="M2.5 4h11M4.5 8h7M6.5 12h3" />,
	lock: (
		<>
			<rect x="3.5" y="7" width="9" height="6.5" rx="1.5" />
			<path d="M5.5 7V5.5a2.5 2.5 0 0 1 5 0V7" />
		</>
	),
	bolt: <path d="M9 1.5 3.5 9H8l-1 5.5L12.5 7H8l1-5.5Z" />,
	branch: <path d="M8 1.5v4M8 5.5 3.5 10v4.5M8 5.5 12.5 10v4.5" />,
	external: <path d="M6.5 3.5h-3v9h9v-3M9.5 2.5h4v4M13.5 2.5 7.5 8.5" />,
	pencil: <path d="m3 13 .6-2.8L10.8 3l2.2 2.2-7.2 7.2zM9.5 4.3l2.2 2.2" />,
};

export default function Icon( { name, size = 16 } ) {
	return (
		<svg
			className="se-icon"
			width={ size }
			height={ size }
			viewBox="0 0 16 16"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.5"
			strokeLinecap="round"
			strokeLinejoin="round"
			aria-hidden="true"
			focusable="false"
		>
			{ ICONS[ name ] || null }
		</svg>
	);
}
