/**
 * "FAQ" block (akd/faq): optional heading typed on the canvas + a list of "FAQ question" blocks
 * (InnerBlocks). Questions are added with the + button and removed, duplicated or moved with the
 * standard block toolbar. Front markup (PHP): h2 + div.akd-qa > details.
 * Plain JavaScript, no build step.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;

	var TEMPLATE = [
		[ 'akd/faq-item', { open: true } ],
		[ 'akd/faq-item', {} ],
	];

	function Edit( props ) {
		var a = props.attributes;
		var blockProps = be.useBlockProps( { className: 'akd-faq' } );
		var innerProps = be.useInnerBlocksProps(
			{ className: 'akd-qa' },
			{
				allowedBlocks: [ 'akd/faq-item' ],
				template: TEMPLATE,
				orientation: 'vertical',
				renderAppender: be.InnerBlocks.ButtonBlockAppender,
			}
		);

		return el(
			'div',
			blockProps,
			el( be.RichText, {
				tagName: 'h2',
				value: a.title,
				allowedFormats: [],
				placeholder: __( 'FAQ heading (optional, hidden when empty)', 'akd' ),
				onChange: function ( v ) {
					props.setAttributes( { title: v } );
				},
			} ),
			el( 'div', innerProps )
		);
	}

	wp.blocks.registerBlockType( 'akd/faq', {
		edit: Edit,
		save: function () {
			return el( be.InnerBlocks.Content );
		},
	} );
} )( window.wp );
