<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\EmbedService;

final class Chzzk extends AbstractEmbedService {
	/**
	 * @inheritDoc
	 */
	public function getBaseUrl(): string {
		return 'https://chzzk.naver.com/embed/clip/%1$s';
	}

	/**
	 * @inheritDoc
	 */
	protected function getUrlRegex(): array {
		return [
			'~\A(?:https?:)?//(?:m\.)?chzzk\.naver\.com/(?:clips|embed/clip)/([A-Za-z0-9_-]+)/?(?:[?#][^\s]*)?\z~i',
		];
	}

	/**
	 * @inheritDoc
	 */
	protected function getIdRegex(): array {
		return [ '~\A([A-Za-z0-9_-]+)\z~' ];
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
		return [ 'https://chzzk.naver.com' ];
	}
}
