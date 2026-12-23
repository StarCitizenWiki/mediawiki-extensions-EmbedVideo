<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\Tests\EmbedService;

use Exception;
use MediaWiki\Extension\EmbedVideo\EmbedService\Facebook;
use MediaWiki\Extension\EmbedVideo\EmbedVideo;
use MediaWiki\Extension\EmbedVideo\EmbedVideoException;
use MediaWiki\Parser\ParserOptions;
use MediaWiki\Parser\PPCustomFrame_Hash;
use MediaWikiIntegrationTestCase;

/**
 * @group EmbedVideo
 */
class FacebookTest extends MediaWikiIntegrationTestCase {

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
	private string $validUrlId = 'https://www.facebook.com/reel/0123456789';

	/**
	 * An invalid url
	 * @var string
	 */
	private string $invalidUrlId = 'https://www.facebook.com/!vid#eo';

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @return void
	 */
	public function testInvalidId() {
		$this->expectException( EmbedVideoException::class );

		new Facebook( $this->invalidId );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Facebook::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Facebook::getIdRegex
	 * @return void
	 */
	public function testValidId() {
		$service = new Facebook( $this->validId );

		$this->assertInstanceOf( Facebook::class, $service );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Facebook::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Facebook::getIdRegex
	 * @return void
	 */
	public function testValidUrlId() {
		$service = new Facebook( $this->validUrlId );

		$this->assertInstanceOf( Facebook::class, $service );
		$this->assertEquals( $this->validId, $service->parseVideoID( $this->validUrlId ) );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Facebook::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Facebook::getIdRegex
	 * @return void
	 */
	public function testInvalidUrlId() {
		$this->expectException( EmbedVideoException::class );
		new Facebook( $this->invalidUrlId );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Facebook::getUrl
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Facebook::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Facebook::getIdRegex
	 * @return void
	 */
	public function testUrl(): void {
		$service = new Facebook( $this->validUrlId );
		$service->setWidth( 320 );
		$service->setHeight( 560 );
		$service->setUrlArgs( [
			'href' => 'https://www.facebook.com/reel/12345',
			'autoplay' => '1',
			'show_text' => 'true',
		] );

		$url = $service->getUrl();
		$this->assertStringStartsWith( 'https://www.facebook.com/plugins/video.php?', $url );
		$this->assertSame( 1, substr_count( $url, 'href=' ) );
		parse_str( parse_url( $url, PHP_URL_QUERY ), $query );
		$this->assertSame( $this->validUrlId, $query['href'] );
		$this->assertSame( '0', $query['autoplay'] );
		$this->assertSame( '320', $query['width'] );
		$this->assertSame( '560', $query['height'] );
		$this->assertSame( 'true', $query['show_text'] );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Facebook::getUrl
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEVU
	 * @return void
	 * @throws Exception
	 */
	public function testEvu(): void {
		$parser = $this->getServiceContainer()->getParser();
		$parser->setOptions( ParserOptions::newFromAnon() );
		$parser->clearState();

		$out = EmbedVideo::parseEVU(
			$parser,
			new PPCustomFrame_Hash( $parser->getPreprocessor(), [] ),
			[ $this->validUrlId ]
		);

		$this->assertIsArray( $out );
		$this->assertCount( 2, $out );
		$this->assertStringContainsString(
			$this->validId,
			$parser->getStripState()->unstripNoWiki( $out[0] )
		);
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEVU
	 */
	public function testEvuWithoutReelIdReturnsInlineError(): void {
		$parser = $this->getServiceContainer()->getParser();
		$parser->setOptions( ParserOptions::newFromAnon() );
		$parser->clearState();

		$out = EmbedVideo::parseEVU(
			$parser,
			new PPCustomFrame_Hash( $parser->getPreprocessor(), [] ),
			[ 'https://www.facebook.com/reel/' ]
		);

		$this->assertSame( [
			'Provided ID could not be validated.',
			'noparse' => true,
			'isHTML' => true,
		], $out );
	}
}
