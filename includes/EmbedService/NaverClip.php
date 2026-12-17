<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\EmbedService;

use MediaWiki\Extension\EmbedVideo\EmbedVideoException;

final class NaverClip extends AbstractEmbedService {
	private const ID_PATTERN = '/\A[0-9a-f]{36}\z/i';
	private const SERVICES = [ 'CLIP', 'NTV' ];

	private string $serviceType = 'CLIP';

	/**
	 * @inheritDoc
	 */
	public function getBaseUrl(): string {
		return 'https://m.naver.com/shorts/oembed/?seedMediaId=%1$s&serviceType=' . $this->serviceType;
	}

	/**
	 * @inheritDoc
	 */
	public function parseVideoID( $id ): string {
		$id = trim( $id );

		if ( preg_match( self::ID_PATTERN, $id ) ) {
			$this->serviceType = 'CLIP';
			return strtoupper( $id );
		}

		$url = parse_url( html_entity_decode( $id, ENT_QUOTES | ENT_HTML5 ) );
		if ( strtolower( $url['host'] ?? '' ) !== 'm.naver.com'
			|| !in_array( strtolower( $url['scheme'] ?? 'https' ), [ 'http', 'https' ], true )
			|| isset( $url['user'] ) || isset( $url['pass'] ) || isset( $url['port'] )
			|| !in_array( rtrim( $url['path'] ?? '', '/' ), [ '/shorts', '/shorts/oembed' ], true )
		) {
			throw new EmbedVideoException( 'Provided ID could not be validated.' );
		}

		parse_str( $url['query'] ?? '', $params );
		$seedMediaId = $params['seedMediaId'] ?? null;
		$serviceType = $params['serviceType'] ?? 'CLIP';
		if ( !is_string( $seedMediaId ) || !preg_match( self::ID_PATTERN, $seedMediaId )
			|| !in_array( $serviceType, self::SERVICES, true )
		) {
			throw new EmbedVideoException( 'Provided ID could not be validated.' );
		}

		$this->serviceType = $serviceType;
		return strtoupper( $seedMediaId );
	}

	/**
	 * @inheritDoc
	 */
	public function getAutoplayParameter(): array {
		return [];
	}

	/**
	 * @inheritDoc
	 */
	public function getPrivacyPolicyUrl(): string {
		return 'https://policy.naver.com/policy/privacy_en.html';
	}

	/**
	 * @inheritDoc
	 */
	public function getCSPUrls(): array {
		return [ 'https://m.naver.com' ];
	}
}
