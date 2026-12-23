<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\Tests\EmbedService;

use Exception;
use MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTok;
use MediaWiki\Extension\EmbedVideo\EmbedVideo;
use MediaWiki\Extension\EmbedVideo\EmbedVideoException;
use MediaWiki\Parser\ParserOptions;
use MediaWiki\Parser\PPCustomFrame_Hash;
use MediaWikiIntegrationTestCase;

/**
 * @group EmbedVideo
 */
class TikTokTest extends MediaWikiIntegrationTestCase {

	/**
	 * A valid ID
	 * @var string
	 */
	private string $validId = '0123456789';

	/**
	 * An invalid id
	 * @var string
	 */
	private string $invalidId = '<Foo>';

	/**
	 * A valid url containing an id
	 * @var string
	 */
	private const VALID_POST_URL = 'https://www.tiktok.com/@tiktok/video/0123456789';

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @return void
	 */
	public function testInvalidId() {
		$this->expectException( EmbedVideoException::class );

		new TikTok( $this->invalidId );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTok::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTok::getIdRegex
	 * @return void
	 */
	public function testValidId() {
		$service = new TikTok( $this->validId );

		$this->assertInstanceOf( TikTok::class, $service );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTok::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTok::getIdRegex
	 * @return void
	 */
	public function testValidUrlId() {
		$service = new TikTok( self::VALID_POST_URL );

		$this->assertInstanceOf( TikTok::class, $service );
		$this->assertSame( $this->validId, $service->parseVideoID( self::VALID_POST_URL ) );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTok::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTok::getIdRegex
	 * @dataProvider provideInvalidPostUrls
	 */
	public function testInvalidUrlId( string $url ): void {
		$this->expectException( EmbedVideoException::class );
		new TikTok( $url );
	}

	public static function provideInvalidPostUrls(): iterable {
		yield 'non-numeric ID' => [ 'https://www.tiktok.com/@tiktok/video/!vid#eo' ];
		yield 'player URL' => [ 'https://www.tiktok.com/player/v1/0123456789' ];
		yield 'post URL with query string' => [ self::VALID_POST_URL . '?lang=en' ];
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTok::getUrl
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTok::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTok::getIdRegex
	 * @return void
	 */
	public function testUrl() {
		$service = new TikTok( self::VALID_POST_URL );

		$this->assertSame( 'https://www.tiktok.com/player/v1/0123456789?autoplay=0&rel=0', $service->getUrl() );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\TikTok\TikTok::getUrl
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEVU
	 * @dataProvider provideCleanPostUrls
	 * @throws Exception
	 */
	public function testEvu( string $url ): void {
		$parser = $this->getServiceContainer()->getParser();
		$parser->setOptions( ParserOptions::newFromAnon() );
		$parser->clearState();

		$out = EmbedVideo::parseEVU(
			$parser,
			new PPCustomFrame_Hash( $parser->getPreprocessor(), [] ),
			[ $url ]
		);

		$this->assertIsArray( $out );
		$this->assertCount( 2, $out );
		$this->assertContains( 'https://www.tiktok.com', $parser->getOutput()->getExtraCSPDefaultSrcs() );
		$this->assertStringContainsString(
			$this->validId,
			$parser->getStripState()->unstripNoWiki( $out[0] )
		);
	}

	public static function provideCleanPostUrls(): iterable {
		yield 'plain post URL' => [ self::VALID_POST_URL ];
		yield 'username with a period' => [ 'https://www.tiktok.com/@tik.tok/video/0123456789' ];
		yield 'trailing slash' => [ self::VALID_POST_URL . '/' ];
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEVU
	 */
	public function testEvuWithoutVideoIdReturnsInlineError(): void {
		$parser = $this->getServiceContainer()->getParser();
		$parser->setOptions( ParserOptions::newFromAnon() );
		$parser->clearState();

		$out = EmbedVideo::parseEVU(
			$parser,
			new PPCustomFrame_Hash( $parser->getPreprocessor(), [] ),
			[ 'https://www.tiktok.com/@tiktok/video/' ]
		);

		$this->assertSame( [
			'Provided ID could not be validated.',
			'noparse' => true,
			'isHTML' => true,
		], $out );
	}
}
