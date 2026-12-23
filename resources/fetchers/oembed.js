const fetchMetadata = function ( url, readMetadata ) {
	// False positive
	// eslint-disable-next-line n/no-unsupported-features/node-builtins
	return fetch( url, {
		credentials: 'omit',
		cache: 'force-cache'
	} )
		.then( ( response ) => {
			if ( !response.ok ) {
				throw new Error( `Thumbnail metadata request failed (HTTP ${ response.status })` );
			}
			return response.json();
		} )
		.then( readMetadata );
};

const oembed = function ( url ) {
	return fetchMetadata( url, ( json ) => ( {
		title: json.title !== undefined ? json.title : null,
		thumbnail: json.thumbnail_url !== undefined ? json.thumbnail_url : null,
		duration: json.duration !== undefined ? json.duration : null
	} ) );
};

const archiveorg = function ( url ) {
	const embedUrl = new URL( url, 'https://archive.org' );
	const id = encodeURIComponent( embedUrl.pathname.split( '/' )[ 2 ] );

	// The image endpoint returns a generic image for missing items, so check that the item exists first.
	return fetchMetadata( 'https://archive.org/metadata/' + id + '/metadata/title', ( json ) => ( {
		title: typeof json.result === 'string' ? json.result : null,
		thumbnail: typeof json.result === 'string' ? 'https://archive.org/services/img/' + id : null,
		duration: null
	} ) );
};

const deezer = function ( url ) {
	const embedUrl = new URL( url );
	const [ , , , type, id ] = embedUrl.pathname.split( '/' );
	const resource = type === 'show' ? 'podcast' : type;

	return Promise.resolve( {
		title: null,
		thumbnail: 'https://api.deezer.com/' + resource + '/' + encodeURIComponent( id ) + '/image?size=medium',
		duration: null
	} );
};

const youtube = function ( url ) {
	return oembed( 'https://www.youtube-nocookie.com/oembed?url=https://www.youtube.com/watch?v=' + url );
};

const youtubeplaylist = function ( url ) {
	const embedUrl = new URL( url, 'https://www.youtube-nocookie.com' );
	const watchUrl = new URL( '/playlist', 'https://www.youtube.com' );
	watchUrl.searchParams.set( 'list', embedUrl.searchParams.get( 'list' ) );

	return oembed( 'https://www.youtube-nocookie.com/oembed?url=' + encodeURIComponent( watchUrl.href ) );
};

const vimeo = function ( url ) {
	return oembed( 'https://vimeo.com/api/oembed.json?url=https://vimeo.com/' + url );
};

const spotifyalbum = function ( url ) {
	return oembed( 'https://open.spotify.com/oembed?url=https://open.spotify.com/album/' + url );
};

const spotifyartist = function ( url ) {
	return oembed( 'https://open.spotify.com/oembed?url=https://open.spotify.com/artist/' + url );
};

const spotifytrack = function ( url ) {
	return oembed( 'https://open.spotify.com/oembed?url=https://open.spotify.com/track/' + url );
};

const spotifyepisode = function ( url ) {
	return oembed( 'https://open.spotify.com/oembed?url=https://open.spotify.com/episode/' + url );
};

const spotifyshow = function ( url ) {
	return oembed( 'https://open.spotify.com/oembed?url=https://open.spotify.com/show/' + url );
};

const spotifyplaylist = function ( url ) {
	return oembed( 'https://open.spotify.com/oembed?url=https://open.spotify.com/playlist/' + url );
};

const soundcloud = function ( url ) {
	const queryParser = require( './queryKeyParser.js' ).queryKeyParser;

	url = queryParser( url, [ 'url' ] );
	return oembed( 'https://soundcloud.com/oembed' + url );
};

const navertv = function ( url ) {
	return oembed( 'https://tv.naver.com/oembed?url=' + url );
};

const loom = function ( url ) {
	return oembed( 'https://www.loom.com/v1/oembed?url=https://www.loom.com/share/' + url );
};

const ccc = function ( url ) {
	const embedUrl = new URL( url, 'https://media.ccc.de' );
	const watchUrl = 'https://media.ccc.de/v/' + embedUrl.pathname.split( '/' )[ 2 ];

	return oembed( 'https://media.ccc.de/public/oembed?url=' + encodeURIComponent( watchUrl ) );
};

const dailymotion = function ( id ) {
	return oembed( 'https://api.dailymotion.com/video/' + encodeURIComponent( id ) +
		'?fields=title,thumbnail_url,duration' );
};

const peertube = function ( id ) {
	const watchUrl = 'https://peertube.tv/w/' + encodeURIComponent( id );

	return oembed( 'https://peertube.tv/services/oembed?url=' + encodeURIComponent( watchUrl ) );
};

const wistia = function ( url ) {
	return oembed( 'https://fast.wistia.net/oembed?url=https://fast.wistia.net/embed/iframe/' + url );
};

const reddit = function ( url ) {
	// url can be an embed URL; convert to a canonical reddit.com post URL for oEmbed
	try {
		const u = new URL( url );
		// Normalize host to www.reddit.com and strip query
		u.hostname = 'www.reddit.com';
		u.search = '';
		return oembed( 'https://www.reddit.com/oembed?url=' + u.origin + u.pathname );
	} catch ( e ) {
		// Fallback: assume we already have a usable path
		return oembed( 'https://www.reddit.com/oembed?url=' + url );
	}
};

module.exports = {
	oembed,
	archiveorg,
	deezer,
	navertv,
	loom,
	youtube,
	youtubeplaylist,
	vimeo,
	spotifyalbum,
	spotifyartist,
	spotifyepisode,
	spotifyshow,
	spotifytrack,
	spotifyplaylist,
	soundcloud,
	ccc,
	dailymotion,
	peertube,
	wistia,
	reddit
};
