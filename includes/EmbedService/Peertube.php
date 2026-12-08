<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\EmbedService;

final class Peertube extends AbstractEmbedService {
	private const VIDEO_ID_PATTERN = '[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}|[a-z0-9]+';

	/** @inheritDoc */
	protected $additionalIframeAttributes = [
		'allow' => 'fullscreen; autoplay',
		'style' => 'border:0px;',
		'sandbox' => 'allow-same-origin allow-scripts allow-popups allow-forms',
	];

	/**
	 * @inheritDoc
	 */
	public function getBaseUrl(): string {
		return 'https://peertube.tv/videos/embed/%1$s';
	}

	/**
	 * @inheritDoc
	 */
	public function getServiceKey(): string {
		return 'peertube';
	}

	/**
	 * @inheritDoc
	 */
	public function getDefaultWidth(): int {
		return 560;
	}

	/**
	 * @inheritDoc
	 */
	public function getDefaultHeight(): int {
		return 315;
	}

	/**
	 * @inheritDoc
	 */
	protected function getUrlRegex(): array {
		return [
			'~\Ahttps?://(?:www\.)?peertube\.tv/(?:videos/embed|w)/(' . self::VIDEO_ID_PATTERN . ')(?=[/?#]|\z)~i',
		];
	}

	/**
	 * @inheritDoc
	 */
	protected function getIdRegex(): array {
		return [
			'~\A(' . self::VIDEO_ID_PATTERN . ')\z~i',
		];
	}

	/**
	 * @inheritDoc
	 */
	public function getPrivacyPolicyUrl(): ?string {
		return 'https://framasoft.org/en/legals/';
	}

	/**
	 * @inheritDoc
	 */
	public function getCSPUrls(): array {
		return [
			'https://peertube.tv',
			'https://www.peertube.tv',
		];
	}
}
