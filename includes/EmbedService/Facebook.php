<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\EmbedService;

final class Facebook extends AbstractEmbedService {

	/**
	 * @inheritDoc
	 */
	public function getBaseUrl(): string {
		return 'https://www.facebook.com/plugins/video.php?href=https://www.facebook.com/reel/%1$s';
	}

	/**
	 * @inheritDoc
	 */
	public function getServiceKey(): string {
		return 'facebook';
	}

	/**
	 * @inheritDoc
	 */
	protected function getUrlRegex(): array {
		return [
			'#facebook\.com/reel/(\d+)?$#is'
			// to not force clean links, this can be used instead
			// '#facebook\.com/reel/(\d+)?(?:[?\#][^\s]*)?$#is'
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
		// no autoplay to avoid video being auto-muted, for facebook embeds width and height has to be added to the query string
		$parsedArgs['autoplay'] = '0';
		$parsedArgs['width'] = $this->getWidth();
		$parsedArgs['height'] = $this->getHeight();
		$urlArgs = http_build_query( $parsedArgs );
		return sprintf( '%s&%s', sprintf( $this->getBaseUrl(), $this->getId() ), $urlArgs );
	}

	/**
	 * @inheritDoc
	 */
	public function getPrivacyPolicyUrl(): ?string {
		return 'https://www.facebook.com/privacy/policy';
	}

	/**
	 * @inheritDoc
	 */
	public function getCSPUrls(): array {
		return [
			'https://www.facebook.com'
		];
	}
}
