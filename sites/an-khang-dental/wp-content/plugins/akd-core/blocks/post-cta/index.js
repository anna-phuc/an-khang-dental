/**
 * "Booking call-to-action" block (akd/post-cta): edited in place on the canvas.
 * Same DOM and classes as the front (div.akd-cta-card > h2, p, a.akd-btn); the theme CSS is loaded
 * in the editor (add_editor_style), so the box looks like the live page.
 * Attributes, defaults and title come from the server (block.json + Settings, see includes/blocks.php).
 * Plain JavaScript, no build step.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var LinkControl = be.LinkControl || be.__experimentalLinkControl;
	var data = window.akdBlocks || { icons: {} };

	/**
	 * Theme icon (static SVG from the theme, passed by PHP) without a wrapper box.
	 *
	 * @param {string} name Icon name.
	 * @return {Object} Element.
	 */
	function icon( name ) {
		return el( 'span', {
			className: 'akd-block-icon',
			style: { display: 'contents' },
			dangerouslySetInnerHTML: { __html: data.icons[ name ] || '' },
		} );
	}

	/**
	 * Default value of an attribute (block.json, replaced by the Settings value on the server).
	 *
	 * @param {string} key Attribute.
	 * @return {string} Default.
	 */
	function defaultOf( key ) {
		var type = wp.blocks.getBlockType( 'akd/post-cta' );
		return type && type.attributes[ key ] ? type.attributes[ key ].default : '';
	}

	function Edit( props ) {
		var a = props.attributes;
		var set = props.setAttributes;
		var linkState = useState( false );
		var anchorState = useState( null );
		var isLinkOpen = linkState[ 0 ];

		var linkUi = LinkControl
			? el( LinkControl, {
					value: { url: a.url },
					settings: [],
					onChange: function ( v ) {
						set( { url: v && v.url ? v.url : '' } );
					},
					onRemove: function () {
						set( { url: '' } );
					},
			  } )
			: el( be.URLInput, {
					value: a.url,
					label: __( 'Button link', 'akd' ),
					onChange: function ( url ) {
						set( { url: url } );
					},
			  } );

		return [
			el(
				be.BlockControls,
				{ key: 'toolbar', group: 'block' },
				el( c.ToolbarButton, {
					icon: 'admin-links',
					label: __( 'Edit button link', 'akd' ),
					isPressed: isLinkOpen,
					onClick: function () {
						linkState[ 1 ]( ! isLinkOpen );
					},
				} )
			),
			el(
				be.InspectorControls,
				{ key: 'inspector' },
				el(
					c.PanelBody,
					{ title: __( 'Site-wide text', 'akd' ) },
					el(
						'p',
						null,
						__( 'Fields you have not changed follow Settings › An Khang Dental settings › “Articles: call-to-action”, so one change there updates every article. Text typed here applies to this article only.', 'akd' )
					),
					el(
						c.Button,
						{
							variant: 'secondary',
							onClick: function () {
								set( {
									title: defaultOf( 'title' ),
									text: defaultOf( 'text' ),
									button: defaultOf( 'button' ),
									url: defaultOf( 'url' ),
								} );
							},
						},
						__( 'Use the site-wide text', 'akd' )
					)
				)
			),
			el(
				'div',
				Object.assign( { key: 'box' }, be.useBlockProps( { className: 'akd-cta-card' } ) ),
				el( be.RichText, {
					tagName: 'h2',
					value: a.title,
					allowedFormats: [],
					placeholder: __( 'Heading, e.g. Have a question about your own teeth?', 'akd' ),
					onChange: function ( v ) {
						set( { title: v } );
					},
				} ),
				el( be.RichText, {
					tagName: 'p',
					value: a.text,
					allowedFormats: [ 'core/bold', 'core/italic' ],
					placeholder: __( 'Short invitation (optional, hidden when empty)', 'akd' ),
					onChange: function ( v ) {
						set( { text: v } );
					},
				} ),
				el(
					'a',
					{
						className: 'akd-btn',
						ref: anchorState[ 1 ],
						onClick: function ( e ) {
							e.preventDefault();
						},
					},
					icon( 'calendar-check' ),
					el( be.RichText, {
						tagName: 'span',
						value: a.button,
						allowedFormats: [],
						withoutInteractiveFormatting: true,
						placeholder: __( 'Button text', 'akd' ),
						onChange: function ( v ) {
							set( { button: v } );
						},
					} )
				),
				isLinkOpen &&
					el(
						c.Popover,
						{
							anchor: anchorState[ 0 ],
							placement: 'bottom',
							onClose: function () {
								linkState[ 1 ]( false );
							},
						},
						el( 'div', { style: { padding: '8px', minWidth: '320px' } }, linkUi )
					)
			),
		];
	}

	wp.blocks.registerBlockType( 'akd/post-cta', {
		edit: Edit,
		save: function () {
			return null;
		},
	} );
} )( window.wp );
