/* An Khang Dental motion (T15), no library: reveal, back to top, parallax, action bar while typing.
   Reduced motion: no reveal/parallax, instant scroll. The hero (LCP) never has .akd-reveal. */
( function ( d, w ) {
	'use strict';
	var html = d.documentElement;
	var mq = function ( q ) {
		return w.matchMedia && w.matchMedia( q ).matches;
	};
	var calm = mq( '(prefers-reduced-motion: reduce)' );

	// Reveal: on-screen items show at once; the rest fade up, 60 ms apart among siblings.
	var items = d.querySelectorAll( '.akd-reveal' );
	if ( ! calm && 'IntersectionObserver' in w && items.length ) {
		var io = new IntersectionObserver( function ( list ) {
			list.forEach( function ( e ) {
				if ( e.isIntersecting ) {
					e.target.classList.add( 'is-in' );
					io.unobserve( e.target );
				}
			} );
		}, { rootMargin: '0px 0px -8% 0px' } );
		items.forEach( function ( el ) {
			var r = el.getBoundingClientRect();
			if ( r.top < w.innerHeight && r.bottom > 0 ) {
				return el.classList.add( 'is-in' );
			}
			var i = Array.prototype.indexOf.call( el.parentNode.children, el ) % 4;
			el.style.setProperty( '--akd-delay', i * 60 + 'ms' );
			io.observe( el );
		} );
		html.classList.add( 'akd-js' );
	}

	// Back to top: after 600 px; focus returns to #main.
	var top = d.querySelector( '.akd-to-top' );
	var shown = false;
	if ( top ) {
		top.hidden = false;
		top.addEventListener( 'click', function () {
			w.scrollTo( { top: 0, behavior: calm ? 'auto' : 'smooth' } );
			var main = d.getElementById( 'main' );
			if ( main ) {
				main.focus( { preventScroll: true } );
			}
		} );
	}

	// Parallax (desktop, mouse): the photo layer moves up to 12 % of the band height.
	var layers = calm || ! mq( '(min-width: 1024px) and (pointer: fine)' ) ? [] : d.querySelectorAll( '.akd-parallax__bg' );
	var ticking = false;
	function frame() {
		ticking = false;
		var y = w.scrollY;
		var h = w.innerHeight;
		if ( top && ( y > 600 ) !== shown ) {
			shown = y > 600;
			top.classList.toggle( 'is-visible', shown );
		}
		layers.forEach( function ( bg ) {
			var r = bg.closest( '.akd-parallax' ).getBoundingClientRect();
			if ( r.bottom > 0 && r.top < h ) {
				var p = Math.max( -1, Math.min( 1, ( r.top + r.height / 2 - h / 2 ) / ( h / 2 + r.height / 2 ) ) );
				bg.style.transform = 'translate3d(0,' + ( -p * r.height * 0.12 ).toFixed( 1 ) + 'px,0)';
			}
		} );
	}
	function onScroll() {
		if ( ! ticking ) {
			ticking = true;
			w.requestAnimationFrame( frame );
		}
	}
	w.addEventListener( 'scroll', onScroll, { passive: true } );
	w.addEventListener( 'resize', onScroll, { passive: true } );
	frame();

	// Hide the mobile action bar while a text field has focus (on-screen keyboard).
	d.addEventListener( 'focusin', function ( e ) {
		var t = e.target;
		html.classList.toggle( 'akd-typing', /^(INPUT|TEXTAREA|SELECT)$/.test( t.tagName ) && ! /^(checkbox|radio|submit|button)$/.test( t.type ) );
	} );
	d.addEventListener( 'focusout', function () {
		html.classList.remove( 'akd-typing' );
	} );
}( document, window ) );
