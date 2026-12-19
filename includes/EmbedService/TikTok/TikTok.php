<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\EmbedService\TikTok;

use MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService;

class TikTok extends AbstractEmbedService {

	/**
	 * @inheritDoc
	 */
	public function getBaseUrl(): string {
		return 'https://www.tiktok.com/player/v1/%1$s';
	}

	/**
	 * @inheritDoc
	 */
	public function getServiceKey(): string {
		return 'tiktok';
	}
	
	/**
	 * @inheritDoc
	 */
	protected function getUrlRegex(): array {
		return [
			'#tiktok\.com/@(?:[\w-]+)/video/(\d+)?$#is'
			// to not force clean links, this can be used instead
			// '#tiktok\.com/@(?:[\w-]+)/video/(\d+)?(?:[?\#][^\s]*)?$#is'
		];
	}

	/**
	 * @inheritDoc
	 */
	protected function getIdRegex(): array {
		return [
			'#^(\d+)$#is'
		];
	}

	/**
	 * @inheritDoc
	*/
	public function getUrl(): string {
		$urlArgs = $this->urlArgs;
        $parsedArgs = [];
		if ( !empty( $urlArgs ) ) {
			// Break down the url args if not empty
			parse_str( $this->getUrlArgs(), $parsedArgs );
		}
		// Using rel=0 to only get current author's videos as related videos, and no autoplay to avoid video being auto-muted
		$parsedArgs['autoplay'] = "0";
		$parsedArgs['rel'] = "0";
		$urlArgs = http_build_query( $parsedArgs );
		return sprintf( '%s?%s', sprintf( $this->getBaseUrl(), $this->getId() ), $urlArgs );
	}

	/**
	 * @inheritDoc
	 */
	public function getPrivacyPolicyUrl(): ?string {
		return 'https://www.tiktok.com/legal/page/us/privacy-policy/en';
	}

	/**
	 * @inheritDoc
	 */
	public function getCSPUrls(): array {
		return [
			'https://www.tiktok.com'
		];
	}

}
