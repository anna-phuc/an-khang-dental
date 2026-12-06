/* An Khang Dental – click-to-load map. The Google Maps iframe is created only after the visitor
   presses "Load map", so the page makes no request to Google before that. */
( function () {
	'use strict';

	function load( box ) {
		var src = box.getAttribute( 'data-src' );
		if ( ! src || box.querySelector( 'iframe' ) ) {
			return;
		}
		var frame = document.createElement( 'iframe' );
		frame.src = src;
		frame.title = box.getAttribute( 'data-title' ) || 'Map';
		frame.loading = 'lazy';
		frame.referrerPolicy = 'no-referrer-when-downgrade';
		frame.className = 'akd-map__frame';
		frame.setAttribute( 'allowfullscreen', '' );
		box.classList.add( 'is-loaded' );
		box.appendChild( frame );
		frame.focus();
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( '[data-akd-map-load]' ) : null;
		if ( button ) {
			load( button.closest( '[data-akd-map]' ) );
		}
	} );
}() );
