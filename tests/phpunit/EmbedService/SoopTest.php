<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\Tests\EmbedService;

use MediaWiki\Extension\EmbedVideo\EmbedService\EmbedServiceFactory;
use MediaWiki\Extension\EmbedVideo\EmbedService\Soop;
use MediaWiki\Extension\EmbedVideo\EmbedVideoException;
use MediaWikiIntegrationTestCase;

/**
 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Soop
 * @group EmbedVideo
 */
class SoopTest extends MediaWikiIntegrationTestCase {
	public function testCanonicalUrl(): void {
		foreach ( [
			'183880595',
			'https://vod.sooplive.com/player/183880595',
			'https://vod.sooplive.co.kr/player/183880595/embed?showChat=true',
		] as $input ) {
			$service = EmbedServiceFactory::newFromName( 'soop', $input );
			$this->assertInstanceOf( Soop::class, $service );
			$this->assertSame(
				'https://vod.sooplive.com/player/183880595/embed?showChat=false&autoPlay=false&mutePlay=false',
				$service->getUrl()
			);
		}
	}

	public function testConsentAutoplayUsesProviderParameter(): void {
		$service = new Soop( '183880595' );
		$service->setDefaultUrlArgs( $service->getAutoplayParameter() );
		parse_str( parse_url( $service->getUrl(), PHP_URL_QUERY ), $args );
		$this->assertSame( 'true', $args['autoPlay'] );
	}

	public function testRejectsLookalikeHost(): void {
		$this->expectException( EmbedVideoException::class );
		new Soop( 'https://vod.sooplive.com.example.org/player/183880595' );
	}
}
