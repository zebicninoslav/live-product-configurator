import { createRoot } from '@wordpress/element';
import App from './App';

function mount() {
	document.querySelectorAll( '[data-lpc]' ).forEach( ( el ) => {
		if ( el.dataset.lpcMounted ) {
			return;
		}
		el.dataset.lpcMounted = '1';
		const data = JSON.parse( el.dataset.lpc );
		createRoot( el ).render( <App data={ data } /> );
	} );
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', mount );
} else {
	mount();
}
