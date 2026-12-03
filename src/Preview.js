/**
 * Live SVG preview. Mirrors includes/class-lpc-preview.php so the cart and
 * order show exactly what the customer saw here.
 */
export const BODY = 'M120 150 C 150 80, 330 72, 420 140 C 430 150, 420 162, 410 166 C 330 220, 160 210, 120 150 Z';
export const BELLY = 'M120 150 C 160 200, 330 214, 410 166 C 330 190, 180 180, 120 150 Z';
export const TAIL = 'M418 144 L 476 116 L 466 154 L 476 190 L 414 162 Z';
export const LIP = 'M122 152 L 66 172 L 74 186 L 128 162 Z';

function Pattern( { id } ) {
	if ( id === 'stripes' ) {
		return [ 210, 250, 290, 330, 370 ].map( ( x ) => (
			<path key={ x } d={ `M${ x } 70 q 18 45 -6 120` } stroke="#000" strokeOpacity=".32" strokeWidth="14" fill="none" strokeLinecap="round" />
		) );
	}
	if ( id === 'spots' ) {
		const spots = [ [ 200, 118, 9 ], [ 236, 132, 6 ], [ 268, 112, 10 ], [ 300, 136, 7 ], [ 336, 118, 9 ], [ 368, 136, 6 ], [ 250, 100, 5 ], [ 320, 98, 6 ] ];
		return spots.map( ( [ cx, cy, r ] ) => <circle key={ cx + '-' + cy } cx={ cx } cy={ cy } r={ r } fill="#000" fillOpacity=".3" /> );
	}
	if ( id === 'scales' ) {
		const out = [];
		for ( let row = 0; row < 5; row++ ) {
			for ( let col = 0; col < 12; col++ ) {
				const x = 170 + col * 22 + ( row % 2 ) * 11;
				const y = 92 + row * 18;
				out.push( <path key={ row + '-' + col } d={ `M${ x - 11 } ${ y } a 11 11 0 0 0 22 0` } stroke="#fff" strokeOpacity=".28" strokeWidth="2" fill="none" /> );
			}
		}
		return out;
	}
	return null;
}

export default function Preview( { colors, pattern, scale, text, svgRef } ) {
	return (
		<svg ref={ svgRef } xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 300" className="lpc-svg" role="img" aria-label="Live preview of your design">
			<defs>
				<clipPath id="lpc-body-clip">
					<path d={ BODY } />
				</clipPath>
				<linearGradient id="lpc-gloss" x1="0" y1="0" x2="0" y2="1">
					<stop offset="0" stopColor="#fff" stopOpacity=".22" />
					<stop offset=".55" stopColor="#fff" stopOpacity="0" />
				</linearGradient>
			</defs>
			<ellipse cx="300" cy="262" rx={ 190 * scale } ry="12" fill="#000" fillOpacity=".08" className="lpc-anim" />
			<g className="lpc-anim lpc-float" style={ { transform: `translate(300px,150px) scale(${ scale }) translate(-300px,-150px)` } }>
				<path d={ LIP } fill="#D9D2C3" fillOpacity=".85" />
				<path d={ TAIL } fill={ colors.body } className="lpc-fill" />
				<path d={ BODY } fill={ colors.body } className="lpc-fill" />
				<g clipPath="url(#lpc-body-clip)">
					<Pattern id={ pattern } />
					<path d={ BELLY } fill={ colors.belly } className="lpc-fill" />
					<path d={ BODY } fill="url(#lpc-gloss)" />
				</g>
				{ text && (
					<text x="300" y="158" textAnchor="middle" fontFamily="Georgia, serif" fontStyle="italic" fontSize="20" letterSpacing="1" fill="#fff" fillOpacity=".85">
						{ text }
					</text>
				) }
				<circle cx="168" cy="138" r="15" fill={ colors.eye } className="lpc-fill" />
				<circle cx="168" cy="138" r="7.5" fill="#111" />
				<circle cx="164" cy="134" r="2.6" fill="#fff" />
				<g stroke="#9A9A92" strokeWidth="4" fill="none" strokeLinecap="round">
					<circle cx="270" cy="212" r="7" />
					<path d="M270 219 v 26 q 0 14 13 14 q 11 0 11 -11" />
					<path d="M270 245 q 0 14 -13 14 q -11 0 -11 -11" />
				</g>
			</g>
		</svg>
	);
}
