<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\EmbedService;

final class Facebook extends AbstractEmbedService {

	/**
	 * @inheritDoc
	 */
	public function getBaseUrl(): string {
		return 'https://www.facebook.com/plugins/video.php';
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
			'#\A(?:https?:)?//(?:(?:www|m)\.)?facebook\.com/reel/([0-9]+)\z#i',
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
		// Use the validated reel ID even if the caller supplied an href option.
		$args = array_replace( $this->urlArgs, [
			'href' => 'https://www.facebook.com/reel/' . $this->getId(),
			'autoplay' => '0',
			'width' => $this->getWidth(),
			'height' => $this->getHeight(),
		] );
		return wfAppendQuery( $this->getBaseUrl(), $args );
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
			'https://www.facebook.com',
		];
	}
}
