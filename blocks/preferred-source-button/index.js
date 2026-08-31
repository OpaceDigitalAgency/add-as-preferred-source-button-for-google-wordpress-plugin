/**
 * Preferred Source Button block — hand-authored ES5, no build step.
 * Uses the wp.* globals only. The editor never loads Google's script;
 * it shows a static visual approximation styled by editor.css.
 *
 * @package Opace\PreferredSourcePopup
 */

( function ( wp ) {
	'use strict';

	if ( ! wp || ! wp.blocks ) {
		return;
	}

	var registerBlockType = wp.blocks.registerBlockType;
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = ( wp.blockEditor || wp.editor ).InspectorControls;
	var useBlockProps = ( wp.blockEditor || wp.editor ).useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;

	var blockData = window.opsrcBlockData || {};
	var globalStyle = blockData.globalStyle || 'google-colours';
	var defaultLabel = blockData.defaultLabel || __( 'Prefer us on Google', 'add-as-preferred-source-button-for-google' );

	/**
	 * Style choices. Google native is only offered when the global style is
	 * google-native, because one page can only run the SDK in one mode.
	 */
	function styleOptions() {
		var options = [
			{ value: '', label: __( 'Inherit from settings', 'add-as-preferred-source-button-for-google' ) },
			{ value: 'google-colours', label: __( 'Google colours', 'add-as-preferred-source-button-for-google' ) },
			{ value: 'neutral', label: __( 'Neutral', 'add-as-preferred-source-button-for-google' ) }
		];
		if ( 'google-native' === globalStyle ) {
			options.push( { value: 'google-native', label: __( 'Google native', 'add-as-preferred-source-button-for-google' ) } );
		}
		return options;
	}

	function effectiveStyle( attributes ) {
		var style = attributes.style || globalStyle;
		if ( 'google-native' === style && 'google-native' !== globalStyle ) {
			style = 'google-colours';
		}
		return style;
	}

	function previewButton( attributes ) {
		var style = effectiveStyle( attributes );
		var label = attributes.label || defaultLabel;

		if ( 'google-native' === style ) {
			return el(
				'div',
				{ className: 'opsrc-editor-preview opsrc-editor-preview--native' },
				el( 'span', { className: 'opsrc-editor-native-placeholder' }, __( "Google's button renders here on your live site.", 'add-as-preferred-source-button-for-google' ) )
			);
		}

		return el(
			'div',
			{ className: 'opsrc-editor-preview' },
			el(
				'span',
				{ className: 'opsrc-editor-btn opsrc-editor-btn--' + style },
				'google-colours' === style
					? el( 'span', { className: 'opsrc-editor-btn__icon', 'aria-hidden': 'true' } )
					: null,
				el( 'span', { className: 'opsrc-editor-btn__label' }, label )
			)
		);
	}

	registerBlockType( 'opsrc/preferred-source-button', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps ? useBlockProps() : {};

			return el(
				wp.element.Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Button settings', 'add-as-preferred-source-button-for-google' ), initialOpen: true },
						el( SelectControl, {
							label: __( 'Style', 'add-as-preferred-source-button-for-google' ),
							value: attributes.style,
							options: styleOptions(),
							onChange: function ( value ) {
								setAttributes( { style: value } );
							},
							help: __( "Clicks open Google's popup. If Google's script can't load, the reader gets a direct link instead.", 'add-as-preferred-source-button-for-google' )
						} ),
						el( TextControl, {
							label: __( 'Label (leave blank to inherit)', 'add-as-preferred-source-button-for-google' ),
							value: attributes.label,
							maxLength: 40,
							onChange: function ( value ) {
								setAttributes( { label: value } );
							}
						} ),
						el( SelectControl, {
							label: __( 'Theme', 'add-as-preferred-source-button-for-google' ),
							value: attributes.theme,
							options: [
								{ value: '', label: __( 'Inherit', 'add-as-preferred-source-button-for-google' ) },
								{ value: 'light', label: __( 'Light', 'add-as-preferred-source-button-for-google' ) },
								{ value: 'dark', label: __( 'Dark', 'add-as-preferred-source-button-for-google' ) },
								{ value: 'auto', label: __( 'Auto', 'add-as-preferred-source-button-for-google' ) }
							],
							onChange: function ( value ) {
								setAttributes( { theme: value } );
							}
						} )
					)
				),
				el( 'div', blockProps, previewButton( attributes ) )
			);
		},

		save: function () {
			// Dynamic block: rendered server-side by Renderer::render_button().
			return null;
		}
	} );
} )( window.wp );
