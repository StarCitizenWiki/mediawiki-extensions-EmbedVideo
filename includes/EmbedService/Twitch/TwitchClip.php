<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\EmbedService\Twitch;

final class TwitchClip extends Twitch {

	protected const DEFAULT_URL_ARGS = [ 'autoplay' => 'false' ];

	/**
	 * @inheritDoc
	 */
	public function getBaseUrl(): string {
		return 'https://clips.twitch.tv/embed?clip=%1$s';
	}

	/**
	 * @inheritDoc
	 */
	protected function getUrlRegex(): array {
		return [
			'#twitch\.tv/(?:[\d\w-]+)/(?:clip/)([\d\w-]+)?#is'
		];
	}

	/**
	 * @inheritDoc
	 */
	public function getCSPUrls(): array {
		return [
			'https://player.twitch.tv',
			'https://clips.twitch.tv',
		];
	}
}
