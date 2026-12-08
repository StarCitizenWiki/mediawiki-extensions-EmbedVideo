<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\EmbedService;

use MediaWiki\Extension\EmbedVideo\EmbedVideoException;
use MediaWiki\Extension\EmbedVideo\Media\TransformOutput\VideoTransformOutput;
use MediaWiki\MainConfigNames;
use MediaWiki\MediaWikiServices;
use MediaWiki\Message\Message;
use UnregisteredLocalFile;

final class ExternalVideo extends AbstractEmbedService {

	/**
	 * @inheritDoc
	 */
	public function parseVideoID( $id ): string {
		$url = trim( $id );
		$origin = self::getUrlOrigin( $url );
		$prefixes = MediaWikiServices::getInstance()->getMainConfig()->get( MainConfigNames::AllowExternalImagesFrom );

		if ( $origin !== null ) {
			foreach ( (array)$prefixes as $prefix ) {
				// A prefix without a path must still match the whole origin.
				if ( is_string( $prefix ) && $prefix !== '' && str_starts_with( $url, $prefix )
					&& self::getUrlOrigin( $prefix ) === $origin
				) {
					return $url;
				}
			}
		}

		throw new EmbedVideoException( ( new Message( 'embedvideo-error-url-not-whitelisted' ) )->text() );
	}

	/**
	 * @inheritDoc
	 */
	public function getBaseUrl(): string {
		return '';
	}

	/**
	 * Get the scheme, host and port of an HTTP(S) or protocol-relative URL.
	 *
	 * @param string $url
	 * @return array|null
	 */
	private static function getUrlOrigin( string $url ): ?array {
		if ( !preg_match( '#\A(?:https?:)?//#i', $url )
			|| str_contains( $url, '\\' )
			|| preg_match( '/[\x00-\x20\x7f]/', $url )
		) {
			return null;
		}

		$parts = parse_url( $url );
		if ( empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
			return null;
		}

		$scheme = strtolower( $parts['scheme'] ?? '' );
		$port = $parts['port'] ?? match ( $scheme ) {
			'http' => 80,
			'https' => 443,
			default => null,
		};

		return [ $scheme, $parts['host'], $port ];
	}

	/**
	 * @inheritDoc
	 */
	public function getCSPUrls(): array {
		return [
			$this->id,
		];
	}

	/**
	 * Returns a <video> Element
	 *
	 * @return string
	 */
	public function __toString() {
		$file = new class( false, false, $this->id, 'video/mp4' ) extends UnregisteredLocalFile {
			/**
			 * Constructor using the $path arg as the url to the video
			 *
			 * @param bool $title
			 * @param bool $repo
			 * @param string|bool $path
			 * @param string|bool $mime
			 */
			public function __construct( $title = false, $repo = false, $path = false, $mime = false ) {
				parent::__construct( $title, $repo, $path, $mime );
				$this->url = $path;
			}

			/**
			 * Full URL to the external video
			 * @return string
			 */
			public function getUrl() {
				return $this->path;
			}
		};

		$service = new VideoTransformOutput(
			// This is just 'some' file that won't be used any further
			$file,
			[
				'width' => $this->getWidth(),
				'height' => $this->getHeight(),
				'lazy' => false,
			]
		);

		return $service->toHtml();
	}
}
