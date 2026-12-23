<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\Tests\EmbedService\TikTok;

use MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTokOEmbed;
use MediaWiki\Extension\EmbedVideo\EmbedVideoException;
use MediaWikiIntegrationTestCase;

/**
 * @group EmbedVideo
 */
class TikTokOEmbedTest extends MediaWikiIntegrationTestCase {

	/**
	 * A valid ID
	 * @var string
	 */
	private string $validId = '0123456789';

	/**
	 * An invalid id
	 * @var string
	 */
	private string $invalidId = '!Foo-Bar';

	/**
	 * A valid url containing an id
	 * @var string
	 */
	private string $validUrlId = 'https://www.tiktok.com/@channel/video/0123456789';

	/**
	 * An invalid url
	 * @var string
	 */
	private string $invalidUrlId = 'https://www.tiktok.com/!vid#eo';

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @return void
	 */
	public function testInvalidId() {
		$this->expectException( InvalidArgumentException::class );

		new TikTokOEmbed( $this->invalidId );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTokOEmbed::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTokOEmbed::getIdRegex
	 * @return void
	 */
	public function testValidId() {
		$service = new TikTokOEmbed( $this->validId );

		$this->assertInstanceOf( TikTokOEmbed::class, $service );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTokOEmbed::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTokOEmbed::getIdRegex
	 * @return void
	 */
	public function testValidUrlId() {
		$service = new TikTokOEmbed( $this->validUrlId );

		$this->assertInstanceOf( TikTokOEmbed::class, $service );
		$this->assertEquals( $this->validId, $service->parseVideoID( $this->validUrlId ) );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTokOEmbed::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTokOEmbed::getIdRegex
	 * @return void
	 */
	public function testInvalidUrlId() {
		$this->expectException( InvalidArgumentException::class );
		new TikTokOEmbed( $this->invalidUrlId );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTokOEmbed::getUrl
	 * @return void
	 */
	public function testUrl() {
		$service = new TikTokOEmbed( $this->validUrlId );

		$this->assertStringContainsString( 'https://www.tiktok.com/oembed?url=', $service->getUrl() );
	}
}
