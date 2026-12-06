/**
 * "FAQ question" block (akd/faq-item), child of "FAQ": question and answer typed on the canvas.
 * Same DOM as the front (details > summary > h3 + chevron, div.akd-qa__answer > p). In the editor
 * the item always stays open so the answer can be edited; "Open when the page loads" is a sidebar
 * option for the live page. Plain JavaScript, no build step.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var data = window.akdBlocks || { icons: {} };

	function Edit( props ) {
		var a = props.attributes;
		var set = props.setAttributes;

		return [
			el(
				be.InspectorControls,
				{ key: 'inspector' },
				el(
					c.PanelBody,
					{ title: __( 'Question settings', 'akd' ) },
					el( c.ToggleControl, {
						label: __( 'Open when the page loads', 'akd' ),
						checked: !! a.open,
						onChange: function ( v ) {
							set( { open: v } );
						},
					} )
				)
			),
			el(
				'details',
				Object.assign( { key: 'item', open: true }, be.useBlockProps() ),
				el(
					'summary',
					{
						onClick: function ( e ) {
							// Typing in the question must not fold the item.
							e.preventDefault();
						},
						onKeyUp: function ( e ) {
							if ( ' ' === e.key || 'Enter' === e.key ) {
								e.preventDefault();
							}
						},
					},
					el( be.RichText, {
						tagName: 'h3',
						value: a.question,
						allowedFormats: [ 'core/italic' ],
						placeholder: __( 'Question', 'akd' ),
						onChange: function ( v ) {
							set( { question: v } );
						},
					} ),
					el( 'span', {
						style: { display: 'contents' },
						dangerouslySetInnerHTML: { __html: data.icons[ 'chevron-down' ] || '' },
					} )
				),
				el(
					'div',
					{ className: 'akd-qa__answer' },
					el( be.RichText, {
						tagName: 'p',
						value: a.answer,
						allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
						placeholder: __( 'Answer', 'akd' ),
						onChange: function ( v ) {
							set( { answer: v } );
						},
					} )
				)
			),
		];
	}

	wp.blocks.registerBlockType( 'akd/faq-item', {
		edit: Edit,
		save: function () {
			return null;
		},
	} );
} )( window.wp );
