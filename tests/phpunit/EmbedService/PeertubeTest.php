<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\Tests\EmbedService;

use MediaWiki\Extension\EmbedVideo\EmbedService\Peertube;
use MediaWiki\Extension\EmbedVideo\EmbedVideo;
use MediaWiki\Extension\EmbedVideo\EmbedVideoException;
use MediaWiki\Parser\ParserOptions;
use MediaWiki\Parser\PPCustomFrame_Hash;
use MediaWikiIntegrationTestCase;

/**
 * @group EmbedVideo
 */
class PeertubeTest extends MediaWikiIntegrationTestCase {

	/**
	 * A valid ID
	 * @var string
	 */
	private string $validId = 'oLTHURYb8rAe9SnRAFFaLo';

	/**
	 * An invalid id
	 * @var string
	 */
	private string $invalidId = 'Foo-Bar';

	/**
	 * A valid url containing an id
	 * @var string
	 */
	private string $validUrlId = 'https://peertube.tv/videos/embed/oLTHURYb8rAe9SnRAFFaLo';

	/**
	 * An invalid url
	 * @var string
	 */
	private string $invalidUrlId = 'https://peertube.tv/embed/oLTHURYb8rAe9SnRAFFaLo';

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @return void
	 */
	public function testInvalidId() {
		$this->expectException( EmbedVideoException::class );

		new Peertube( $this->invalidId );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Peertube::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Peertube::getIdRegex
	 * @return void
	 */
	public function testValidId() {
		$service = new Peertube( $this->validId );

		$this->assertInstanceOf( Peertube::class, $service );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Peertube::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Peertube::getIdRegex
	 * @return void
	 */
	public function testValidUrlId() {
		$service = new Peertube( $this->validUrlId );

		$this->assertInstanceOf( Peertube::class, $service );
		$this->assertEquals( $this->validId, $service->parseVideoID( $this->validUrlId ) );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Peertube::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Peertube::getIdRegex
	 * @return void
	 */
	public function testInvalidUrlId() {
		$this->expectException( EmbedVideoException::class );
		new Peertube( $this->invalidUrlId );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::getUrl
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Peertube
	 * @dataProvider provideEmbedUrls
	 */
	public function testUrl( string $input, string $expected ): void {
		$this->assertSame( $expected, ( new Peertube( $input ) )->getUrl() );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEVU
	 */
	public function testEvuWatchUrl(): void {
		$parser = $this->getServiceContainer()->getParser();
		$parser->setOptions( ParserOptions::newFromAnon() );
		$parser->clearState();

		$output = EmbedVideo::parseEVU(
			$parser,
			new PPCustomFrame_Hash( $parser->getPreprocessor(), [] ),
			[ 'https://peertube.tv/w/' . $this->validId ]
		);

		$this->assertCount( 2, $output );
		$this->assertStringContainsString(
			$this->validUrlId,
			$parser->getStripState()->unstripNoWiki( $output[0] )
		);
	}

	public static function provideEmbedUrls(): array {
		$prefix = 'https://peertube.tv/videos/embed/';
		$shortId = 'oLTHURYb8rAe9SnRAFFaLo';
		$uuid = 'b92c4508-faeb-11e9-bc4c-93211a9e934f';

		return [
			'short ID' => [ $shortId, $prefix . $shortId ],
			'short embed URL' => [ $prefix . $shortId, $prefix . $shortId ],
			'bare UUID' => [ $uuid, $prefix . $uuid ],
			'UUID embed URL' => [ $prefix . $uuid, $prefix . $uuid ],
			'UUID with query' => [ $prefix . $uuid . '?autoplay=1', $prefix . $uuid ],
			'watch URL' => [ 'https://peertube.tv/w/' . $shortId, $prefix . $shortId ],
			'watch URL with slash and fragment' => [
				'https://www.peertube.tv/w/' . $shortId . '/#fragment', $prefix . $shortId,
			],
		];
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Peertube::getUrlRegex
	 * @dataProvider provideInvalidUrlSuffixes
	 */
	public function testRejectsPartialUrlId( string $suffix ): void {
		$this->expectException( EmbedVideoException::class );
		new Peertube( $this->validUrlId . $suffix );
	}

	public static function provideInvalidUrlSuffixes(): array {
		return [ [ '-invalid' ], [ '.invalid' ], [ '%2Finvalid' ] ];
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::getIframeAttributes
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Peertube
	 */
	public function testIframePermissions(): void {
		$service = new Peertube( $this->validId );
		$permissions = array_map( 'trim', explode( ';', $service->getIframeAttributes()['allow'] ) );
		$this->assertContains( 'fullscreen', $permissions );
		$this->assertContains( 'autoplay', $permissions );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Peertube::getServiceKey
	 * @return void
	 */
	public function testServiceKey() {
		$service = new Peertube( $this->validUrlId );
		$this->assertEquals( 'peertube', $service->getServiceKey() );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Peertube::getCSPUrls
	 * @return void
	 */
	public function testGetCspUrls() {
		$service = new Peertube( $this->validUrlId );
		$this->assertEquals( [ 'https://peertube.tv', 'https://www.peertube.tv' ], $service->getCSPUrls() );
	}
}
