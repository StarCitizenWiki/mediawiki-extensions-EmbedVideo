<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\EmbedService;

final class SoundCloud extends AbstractEmbedService {
	private const PLAYER_URL = 'https://w.soundcloud.com/player/';

	/**
	 * @inheritDoc
	 */
	protected $additionalIframeAttributes = [
		'scrolling' => 'no',
	];

	/**
	 * @inheritDoc
	 */
	public function getUrl(): string {
		$options = array_replace( $this->getDefaultOptions(), $this->urlArgs );
		$query = [ 'url' => $this->getId() ] + $options;
		return self::PLAYER_URL . '?' . http_build_query( $query, arg_separator: '&' );
	}

	/**
	 * @inheritDoc
	 */
	public function getBaseUrl(): string {
		$options = http_build_query( $this->getDefaultOptions(), arg_separator: '&' );
		return self::PLAYER_URL . '?url=%1$s&' . $options;
	}

	/**
	 * @return string[]
	 */
	private function getDefaultOptions(): array {
		return [
			'auto_play' => 'false',
			'hide_related' => 'false',
			'show_comments' => 'true',
			'show_user' => 'true',
			'show_reposts' => 'false',
			'visual' => 'true',
		];
	}

	/**
	 * @inheritDoc
	 */
	public function getAutoplayParameter(): array {
		return [ 'auto_play' => 'true' ];
	}

	/**
	 * @inheritDoc
	 */
	public function getDefaultWidth(): int {
		return 186;
	}

	/**
	 * @inheritDoc
	 */
	public function getDefaultHeight(): int {
		return 496;
	}

	/**
	 * @inheritDoc
	 */
	protected function getUrlRegex(): array {
		return [
			'#^(https://soundcloud\.com(?:/[\w\-\.]+){2,5})/?(?:\?.*)?$#is',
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
		return 'https://soundcloud.com/pages/privacy';
	}

	/**
	 * @inheritDoc
	 */
	public function getCSPUrls(): array {
		return [
			'https://i1.sndcdn.com',
			'https://w.soundcloud.com',
		];
	}
}
