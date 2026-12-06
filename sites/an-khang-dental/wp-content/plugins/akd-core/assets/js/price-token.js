/**
 * An Khang Dental – inline format "Service price" for the block editor (akd-core, includes/price-tokens.php).
 *
 * Toolbar button "Insert service price" (money icon) in paragraphs, headings, list items, table cells…: inserts
 * the starting price of a service, or one of its "Other prices", as a token. The editor shows the price itself on
 * a light background (never a code); the token cannot be typed into and is deleted like one character. Click it
 * to see which service it follows and open that service. The front end always prints the current price.
 * No build step: plain wp.* globals.
 *
 * @package Akd_Core
 */
( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.richText || ! wp.blockEditor || ! wp.components || ! wp.element ) {
		return;
	}
	const el = wp.element.createElement;
	const { Fragment } = wp.element;
	const { __, sprintf } = wp.i18n;
	const { BlockControls } = wp.blockEditor;
	const { ToolbarGroup, ToolbarDropdownMenu, Popover } = wp.components;
	const NAME = 'akd/price-token';
	const prices = window.akdPriceTokens || [];

	const settings = {
		title: __( 'Service price', 'akd' ),
		tagName: 'span',
		className: 'akd-token',
		attributes: { service: 'data-akd-service', item: 'data-akd-item' },
		contentEditable: false,
	};

	/**
	 * Text as HTML.
	 *
	 * @param {string} text Text.
	 * @return {string} Escaped HTML.
	 */
	function escapeHtml( text ) {
		return String( text ).replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' ).replace( /"/g, '&quot;' );
	}

	/**
	 * Price entry of a token.
	 *
	 * @param {Object} attrs Format attributes ({ service } or { item }).
	 * @return {Object|null} Entry.
	 */
	function find( attrs ) {
		if ( ! attrs ) {
			return null;
		}
		const type = attrs.item ? 'item' : 'service';
		const key = attrs.item || attrs.service;
		for ( let i = 0; i < prices.length; i++ ) {
			if ( prices[ i ].type === type && prices[ i ].key === key ) {
				return prices[ i ];
			}
		}
		return null;
	}

	/**
	 * Popover shown while a token is selected.
	 *
	 * @param {Object} props Format edit props.
	 * @return {Element} Popover.
	 */
	function Info( props ) {
		const anchor = wp.richText.useAnchor
			? wp.richText.useAnchor( { editableContentElement: props.contentRef && props.contentRef.current, settings } )
			: undefined;
		const entry = find( props.activeObjectAttributes );
		return el(
			Popover,
			{ anchor, placement: 'bottom', focusOnMount: false, className: 'akd-token-popover' },
			el(
				'div',
				{ style: { padding: '12px', width: '280px' } },
				el(
					'p',
					{ style: { margin: '0 0 6px' } },
					el( 'strong', null, entry ? entry.label : __( 'Service price', 'akd' ) ),
					entry ? ': ' + entry.value : ' – ' + __( 'this price no longer exists and is not shown on the site', 'akd' )
				),
				el( 'p', { style: { margin: '0 0 6px' } }, __( 'Updates automatically from the service price. To remove it, press Backspace or Delete next to it.', 'akd' ) ),
				entry && entry.url ? el( 'a', { href: entry.url, target: '_blank', rel: 'noopener noreferrer' }, __( 'Edit this service', 'akd' ) ) : null
			)
		);
	}

	/**
	 * Menu entries, one group per service (starting price, then its other prices).
	 *
	 * @param {Object} props Format edit props.
	 * @return {Array} Control groups.
	 */
	function controls( props ) {
		const groups = [];
		prices.forEach( function ( entry ) {
			if ( 'service' === entry.type || ! groups.length ) {
				groups.push( [] );
			}
			groups[ groups.length - 1 ].push( {
				title: sprintf(
					/* translators: 1: name of the price, 2: current price. */
					__( '%1$s: %2$s', 'akd' ),
					entry.label,
					entry.value || __( 'not set', 'akd' )
				),
				isDisabled: ! entry.value,
				onClick() {
					const attributes = {};
					attributes[ entry.type ] = entry.key;
					props.onChange(
						wp.richText.insertObject( props.value, {
							type: NAME,
							attributes,
							innerHTML: escapeHtml( entry.value ),
						} )
					);
				},
			} );
		} );
		return groups;
	}

	/**
	 * Toolbar button + popover.
	 *
	 * @param {Object} props Format edit props.
	 * @return {Element} UI.
	 */
	function Edit( props ) {
		return el(
			Fragment,
			null,
			el(
				BlockControls,
				{ group: 'other' },
				el(
					ToolbarGroup,
					null,
					el( ToolbarDropdownMenu, {
						icon: 'money-alt',
						label: __( 'Insert service price', 'akd' ),
						controls: controls( props ),
					} )
				)
			),
			props.isObjectActive ? el( Info, props ) : null
		);
	}

	wp.richText.registerFormatType( NAME, Object.assign( {}, settings, { edit: Edit } ) );
} )( window.wp );
