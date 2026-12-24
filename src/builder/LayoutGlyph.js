export default function LayoutGlyph( { widths } ) {
	return (
		<span className="se-layout-glyph" aria-hidden="true">
			{ widths.map( ( width, index ) => (
				<span key={ index } style={ { flex: width } } />
			) ) }
		</span>
	);
}

export function layoutLabel( widths ) {
	return widths.join( ' / ' );
}
