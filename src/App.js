import { useState, useMemo, useRef, useEffect } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import Preview from './Preview';
import { formatPrice, encodeDesign, decodeDesign } from './format';

const optionOf = ( step, id ) => ( step.options || [] ).find( ( o ) => String( o.id ) === String( id ) ) || {};

/** Keep only values that exist in the config (shared links can be stale). */
function sanitize( config, candidate, fallback ) {
	const out = { ...fallback };
	if ( ! candidate || typeof candidate !== 'object' ) {
		return out;
	}
	config.steps.forEach( ( step ) => {
		const v = candidate[ step.id ];
		if ( step.type === 'text' ) {
			if ( typeof v === 'string' ) {
				out[ step.id ] = v.slice( 0, step.maxLength || 20 );
			}
		} else if ( step.options.some( ( o ) => String( o.id ) === String( v ) ) ) {
			out[ step.id ] = String( v );
		}
	} );
	return out;
}

function OptionGroup( { step, value, onChange, currency } ) {
	const refs = useRef( [] );
	const onKeyDown = ( e, index ) => {
		const dir = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[ e.key ];
		if ( ! dir ) {
			return;
		}
		e.preventDefault();
		const next = ( index + dir + step.options.length ) % step.options.length;
		onChange( String( step.options[ next ].id ) );
		refs.current[ next ]?.focus();
	};

	return (
		<div className={ `lpc-options lpc-options--${ step.type }` } role="radiogroup" aria-labelledby={ `lpc-label-${ step.id }` }>
			{ step.options.map( ( option, i ) => {
				const selected = String( option.id ) === String( value );
				return (
					<button
						key={ option.id }
						ref={ ( el ) => ( refs.current[ i ] = el ) }
						type="button"
						role="radio"
						aria-checked={ selected }
						tabIndex={ selected ? 0 : -1 }
						className={ 'lpc-option' + ( selected ? ' is-selected' : '' ) }
						onClick={ () => onChange( String( option.id ) ) }
						onKeyDown={ ( e ) => onKeyDown( e, i ) }
						title={ option.label }
					>
						{ step.type === 'color' && <span className="lpc-option__swatch" style={ { background: option.value } } /> }
						<span className={ step.type === 'color' ? 'screen-reader-text' : 'lpc-option__label' }>{ option.label }</span>
						{ step.type !== 'color' && option.price > 0 && <span className="lpc-option__price">+{ formatPrice( option.price, currency ) }</span> }
					</button>
				);
			} ) }
		</div>
	);
}

