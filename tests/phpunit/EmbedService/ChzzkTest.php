<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\Tests\EmbedService;

use MediaWiki\Extension\EmbedVideo\EmbedService\Chzzk;
use MediaWiki\Extension\EmbedVideo\EmbedService\EmbedServiceFactory;
use MediaWiki\Extension\EmbedVideo\EmbedVideoException;
use MediaWikiIntegrationTestCase;

/**
 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Chzzk
 * @group EmbedVideo
 */
class ChzzkTest extends MediaWikiIntegrationTestCase {
	private const ID = 'NEHFo5st3l';
	private const PLAYER = 'https://chzzk.naver.com/embed/clip/' . self::ID;

	public function testCanonicalUrl(): void {
		foreach ( [
			self::ID,
			'https://chzzk.naver.com/clips/' . self::ID . '?tracking_code=share',
			'https://m.chzzk.naver.com/clips/' . self::ID,
			self::PLAYER,
		] as $input ) {
			$service = EmbedServiceFactory::newFromName( 'chzzk', $input );
			$this->assertInstanceOf( Chzzk::class, $service );
			$this->assertSame( self::PLAYER, $service->getUrl() );
		}

		$service = EmbedServiceFactory::newFromName( 'chzzk.naver', self::PLAYER );
		$this->assertSame( self::PLAYER, $service->getUrl() );
		$this->assertContains( 'https://chzzk.naver.com', $service->getCSPUrls() );
	}

	/**
	 * @dataProvider provideUnsupportedInput
	 */
	public function testRejectsUnsupportedInput( string $input ): void {
		$this->expectException( EmbedVideoException::class );
		new Chzzk( $input );
	}

	public static function provideUnsupportedInput(): iterable {
		yield 'lookalike host' => [ 'https://chzzk.naver.com.example.org/clips/' . self::ID ];
		yield 'live stream' => [ 'https://chzzk.naver.com/live/c42cd75ec4855a9edf204a407c3c1dd2' ];
		yield 'full video' => [ 'https://chzzk.naver.com/video/15097280' ];
		yield 'unexpected path' => [ self::PLAYER . '/other' ];
	}
}
