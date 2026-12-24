import config from '../lib/config';

// Mirrors includes/Renderer/Context.php so the canvas shows the colors the email will have.
export function rowContext( settings, row ) {
	const colors = settings.colors;
	const tone = row.tone;
	const custom = tone === 'custom' && row.color ? row.color : '';

	let background = colors.surface;
	if ( tone === 'custom' ) {
		background = row.bg || colors.surface;
	} else if ( tone === 'tint' || tone === 'accent' ) {
		background = colors[ tone ];
	}

	const textColor = tone === 'accent' ? colors.on_accent : custom || colors.text;

	return {
		background,
		textColor,
		linkColor: tone === 'accent' ? colors.on_accent : custom || colors.accent,
		buttonBg: tone === 'accent' ? colors.on_accent : colors.accent,
		buttonColor: tone === 'accent' ? colors.accent : colors.on_accent,
		lineColor: tone === 'surface' || tone === 'tint' ? colors.line : textColor,
		tintColor: colors.tint,
		accentColor: colors.accent,
		onAccentColor: colors.on_accent,
		baseTextColor: colors.text,
		stripeColor: stripeColor( colors, tone ),
		font: fontStack( settings.font ),
	};
}

function stripeColor( colors, tone ) {
	if ( tone === 'surface' ) {
		return colors.tint;
	}
	return tone === 'tint' ? colors.surface : '';
}

export function fontStack( key ) {
	const fonts = config.fonts || {};
	const font = fonts[ key ] || fonts.sans;
	return font ? font.stack : 'sans-serif';
}
