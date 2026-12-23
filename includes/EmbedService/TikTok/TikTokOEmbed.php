<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\EmbedService\TikTok;

use MediaWiki\Extension\EmbedVideo\EmbedService\OEmbedServiceInterface;

/**
 * This should merely be an example
 */
final class TikTokOEmbed extends TikTok implements OEmbedServiceInterface {
	/**
	 * @inheritDoc
	 */
	public function getUrl(): string {
		return sprintf(
			'https://www.tiktok.com/oembed?url=%s&width=%d&maxwidth=%d',
			htmlentities( sprintf( 'https://www.tiktok.com/@tiktok/video/%s', $this->getId() ), ENT_QUOTES ),
			$this->getWidth(),
			$this->getHeight(),
		);
	}
}
