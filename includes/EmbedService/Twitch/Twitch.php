<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\EmbedService\Twitch;

use MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService;

class Twitch extends AbstractEmbedService {

	protected const DEFAULT_URL_ARGS = [];

	/**
	 * @inheritDoc
	 */
	public function getBaseUrl(): string {
		return 'https://player.twitch.tv/?channel=%1$s';
	}

	/**
	 * @inheritDoc
	 */
	public function getServiceKey(): string {
		return 'twitch';
	}

	/**
	 * @inheritDoc
	 */
	public function getDefaultWidth(): int {
		return 620;
	}

	/**
	 * @inheritDoc
	 */
	public function getDefaultHeight(): int {
		return 378;
	}

	/**
	 * @inheritDoc
	 */
	public function getAutoplayParameter(): array {
		return [ 'autoplay' => 'true' ];
	}

	/**
	 * @inheritDoc
	 */
	protected function getUrlRegex(): array {
		return [
			'#twitch\.tv/([\d\w-]+)(?:/\S+?)?#is'
		];
	}

	/**
	 * @inheritDoc
	 */
	protected function getIdRegex(): array {
		return [
			'#^([\d\w-]+)$#is'
		];
	}

	/**
	 * @inheritDoc
	 */
	public function getUrl(): string {
		$urlArgs = $this->urlArgs + static::DEFAULT_URL_ARGS;
		$urlArgs['parent'] = self::$config->get( 'ServerName' );

		return wfAppendQuery( sprintf( $this->getBaseUrl(), $this->getId() ), $urlArgs );
	}

	/**
	 * @inheritDoc
	 */
	public function getPrivacyPolicyUrl(): ?string {
		return 'https://www.twitch.tv/p/en/legal/privacy-notice/';
	}

	/**
	 * @inheritDoc
	 */
	public function getCSPUrls(): array {
		return [
			'https://player.twitch.tv'
		];
	}
}
