/**
 * The block "Jobiba Careers" in the editor. Plain JavaScript, no build step:
 * the list itself is drawn by this site's server (the same code as the public
 * page), so the editor shows what visitors will see.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var RangeControl = wp.components.RangeControl;
	var ToggleControl = wp.components.ToggleControl;
	var SelectControl = wp.components.SelectControl;
	var Disabled = wp.components.Disabled;
	var ServerSideRender = wp.serverSideRender;
	var TEMPLATES = [ 'board', 'cards', 'places', 'spotlight', 'classic' ];

	wp.blocks.registerBlockType( 'jobiba/careers', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var set = props.setAttributes;
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'List of jobs', 'jobiba-careers' ), initialOpen: true },
						el( SelectControl, {
							label: __( 'Template', 'jobiba-careers' ),
							help: __( 'The colour and the corners are set in the Jobiba Careers settings.', 'jobiba-careers' ),
							value: TEMPLATES.indexOf( attributes.layout ) === -1 ? '' : attributes.layout,
							options: [
								{ label: __( 'As in the settings', 'jobiba-careers' ), value: '' },
								{ label: __( 'Board', 'jobiba-careers' ), value: 'board' },
								{ label: __( 'Cards', 'jobiba-careers' ), value: 'cards' },
								{ label: __( 'By place', 'jobiba-careers' ), value: 'places' },
								{ label: __( 'Spotlight', 'jobiba-careers' ), value: 'spotlight' },
								{ label: __( 'Classic list', 'jobiba-careers' ), value: 'classic' }
							],
							onChange: function ( value ) {
								set( { layout: TEMPLATES.indexOf( value ) === -1 ? '' : value } );
							},
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true
						} ),
						el( RangeControl, {
							label: __( 'How many jobs to list', 'jobiba-careers' ),
							help: __( '0 lists every open job (up to 100, newest first).', 'jobiba-careers' ),
							min: 0,
							max: 100,
							value: attributes.limit || 0,
							onChange: function ( value ) {
								set( { limit: value || 0 } );
							},
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true
						} ),
						el( ToggleControl, {
							label: __( 'Search box and filters', 'jobiba-careers' ),
							help: __( 'Shown when the list is long enough to need them: from 4 or 5 jobs in a template, from 8 in the Classic list.', 'jobiba-careers' ),
							checked: attributes.search !== false,
							onChange: function ( value ) {
								set( { search: !! value } );
							},
							__nextHasNoMarginBottom: true
						} ),
						el( SelectControl, {
							label: __( 'A job title opens', 'jobiba-careers' ),
							value: attributes.details === 'jobiba' ? 'jobiba' : 'site',
							options: [
								{ label: __( 'the job on this site', 'jobiba-careers' ), value: 'site' },
								{ label: __( 'the job on Jobiba', 'jobiba-careers' ), value: 'jobiba' }
							],
							onChange: function ( value ) {
								set( { details: value === 'jobiba' ? 'jobiba' : 'site' } );
							},
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true
						} )
					)
				),
				el( Disabled, null, el( ServerSideRender, { block: 'jobiba/careers', attributes: attributes } ) )
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp );
