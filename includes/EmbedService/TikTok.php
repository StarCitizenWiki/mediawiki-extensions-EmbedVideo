<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\EmbedService;

final class TikTok extends AbstractEmbedService {

	/**
	 * @inheritDoc
	 */
	public function getBaseUrl(): string {
		return 'https://www.tiktok.com/player/v1/%1$s';
	}

	/**
	 * @inheritDoc
	 */
	protected function getUrlRegex(): array {
		return [
			'#\A(?:https?:)?//(?:www\.)?tiktok\.com/player/v1/([0-9]+)/?(?:[?\#][^\s]*)?\z#i',
			'#\A(?:https?:)?//(?:www\.)?tiktok\.com/@[\w.-]+/video/([0-9]+)/?(?:[?\#][^\s]*)?\z#i',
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
