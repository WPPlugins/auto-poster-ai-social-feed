( function ( blocks, blockEditor, components, element, i18n ) {
	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType( 'auto-poster-ai-social-feed/feed', {
		edit: function ( props ) {
			return el(
				'div',
				blockEditor.useBlockProps(),
				el(
					components.Placeholder,
					{
						icon: 'format-gallery',
						label: __( 'Auto Poster AI Social Feed', 'auto-poster-ai-social-feed' ),
						instructions: __( 'Paste the widget ID from Widgets in Auto Poster AI. The feed shows on the published page.', 'auto-poster-ai-social-feed' ),
					},
					el( components.TextControl, {
						label: __( 'Widget ID', 'auto-poster-ai-social-feed' ),
						placeholder: 'wgt_...',
						value: props.attributes.widgetId,
						onChange: function ( value ) {
							props.setAttributes( { widgetId: value.replace( /[^A-Za-z0-9_-]/g, '' ) } );
						},
						__nextHasNoMarginBottom: true,
					} )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n );
