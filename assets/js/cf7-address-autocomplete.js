/* global google, CF7GAA */
/**
 * CF7 Google Address Autocomplete — frontend script.
 *
 * Attaches Google Maps Places Autocomplete to every input matching
 * CF7GAA.selector (default: input.cf7gaa-address). Works with any standard
 * CF7 [text] field — no custom form tag required.
 *
 * Usage in a CF7 form:
 *   [text* address class:cf7gaa-address placeholder "Start typing..."]
 *
 * Bootstrap handles both async load orders (common with W3TC / WP Rocket):
 *   A) Our script runs first  → defines window.initCF7GAA → Maps calls it.
 *   B) Maps API runs first    → Maps silently skips undefined initCF7GAA →
 *      our script detects google.maps.places and calls init() directly.
 */
( function () {
	'use strict';

	// ── Address component → Google Places API type map ────────────────────────
	var COMPONENT_TYPES = {
		city:    [ 'locality', 'sublocality_level_1', 'postal_town', 'administrative_area_level_3' ],
		state:   [ 'administrative_area_level_1' ],
		zip:     [ 'postal_code' ],
		country: [ 'country' ],
	};

	// ── Parse place.address_components into a flat { key: value } object ──────
	function parseComponents( addressComponents ) {
		var indexed = {};
		addressComponents.forEach( function ( comp ) {
			comp.types.forEach( function ( type ) {
				indexed[ type ] = comp;
			} );
		} );

		var streetNum = indexed.street_number ? indexed.street_number.long_name : '';
		var route     = indexed.route         ? indexed.route.long_name         : '';
		var result    = { street: [ streetNum, route ].filter( Boolean ).join( ' ' ) };

		Object.keys( COMPONENT_TYPES ).forEach( function ( key ) {
			var types = COMPONENT_TYPES[ key ];
			result[ key ] = '';
			for ( var i = 0; i < types.length; i++ ) {
				if ( indexed[ types[ i ] ] ) {
					result[ key ] = indexed[ types[ i ] ].long_name;
					break;
				}
			}
		} );

		return result;
	}

	// ── Attach Autocomplete to one input ──────────────────────────────────────
	function initWidget( inputEl ) {
		var settings = window.CF7GAA || {};
		var options  = {};

		if ( settings.countries && settings.countries.length ) {
			options.componentRestrictions = { country: settings.countries };
		}
		if ( settings.addressTypes ) {
			options.types = [ settings.addressTypes ];
		}

		var autocomplete = new google.maps.places.Autocomplete( inputEl, options );

		// Prevent Enter from submitting CF7 while the dropdown is open.
		inputEl.addEventListener( 'keydown', function ( e ) {
			var pac = document.querySelector( '.pac-container' );
			if ( e.key === 'Enter' && pac && pac.offsetParent !== null ) {
				e.preventDefault();
			}
		} );

		autocomplete.addListener( 'place_changed', function () {
			var place = autocomplete.getPlace();
			if ( ! place || ! place.address_components ) { return; }

			var parsed     = parseComponents( place.address_components );
			var components = settings.components || {};
			var form       = inputEl.closest( 'form' );

			if ( ! form ) { return; }

			// For each configured component, find the matching field in this
			// form by its name attribute and set its value.
			Object.keys( components ).forEach( function ( component ) {
				var fieldName = components[ component ];
				if ( ! fieldName ) { return; }

				var field = form.querySelector(
					'input[name="' + fieldName + '"], select[name="' + fieldName + '"], textarea[name="' + fieldName + '"]'
				);
				if ( field && parsed[ component ] !== undefined ) {
					field.value = parsed[ component ];
				}
			} );
		} );
	}

	// ── Initialise all matching inputs on the page ────────────────────────────
	function init() {
		var settings = window.CF7GAA || {};
		var selector = settings.selector || 'input.cf7gaa-address';

		document.querySelectorAll( selector ).forEach( function ( input ) {
			if ( ! input.dataset.cf7gaaInit ) {
				input.dataset.cf7gaaInit = '1';
				initWidget( input );
			}
		} );
	}

	// ── Bootstrap ─────────────────────────────────────────────────────────────
	// Path A: our script loaded first — Maps will call this when it's ready.
	window.initCF7GAA = function () {
		init();
	};

	// Path B: Maps loaded before this script — detect and run immediately.
	if ( window.google && window.google.maps && window.google.maps.places ) {
		init();
	}

} )();
