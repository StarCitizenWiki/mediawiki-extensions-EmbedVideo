<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\Tests\EmbedService;

use MediaWiki\Extension\EmbedVideo\EmbedService\EmbedServiceFactory;
use MediaWiki\Extension\EmbedVideo\EmbedService\ExternalVideo;
use MediaWiki\Extension\EmbedVideo\EmbedVideoException;
use MediaWikiIntegrationTestCase;

/**
 * @group EmbedVideo
 */
class ExternalVideoTest extends MediaWikiIntegrationTestCase {
	private const URL = 'https://media.example.test/videos/clip.mp4';

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\ExternalVideo::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\ExternalVideo::getUrlOrigin
	 * @dataProvider provideAllowedUrls
	 */
	public function testAllowedUrl( string|array $prefixes, string $url ): void {
		$this->overrideConfigValue( 'AllowExternalImagesFrom', $prefixes );

		$service = new ExternalVideo( $url );

		$this->assertSame( trim( $url ), $service->getId() );
	}

	public static function provideAllowedUrls(): iterable {
		yield 'origin prefix' => [ 'https://media.example.test', self::URL ];
		yield 'path prefixes' => [
			[ 'https://cdn.example.test/', 'https://media.example.test/videos/' ],
			self::URL,
		];
		yield 'trimmed URL' => [ 'https://media.example.test/videos/', ' ' . self::URL . ' ' ];
		yield 'protocol relative' => [ '//media.example.test/', '//media.example.test/clip.mp4' ];
		yield 'explicit port' => [ 'https://media.example.test:8443', 'https://media.example.test:8443/clip.mp4' ];
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\ExternalVideo::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\ExternalVideo::getUrlOrigin
	 * @dataProvider provideDisallowedUrls
	 */
	public function testDisallowedUrl( string|array $prefixes, string $url ): void {
		$this->overrideConfigValue( 'AllowExternalImagesFrom', $prefixes );

		$this->expectException( EmbedVideoException::class );
		new ExternalVideo( $url );
	}

	public static function provideDisallowedUrls(): iterable {
		yield 'no prefix' => [ '', self::URL ];
		yield 'empty entry' => [ [ '' ], self::URL ];
		yield 'different host' => [ 'https://cdn.example.test', self::URL ];
		yield 'different host with matching prefix' => [
			'https://media.example.test',
			'https://media.example.test.invalid/videos/clip.mp4',
		];
		yield 'different path' => [ 'https://media.example.test/images/', self::URL ];
		yield 'different port' => [ 'https://media.example.test', 'https://media.example.test:8443/clip.mp4' ];
		yield 'relative path' => [ '/videos/', '/videos/clip.mp4' ];
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\ExternalVideo::getBaseUrl
	 * @return void
	 */
	public function testGetBaseUrl() {
		$this->overrideConfigValue( 'AllowExternalImagesFrom', 'https://media.example.test/' );

		$service = EmbedServiceFactory::newFromName( 'external', self::URL );

		$this->assertSame( '', $service->getBaseUrl() );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\ExternalVideo::getCSPUrls
	 * @return void
	 */
	public function testGetCspUrls() {
		$this->overrideConfigValue( 'AllowExternalImagesFrom', 'https://media.example.test/' );

		$service = EmbedServiceFactory::newFromName( 'external', self::URL );

		$this->assertSame( [ self::URL ], $service->getCSPUrls() );
	}
}
