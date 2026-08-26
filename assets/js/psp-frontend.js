/**
 * Add as Preferred Source Button for Google — front-end behaviour.
 * Vanilla ES5-compatible, no jQuery.
 *
 * Google SDK surface used (the entire documented API):
 *   preferredSource.init({ theme, lang })
 *   preferredSource.addPreferredSource()
 *
 * @package Opace\PreferredSourcePopup
 */

( function () {
	'use strict';

	var settings = window.pspSettings || {};
	var pspSdkReady = false;
	var pspSdkInjected = false;
	var eventQueue = [];
	var flushTimer = null;
	var nonceRetried = false;

	/**
	 * Build a REST endpoint when WordPress is using pretty or index permalinks.
	 *
	 * @param {string} path Endpoint path, including the leading slash.
	 * @return {string} Endpoint URL.
	 */
	function apiUrl( path ) {
		var base = settings.restUrl || '';
		var routeMarker = 'rest_route=';
		var routeIndex = base.indexOf( routeMarker );

		if ( -1 !== routeIndex ) {
			var routeEnd = base.indexOf( '&', routeIndex );
			if ( -1 === routeEnd ) {
				routeEnd = base.length;
			}
			return base.slice( 0, routeEnd ) + path + base.slice( routeEnd );
		}

		return base.replace( /\/?$/, '' ) + path;
	}

	/* ------------------------------------------------------------------ *
	 * Safe localStorage helpers (private-mode safety: never crash).
	 * ------------------------------------------------------------------ */

	function storageGet( key ) {
		try {
			return window.localStorage.getItem( key );
		} catch ( e ) {
			return null;
		}
	}

	function storageSet( key, value ) {
		try {
			window.localStorage.setItem( key, value );
		} catch ( e ) {
			// Behave as if unsuppressed; never crash.
		}
	}

	function isSuppressed( key, days ) {
		var raw = storageGet( key );
		if ( ! raw ) {
			return false;
		}
		var epoch = parseInt( raw, 10 );
		if ( isNaN( epoch ) ) {
			return false;
		}
		return ( Date.now() - epoch ) < ( days * 86400000 );
	}

	function pspSuppress( key ) {
		storageSet( key, String( Date.now() ) );
	}

	/* ------------------------------------------------------------------ *
	 * Theme resolution.
	 * ------------------------------------------------------------------ */

	function pspResolveTheme() {
		var theme = settings.theme || 'auto';
		if ( 'light' === theme || 'dark' === theme ) {
			return theme;
		}
		try {
			return window.matchMedia( '(prefers-color-scheme: dark)' ).matches ? 'dark' : 'light';
		} catch ( e ) {
			return 'light';
		}
	}

	/* ------------------------------------------------------------------ *
	 * SDK queue registration (the documented manual-mode pattern).
	 * ------------------------------------------------------------------ */

	function registerSdkCallback() {
		( self.PREFERRED_SOURCE = self.PREFERRED_SOURCE || [] ).push( function ( preferredSource ) {
			preferredSource.init( { theme: pspResolveTheme(), lang: settings.lang || undefined } );
			pspSdkReady = true;
			window.pspPreferredSource = preferredSource;
		} );
	}

	function injectSdkScript() {
		if ( pspSdkInjected || document.querySelector( 'script[data-psp-sdk]' ) ) {
			pspSdkInjected = true;
			return;
		}
		pspSdkInjected = true;
		var script = document.createElement( 'script' );
		script.async = true;
		script.setAttribute( 'data-psp-sdk', '1' );
		if ( settings.manualMode ) {
			script.setAttribute( 'preferred-sources-control', 'manual' );
		}
		script.src = settings.sdkSrc;
		document.head.appendChild( script );
	}

	/* ------------------------------------------------------------------ *
	 * Analytics: REST batching with stale-nonce recovery, GA4 push.
	 * ------------------------------------------------------------------ */

	function queueEvent( placement, type ) {
		if ( ! settings.analytics ) {
			return;
		}
		eventQueue.push( { placement: placement, type: type } );
		if ( flushTimer ) {
			window.clearTimeout( flushTimer );
		}
		flushTimer = window.setTimeout( flushEvents, 400 );
	}

	function flushEvents() {
		if ( ! eventQueue.length || ! window.fetch ) {
			return;
		}
		var batch = eventQueue.splice( 0, 10 );
		sendBatch( batch );
	}

	function sendBatch( batch ) {
		window.fetch( apiUrl( '/event' ), {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': settings.nonce
			},
			body: JSON.stringify( { events: batch } )
		} ).then( function ( response ) {
			if ( 403 === response.status && ! nonceRetried ) {
				nonceRetried = true;
				window.fetch( apiUrl( '/nonce' ) ).then( function ( r ) {
					return r.json();
				} ).then( function ( data ) {
					if ( data && data.nonce ) {
						settings.nonce = data.nonce;
						sendBatch( batch );
					}
				} ).catch( function () {} );
			}
		} ).catch( function () {} );
	}

	function pushGa4( placement, style, mode ) {
		if ( ! settings.ga4Enabled ) {
			return;
		}
		var payload = {
			event: 'psp_preferred_source_click',
			psp_placement: placement,
			psp_style: style,
			psp_mode: mode
		};
		if ( window.dataLayer && 'function' === typeof window.dataLayer.push ) {
			window.dataLayer.push( payload );
		} else if ( 'function' === typeof window.gtag ) {
			window.gtag( 'event', 'psp_preferred_source_click', {
				placement: placement,
				style: style,
				mode: mode
			} );
		}
	}

	/* ------------------------------------------------------------------ *
	 * Impressions: IntersectionObserver at 0.5, once per slot per view.
	 * ------------------------------------------------------------------ */

	function observeImpressions() {
		if ( ! settings.analytics || ! ( 'IntersectionObserver' in window ) ) {
			return;
		}
		var slots = document.querySelectorAll( '[data-psp-placement]' );
		if ( ! slots.length ) {
			return;
		}
		var seen = [];
		var observer = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( entry ) {
				if ( ! entry.isIntersecting || entry.intersectionRatio < 0.5 ) {
					return;
				}
				var target = entry.target;
				if ( seen.indexOf( target ) !== -1 ) {
					return;
				}
				if ( target.hasAttribute( 'hidden' ) ) {
					return;
				}
				seen.push( target );
				observer.unobserve( target );
				queueEvent( target.getAttribute( 'data-psp-placement' ), 'impression' );
			} );
		}, { threshold: 0.5 } );

		Array.prototype.forEach.call( slots, function ( slot ) {
			observer.observe( slot );
		} );
	}

	/* ------------------------------------------------------------------ *
	 * Deeplink fallback.
	 * ------------------------------------------------------------------ */

	function pspOpenDeeplink( slot ) {
		var win = window.open( settings.deeplink, '_blank', 'noopener' );
		if ( ! win && slot ) {
			var fallback = slot.querySelector( '.psp-fallback' );
			if ( fallback ) {
				fallback.removeAttribute( 'hidden' );
				fallback.focus();
			}
		}
	}

	/* ------------------------------------------------------------------ *
	 * Consent layer (GDPR two-click mode).
	 * ------------------------------------------------------------------ */

	var consentLayer = null;
	var consentTrigger = null;
	var consentDeclinedThisView = false;

	function consentGranted() {
		return 'granted' === storageGet( 'psp_consent' );
	}

	function closeConsentLayer() {
		if ( consentLayer && consentLayer.parentNode ) {
			consentLayer.parentNode.removeChild( consentLayer );
		}
		consentLayer = null;
		if ( consentTrigger && consentTrigger.focus ) {
			consentTrigger.focus();
		}
	}

	function openConsentLayer( trigger, slot ) {
		if ( consentLayer ) {
			return;
		}
		consentTrigger = trigger;

		var i18n = settings.i18n || {};
		var layer = document.createElement( 'div' );
		layer.className = 'psp-consent';
		layer.setAttribute( 'role', 'dialog' );
		layer.setAttribute( 'aria-modal', 'false' );
		layer.setAttribute( 'aria-labelledby', 'psp-consent-heading' );

		var heading = document.createElement( 'h2' );
		heading.id = 'psp-consent-heading';
		heading.className = 'psp-consent__heading';
		heading.textContent = i18n.consentHeading || 'Connect to Google?';

		var body = document.createElement( 'p' );
		body.className = 'psp-consent__body';
		body.textContent = i18n.consentBody || '';

		var actions = document.createElement( 'div' );
		actions.className = 'psp-consent__actions';

		var accept = document.createElement( 'button' );
		accept.type = 'button';
		accept.className = 'psp-btn psp-btn--google-colours psp-consent__accept';
		accept.textContent = i18n.consentAccept || 'Load Google button';

		var decline = document.createElement( 'button' );
		decline.type = 'button';
		decline.className = 'psp-btn psp-btn--neutral psp-consent__decline';
		decline.textContent = i18n.consentDecline || 'No thanks';

		var link = document.createElement( 'a' );
		link.className = 'psp-consent__deeplink';
		link.href = settings.deeplink;
		link.target = '_blank';
		link.rel = 'nofollow noopener';
		link.textContent = i18n.consentDeeplink || 'Open Google preferences instead';

		actions.appendChild( accept );
		actions.appendChild( decline );
		layer.appendChild( heading );
		layer.appendChild( body );
		layer.appendChild( actions );
		layer.appendChild( link );

		accept.addEventListener( 'click', function () {
			storageSet( 'psp_consent', 'granted' );
			registerSdkCallback();
			injectSdkScript();
			closeConsentLayer();
			// Complete the reader's original intent in the same chain.
			var poll = window.setInterval( function () {
				if ( pspSdkReady && window.pspPreferredSource ) {
					window.clearInterval( poll );
					window.pspPreferredSource.addPreferredSource();
				}
			}, 150 );
			window.setTimeout( function () {
				window.clearInterval( poll );
				if ( ! pspSdkReady ) {
					pspOpenDeeplink( slot );
				}
			}, 6000 );
		} );

		decline.addEventListener( 'click', function () {
			consentDeclinedThisView = true;
			closeConsentLayer();
		} );

		layer.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key || 27 === e.keyCode ) {
				closeConsentLayer();
			}
		} );

		if ( slot ) {
			slot.appendChild( layer );
		} else {
			document.body.appendChild( layer );
		}

		consentLayer = layer;
		accept.focus();
	}

	/* ------------------------------------------------------------------ *
	 * Trigger clicks.
	 * ------------------------------------------------------------------ */

	function pspTrackClick( slot ) {
		var placement = slot ? slot.getAttribute( 'data-psp-placement' ) : 'inline_end';
		var mode = ( pspSdkReady && window.pspPreferredSource ) ? 'sdk' : 'deeplink';
		queueEvent( placement, 'click' );
		pushGa4( placement, settings.style, mode );
	}

	function findSlot( node ) {
		while ( node && node !== document ) {
			if ( node.classList && ( node.classList.contains( 'psp-slot' ) || node.classList.contains( 'psp-banner' ) ) ) {
				return node;
			}
			node = node.parentNode;
		}
		return null;
	}

	function pspOnTriggerClick( e, trigger ) {
		var slot = findSlot( trigger );
		pspTrackClick( slot );
		pspSuppress( 'psp_clicked' );
		hideBanner();

		if ( 'two_click' === settings.consentMode && ! consentGranted() && ! pspSdkReady ) {
			if ( consentDeclinedThisView ) {
				pspOpenDeeplink( slot );
			} else {
				openConsentLayer( trigger, slot );
			}
			return;
		}

		if ( pspSdkReady && window.pspPreferredSource ) {
			window.pspPreferredSource.addPreferredSource();
		} else {
			pspOpenDeeplink( slot );
		}
	}

	/* ------------------------------------------------------------------ *
	 * Native-slot (auto mode) capture-phase click metric: we cannot hook
	 * Google's internals and do not try; this records that the reader
	 * clicked the button area. Trigger-click metric only.
	 * ------------------------------------------------------------------ */

	function bindNativeSlotMetrics() {
		var slots = document.querySelectorAll( '.psp-slot--native' );
		Array.prototype.forEach.call( slots, function ( slot ) {
			slot.addEventListener( 'click', function () {
				pspTrackClick( slot );
			}, true );
		} );
	}

	/* ------------------------------------------------------------------ *
	 * Banner triggers.
	 * ------------------------------------------------------------------ */

	var bannerEl = null;
	var bannerShown = false;

	function showBanner() {
		if ( bannerShown || ! bannerEl ) {
			return;
		}
		bannerShown = true;
		bannerEl.removeAttribute( 'hidden' );
		window.requestAnimationFrame( function () {
			window.requestAnimationFrame( function () {
				bannerEl.classList.add( 'psp-banner--visible' );
			} );
		} );
		if ( settings.analytics && ( ! ( 'IntersectionObserver' in window ) ) ) {
			queueEvent( 'banner', 'impression' );
		}
	}

	function hideBanner() {
		if ( bannerEl ) {
			bannerEl.classList.remove( 'psp-banner--visible' );
			bannerEl.setAttribute( 'hidden', 'hidden' );
		}
	}

	function initBanner() {
		bannerEl = document.querySelector( '.psp-banner' );
		if ( ! bannerEl ) {
			return;
		}

		var config = settings.banner || {};
		if ( ! config.enabled ) {
			return;
		}

		var suppressDays = config.suppressDays || settings.suppressDays || 30;
		if ( isSuppressed( 'psp_clicked', suppressDays ) || isSuppressed( 'psp_dismissed', suppressDays ) ) {
			return;
		}

		var visited = storageGet( 'psp_visited' );
		storageSet( 'psp_visited', '1' );
		if ( config.returningOnly && ! visited ) {
			return;
		}

		var close = bannerEl.querySelector( '.psp-banner__close' );
		if ( close ) {
			close.addEventListener( 'click', function () {
				pspSuppress( 'psp_dismissed' );
				queueEvent( 'banner', 'dismiss' );
				hideBanner();
			} );
		}

		var trigger = config.trigger || 'scroll';

		if ( 'immediate' === trigger ) {
			showBanner();
		} else if ( 'time' === trigger ) {
			window.setTimeout( showBanner, ( config.delaySeconds || 10 ) * 1000 );
		} else {
			var onScroll = function () {
				var height = document.documentElement.scrollHeight || 1;
				var progress = ( ( window.scrollY || window.pageYOffset || 0 ) + window.innerHeight ) / height * 100;
				if ( progress >= ( config.scrollPercent || 50 ) ) {
					window.removeEventListener( 'scroll', onScroll );
					showBanner();
				}
			};
			window.addEventListener( 'scroll', onScroll, { passive: true } );
			onScroll();
		}

		if ( config.exitIntent ) {
			var coarse = false;
			try {
				coarse = window.matchMedia( '(pointer: coarse)' ).matches;
			} catch ( e ) {
				coarse = false;
			}
			if ( ! coarse ) {
				document.addEventListener( 'mouseout', function ( e ) {
					if ( e.clientY <= 0 && ! e.relatedTarget ) {
						showBanner();
					}
				} );
			}
		}
	}

	/* ------------------------------------------------------------------ *
	 * SDK bootstrap per consent mode.
	 * ------------------------------------------------------------------ */

	function bootSdk() {
		if ( 'two_click' === settings.consentMode ) {
			if ( consentGranted() ) {
				registerSdkCallback();
				injectSdkScript();
			}
			return;
		}

		if ( settings.manualMode ) {
			registerSdkCallback();
		}

		// Debug state marker if the queue callback never runs.
		window.setTimeout( function () {
			if ( settings.manualMode && ! pspSdkReady ) {
				var slots = document.querySelectorAll( '.psp-slot' );
				Array.prototype.forEach.call( slots, function ( slot ) {
					slot.classList.add( 'psp-slot--nojs-fallback' );
				} );
			}
		}, 6000 );
	}

	/* ------------------------------------------------------------------ *
	 * Init.
	 * ------------------------------------------------------------------ */

	function init() {
		bootSdk();
		initBanner();
		observeImpressions();
		bindNativeSlotMetrics();

		document.addEventListener( 'click', function ( e ) {
			var node = e.target;
			while ( node && node !== document ) {
				if ( node.hasAttribute && node.hasAttribute( 'data-psp-trigger' ) ) {
					pspOnTriggerClick( e, node );
					return;
				}
				node = node.parentNode;
			}
		} );

		window.addEventListener( 'pagehide', flushEvents );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
