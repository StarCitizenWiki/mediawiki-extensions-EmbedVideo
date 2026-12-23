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
			'#\A(?:https?:)?//(?:www\.)?tiktok\.com/@[\w.-]+/video/([0-9]+)/?\z#i',
		];
	}

	/**
	 * @inheritDoc
	 */
	protected function getIdRegex(): array {
		return [
			'#\A([0-9]+)\z#',
		];
	}

	/**
	 * @inheritDoc
	 */
	public function getUrl(): string {
		// Keep the player paused and limit related videos to the current author.
		$args = array_replace( $this->urlArgs, [ 'autoplay' => '0', 'rel' => '0' ] );
		return wfAppendQuery( sprintf( $this->getBaseUrl(), $this->getId() ), $args );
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
			'https://www.tiktok.com',
		];
	}

}
