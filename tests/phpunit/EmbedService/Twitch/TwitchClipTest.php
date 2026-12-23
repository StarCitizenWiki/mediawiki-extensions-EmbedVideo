<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\Tests\EmbedService\Spotify;

use MediaWiki\Extension\EmbedVideo\EmbedService\Twitch\TwitchClip;
use MediaWiki\Extension\EmbedVideo\EmbedVideoException;
use MediaWikiIntegrationTestCase;

/**
 * @group EmbedVideo
 */
class TwitchClipTest extends MediaWikiIntegrationTestCase {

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
	private string $validUrlId = 'https://twitch.tv/channel/clip/012-foo-123';

	/**
	 * An invalid url
	 * @var string
	 */
	private string $invalidUrlId = 'https://twitch.tv/!vid#eo';

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @return void
	 */
	public function testInvalidId() {
		$this->expectException( EmbedVideoException::class );

		new TwitchClip( $this->invalidId );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Twitch\TwitchClip::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Twitch\TwitchClip::getIdRegex
	 * @return void
	 */
	public function testValidId() {
		$service = new TwitchClip( $this->validId );

		$this->assertInstanceOf( TwitchClip::class, $service );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Twitch\TwitchClip::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Twitch\TwitchClip::getIdRegex
	 * @return void
	 */
	public function testValidUrlId() {
		$service = new TwitchClip( $this->validUrlId );

		$this->assertInstanceOf( TwitchClip::class, $service );
		$this->assertEquals( $this->validId, $service->parseVideoID( $this->validUrlId ) );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Twitch\TwitchClip::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Twitch\TwitchClip::getIdRegex
	 * @return void
	 */
	public function testInvalidUrlId() {
		$this->expectException( EmbedVideoException::class );
		new TwitchClip( $this->invalidUrlId );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::parseVideoID
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Twitch\TwitchClip::getUrl
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Twitch\TwitchClip::getUrlRegex
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Twitch\TwitchClip::getIdRegex
	 * @return void
	 */
	public function testUrl() {
		$service = new TwitchClip( $this->validUrlId );

		$url = $service->getUrl();
		$this->assertStringStartsWith( 'https://clips.twitch.tv/embed?', $url );
		parse_str( parse_url( $url, PHP_URL_QUERY ), $args );
		$this->assertSame( $this->validId, $args['clip'] );
		$this->assertSame( 'false', $args['autoplay'] );

		$service->setDefaultUrlArgs( $service->getAutoplayParameter() );
		$url = $service->getUrl();
		$this->assertSame( 1, substr_count( $url, 'autoplay=' ) );
		parse_str( parse_url( $url, PHP_URL_QUERY ), $args );
		$this->assertSame( 'true', $args['autoplay'] );
		$this->assertStringContainsString( 'parent=', $service->getUrl() );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::setDefaultUrlArgs
	 */
	public function testExplicitAutoplayOptionTakesPrecedence(): void {
		$service = new TwitchClip( $this->validId );
		$service->setUrlArgs( 'autoplay=false' );
		$service->setDefaultUrlArgs( $service->getAutoplayParameter() );
		parse_str( parse_url( $service->getUrl(), PHP_URL_QUERY ), $args );
		$this->assertSame( 'false', $args['autoplay'] );
	}
}
