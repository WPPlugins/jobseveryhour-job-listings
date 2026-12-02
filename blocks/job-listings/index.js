/**
 * Job Listings block: editor side. Plain ES5 on the wp.* globals, so there is no build step.
 * The list itself is rendered on the server (render.php) and shown here with ServerSideRender.
 */
( function ( blocks, element, blockEditor, components, i18n, ServerSideRender ) {
	'use strict';

	var el = element.createElement;
	var useState = element.useState;
	var useEffect = element.useEffect;
	var __ = i18n.__;
	var InspectorControls = blockEditor.InspectorControls;
	var useBlockProps = blockEditor.useBlockProps;
	var PanelBody = components.PanelBody;
	var TextControl = components.TextControl;
	var ToggleControl = components.ToggleControl;
	var SelectControl = components.SelectControl;
	var RangeControl = components.RangeControl;
	var Disabled = components.Disabled;

	var CATEGORIES = [
		[ '', __( 'Any category', 'jobseveryhour-job-listings' ) ],
		[ 'healthcare', __( 'Healthcare', 'jobseveryhour-job-listings' ) ],
		[ 'engineering', __( 'Engineering', 'jobseveryhour-job-listings' ) ],
		[ 'manufacturing', __( 'Manufacturing & Trades', 'jobseveryhour-job-listings' ) ],
		[ 'sales-bd', __( 'Sales & Business Development', 'jobseveryhour-job-listings' ) ],
		[ 'retail', __( 'Retail & Hospitality', 'jobseveryhour-job-listings' ) ],
		[ 'operations', __( 'Operations', 'jobseveryhour-job-listings' ) ],
		[ 'finance', __( 'Finance', 'jobseveryhour-job-listings' ) ],
		[ 'supply-chain', __( 'Supply Chain & Logistics', 'jobseveryhour-job-listings' ) ],
		[ 'data-research', __( 'Data & Research', 'jobseveryhour-job-listings' ) ],
		[ 'education', __( 'Education & Training', 'jobseveryhour-job-listings' ) ],
		[ 'marketing', __( 'Marketing & Community', 'jobseveryhour-job-listings' ) ],
		[ 'support', __( 'Customer Service & Support', 'jobseveryhour-job-listings' ) ],
		[ 'compliance-legal', __( 'Compliance & Legal', 'jobseveryhour-job-listings' ) ],
		[ 'security', __( 'Security', 'jobseveryhour-job-listings' ) ],
		[ 'people', __( 'HR & Recruiting', 'jobseveryhour-job-listings' ) ],
		[ 'consulting', __( 'Consulting', 'jobseveryhour-job-listings' ) ],
		[ 'design', __( 'Design', 'jobseveryhour-job-listings' ) ],
		[ 'product', __( 'Product', 'jobseveryhour-job-listings' ) ],
		[ 'other', __( 'Other', 'jobseveryhour-job-listings' ) ]
	].map( function ( c ) {
		return { value: c[ 0 ], label: c[ 1 ] };
	} );

	/**
	 * A text field that saves its value when the field is left or Enter is pressed, so the preview
	 * (and the request behind it) is not repeated for every letter typed.
	 */
	function LazyText( props ) {
		var state = useState( props.value || '' );
		var draft = state[ 0 ];
		var setDraft = state[ 1 ];
		useEffect(
			function () {
				setDraft( props.value || '' );
			},
			[ props.value ]
		);
		function commit() {
			if ( draft !== props.value ) {
				props.onChange( draft.trim() );
			}
		}
		return el( TextControl, {
			__nextHasNoMarginBottom: true,
			__next40pxDefaultSize: true,
			label: props.label,
			help: props.help,
			placeholder: props.placeholder,
			value: draft,
			onChange: setDraft,
			onBlur: commit,
			onKeyDown: function ( event ) {
				if ( 'Enter' === event.key ) {
					commit();
				}
			}
		} );
	}

	function field( child ) {
		return el( 'div', { style: { marginBottom: '16px' } }, child );
	}

	blocks.registerBlockType( 'jobseveryhour/job-listings', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var blockProps = useBlockProps();

			var what = el(
				PanelBody,
				{ title: __( 'Which jobs', 'jobseveryhour-job-listings' ), initialOpen: true },
				field(
					el( LazyText, {
						label: __( 'Keywords', 'jobseveryhour-job-listings' ),
						help: __( 'Job title, skill or company, e.g. nurse, python, teacher. Leave empty for the newest jobs (or the defaults from Settings → Job Listings).', 'jobseveryhour-job-listings' ),
						value: a.query,
						onChange: function ( v ) {
							set( { query: v } );
						}
					} )
				),
				field(
					el( LazyText, {
						label: __( 'Location', 'jobseveryhour-job-listings' ),
						help: __( 'City, state or country, e.g. Austin, TX or Texas. Type "remote" for remote jobs.', 'jobseveryhour-job-listings' ),
						value: a.location,
						onChange: function ( v ) {
							set( { location: v } );
						}
					} )
				),
				field(
					el( ToggleControl, {
						__nextHasNoMarginBottom: true,
						label: __( 'Remote jobs only', 'jobseveryhour-job-listings' ),
						checked: !! a.remote,
						onChange: function ( v ) {
							set( { remote: v } );
						}
					} )
				),
				field(
					el( SelectControl, {
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
						label: __( 'Category (used when there are no keywords)', 'jobseveryhour-job-listings' ),
						value: a.category,
						options: CATEGORIES,
						onChange: function ( v ) {
							set( { category: v } );
						}
					} )
				),
				field(
					el( LazyText, {
						label: __( 'Only one company', 'jobseveryhour-job-listings' ),
						help: __( 'Show every open job of one employer, e.g. Stripe. Leave empty for all employers.', 'jobseveryhour-job-listings' ),
						value: a.company,
						onChange: function ( v ) {
							set( { company: v } );
						}
					} )
				)
			);

			var filters = el(
				PanelBody,
				{ title: __( 'Filters', 'jobseveryhour-job-listings' ), initialOpen: false },
				field(
					el( ToggleControl, {
						__nextHasNoMarginBottom: true,
						label: __( 'Only jobs that list a salary', 'jobseveryhour-job-listings' ),
						checked: !! a.salaryOnly,
						onChange: function ( v ) {
							set( { salaryOnly: v } );
						}
					} )
				),
				field(
					el( ToggleControl, {
						__nextHasNoMarginBottom: true,
						label: __( 'Entry-level (no senior titles)', 'jobseveryhour-job-listings' ),
						checked: !! a.entryLevel,
						onChange: function ( v ) {
							set( { entryLevel: v } );
						}
					} )
				),
				field(
					el( SelectControl, {
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
						label: __( 'Posted', 'jobseveryhour-job-listings' ),
						value: String( a.days ),
						options: [
							{ value: '0', label: __( 'Any time', 'jobseveryhour-job-listings' ) },
							{ value: '1', label: __( 'Last 24 hours', 'jobseveryhour-job-listings' ) },
							{ value: '3', label: __( 'Last 3 days', 'jobseveryhour-job-listings' ) },
							{ value: '7', label: __( 'Last 7 days', 'jobseveryhour-job-listings' ) },
							{ value: '14', label: __( 'Last 14 days', 'jobseveryhour-job-listings' ) },
							{ value: '30', label: __( 'Last 30 days', 'jobseveryhour-job-listings' ) }
						],
						onChange: function ( v ) {
							set( { days: parseInt( v, 10 ) || 0 } );
						}
					} )
				),
				field(
					el( SelectControl, {
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
						label: __( 'Order', 'jobseveryhour-job-listings' ),
						value: a.sort,
						options: [
							{ value: 'newest', label: __( 'Newest first', 'jobseveryhour-job-listings' ) },
							{ value: 'relevance', label: __( 'Best match first', 'jobseveryhour-job-listings' ) }
						],
						onChange: function ( v ) {
							set( { sort: v } );
						}
					} )
				)
			);

			var look = el(
				PanelBody,
				{ title: __( 'Layout', 'jobseveryhour-job-listings' ), initialOpen: true },
				field(
					el( SelectControl, {
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
						label: __( 'Layout', 'jobseveryhour-job-listings' ),
						value: a.layout,
						options: [
							{ value: 'list', label: __( 'List', 'jobseveryhour-job-listings' ) },
							{ value: 'cards', label: __( 'Cards (grid)', 'jobseveryhour-job-listings' ) },
							{ value: 'table', label: __( 'Table', 'jobseveryhour-job-listings' ) },
							{ value: 'compact', label: __( 'Compact (sidebars)', 'jobseveryhour-job-listings' ) }
						],
						onChange: function ( v ) {
							set( { layout: v } );
						}
					} )
				),
				'cards' === a.layout
					? field(
							el( RangeControl, {
								__nextHasNoMarginBottom: true,
								__next40pxDefaultSize: true,
								label: __( 'Columns', 'jobseveryhour-job-listings' ),
								value: a.columns,
								min: 1,
								max: 3,
								onChange: function ( v ) {
									set( { columns: v || 2 } );
								}
							} )
					  )
					: null,
				field(
					el( RangeControl, {
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
						label: __( 'Number of jobs', 'jobseveryhour-job-listings' ),
						value: a.count,
						min: 1,
						max: 50,
						onChange: function ( v ) {
							set( { count: v || 10 } );
						}
					} )
				),
				field(
					el( ToggleControl, {
						__nextHasNoMarginBottom: true,
						label: __( 'Show a search form', 'jobseveryhour-job-listings' ),
						help: __( 'Visitors search by keyword, place and remote. Answered by your server, no extra scripts.', 'jobseveryhour-job-listings' ),
						checked: !! a.showSearch,
						onChange: function ( v ) {
							set( { showSearch: v } );
						}
					} )
				),
				field(
					el( SelectControl, {
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
						label: __( 'More jobs', 'jobseveryhour-job-listings' ),
						value: a.pagination,
						options: [
							{ value: 'none', label: __( 'None', 'jobseveryhour-job-listings' ) },
							{ value: 'links', label: __( 'Previous / next links', 'jobseveryhour-job-listings' ) },
							{ value: 'loadmore', label: __( '"Load more" button', 'jobseveryhour-job-listings' ) }
						],
						onChange: function ( v ) {
							set( { pagination: v } );
						}
					} )
				),
				field(
					el( ToggleControl, {
						__nextHasNoMarginBottom: true,
						label: __( 'Show the "See all jobs" link', 'jobseveryhour-job-listings' ),
						checked: !! a.seeAll,
						onChange: function ( v ) {
							set( { seeAll: v } );
						}
					} )
				)
			);

			return el(
				element.Fragment,
				null,
				el( InspectorControls, null, what, look, filters ),
				el(
					'div',
					blockProps,
					el(
						Disabled,
						null,
						el( ServerSideRender, {
							block: 'jobseveryhour/job-listings',
							attributes: a,
							skipBlockSupportAttributes: true
						} )
					)
				)
			);
		},
		save: function () {
			return null;
		}
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.i18n,
	window.wp.serverSideRender
);
