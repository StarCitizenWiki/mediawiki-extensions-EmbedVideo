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
			'{{#ev:tiktokoembed|' . $this->validUrlId . '|320x560}}',
			Title::makeTitle( NS_MAIN, 'TikTok player consent test' ),
			$options
		);
		$html = $output->getContentHolderText();
		$this->assertStringContainsString( 'https://www.tiktok.com/player/v1/0123456789', $html );
		$this->assertContains( 'https://www.tiktok.com', $output->getExtraCSPDefaultSrcs() );
		if ( $consent !== false ) {
			$this->assertStringContainsString( 'class="embedvideo-consent"', $html );
			$this->assertStringNotContainsString( '<iframe', $html );
			$config = $this->readIframeConfig( $html );
			$this->assertSame( 320, $config['width'] );
			$this->assertSame( 560, $config['height'] );
		} else {
			$this->assertMatchesRegularExpression( '/<iframe\b[^>]*\bwidth="320"[^>]*\bheight="560"/', $html );
			$this->assertStringNotContainsString( 'class="embedvideo-consent"', $html );
		}
	}

	public static function provideConsentSettings(): iterable {
		yield 'ask for consent' => [ true ];
		yield 'remember consent' => [ 'remember' ];
		yield 'no consent screen' => [ false ];
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEVL
	 */
	public function testVideoLinkUsesPlayerUrlAndRegistersCsp(): void {
		$this->overrideConfigValue( 'EmbedVideoRequireConsent', true );
		$options = ParserOptions::newFromAnon();
		$options->setTargetLanguage( $this->getServiceContainer()->getContentLanguage() );
		$output = $this->getServiceContainer()->getParser()->parse(
			'{{#evl:' . $this->validUrlId . '|Watch|service=tiktokoembed}}',
			Title::makeTitle( NS_MAIN, 'TikTok video link test' ),
			$options
		);

		$config = $this->readIframeConfig( $output->getContentHolderText() );
		$this->assertSame( 'https://www.tiktok.com/player/v1/0123456789?autoplay=0&rel=0', $config['src'] );
		$this->assertContains( 'https://www.tiktok.com', $output->getExtraCSPDefaultSrcs() );
	}

	private function readIframeConfig( string $html ): array {
		$this->assertSame( 1, preg_match( '/data-mw-iframeconfig="([^"]+)"/', $html, $matches ) );
		return json_decode( html_entity_decode( $matches[1], ENT_QUOTES ), true, 512, JSON_THROW_ON_ERROR );
	}
}
