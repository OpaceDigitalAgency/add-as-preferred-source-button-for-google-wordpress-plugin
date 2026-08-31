/**
 * Add as Preferred Source Button for Google — admin behaviour.
 * Analytics dashboard (fetch + hand-rolled SVG chart), design-tab live
 * preview, trigger-field toggling and notice dismissal. Vanilla ES5.
 *
 * @package Opace\PreferredSourcePopup
 */

( function () {
	'use strict';

	var admin = window.opsrcAdmin || {};

	/**
	 * Build a REST endpoint when WordPress is using pretty or index permalinks.
	 *
	 * @param {string} path  Endpoint path, including the leading slash.
	 * @param {string} query Optional query string without the leading question mark.
	 * @return {string} Endpoint URL.
	 */
	function apiUrl( path, query ) {
		var base = admin.restUrl || '';
		var routeMarker = 'rest_route=';
		var routeIndex = base.indexOf( routeMarker );

		if ( -1 !== routeIndex ) {
			var routeEnd = base.indexOf( '&', routeIndex );
			if ( -1 === routeEnd ) {
				routeEnd = base.length;
			}
			base = base.slice( 0, routeEnd ) + path + base.slice( routeEnd );
			return query ? base + ( -1 === base.indexOf( '?' ) ? '?' : '&' ) + query : base;
		}

		return base.replace( /\/?$/, '' ) + path + ( query ? '?' + query : '' );
	}
	var SVG_NS = 'http://www.w3.org/2000/svg';

	/* ------------------------------------------------------------------ *
	 * Notice dismissal.
	 * ------------------------------------------------------------------ */

	function dismissNotice( key ) {
		if ( ! window.fetch || ! admin.restUrl ) {
			return;
		}
		window.fetch( apiUrl( '/dismiss-notice' ), {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': admin.nonce
			},
			body: JSON.stringify( { key: key } )
		} ).catch( function () {} );
	}

	function bindNotices() {
		var notices = document.querySelectorAll( '.opsrc-notice' );
		Array.prototype.forEach.call( notices, function ( notice ) {
			var key = notice.getAttribute( 'data-opsrc-notice' );
			notice.addEventListener( 'click', function ( e ) {
				var target = e.target;
				if ( target.classList.contains( 'notice-dismiss' ) || target.hasAttribute( 'data-opsrc-dismiss' ) ) {
					dismissNotice( key );
					if ( target.hasAttribute( 'data-opsrc-dismiss' ) ) {
						notice.parentNode.removeChild( notice );
					}
				}
			} );
		} );
	}

	/* ------------------------------------------------------------------ *
	 * Design tab live preview.
	 * ------------------------------------------------------------------ */

	function renderPreview() {
		var stage = document.getElementById( 'opsrc-preview-stage' );
		if ( ! stage ) {
			return;
		}

		var styleInput = document.querySelector( '.opsrc-style-radio:checked' );
		var style = styleInput ? styleInput.value : ( stage.getAttribute( 'data-style' ) || 'google-colours' );
		var labelInput = document.getElementById( 'opsrc-button-label' );
		var label = ( labelInput && labelInput.value ) ? labelInput.value : ( stage.getAttribute( 'data-label' ) || 'Prefer us on Google' );
		var gradientInput = document.querySelector( 'input[name$="[gradient_border]"]' );
		var gradient = gradientInput ? gradientInput.checked : Boolean( stage.getAttribute( 'data-gradient' ) );

		while ( stage.firstChild ) {
			stage.removeChild( stage.firstChild );
		}

		if ( 'google-native' === style ) {
			var placeholder = document.createElement( 'span' );
			placeholder.className = 'opsrc-preview-native';
			placeholder.textContent = stage.getAttribute( 'data-native-text' ) || 'Rendered by Google on your live site';
			stage.appendChild( placeholder );
			return;
		}

		var btn = document.createElement( 'span' );
		btn.className = 'opsrc-preview-btn opsrc-preview-btn--' + style;

		if ( 'google-colours' === style ) {
			var icon = document.createElement( 'span' );
			icon.className = 'opsrc-preview-btn__icon';
			btn.appendChild( icon );
		}

		var text = document.createElement( 'span' );
		text.textContent = label;
		btn.appendChild( text );

		if ( gradient && 'google-colours' === style ) {
			var wrap = document.createElement( 'span' );
			wrap.className = 'opsrc-preview-gradient';
			wrap.appendChild( btn );
			stage.appendChild( wrap );
		} else {
			stage.appendChild( btn );
		}
	}

	function bindPreview() {
		var inputs = document.querySelectorAll( '.opsrc-style-radio, .opsrc-preview-input' );
		if ( ! inputs.length ) {
			return;
		}
		Array.prototype.forEach.call( inputs, function ( input ) {
			input.addEventListener( 'change', renderPreview );
			input.addEventListener( 'input', renderPreview );
		} );
		renderPreview();
	}

	/* ------------------------------------------------------------------ *
	 * Trigger tab: show only the relevant numeric row.
	 * ------------------------------------------------------------------ */

	function toggleTriggerRows() {
		var checked = document.querySelector( '.opsrc-trigger-radio:checked' );
		if ( ! checked ) {
			return;
		}
		var scrollRow = document.querySelector( '.opsrc-row-scroll' );
		var timeRow = document.querySelector( '.opsrc-row-time' );
		if ( scrollRow ) {
			scrollRow.style.display = ( 'scroll' === checked.value ) ? '' : 'none';
		}
		if ( timeRow ) {
			timeRow.style.display = ( 'time' === checked.value ) ? '' : 'none';
		}
	}

	function bindTriggerRows() {
		var radios = document.querySelectorAll( '.opsrc-trigger-radio' );
		Array.prototype.forEach.call( radios, function ( radio ) {
			radio.addEventListener( 'change', toggleTriggerRows );
		} );
		toggleTriggerRows();
	}

	/* ------------------------------------------------------------------ *
	 * Analytics dashboard.
	 * ------------------------------------------------------------------ */

	function drawChart( container, daily ) {
		while ( container.firstChild ) {
			container.removeChild( container.firstChild );
		}

		var width = 640;
		var height = 220;
		var pad = 24;

		var max = 1;
		daily.forEach( function ( day ) {
			max = Math.max( max, day.impressions, day.clicks );
		} );

		function points( key ) {
			var step = ( width - 2 * pad ) / Math.max( 1, daily.length - 1 );
			return daily.map( function ( day, i ) {
				var x = pad + i * step;
				var y = height - pad - ( day[ key ] / max ) * ( height - 2 * pad );
				return x.toFixed( 1 ) + ',' + y.toFixed( 1 );
			} ).join( ' ' );
		}

		var svg = document.createElementNS( SVG_NS, 'svg' );
		svg.setAttribute( 'viewBox', '0 0 ' + width + ' ' + height );
		svg.setAttribute( 'preserveAspectRatio', 'none' );
		svg.setAttribute( 'class', 'opsrc-chart__svg' );

		var axis = document.createElementNS( SVG_NS, 'line' );
		axis.setAttribute( 'x1', pad );
		axis.setAttribute( 'y1', height - pad );
		axis.setAttribute( 'x2', width - pad );
		axis.setAttribute( 'y2', height - pad );
		axis.setAttribute( 'class', 'opsrc-chart__axis' );
		svg.appendChild( axis );

		var impressions = document.createElementNS( SVG_NS, 'polyline' );
		impressions.setAttribute( 'points', points( 'impressions' ) );
		impressions.setAttribute( 'class', 'opsrc-chart__line opsrc-chart__line--impressions' );
		impressions.setAttribute( 'fill', 'none' );
		svg.appendChild( impressions );

		var clicks = document.createElementNS( SVG_NS, 'polyline' );
		clicks.setAttribute( 'points', points( 'clicks' ) );
		clicks.setAttribute( 'class', 'opsrc-chart__line opsrc-chart__line--clicks' );
		clicks.setAttribute( 'fill', 'none' );
		svg.appendChild( clicks );

		container.appendChild( svg );
	}

	function placementLabel( key ) {
		var labels = ( admin.i18n && admin.i18n.placements ) || {};
		return labels[ key ] || key;
	}

	function renderPlacements( data ) {
		var table = document.getElementById( 'opsrc-placement-table' );
		var rowsEl = document.getElementById( 'opsrc-placement-rows' );
		var winnerEl = document.getElementById( 'opsrc-winner' );
		if ( ! table || ! rowsEl || ! data.placements ) {
			return;
		}

		while ( rowsEl.firstChild ) {
			rowsEl.removeChild( rowsEl.firstChild );
		}

		var any = false;
		Object.keys( data.placements ).forEach( function ( key ) {
			var entry = data.placements[ key ];
			if ( ! entry || ( ! entry.impressions && ! entry.clicks ) ) {
				return;
			}
			any = true;

			var tr = document.createElement( 'tr' );
			if ( data.winner && key === data.winner ) {
				tr.className = 'opsrc-placement-row--winner';
			}

			[ placementLabel( key ), String( entry.impressions ), String( entry.clicks ), entry.ctr + '%' ].forEach( function ( text, i ) {
				var td = document.createElement( 'td' );
				td.textContent = text;
				if ( 0 === i && data.winner && key === data.winner ) {
					var mark = document.createElement( 'strong' );
					mark.textContent = text;
					td.textContent = '';
					td.appendChild( mark );
				}
				tr.appendChild( td );
			} );

			rowsEl.appendChild( tr );
		} );

		if ( any ) {
			table.removeAttribute( 'hidden' );
		} else {
			table.setAttribute( 'hidden', 'hidden' );
		}

		if ( winnerEl ) {
			var i18n = admin.i18n || {};
			winnerEl.removeAttribute( 'hidden' );
			winnerEl.textContent = data.winner
				? ( i18n.winnerPrefix || 'Current winner:' ) + ' ' + placementLabel( data.winner )
				: ( i18n.winnerPending || '' );
		}
	}

	function loadStats( days ) {
		var app = document.getElementById( 'opsrc-analytics-app' );
		if ( ! app || ! window.fetch || ! admin.restUrl ) {
			return;
		}

		window.fetch( apiUrl( '/stats', 'days=' + days ), {
			headers: { 'X-WP-Nonce': admin.nonce }
		} ).then( function ( response ) {
			return response.json();
		} ).then( function ( data ) {
			if ( ! data || 'undefined' === typeof data.impressions ) {
				return;
			}

			document.getElementById( 'opsrc-tile-impressions' ).textContent = String( data.impressions );
			document.getElementById( 'opsrc-tile-clicks' ).textContent = String( data.clicks );
			document.getElementById( 'opsrc-tile-ctr' ).textContent = data.ctr + '%';

			var empty = document.getElementById( 'opsrc-analytics-empty' );
			var hasData = data.impressions > 0 || data.clicks > 0;
			if ( empty ) {
				if ( hasData ) {
					empty.setAttribute( 'hidden', 'hidden' );
				} else {
					empty.removeAttribute( 'hidden' );
				}
			}

			var chart = document.getElementById( 'opsrc-chart' );
			if ( chart && data.daily ) {
				drawChart( chart, data.daily );
			}

			renderPlacements( data );
		} ).catch( function () {} );
	}

	function bindPeriodToggle() {
		var buttons = document.querySelectorAll( '.opsrc-period' );
		Array.prototype.forEach.call( buttons, function ( button ) {
			button.addEventListener( 'click', function () {
				Array.prototype.forEach.call( buttons, function ( other ) {
					other.classList.remove( 'button-primary' );
					other.setAttribute( 'aria-pressed', 'false' );
				} );
				button.classList.add( 'button-primary' );
				button.setAttribute( 'aria-pressed', 'true' );
				loadStats( button.getAttribute( 'data-days' ) );
			} );
		} );
	}

	function init() {
		bindNotices();
		bindPreview();
		bindTriggerRows();
		if ( document.getElementById( 'opsrc-analytics-app' ) ) {
			bindPeriodToggle();
			loadStats( 30 );
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
