<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\EmbedService;

final class AmericanArchive extends AbstractEmbedService {

	/** @inheritDoc */
	public function getBaseUrl(): string {
		return 'https://americanarchive.org/embed/%1$s';
	}

	/** @inheritDoc */
	protected function getUrlRegex(): array {
		return [
			'~^(?:https?:)?//americanarchive\.org/(?:catalog|embed)/([a-z0-9-]+)(?:[?#].*)?$~iD',
		];
	}

	/** @inheritDoc */
	protected function getIdRegex(): array {
		return [ '~^([a-z0-9-]+)$~iD' ];
	}

	/** @inheritDoc */
	public function getUrlArgs(): string|false {
		parse_str( parse_url( trim( $this->unparsedId ), PHP_URL_QUERY ) ?? '', $query );
		$arguments = $this->urlArgs;
		foreach ( [ 'start', 'end' ] as $key ) {
			$value = $query[$key] ?? null;
			if ( is_string( $value ) && preg_match( '/^\d+(?:\.\d+)?$/D', $value ) ) {
				$arguments[$key] ??= $value;
			}
		}

		return $arguments ? http_build_query( $arguments ) : false;
	}

	/** @inheritDoc */
	public function getContentType(): ?string {
		return 'content';
	}

	/** @inheritDoc */
	public function getCSPUrls(): array {
		return [ 'https://americanarchive.org' ];
	}
}
