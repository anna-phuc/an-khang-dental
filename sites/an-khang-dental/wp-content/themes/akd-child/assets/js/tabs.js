/* An Khang Dental: Pricing tabs (Elementor nested Tabs markup, own behaviour – R5).
   Elementor's tabs script never closes the open item, so on phones (where the widget looks like an
   accordion) tapping "Preventive" did nothing. This script drives every nested Tabs widget instead,
   in two patterns that follow the layout:
   - from 768 px: tabs (WAI-ARIA tab pattern) – tablist, tab, aria-selected, aria-controls, tabpanel,
     roving tabindex, Arrow keys / Home / End move and select;
   - below 768 px: accordion (disclosure buttons) – aria-expanded + aria-controls, panel role="region";
     a click, Enter or Space opens or closes the item, several can be open.
   Clicks and keys are caught on the widget in the capture phase, so Elementor's own handler (still
   loaded for logged-in users) never runs on these widgets. Not used inside the Elementor editor. */
( function ( d, w ) {
	'use strict';
	if ( d.body.classList.contains( 'elementor-editor-active' ) || /[?&]elementor-preview=/.test( w.location.search ) ) {
		return;
	}
	var mq = w.matchMedia ? w.matchMedia( '(max-width: 767px)' ) : null;

	d.querySelectorAll( '.elementor-widget-n-tabs .e-n-tabs' ).forEach( function ( root ) {
		var head = root.querySelector( ':scope > .e-n-tabs-heading' );
		var titles = head ? Array.prototype.slice.call( head.querySelectorAll( ':scope > .e-n-tab-title' ) ) : [];
		var panels = titles.map( function ( t ) {
			return d.getElementById( t.getAttribute( 'aria-controls' ) );
		} );
		if ( ! titles.length || panels.indexOf( null ) !== -1 ) {
			return;
		}
		var mode = '';
		var current = 0; // selected tab (tabs mode)
		var open = titles.map( function ( t, i ) { // open items (accordion mode)
			return 'true' === t.getAttribute( 'aria-selected' ) || ( i === 0 && ! titles.some( function ( x ) {
				return 'true' === x.getAttribute( 'aria-selected' );
			} ) );
		} );
		current = Math.max( 0, open.indexOf( true ) );

		root.classList.add( 'e-activated', 'akd-tabs-js' );
		root.setAttribute( 'data-touch-mode', 'false' );
		root.removeAttribute( 'aria-label' ); // Elementor's hint names keys this script does not use (Escape).

		function show( i, on ) {
			panels[ i ].classList.toggle( 'e-active', on );
			titles[ i ].classList.toggle( 'e-active', on );
		}

		function render() {
			titles.forEach( function ( t, i ) {
				var p = panels[ i ];
				if ( 'tabs' === mode ) {
					var sel = i === current;
					t.setAttribute( 'role', 'tab' );
					t.setAttribute( 'aria-selected', sel ? 'true' : 'false' );
					t.removeAttribute( 'aria-expanded' );
					t.setAttribute( 'tabindex', sel ? '0' : '-1' );
					p.setAttribute( 'role', 'tabpanel' );
					p.setAttribute( 'tabindex', '0' );
					p.hidden = ! sel;
					show( i, sel );
				} else {
					t.removeAttribute( 'role' );
					t.removeAttribute( 'aria-selected' );
					t.removeAttribute( 'tabindex' );
					t.setAttribute( 'aria-expanded', open[ i ] ? 'true' : 'false' );
					p.setAttribute( 'role', 'region' );
					p.removeAttribute( 'tabindex' );
					p.hidden = ! open[ i ];
					show( i, open[ i ] );
				}
				p.setAttribute( 'aria-labelledby', t.id );
			} );
			if ( 'tabs' === mode ) {
				head.setAttribute( 'role', 'tablist' );
			} else {
				head.removeAttribute( 'role' );
			}
		}

		function setMode() {
			var next = mq && mq.matches ? 'accordion' : 'tabs';
			if ( next === mode ) {
				return;
			}
			if ( 'tabs' === next ) {
				// Keep what the visitor last looked at: the first open item becomes the selected tab.
				current = Math.max( 0, open.indexOf( true ) );
			} else {
				open = titles.map( function ( t, i ) {
					return i === current;
				} );
			}
			mode = next;
			render();
		}

		function select( i, focus ) {
			current = i;
			render();
			if ( focus ) {
				titles[ i ].focus();
			}
		}

		root.addEventListener( 'click', function ( e ) {
			var t = e.target.closest ? e.target.closest( '.e-n-tab-title' ) : null;
			var i = titles.indexOf( t );
			if ( i === -1 ) {
				return;
			}
			e.preventDefault();
			e.stopPropagation();
			if ( 'tabs' === mode ) {
				select( i, false );
			} else {
				open[ i ] = ! open[ i ];
				render();
			}
		}, true );

		root.addEventListener( 'keydown', function ( e ) {
			var i = titles.indexOf( e.target );
			if ( i === -1 ) {
				return;
			}
			// Accordion: native button behaviour (Enter/Space → click); only stop Elementor's key handler.
			if ( 'tabs' !== mode ) {
				e.stopPropagation();
				return;
			}
			var n = titles.length;
			var to = { ArrowRight: i + 1, ArrowDown: i + 1, ArrowLeft: i - 1, ArrowUp: i - 1, Home: 0, End: n - 1 }[ e.key ];
			e.stopPropagation();
			if ( undefined === to ) {
				return;
			}
			e.preventDefault();
			select( ( to + n ) % n, true );
		}, true );

		setMode();
		if ( mq ) {
			if ( mq.addEventListener ) {
				mq.addEventListener( 'change', setMode );
			} else if ( mq.addListener ) {
				mq.addListener( setMode );
			}
		}
	} );
}( document, window ) );
