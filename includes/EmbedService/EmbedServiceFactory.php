<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\EmbedService;

use MediaWiki\Extension\EmbedVideo\EmbedService\AppleMusic\AppleMusicAlbum;
use MediaWiki\Extension\EmbedVideo\EmbedService\AppleMusic\AppleMusicArtist;
use MediaWiki\Extension\EmbedVideo\EmbedService\AppleMusic\AppleMusicPlaylist;
use MediaWiki\Extension\EmbedVideo\EmbedService\AppleMusic\AppleMusicTrack;
use MediaWiki\Extension\EmbedVideo\EmbedService\Deezer\DeezerAlbum;
use MediaWiki\Extension\EmbedVideo\EmbedService\Deezer\DeezerArtist;
use MediaWiki\Extension\EmbedVideo\EmbedService\Deezer\DeezerEpisode;
use MediaWiki\Extension\EmbedVideo\EmbedService\Deezer\DeezerPlaylist;
use MediaWiki\Extension\EmbedVideo\EmbedService\Deezer\DeezerShow;
use MediaWiki\Extension\EmbedVideo\EmbedService\Deezer\DeezerTrack;
use MediaWiki\Extension\EmbedVideo\EmbedService\Kick\Kick;
use MediaWiki\Extension\EmbedVideo\EmbedService\Qobuz\QobuzAlbum;
use MediaWiki\Extension\EmbedVideo\EmbedService\Qobuz\QobuzTrack;
use MediaWiki\Extension\EmbedVideo\EmbedService\Spotify\SpotifyAlbum;
use MediaWiki\Extension\EmbedVideo\EmbedService\Spotify\SpotifyArtist;
use MediaWiki\Extension\EmbedVideo\EmbedService\Spotify\SpotifyEpisode;
use MediaWiki\Extension\EmbedVideo\EmbedService\Spotify\SpotifyPlaylist;
use MediaWiki\Extension\EmbedVideo\EmbedService\Spotify\SpotifyShow;
use MediaWiki\Extension\EmbedVideo\EmbedService\Spotify\SpotifyTrack;
use MediaWiki\Extension\EmbedVideo\EmbedService\Tidal\TidalAlbum;
use MediaWiki\Extension\EmbedVideo\EmbedService\Tidal\TidalMix;
use MediaWiki\Extension\EmbedVideo\EmbedService\Tidal\TidalTrack;
use MediaWiki\Extension\EmbedVideo\EmbedService\Tidal\TidalVideo;
use MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTok;
use MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTokOEmbed;
use MediaWiki\Extension\EmbedVideo\EmbedService\Twitch\Twitch;
use MediaWiki\Extension\EmbedVideo\EmbedService\Twitch\TwitchClip;
use MediaWiki\Extension\EmbedVideo\EmbedService\Twitch\TwitchVod;
use MediaWiki\Extension\EmbedVideo\EmbedService\YouTube\YouTube;
use MediaWiki\Extension\EmbedVideo\EmbedService\YouTube\YouTubeOEmbed;
use MediaWiki\Extension\EmbedVideo\EmbedService\YouTube\YouTubePlaylist;
use MediaWiki\Extension\EmbedVideo\EmbedService\YouTube\YouTubeVideoList;
use MediaWiki\Extension\EmbedVideo\EmbedVideoException;

final class EmbedServiceFactory {

	/** @var array<string, string> */
	private const SERVICE_ALIASES = [
		'applemusic' => 'applemusictrack',
		'archive' => 'archiveorg',
		'archive.org' => 'archiveorg',
		'chzzk.naver' => 'chzzk',
		'clip-viewer.naver' => 'naverclip',
		'deezer' => 'deezertrack',
		'deezerpodcast' => 'deezershow',
		'deezerpodcastepisode' => 'deezerepisode',
		'embed.nicovideo' => 'niconico',
		'embed.reddit' => 'reddit',
		'external' => 'externalvideo',
		'media.ccc' => 'ccc',
		'media.ccc.de' => 'ccc',
		'm.chzzk.naver' => 'chzzk',
		'm.naver' => 'naverclip',
		'nicovideo' => 'niconico',
		'player.bilibili' => 'bilibili',
		'qobuz' => 'qobuztrack',
		'reddit.com' => 'reddit',
		'spotify' => 'spotifytrack',
		'spotifypodcast' => 'spotifyshow',
		'spotifypodcastepisode' => 'spotifyepisode',
		'tidal' => 'tidaltrack',
		'tv.naver' => 'navertv',
		'v.qq' => 'tencentvideo',
		'vkvideo' => 'vk',
		'www.reddit' => 'reddit',
	];

	/**
	 * List of all available services
	 *
	 * @var AbstractEmbedService[]
	 */
	private static $availableServices = [
		Alugha::class,
		AmericanArchive::class,
		AmazonMusic::class,
		Aparat::class,
		AppleMusicAlbum::class,
		AppleMusicArtist::class,
		AppleMusicTrack::class,
		AppleMusicPlaylist::class,
		ArchiveOrg::class,
		Bandcamp::class,
		Bilibili::class,
		Ccc::class,
		Chzzk::class,
		DailyMotion::class,
		DeezerAlbum::class,
		DeezerArtist::class,
		DeezerEpisode::class,
		DeezerPlaylist::class,
		DeezerShow::class,
		DeezerTrack::class,
		ExternalVideo::class,
		Facebook::class,
		Kick::class,
		Loom::class,
		NaverClip::class,
		NaverTV::class,
		Niconico::class,
		Peertube::class,
		Podbean::class,
		QobuzAlbum::class,
		QobuzTrack::class,
		Reddit::class,
		SharePoint::class,
		Soop::class,
		SoundCloud::class,
		SpotifyAlbum::class,
		SpotifyArtist::class,
		SpotifyEpisode::class,
		SpotifyShow::class,
		SpotifyTrack::class,
		SpotifyPlaylist::class,
		Substack::class,
		TakhteSefid::class,
		TencentVideo::class,
		TidalAlbum::class,
		TidalMix::class,
		TidalTrack::class,
		TidalVideo::class,
		TikTok::class,
		TikTokOEmbed::class,
		Twitch::class,
		TwitchClip::class,
		TwitchVod::class,
		VideoLink::class,
		Vimeo::class,
		Vk::class,
		Wistia::class,
		Youku::class,
		YouTube::class,
		YouTubeOEmbed::class,
		YouTubePlaylist::class,
		YouTubeVideoList::class,
	];

