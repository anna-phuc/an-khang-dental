/* An Khang Dental: FAQ accordions are native <details>. Without Elementor's script, keep the
   summary's aria-expanded in sync with the open state. */
( function ( d ) {
	'use strict';
	d.querySelectorAll( 'details.e-n-accordion-item' ).forEach( function ( item ) {
		var summary = item.querySelector( 'summary' );
		if ( ! summary ) {
			return;
		}
		var sync = function () {
			summary.setAttribute( 'aria-expanded', item.open ? 'true' : 'false' );
		};
		item.addEventListener( 'toggle', sync );
		sync();
	} );
}( document ) );
