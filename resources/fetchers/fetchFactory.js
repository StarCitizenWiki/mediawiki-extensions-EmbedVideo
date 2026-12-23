const fetchFactory = function ( service ) {
	const oEmbedFetchers = require( './oembed.js' );

	let fetcher = null;
	let urlManipulation = true;

	switch ( service ) {
		case 'archiveorg':
			urlManipulation = false;
			fetcher = oEmbedFetchers.archiveorg;
			break;
		// Bilibili is missing CORS headers
		case 'bilibili':
			// fetcher = require('./bilibili.js').fetcher;
			break;
		case 'ccc':
			urlManipulation = false;
			fetcher = oEmbedFetchers.ccc;
			break;
		case 'dailymotion':
			fetcher = oEmbedFetchers.dailymotion;
			break;
		case 'deezeralbum':
		case 'deezerartist':
		case 'deezerepisode':
		case 'deezerplaylist':
		case 'deezershow':
			urlManipulation = false;
			fetcher = oEmbedFetchers.deezer;
			break;
		case 'loom':
			fetcher = oEmbedFetchers.loom;
			break;
		// Niconico is missing CORS headers
		case 'niconico':
			// fetcher = require('./niconico.js').fetcher;
			break;
		case 'peertube':
			fetcher = oEmbedFetchers.peertube;
			break;
		case 'soundcloud':
			urlManipulation = false;
			fetcher = oEmbedFetchers.soundcloud;
			break;
		case 'spotifyalbum':
			fetcher = oEmbedFetchers.spotifyalbum;
			break;
		case 'spotifyartist':
			fetcher = oEmbedFetchers.spotifyartist;
			break;
		case 'spotify':
		case 'spotifytrack':
			fetcher = oEmbedFetchers.spotifytrack;
			break;
		case 'spotifyshow':
			fetcher = oEmbedFetchers.spotifyshow;
			break;
		case 'spotifyepisode':
			fetcher = oEmbedFetchers.spotifyepisode;
			break;
		case 'spotifyplaylist':
			fetcher = oEmbedFetchers.spotifyplaylist;
			break;
		case 'vimeo':
			fetcher = oEmbedFetchers.vimeo;
			break;
		case 'wistia':
			fetcher = oEmbedFetchers.wistia;
			break;
		case 'youtube':
		case 'youtubevideolist':
			fetcher = oEmbedFetchers.youtube;
			break;
		case 'youtubeplaylist':
			urlManipulation = false;
			fetcher = oEmbedFetchers.youtubeplaylist;
			break;

		// Missing CORS
		case 'navertv':
			// urlManipulation=false;
			// fetcher = oEmbedFetchers.navertv;
			break;
	}

	return {
		fetcher,
		urlManipulation
	};
};

module.exports = { fetchFactory };
