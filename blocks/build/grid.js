/**
 * DrTalks Videos Grid block — editor UI (no-build vanilla JS).
 * Uses window.wp.* globals; no JSX or compilation required, so this file is
 * its own source.
 *
 * The block is registered and rendered in PHP (DrTalks_Block::register_grid(),
 * drtalks_render_videos_grid()). Here it only gets its settings panel and a
 * live preview drawn by the server.
 */
/* global wp, drtalksGrid */
( function () {
	var el                = wp.element.createElement;
	var Fragment          = wp.element.Fragment;
	var __                = wp.i18n.__;
	var registerBlock     = wp.blocks.registerBlockType;
	var useBlockProps     = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody         = wp.components.PanelBody;
	var RangeControl      = wp.components.RangeControl;
	var SelectControl     = wp.components.SelectControl;
	var ToggleControl     = wp.components.ToggleControl;
	var TextControl       = wp.components.TextControl;
	var Disabled          = wp.components.Disabled;
	// Searchable picker on WordPress 5.8+; a plain select before that.
	var ComboboxControl   = wp.components.ComboboxControl;
	var ServerSideRender  = wp.serverSideRender;

	var data    = window.drtalksGrid || {};
	var experts = data.experts || [];
	var about   = data.about || [];

	function Edit( props ) {
		var a   = props.attributes;
		var set = props.setAttributes;

		var expertOptions = [ { label: __( 'All my videos', 'drtalks-videos' ), value: '' } ].concat(
			experts.map( function ( e ) {
				return { label: e.name, value: e.slug };
			} )
		);

		return el(
			Fragment,
			null,
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Videos grid', 'drtalks-videos' ), initialOpen: true },
					el( TextControl, {
						label: __( 'Heading', 'drtalks-videos' ),
						help: __( 'Optional. Shown above the videos.', 'drtalks-videos' ),
						value: a.heading,
						onChange: function ( v ) { set( { heading: v } ); },
					} ),
					el( RangeControl, {
						label: __( 'How many', 'drtalks-videos' ),
						min: 1,
						max: 24,
						value: a.count,
						onChange: function ( v ) { set( { count: v || 3 } ); },
					} ),
					el( RangeControl, {
						label: __( 'In a row', 'drtalks-videos' ),
						help: __( 'On desktop. Phones show one.', 'drtalks-videos' ),
						min: 1,
						max: 6,
						value: a.columns,
						onChange: function ( v ) { set( { columns: v || 3 } ); },
					} ),
					// With one expert connected there is nothing to choose between.
					experts.length > 1
						? el( SelectControl, {
							label: __( 'Which videos', 'drtalks-videos' ),
							value: a.expert,
							options: expertOptions,
							onChange: function ( v ) { set( { expert: v } ); },
						} )
						: null,
					// Only when the site's videos have health areas, conditions or symptoms.
					about.length
						? el( ComboboxControl || SelectControl, {
							label: __( 'Health area, condition or symptom', 'drtalks-videos' ),
							help: __( 'Optional. Type to find one. Leave empty to show all videos.', 'drtalks-videos' ),
							value: a.about,
							allowReset: true,
							options: ComboboxControl
								? about
								: [ { label: __( 'All', 'drtalks-videos' ), value: '' } ].concat( about ),
							onChange: function ( v ) { set( { about: v || '' } ); },
						} )
						: null,
					el( SelectControl, {
						label: __( 'Order', 'drtalks-videos' ),
						value: a.order,
						options: [
							{ label: __( 'Same as my video page', 'drtalks-videos' ), value: '' },
							{ label: __( 'Newest first', 'drtalks-videos' ), value: 'newest' },
							{ label: __( 'Oldest first', 'drtalks-videos' ), value: 'oldest' },
						],
						onChange: function ( v ) { set( { order: v } ); },
					} ),
					el( ToggleControl, {
						label: __( 'Show an "All videos" link', 'drtalks-videos' ),
						help: data.hasArchive
							? __( 'Goes to your video page.', 'drtalks-videos' )
							: __( 'Your video page is turned off, so the link is hidden. Turn it on in DrTalks Videos, Appearance.', 'drtalks-videos' ),
						checked: a.showLink !== false,
						onChange: function ( v ) { set( { showLink: v } ); },
					} )
				)
			),
			el(
				'div',
				useBlockProps(),
				// Disabled: the cards are links, and a click in the editor should select the block.
				el(
					Disabled,
					null,
					el( ServerSideRender, { block: 'drtalks/videos-grid', attributes: a } )
				)
			)
		);
	}

	registerBlock( 'drtalks/videos-grid', {
		apiVersion:  3,
		title:       __( 'DrTalks Videos Grid', 'drtalks-videos' ),
		category:    'embed',
		description: __( 'Show a few of your DrTalks videos in a grid, like the latest three on a homepage.', 'drtalks-videos' ),
		icon:        'grid-view',
		supports:    { html: false },
		attributes: {
			count:    { type: 'number',  default: 3 },
			columns:  { type: 'number',  default: 3 },
			expert:   { type: 'string',  default: '' },
			order:    { type: 'string',  default: '' },
			showLink: { type: 'boolean', default: true },
			heading:  { type: 'string',  default: '' },
			about:    { type: 'string',  default: '' },
		},
		edit: Edit,
		save: function () { return null; },
	} );
} )();
