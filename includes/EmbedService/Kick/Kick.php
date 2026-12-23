<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\EmbedService\Kick;

use MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService;

class Kick extends AbstractEmbedService {

	/**
	 * @inheritDoc
	 */
	public function getBaseUrl(): string {
		return 'https://player.kick.com/%1$s';
	}

	/**
	 * @inheritDoc
	 */
	public function getServiceKey(): string {
		return 'kick';
	}

	/**
	 * @inheritDoc
	 */
	protected function getUrlRegex(): array {
		// Clip share links can use a query parameter on the channel URL.
		return [
			'#\A(?:https?:)?//(?:(?:www|player)\.)?kick\.com/([a-z0-9_-]+)/?\z#i',
		];
	}

	/**
	 * @inheritDoc
	 */
	protected function getIdRegex(): array {
		return [
			'#\A([a-z0-9_-]+)\z#i',
		];
	}

	/**
	 * @inheritDoc
	 */
	public function getPrivacyPolicyUrl(): ?string {
		return 'https://kick.com/privacy-policy';
	}

	/**
	 * @inheritDoc
	 */
	public function getCSPUrls(): array {
		return [
			'https://player.kick.com',
		];
	}
}
