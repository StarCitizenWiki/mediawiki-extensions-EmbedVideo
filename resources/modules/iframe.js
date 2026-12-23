const session = mw.storage.session;

const thumbnailRequests = new WeakMap();

const loadThumb = async ( url, parent, container ) => {
	const request = {};
	thumbnailRequests.set( parent, request );
	const isCurrent = () => parent.isConnected && thumbnailRequests.get( parent ) === request;

	if ( container.classList.contains( 'no-fetch' ) ) {
		return;
	}

	parent.querySelectorAll( [
		'.embedvideo-thumbnail--remote',
		'.embedvideo-loader__title:not(.embedvideo-loader__title--manual)',
		'.embedvideo-loader__duration'
	].join( ',' ) ).forEach( ( element ) => element.remove() );

	const localPoster = parent.querySelector( '.embedvideo-thumbnail' );
	if ( localPoster ) {
		localPoster.hidden = false;
	}

	const fetcherFactory = require( '../fetchers/fetchFactory.js' ).fetchFactory;

	const {
		fetcher,
		urlManipulation
	} = fetcherFactory( container.getAttribute( 'data-service' ) );

	if ( fetcher === null ) {
		return;
	}

	const id = urlManipulation ? new URL( url, document.baseURI ).pathname.split( '/' ).pop() : url;
	if ( id === '' ) {
		return;
	}

	const json = await fetcher( id );
	if ( !isCurrent() || json.thumbnail === null ) {
		return;
	}

	const picture = document.createElement( 'picture' );
	const image = document.createElement( 'img' );
	image.src = json.thumbnail;
	await image.decode();
	if ( !isCurrent() ) {
		return;
	}

	picture.classList.add( 'embedvideo-thumbnail', 'embedvideo-thumbnail--remote' );
	image.classList.add( 'embedvideo-thumbnail__image' );
	picture.append( image );
	if ( localPoster ) {
		localPoster.hidden = true;
		localPoster.after( picture );
	} else {
		parent.prepend( picture );
	}

	if ( typeof json.title === 'string' && json.title.length > 0 && parent.querySelector( '.embedvideo-loader__title--manual' ) === null ) {
		const
			overlay = parent.querySelector( '.embedvideo-loader' ),
			title = document.createElement( 'div' );

		title.classList.add( 'embedvideo-loader__title' );
		title.innerText = json.title;
		overlay.prepend( title );
	}

	if ( typeof json.duration === 'number' ) {
		const formatTime = ( seconds ) => {
			const
				h = Math.floor( seconds / 3600 ),
				m = Math.floor( ( seconds % 3600 ) / 60 ),
				s = Math.round( seconds % 60 );

			return [
				h,
				m > 9 ? m : ( h ? '0' + m : m || '0' ),
				s > 9 ? s : '0' + s
			].filter( Boolean ).join( ':' );
		};

		const
			footer = parent.querySelector( '.embedvideo-loader__footer' ),
			duration = document.createElement( 'div' );

		duration.classList.add( 'embedvideo-loader__duration' );
		duration.innerText = formatTime( json.duration );
		footer.append( duration );
	}
};

const fetchThumb = ( url, parent, container ) => loadThumb( url, parent, container ).catch( ( error ) => {
	mw.log.warn( '[EmbedVideo] Thumbnail load failed', error );
} );

/**
 * Notify gadgets after an iframe is inserted or its source is set.
 *
 * @param {HTMLIFrameElement} iframe
 * @param {HTMLElement} container
 */
const fireIframeChanged = ( iframe, container ) => {
	mw.hook( 'embedVideo.iframeChanged' ).fire( {
		iframe,
		container,
		service: container.dataset.service
	} );
};

/**
 * @param {HTMLElement} ev
 */
const makeIframe = function ( ev ) {
	const wrapper = ev.querySelector( '.embedvideo-wrapper' );
	/** @type {HTMLDivElement|null} */
	const consentDiv = wrapper.querySelector( '.embedvideo-consent' );
	let iframeConfig = ev.dataset.mwIframeconfig;

	if ( consentDiv === null || iframeConfig === null ) {
		return;
	}

	const loader = consentDiv.querySelector( '.embedvideo-loader' );
	const privacyNotice = consentDiv.querySelector( '.embedvideo-privacyNotice' );

	// Consent mode "remember" persists in localStorage, otherwise sessionStorage
	const storage = consentDiv.dataset.rememberConsent === '1' ? mw.storage : session;

	const getStorageKey = function () {
		return `ev-${ ev.dataset.service }-consent-given`;
	};

	const getIframeConfig = function () {
		let config = ev.dataset.mwIframeconfig;

		config = Object.assign( {},
			mw.config.get( `ev-${ ev.dataset.service }-config` ) || [],
			JSON.parse( config )
		);

		return config;
	};

	const createIframeHandler = function ( event ) {
		if ( ( ev.dataset && ev.dataset.service === 'externalvideo' ) || ( ev.dataset && ev.dataset.service === 'local-embed' ) ) {
			event.target.removeEventListener( 'click', createIframeHandler );
			wrapper.removeChild( consentDiv );
			return;
		}
		const iframe = document.createElement( 'iframe' );

		for ( const [ key, value ] of Object.entries( getIframeConfig() ) ) {
			iframe.setAttribute( key, value );
		}

		event.target.removeEventListener( 'click', createIframeHandler );

		consentDiv.parentElement.removeChild( consentDiv );
		wrapper.appendChild( iframe );
		fireIframeChanged( iframe, ev );
	};

	iframeConfig = getIframeConfig();

	if ( consentDiv.dataset.showPrivacyNotice === '1' ) {
		const loadBtn = loader.querySelector( '.embedvideo-loader__fakeButton' );
		const continueBtn = privacyNotice.querySelector( '.embedvideo-privacyNotice__continue' );
		const dismissBtn = privacyNotice.querySelector( '.embedvideo-privacyNotice__dismiss' );

		const togglePrivacyClickListener = function ( event ) {
			event.stopPropagation();

			if ( storage.get( getStorageKey() ) === '1' ) {
				createIframeHandler( event );
				return;
			}

			loader.classList.toggle( 'hidden' );
			const noticeHidden = privacyNotice.classList.toggle( 'hidden' );
			( noticeHidden ? loadBtn : continueBtn ).focus();
		};

		consentDiv.addEventListener( 'click', togglePrivacyClickListener );
		continueBtn.addEventListener( 'click', ( event ) => {
			event.stopPropagation();
			storage.set( getStorageKey(), '1' );
			createIframeHandler( event );
		} );
		dismissBtn.addEventListener( 'click', togglePrivacyClickListener );
	} else {
		consentDiv.addEventListener( 'click', createIframeHandler );
	}

	fetchThumb( iframeConfig.src, consentDiv, ev );
};

module.exports = { makeIframe, fetchThumb, fireIframeChanged };
