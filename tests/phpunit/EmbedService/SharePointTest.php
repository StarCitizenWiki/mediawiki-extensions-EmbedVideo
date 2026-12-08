<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\Tests\EmbedService;

use MediaWiki\Extension\EmbedVideo\EmbedService\SharePoint;
use MediaWiki\Extension\EmbedVideo\EmbedVideoException;
use MediaWikiIntegrationTestCase;

/**
 * @group EmbedVideo
 */
class SharePointTest extends MediaWikiIntegrationTestCase {

	/**
	 * A valid url containing an id
	 * @var string
	 */
	private string $validUrlId = 'https://sub.sharepoint.com/sites/anything.mp4';

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\SharePoint::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\SharePoint::getIdRegex
	 * @return void
	 */
	public function testValidUrlId() {
		$service = new SharePoint( $this->validUrlId );

		$this->assertSame( $this->validUrlId, $service->getUrl() );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\SharePoint::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\SharePoint::getIdRegex
	 * @dataProvider provideInvalidUrls
	 */
	public function testInvalidUrlId( string $url ): void {
		$this->expectException( EmbedVideoException::class );
		new SharePoint( $url );
	}

	public static function provideInvalidUrls(): iterable {
		yield 'wrong path' => [ 'https://sub.sharepoint.com/anything.mp4' ];
		yield 'wrong host' => [ 'https://media.example.test/sites/anything.mp4' ];
		yield 'hostname separator is not a dot' => [ 'https://sub.sharepoint-com/sites/anything.mp4' ];
	}
}
