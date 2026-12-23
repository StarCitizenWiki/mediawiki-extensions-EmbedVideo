<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\EmbedService;

final class Bandcamp extends AbstractEmbedService {

	private const DEFAULT_PLAYER_OPTIONS = 'size=large/bgcol=181a1b/linkcol=056cc4/artwork=small/transparent=true/';

	/**
	 * @inheritDoc
	 */
	public function getBaseUrl(): string {
		return '//bandcamp.com/EmbeddedPlayer/album=%1$s/';
	}

	/**
	 * @inheritDoc
	 */
	public function setUrlArgs( $urlArgs ): bool {
		if ( empty( $urlArgs ) ) {
			return true;
		}

		$isPath = is_string( $urlArgs );
		$args = $isPath ? explode( '/', trim( rawurldecode( $urlArgs ), '/' ) ) : $urlArgs;
		$options = [];
		foreach ( $args as $key => $value ) {
			if ( $isPath ) {
				[ $key, $value ] = array_pad( explode( '=', $value, 2 ), 2, null );
			}
			if ( !preg_match( '/\A[a-z][a-z0-9_-]*\z/i', (string)$key ) ||
				( !is_string( $value ) && !is_int( $value ) ) ||
				!preg_match( '/\A[a-z0-9._~-]+\z/i', (string)$value )
			) {
				return false;
			}
			$options[$key] = $value;
		}

		return parent::setUrlArgs( $options );
	}

	/**
	 * @inheritDoc
	 */
	public function getDefaultHeight(): int {
		return 200;
	}

	/**
	 * @inheritDoc
	 */
	public function getDefaultWidth(): int {
		return 400;
	}

	/**
	 * @inheritDoc
	 */
	public function getUrl(): string {
		$options = $this->urlArgs;
		unset( $options['autoplay'] );

		$url = sprintf( $this->getBaseUrl(), $this->getId() );
		if ( $options === [] ) {
			return $url . self::DEFAULT_PLAYER_OPTIONS;
		}

		foreach ( $options as $key => $value ) {
			$url .= "$key=$value/";
		}
		return $url;
	}

	/**
	 * @inheritDoc
	 */
	protected function getUrlRegex(): array {
		return [
			'#bandcamp\.com\/EmbeddedPlayer\/album=(\d+)(?:[\/\w=]+)?#is',
		];
	}

	/**
	 * @inheritDoc
	 */
	protected function getIdRegex(): array {
		return [
			'#(?:album=)?(\d+)(?:[\/\w=]+)?#is',
		];
	}

	/**
	 * @inheritDoc
	 */
	public function getContentType(): ?string {
		return 'audio';
	}

	/**
	 * @inheritDoc
	 */
	public function getPrivacyPolicyUrl(): ?string {
		return 'https://bandcamp.com/privacy';
	}

	/**
	 * @inheritDoc
	 */
	public function getCSPUrls(): array {
		return [
			'https://bandcamp.com',
		];
	}
}
