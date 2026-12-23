<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\Tests\EmbedService\Kick;

use Exception;
use MediaWiki\Extension\EmbedVideo\EmbedService\Kick\Kick;
use MediaWiki\Extension\EmbedVideo\EmbedVideo;
use MediaWiki\Extension\EmbedVideo\EmbedVideoException;
use MediaWiki\Parser\ParserOptions;
use MediaWiki\Parser\PPCustomFrame_Hash;
use MediaWikiIntegrationTestCase;

/**
 * @group EmbedVideo
 */
class KickTest extends MediaWikiIntegrationTestCase {

	/**
	 * A valid ID
	 * @var string
	 */
	private string $validId = '012-foo-123';

	/**
	 * An invalid id
	 * @var string
	 */
	private string $invalidId = '!Foo-Bar';

	/**
	 * A valid url containing an id
	 * @var string
	 */
	private string $validUrlId = 'https://kick.com/012-foo-123';

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @return void
	 */
	public function testInvalidId() {
		$this->expectException( EmbedVideoException::class );

		new Kick( $this->invalidId );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Kick\Kick::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Kick\Kick::getIdRegex
	 * @return void
	 */
	public function testValidId() {
		$service = new Kick( $this->validId );

		$this->assertInstanceOf( Kick::class, $service );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Kick\Kick::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Kick\Kick::getIdRegex
	 * @return void
	 */
	public function testValidUrlId() {
		$service = new Kick( $this->validUrlId );

		$this->assertInstanceOf( Kick::class, $service );
		$this->assertEquals( $this->validId, $service->parseVideoID( $this->validUrlId ) );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Kick\Kick::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Kick\Kick::getIdRegex
	 * @dataProvider provideInvalidUrls
	 */
	public function testInvalidUrlId( string $url ): void {
		$this->expectException( EmbedVideoException::class );
		new Kick( $url );
	}

	public static function provideInvalidUrls(): iterable {
		yield 'invalid channel' => [ 'https://kick.com/!vid#eo' ];
		yield 'channel VOD' => [ 'https://kick.com/012-foo-123/videos/01900000-0000-7000-8000-000000000000' ];
		yield 'direct VOD' => [ 'https://kick.com/video/01900000-0000-7000-8000-000000000000' ];
		yield 'clip path' => [ 'https://kick.com/012-foo-123/clips/clip_1234' ];
		yield 'clip query' => [ 'https://kick.com/012-foo-123?clip=clip_1234' ];
		yield 'unrelated host' => [ 'https://notkick.com/012-foo-123' ];
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Kick\Kick::getUrl
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Kick\Kick::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Kick\Kick::getIdRegex
	 * @return void
	 */
	public function testUrl() {
		$service = new Kick( $this->validUrlId );

		$this->assertSame( 'https://player.kick.com/012-foo-123', $service->getUrl() );
		$this->assertSame( $this->validId, $service->parseVideoID( 'https://player.kick.com/012-foo-123/' ) );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::getUrl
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
	public function testEvuWithoutChannelReturnsInlineError(): void {
		$parser = $this->getServiceContainer()->getParser();
		$parser->setOptions( ParserOptions::newFromAnon() );
		$parser->clearState();

		$out = EmbedVideo::parseEVU(
			$parser,
			new PPCustomFrame_Hash( $parser->getPreprocessor(), [] ),
			[ 'https://kick.com/' ]
		);

		$this->assertSame( [
			'Provided ID could not be validated.',
			'noparse' => true,
			'isHTML' => true,
		], $out );
	}
}
