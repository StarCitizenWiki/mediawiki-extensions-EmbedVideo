<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\EmbedService;

final class Soop extends AbstractEmbedService {
	/** @inheritDoc */
	public function getBaseUrl(): string {
		return 'https://vod.sooplive.com/player/%1$s/embed';
	}

	/** @inheritDoc */
	protected function getUrlRegex(): array {
		return [
			'~\A(?:https?:)?//vod\.sooplive\.(?:com|co\.kr)/player/([0-9]+)(?:/embed)?/?(?:[?#].*)?\z~i',
		];
	}

	/** @inheritDoc */
	protected function getIdRegex(): array {
		return [ '~\A([0-9]+)\z~' ];
	}

	/** @inheritDoc */
	public function getUrlArgs(): string {
		return http_build_query( $this->urlArgs + [
			'showChat' => 'false',
			'autoPlay' => 'false',
			'mutePlay' => 'false',
		] );
	}

	/** @inheritDoc */
	public function getAutoplayParameter(): array {
		return [ 'autoPlay' => 'true' ];
	}

	/** @inheritDoc */
	public function getCSPUrls(): array {
		return [ 'https://vod.sooplive.com' ];
	}
}
