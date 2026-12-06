/**
 * SEO box (akd-core/includes/seo-fields.php): live character count under the SEO title and the
 * meta description. Plain JavaScript, no dependencies besides wp.i18n.
 */
( function () {
	'use strict';

	var sprintf = window.wp && window.wp.i18n ? window.wp.i18n.sprintf : null;
	var __ = window.wp && window.wp.i18n ? window.wp.i18n.__ : function ( s ) {
		return s;
	};

	function init() {
		var fields = document.querySelectorAll( '[data-akd-count]' );
		Array.prototype.forEach.call( fields, function ( field ) {
			var out = document.getElementById( field.getAttribute( 'data-akd-count' ) );
			if ( ! out ) {
				return;
			}
			var update = function () {
				var max = field.getAttribute( 'maxlength' );
				/* translators: 1: characters typed, 2: maximum. */
				var text = __( '%1$d / %2$d characters', 'akd' );
				out.textContent = sprintf ? sprintf( text, field.value.length, max ) : field.value.length + ' / ' + max;
			};
			field.addEventListener( 'input', update );
			update();
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
