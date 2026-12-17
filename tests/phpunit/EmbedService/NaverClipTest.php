<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\Tests\EmbedService;

use MediaWiki\Extension\EmbedVideo\EmbedService\EmbedServiceFactory;
use MediaWiki\Extension\EmbedVideo\EmbedService\NaverClip;
use MediaWiki\Extension\EmbedVideo\EmbedService\NaverTV;
use MediaWiki\Extension\EmbedVideo\EmbedVideoException;
use MediaWikiIntegrationTestCase;

/**
 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\NaverClip
 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\NaverTV
 * @group EmbedVideo
 */
class NaverClipTest extends MediaWikiIntegrationTestCase {
	private const NATIVE_ID = '845958629AFDD6F7CC81B9F35E9BB7398AFC';
	private const MIGRATED_ID = 'CBCB7F2FF83308B9EE53110A5FA877A403EC';
	private const PLAYER = 'https://m.naver.com/shorts/oembed/?seedMediaId=';

	public function testCanonicalUrl(): void {
		foreach ( [
			self::NATIVE_ID,
			'https://m.naver.com/shorts/?serviceType=CLIP&seedMediaId=' . self::NATIVE_ID,
			self::PLAYER . self::NATIVE_ID . '&amp;serviceType=CLIP',
		] as $input ) {
			$service = EmbedServiceFactory::newFromName( 'naverclip', $input );
			$this->assertInstanceOf( NaverClip::class, $service );
			$this->assertSame( self::PLAYER . self::NATIVE_ID . '&serviceType=CLIP', $service->getUrl() );
		}

		$service = EmbedServiceFactory::newFromName(
			'm.naver',
			'https://m.naver.com/shorts/?seedMediaId=' . self::MIGRATED_ID . '&serviceType=NTV&recType=AIRS'
		);
		$this->assertSame( self::PLAYER . self::MIGRATED_ID . '&serviceType=NTV', $service->getUrl() );
	}

	/**
	 * @dataProvider provideUnsupportedInput
	 */
	public function testRejectsUnsupportedInput( string $input ): void {
		$this->expectException( EmbedVideoException::class );
		new NaverClip( $input );
	}

	public static function provideUnsupportedInput(): iterable {
		yield 'NaverTV ID' => [ '90661908' ];
		yield 'lookalike host' => [ 'https://m.naver.com.example.org/shorts/?seedMediaId=' . self::NATIVE_ID ];
		yield 'unsupported path' => [ 'https://m.naver.com/other/?seedMediaId=' . self::NATIVE_ID ];
		yield 'unsupported service type' => [ self::PLAYER . self::NATIVE_ID . '&serviceType=OTHER' ];
		yield 'malformed ID' => [ self::PLAYER . 'invalid' ];
	}

	public function testLegacyRedirectHost(): void {
		$service = new NaverTV( '90661908' );
		$this->assertSame( '//tv.naver.com/embed/90661908', $service->getUrl() );
		$this->assertContains( 'https://m.naver.com', $service->getCSPUrls() );
	}
}