export default function App( { data } ) {
	const { config, currency, basePrice, productId, action } = data;
	const fallback = data.initial;

	const [ selection, setSelection ] = useState( () => {
		const hash = window.location.hash.match( /lpc=([^&]+)/ );
		return sanitize( config, hash ? decodeDesign( hash[ 1 ] ) : null, fallback );
	} );
	const [ qty, setQty ] = useState( 1 );
	const [ toast, setToast ] = useState( '' );
	const svgRef = useRef();

	const set = ( id, value ) => setSelection( ( s ) => ( { ...s, [ id ]: value } ) );

	const stepById = ( id ) => config.steps.find( ( s ) => s.id === id ) || { options: [] };
	const colors = {
		body: optionOf( stepById( 'body' ), selection.body ).value || '#1E4A3C',
		belly: optionOf( stepById( 'belly' ), selection.belly ).value || '#F2EEE4',
		eye: optionOf( stepById( 'eye' ), selection.eye ).value || '#E7B63E',
	};
	const scale = optionOf( stepById( 'size' ), selection.size ).scale || 1;

	const extras = useMemo(
		() =>
			config.steps.reduce( ( sum, step ) => {
				if ( step.type === 'text' ) {
					return sum + ( selection[ step.id ] ? Number( step.price || 0 ) : 0 );
				}
				return sum + Number( optionOf( step, selection[ step.id ] ).price || 0 );
			}, 0 ),
		[ config, selection ]
	);
	const unitPrice = basePrice + extras;

	// Keep the URL shareable without adding history entries.
	useEffect( () => {
		const url = new URL( window.location.href );
		url.hash = 'lpc=' + encodeDesign( selection );
		window.history.replaceState( null, '', url );
	}, [ selection ] );

	useEffect( () => {
		if ( ! toast ) {
			return;
		}
		const t = setTimeout( () => setToast( '' ), 2200 );
		return () => clearTimeout( t );
	}, [ toast ] );

	const surprise = () => {
		const next = { ...selection };
		config.steps.forEach( ( step ) => {
			if ( step.type !== 'text' ) {
				next[ step.id ] = String( step.options[ Math.floor( Math.random() * step.options.length ) ].id );
			}
		} );
		setSelection( next );
	};

	const share = async () => {
		try {
			await navigator.clipboard.writeText( window.location.href );
			setToast( __( 'Link copied. Anyone with it sees this exact design.', 'live-product-configurator' ) );
		} catch ( e ) {
			setToast( window.location.href );
		}
	};

	const download = () => {
		const svg = new XMLSerializer().serializeToString( svgRef.current );
		const img = new Image();
		img.onload = () => {
			const canvas = document.createElement( 'canvas' );
			canvas.width = 1200;
			canvas.height = 600;
			const ctx = canvas.getContext( '2d' );
			ctx.fillStyle = '#F5F2EB';
			ctx.fillRect( 0, 0, 1200, 600 );
			ctx.drawImage( img, 0, 0, 1200, 600 );
			const a = document.createElement( 'a' );
			a.download = 'my-design.png';
			a.href = canvas.toDataURL( 'image/png' );
			a.click();
		};
		img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent( svg );
	};

	return (
		<div className="lpc-app">
			<div className="lpc-stage">
				<div className="lpc-stage__canvas">
					<Preview svgRef={ svgRef } colors={ colors } pattern={ selection.pattern } scale={ scale } text={ selection.engraving } />
				</div>
				<div className="lpc-stage__tools">
					<button type="button" className="lpc-tool" onClick={ surprise }>
						{ __( 'Surprise me', 'live-product-configurator' ) }
					</button>
					<button type="button" className="lpc-tool" onClick={ share }>
						{ __( 'Copy link', 'live-product-configurator' ) }
					</button>
					<button type="button" className="lpc-tool" onClick={ download }>
						{ __( 'Download PNG', 'live-product-configurator' ) }
					</button>
					<button type="button" className="lpc-tool lpc-tool--ghost" onClick={ () => setSelection( fallback ) }>
						{ __( 'Reset', 'live-product-configurator' ) }
					</button>
				</div>
			</div>

			<div className="lpc-panel">
				{ config.steps.map( ( step, index ) => {
					const current = step.type === 'text' ? null : optionOf( step, selection[ step.id ] );
					return (
						<fieldset className="lpc-step" key={ step.id }>
							<legend className="lpc-step__head" id={ `lpc-label-${ step.id }` }>
								<span className="lpc-step__num">{ String( index + 1 ).padStart( 2, '0' ) }</span>
								<span className="lpc-step__title">{ step.label }</span>
								{ current && <span className="lpc-step__value">{ current.label }</span> }
							</legend>
							{ step.type === 'text' ? (
								<div className="lpc-text">
									<input
										type="text"
										value={ selection[ step.id ] }
										maxLength={ step.maxLength || 20 }
										placeholder={ step.placeholder }
										aria-labelledby={ `lpc-label-${ step.id }` }
										onChange={ ( e ) => set( step.id, e.target.value ) }
									/>
									<span className="lpc-text__meta">
										{ selection[ step.id ].length }/{ step.maxLength || 20 }
										{ step.price > 0 && ' · +' + formatPrice( step.price, currency ) }
									</span>
								</div>
							) : (
								<OptionGroup step={ step } value={ selection[ step.id ] } onChange={ ( v ) => set( step.id, v ) } currency={ currency } />
							) }
						</fieldset>
					);
				} ) }

				<form className="lpc-buy" method="post" action={ action }>
					<input type="hidden" name="lpc_config" value={ JSON.stringify( selection ) } />
					<div className="lpc-buy__price" aria-live="polite">
						<span className="lpc-buy__amount">{ formatPrice( unitPrice * qty, currency ) }</span>
						{ extras > 0 && (
							<span className="lpc-buy__detail">
								{ sprintf(
									/* translators: 1: base price, 2: options price. */
									__( '%1$s + %2$s options', 'live-product-configurator' ),
									formatPrice( basePrice, currency ),
									formatPrice( extras, currency )
								) }
							</span>
						) }
					</div>
					<div className="lpc-buy__row">
						<label className="screen-reader-text" htmlFor="lpc-qty">
							{ __( 'Quantity', 'live-product-configurator' ) }
						</label>
						<input id="lpc-qty" className="lpc-qty" type="number" name="quantity" min="1" max="99" value={ qty } onChange={ ( e ) => setQty( Math.max( 1, parseInt( e.target.value, 10 ) || 1 ) ) } />
						<button type="submit" name="add-to-cart" value={ productId } className="lpc-add wp-element-button">
							{ __( 'Add to cart', 'live-product-configurator' ) }
						</button>
					</div>
				</form>
			</div>
			<div className={ 'lpc-toast' + ( toast ? ' is-visible' : '' ) } role="status">
				{ toast }
			</div>
		</div>
	);
}