	/**
	 * Normalize a service name or alias without creating the service.
	 *
	 * @param string $serviceName
	 * @return string
	 */
	public static function getCanonicalName( string $serviceName ): string {
		$serviceName = strtolower( $serviceName );
		return self::SERVICE_ALIASES[$serviceName] ?? $serviceName;
	}

	/**
	 * @param string $serviceName
	 * @param string $id
	 * @return AbstractEmbedService
	 */
	public static function newFromName( string $serviceName, string $id ): AbstractEmbedService {
		switch ( self::getCanonicalName( $serviceName ) ) {
			case 'alugha':
				return new Alugha( $id );

			case 'amazonmusic':
				return new AmazonMusic( $id );

			case 'americanarchive':
				return new AmericanArchive( $id );

			case 'aparat':
				return new Aparat( $id );

			case 'applemusicalbum':
				return new AppleMusicAlbum( $id );

			case 'applemusicartist':
				return new AppleMusicArtist( $id );

			case 'applemusicplaylist':
				return new AppleMusicPlaylist( $id );

			case 'applemusictrack':
				return new AppleMusicTrack( $id );

			case 'archiveorg':
				return new ArchiveOrg( $id );

			case 'bandcamp':
				return new Bandcamp( $id );

			case 'bilibili':
				return new Bilibili( $id );

			case 'ccc':
				return new Ccc( $id );

			case 'chzzk':
				return new Chzzk( $id );

			case 'dailymotion':
				return new DailyMotion( $id );

			case 'deezeralbum':
				return new DeezerAlbum( $id );

			case 'deezerartist':
				return new DeezerArtist( $id );

			case 'deezerplaylist':
				return new DeezerPlaylist( $id );

			case 'deezershow':
				return new DeezerShow( $id );

			case 'deezerepisode':
				return new DeezerEpisode( $id );

			case 'deezertrack':
				return new DeezerTrack( $id );

			case 'externalvideo':
				return new ExternalVideo( $id );

			case 'facebook':
				return new Facebook( $id );

			case 'kick':
				return new Kick( $id );

			case 'loom':
				return new Loom( $id );

			case 'naverclip':
				return new NaverClip( $id );

			case 'navertv':
				return new NaverTV( $id );

			case 'niconico':
				return new Niconico( $id );

			case 'peertube':
				return new Peertube( $id );

			case 'podbean':
				return new Podbean( $id );

			case 'qobuzalbum':
				return new QobuzAlbum( $id );

			case 'qobuztrack':
				return new QobuzTrack( $id );

			case 'reddit':
				return new Reddit( $id );

			case 'sharepoint':
				return new SharePoint( $id );

			case 'soop':
				return new Soop( $id );

			case 'soundcloud':
				return new SoundCloud( $id );

			case 'spotifyalbum':
				return new SpotifyAlbum( $id );

			case 'spotifyartist':
				return new SpotifyArtist( $id );

			case 'spotifyshow':
				return new SpotifyShow( $id );

			case 'spotifyepisode':
				return new SpotifyEpisode( $id );

			case 'spotifyplaylist':
				return new SpotifyPlaylist( $id );

			case 'spotifytrack':
				return new SpotifyTrack( $id );

			case 'substack':
				return new Substack( $id );

			case 'takhtesefid':
				return new TakhteSefid( $id );

			case 'tencentvideo':
				return new TencentVideo( $id );

			case 'tidalalbum':
				return new TidalAlbum( $id );

			case 'tidalmix':
				return new TidalMix( $id );

			case 'tidaltrack':
				return new TidalTrack( $id );

			case 'tidalvideo':
				return new TidalVideo( $id );

			case 'tiktok':
				return new TikTok( $id );

			case 'tiktokoembed':
				return new TikTokOEmbed( $id );

			case 'twitch':
				return new Twitch( $id );

			case 'twitchclip':
				return new TwitchClip( $id );

			case 'twitchvod':
				return new TwitchVod( $id );

			case 'videolink':
				return new VideoLink( $id );

			case 'vimeo':
				return new Vimeo( $id );

			case 'vk':
				return new Vk( $id );

			case 'wistia':
				return new Wistia( $id );

			case 'youku':
				return new Youku( $id );

			case 'youtubeoembed':
				return new YouTubeOEmbed( $id );

			case 'youtube':
				return new YouTube( $id );

			case 'youtubeplaylist':
				return new YouTubePlaylist( $id );

			case 'youtubevideolist':
				return new YouTubeVideoList( $id );

			default:
				throw new EmbedVideoException( sprintf( 'VideoService "%s" not recognized.', $serviceName ) );
		}
	}

	/**
	 * @return AbstractEmbedService[]
	 */
	public static function getAvailableServices(): array {
		return self::$availableServices;
	}
}
