<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\Tests\EmbedService\TikTok;

use MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTokOEmbed;
use MediaWiki\Extension\EmbedVideo\EmbedVideoException;
use MediaWiki\Parser\ParserOptions;
use MediaWiki\Title\Title;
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
		$this->expectException( EmbedVideoException::class );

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
		$this->expectException( EmbedVideoException::class );
		new TikTokOEmbed( $this->invalidUrlId );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTokOEmbed::getUrl
	 * @return void
	 */
	public function testUrl() {
		$service = new TikTokOEmbed( $this->validUrlId );

		$this->assertSame( 'https://www.tiktok.com/player/v1/0123456789?autoplay=0&rel=0', $service->getUrl() );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEV
	 * @dataProvider provideConsentSettings
	 */
	public function testRendersLocalPlayerWithConfiguredConsent( bool|string $consent ): void {
		$this->overrideConfigValues( [
			'EmbedVideoRequireConsent' => $consent,
			'EmbedVideoFetchExternalThumbnails' => false,
		] );
		$options = ParserOptions::newFromAnon();
		$options->setTargetLanguage( $this->getServiceContainer()->getContentLanguage() );
		$output = $this->getServiceContainer()->getParser()->parse(
			'{{#ev:tiktokoembed|' . $this->validUrlId . '}}',
			Title::makeTitle( NS_MAIN, 'TikTok player consent test' ),
			$options
		);
		$html = $output->getContentHolderText();
		$this->assertStringContainsString( 'https://www.tiktok.com/player/v1/0123456789', $html );
		if ( $consent !== false ) {
			$this->assertStringContainsString( 'class="embedvideo-consent"', $html );
			$this->assertStringContainsString( 'data-mw-iframeconfig=', $html );
			$this->assertStringNotContainsString( '<iframe', $html );
		} else {
			$this->assertStringContainsString( '<iframe', $html );
			$this->assertStringNotContainsString( 'class="embedvideo-consent"', $html );
		}
	}

	public static function provideConsentSettings(): iterable {
		yield 'ask for consent' => [ true ];
		yield 'remember consent' => [ 'remember' ];
		yield 'no consent screen' => [ false ];
	}
}
