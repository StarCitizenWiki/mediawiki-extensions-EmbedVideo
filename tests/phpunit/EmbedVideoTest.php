<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\Tests;

use Exception;
use LocalFile;
use LocalRepo;
use MediaWiki\Extension\EmbedVideo\EmbedVideo;
use MediaWiki\Parser\Parser;
use MediaWiki\Parser\ParserOptions;
use MediaWiki\Parser\PPCustomFrame_Hash;
use MediaWiki\Parser\PPFrame_Hash;
use MediaWiki\Title\Title;
use MediaWikiIntegrationTestCase;
use RepoGroup;
use RuntimeException;

/**
 * @group EmbedVideo
 */
class EmbedVideoTest extends MediaWikiIntegrationTestCase {

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseArgs
	 * @return void
	 */
	public function testConstructor() {
		$ev = new EmbedVideo( null, [] );

		$this->assertInstanceOf( EmbedVideo::class, $ev );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEVU
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEV
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::output
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::init
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::addModules
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::makeHtmlFormatConfig
	 * @return void
	 * @throws Exception
	 */
	public function testParseEVUYouTubeValid() {
		$parser = $this->getParser();

		$output = EmbedVideo::parseEVU(
			$parser,
			$this->getFrame( $parser ),
			[
				'https://youtube.com/?v=foobar',
			],
			false
		);

		$this->assertIsArray( $output );
		$this->assertCount( 2, $output );
		$this->assertStringContainsString(
			'<figure class="embedvideo" data-service="youtube"',
			$this->resolveHtml( $parser, $output )
		);
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEVU
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEV
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::output
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::init
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::addModules
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::makeHtmlFormatConfig
	 * @return void
	 * @throws Exception
	 */
	public function testParseEVUYouTubeInvalid() {
		$parser = $this->getParser();

		$output = EmbedVideo::parseEVU(
			$parser,
			$this->getFrame( $parser ),
			[
				'https://youtu.be/foobar',
			],
			false
		);

		$this->assertIsArray( $output );
		$this->assertCount( 3, $output );
		$this->assertStringNotContainsString( '<figure class="embedvideo" data-service="youtube"', $output[0] );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEVU
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEV
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::output
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::init
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::addModules
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::makeHtmlFormatConfig
	 * @return void
	 * @throws Exception
	 */
	public function testParseEVUEmpty() {
		$parser = $this->getParser();

		$output = EmbedVideo::parseEVU(
			$parser,
			$this->getFrame( $parser ),
			[],
			false
		);

		$this->assertIsArray( $output );
		$this->assertCount( 3, $output );
		$this->assertStringContainsString( 'errorbox', $output[0] );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEV
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::output
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::init
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::addModules
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::makeHtmlFormatConfig
	 * @return void
	 * @throws Exception
	 */
	public function testParseEVYouTubeValid() {
		$this->overrideConfigValues( [
			'EmbedVideoRequireConsent' => true,
		] );

		$parser = $this->getParser();

		$output = EmbedVideo::parseEV(
			$parser,
			$this->getFrame( $parser ),
			[
				'youtube',
				'https://youtube.com/?v=foobar',
			],
			false
		);

		$this->assertIsArray( $output );
		$this->assertCount( 2, $output );
        // phpcs:ignore Generic.Files.LineLength.TooLong
		$this->assertStringContainsString( '<figure class="embedvideo" data-service="youtube" data-mw-iframeconfig="{&quot;src&quot;:&quot;https://www.youtube-nocookie.com/embed/foobar?autoplay=1&quot;}" style="width:640px">', $this->resolveHtml( $parser, $output ) );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEV
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::output
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::init
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::addModules
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::makeHtmlFormatConfig
	 * @return void
	 * @throws Exception
	 */
	public function testParseEVYouTubeValidCustomArgs() {
		$this->overrideConfigValues( [
			'EmbedVideoRequireConsent' => true,
		] );

		$parser = $this->getParser();

		$output = EmbedVideo::parseEV(
			$parser,
			$this->getFrame( $parser ),
			[
				'youtube',
				'https://youtube.com/?v=foobar',
				'dimensions=200x200px'
			],
			false
		);

		$this->assertIsArray( $output );
		$this->assertCount( 2, $output );
		$this->assertStringContainsString(
			'"width":200,"height":200',
			htmlspecialchars_decode( $this->resolveHtml( $parser, $output ) )
		);
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEV
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::output
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::init
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::addModules
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::makeHtmlFormatConfig
	 * @return void
	 * @throws Exception
	 */
	public function testParseEVDimensionHeightOnly() {
		$parser = $this->getParser();

		$output = EmbedVideo::parseEV(
			$parser,
			$this->getFrame( $parser ),
			[
				'youtube',
				'https://youtube.com/?v=foobar',
				'dimensions=x200px'
			],
			false
		);

		$this->assertIsArray( $output );
		$this->assertCount( 2, $output );
		$this->assertStringContainsString(
			'"height":200',
			htmlspecialchars_decode( $this->resolveHtml( $parser, $output ) )
		);
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEV
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::output
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::init
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::addModules
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::makeHtmlFormatConfig
	 * @return void
	 * @throws Exception
	 */
	public function testParseEVDimensionWidthOnly() {
		$parser = $this->getParser();

		$output = EmbedVideo::parseEV(
			$parser,
			$this->getFrame( $parser ),
			[
				'youtube',
				'https://youtube.com/?v=foobar',
				'dimensions=200px'
			],
			false
		);

		$this->assertIsArray( $output );
		$this->assertCount( 2, $output );
		$this->assertStringContainsString(
			'"width":200',
			htmlspecialchars_decode( $this->resolveHtml( $parser, $output ) )
		);
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEVTag
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEV
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::output
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::init
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::addModules
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::makeHtmlFormatConfig
	 * @return void
	 * @throws Exception
	 */
	public function testParseEVTag() {
		$parser = $this->getParser();

		$output = EmbedVideo::parseEVTag(
			'',
			[
				'service' => 'youtube',
				'id' => 'https://youtube.com/?v=foobar',
			],
			$parser,
			$this->getFrame( $parser ),
		);

		$this->assertIsArray( $output );
		$this->assertCount( 2, $output );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEVTag
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEV
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::output
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::init
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::addModules
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::makeHtmlFormatConfig
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::errorBoxHtml
	 * @return void
	 * @throws Exception
	 */
	public function testParseEVTagMissingService() {
		$parser = $this->getParser();

		$output = EmbedVideo::parseEVTag(
			'',
			[
				'id' => 'https://youtube.com/?v=foobar',
			],
			$parser,
			$this->getFrame( $parser ),
		);

		$this->assertIsArray( $output );
		$this->assertCount( 3, $output );
		$this->assertStringContainsString( wfMessage( 'embedvideo-error-missingparams' )->plain(), $output[0] );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEVTag
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEV
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::output
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::init
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::addModules
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::makeHtmlFormatConfig
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::errorBoxHtml
	 * @return void
	 * @throws Exception
	 */
	public function testParseEVTagIdInInput() {
		$parser = $this->getParser();

		$output = EmbedVideo::parseEVTag(
			'https://youtube.com/?v=foobar',
			[
				'service' => 'youtube',
			],
			$parser,
			$this->getFrame( $parser ),
		);

		$this->assertIsArray( $output );
		$this->assertCount( 2, $output );
		$this->assertStringContainsString(
			'<figure class="embedvideo" data-service="youtube" data-mw-iframeconfig',
			$this->resolveHtml( $parser, $output )
		);
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEVTag
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEV
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::output
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::init
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::addModules
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::makeHtmlFormatConfig
	 * @return void
	 * @throws Exception
	 */
	public function testParseArgsExample1() {
		$parser = $this->getParser();

		$output = EmbedVideo::parseEV(
			$parser,
			$this->getFrame( $parser ),
			[
				'youtube',
				'pSsYTj9kCHE'
			],
			false
		);

		$this->assertIsArray( $output );
		$this->assertCount( 2, $output );
		$this->assertStringContainsString(
			'<figure class="embedvideo" data-service="youtube" data-mw-iframeconfig',
			$this->resolveHtml( $parser, $output )
		);
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEVTag
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEV
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::output
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::init
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::addModules
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::makeHtmlFormatConfig
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::setAlignment
	 * @return void
	 * @throws Exception
	 */
	public function testParseArgsExample2() {
		$parser = $this->getParser();

		$output = EmbedVideo::parseEV(
			$parser,
			$this->getFrame( $parser ),
			[
				'youtube',
				'https://www.youtube.com/watch?v=pSsYTj9kCHE',
				'1000',
				'right',
				'Example description',
				'frame',
			],
			false
		);

		$this->assertIsArray( $output );
		$this->assertCount( 2, $output );
		$html = $this->resolveHtml( $parser, $output );
		$this->assertStringContainsString( '"width":1000', htmlspecialchars_decode( $html ) );
		$this->assertStringContainsString( '<figcaption>Example description</figcaption>', $html );
		$this->assertStringContainsString( 'mw-halign-right', $html );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEVTag
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEV
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::output
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::init
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::addModules
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::makeHtmlFormatConfig
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::setAlignment
	 * @return void
	 * @throws Exception
	 */
	public function testParseArgsExample6() {
		$this->overrideConfigValues( [
			'EmbedVideoRequireConsent' => true,
			'EmbedVideoShowPrivacyNotice' => true,
		] );

		$parser = $this->getParser();

		$output = EmbedVideo::parseEV(
			$parser,
			$this->getFrame( $parser ),
			[
				'youtube',
				'pSsYTj9kCHE',
				'dimensions=320x320',
				'title=Title of the Embed',
			],
			false
		);

		$this->assertIsArray( $output );
		$this->assertCount( 2, $output );
		$html = $this->resolveHtml( $parser, $output );
		$this->assertStringContainsString( '"width":320,"height":320', htmlspecialchars_decode( $html ) );
		$this->assertStringContainsString(
			'<div class="embedvideo-loader__title embedvideo-loader__title--manual">Title of the Embed</div>',
			$html
		);
		$this->assertStringContainsString( 'class="embedvideo-privacyNotice__link"', $html );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEVL
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::init
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::addModules
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::getIframeConfig
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AbstractEmbedService::getPrivacyPolicyUrl
	 * @return void
	 * @throws Exception
	 */
	public function testParseEVLYouTube() {
		$this->overrideConfigValue( 'EmbedVideoEnabledServices', [ 'youtube' ] );
		$parser = $this->getParser();

		$output = EmbedVideo::parseEVL(
			$parser,
			$this->getFrame( $parser ),
			[
				'pSsYTj9kCHE',
				'text=Test Text'
			]
		);

		$this->assertIsArray( $output );
		$this->assertCount( 3, $output );
        // phpcs:ignore Generic.Files.LineLength.TooLong
		$this->assertStringContainsString( '<a data-mw-iframeconfig="', $output[0] );
		$this->assertStringContainsString( 'Test Text', $output[0] );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEVL
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::init
	 */
	public function testParseEVLRespectsEnabledServices(): void {
		$this->overrideConfigValue( 'EmbedVideoEnabledServices', [ 'vimeo' ] );
		$parser = $this->getParser();

		$output = EmbedVideo::parseEVL(
			$parser,
			$this->getFrame( $parser ),
			[ 'pSsYTj9kCHE', 'text=Test Text' ]
		);

		$this->assertStringContainsString( 'class="errorbox"', $output[0] );
		$this->assertSame( [], $parser->getOutput()->getExtraCSPDefaultSrcs() );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEVL
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::init
	 * @dataProvider provideAllowedServiceAliases
	 */
	public function testParseEVLAllowsServiceAliases( string $enabledService, string $requestedService ): void {
		$this->overrideConfigValue( 'EmbedVideoEnabledServices', [ $enabledService ] );
		$parser = $this->getParser();

		$output = EmbedVideo::parseEVL(
			$parser,
			$this->getFrame( $parser ),
			[ 'example', 'text=Test Text', "service=$requestedService" ]
		);

		$this->assertStringContainsString( '<a data-mw-iframeconfig="', $output[0] );
		$this->assertStringContainsString( '//archive.org/embed/example', $output[0] );
		$this->assertStringContainsString( 'data-service="archiveorg"', $output[0] );
		$this->assertStringContainsString( 'data-service-key="archiveorg"', $output[0] );
	}

	public static function provideAllowedServiceAliases(): iterable {
		yield 'requested alias' => [ 'archiveorg', 'archive' ];
		yield 'configured alias' => [ 'Archive.Org', 'archiveorg' ];
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo
	 */
	public function testNaverClipNamedUrlMatchesPositionalUrl(): void {
		$this->overrideConfigValue( 'EmbedVideoRequireConsent', false );
		$url = 'https://m.naver.com/shorts/?seedMediaId=4B40C2B7F4BC7C7BBA5237C5E3CED1ADEAF5'
			. '&serviceType=NTV&recType=AIRS';
		$options = ParserOptions::newFromAnon();
		$options->setTargetLanguage( $this->getServiceContainer()->getContentLanguage() );
		$title = Title::makeTitle( NS_MAIN, 'Naver Clip URL test' );
		$parser = $this->getParser();

		$positional = $parser->parse( "{{#ev:naverclip|$url}}", $title, $options )->getContentHolderText();
		$named = $parser->parse( "{{#ev:naverclip|id=$url}}", $title, $options )->getContentHolderText();

		$this->assertStringContainsString(
			'https://m.naver.com/shorts/oembed/?seedMediaId=4B40C2B7F4BC7C7BBA5237C5E3CED1ADEAF5&amp;serviceType=NTV',
			$positional
		);
		$this->assertSame( $positional, $named );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEV
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::output
	 * @dataProvider provideConsentScreenModes
	 */
	public function testParseEVReportsPosterTransformFailureInline( bool|string $consent ): void {
		$this->overrideConfigValue( 'EmbedVideoRequireConsent', $consent );
		$this->setContentLang( 'en' );
		$file = $this->createMock( LocalFile::class );
		$file->method( 'transform' )->willReturn( false );
		$this->mockLocalPosterLookup( $file );

		$options = ParserOptions::newFromAnon();
		$options->setTargetLanguage( $this->getServiceContainer()->getContentLanguage() );
		$html = $this->getParser()->parse(
			"Before the embed.\n\n{{#ev:archiveorg|example|poster=Example & Poster.jpg}}\n\nAfter the embed.",
			Title::makeTitle( NS_MAIN, 'Poster error test' ),
			$options
		)->getContentHolderText();

		$this->assertStringContainsString( 'Before the embed.', $html );
		$this->assertStringContainsString(
			'<span class="error">EmbedVideo could not create a thumbnail for the poster ' .
			'"Example &amp; Poster.jpg".</span>',
			$html
		);
		$this->assertStringContainsString( 'After the embed.', $html );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::output
	 */
	public function testOutputPropagatesUnexpectedPosterException(): void {
		$this->overrideConfigValue( 'EmbedVideoRequireConsent', true );
		$exception = new RuntimeException( 'Unexpected transform exception' );
		$file = $this->createMock( LocalFile::class );
		$file->method( 'transform' )->willThrowException( $exception );
		$this->mockLocalPosterLookup( $file );

		$embed = new EmbedVideo( null, [
			'service' => 'archiveorg',
			'id' => 'example',
			'poster' => 'ExamplePoster.jpg',
		], true );

		$this->expectExceptionObject( $exception );
		$embed->output();
	}

	public static function provideConsentScreenModes(): iterable {
		yield 'ask for consent' => [ true ];
		yield 'remember consent' => [ 'remember' ];
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEV
	 */
	public function testParseEVIgnoresMissingPosterWhenConsentIsOff(): void {
		$this->overrideConfigValue( 'EmbedVideoRequireConsent', false );
		$this->mockLocalPosterLookup( false );
		$parser = $this->getParser();

		$output = EmbedVideo::parseEV(
			$parser,
			$this->getFrame( $parser ),
			[ 'archiveorg', 'example', 'poster=MissingPoster.jpg' ]
		);

		$html = $this->resolveHtml( $parser, $output );
		$this->assertStringContainsString( '<iframe ', $html );
		$this->assertStringContainsString( 'src="//archive.org/embed/example"', $html );
	}

	/**
	 * Ensure <evlplayer> without defaultid renders a visible placeholder container
	 * using the videolink service and the correct player class.
	 *
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEVLTag
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEV
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::output
	 * @return void
	 * @throws Exception
	 */
	public function testParseEVLTagPlaceholderWithoutDefaultId() {
		$parser = $this->getParser();

		$output = EmbedVideo::parseEVLTag(
			'',
			[
				'id' => 'p1',
				'w' => '400',
				'h' => '200',
			],
			$parser,
			$this->getFrame( $parser ),
		);

		$this->assertIsArray( $output );
		$this->assertCount( 2, $output );
		$html = $this->resolveHtml( $parser, $output );
		$this->assertStringContainsString( 'class="embedvideo evlplayer evlplayer-p1"', $html );
		$this->assertStringContainsString( 'data-service="videolink"', $html );
	}

	/**
	 * Ensure the explicit 'player' attribute on <evlplayer> overrides the legacy 'id'
	 * attribute as the player name, preserving backwards compatibility.
	 *
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEVLTag
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo::parseEV
	 * @return void
	 * @throws Exception
	 */
	public function testParseEVLTagPlayerAttributeOverridesId() {
		$parser = $this->getParser();

		$output = EmbedVideo::parseEVLTag(
			'',
			[
				'id' => 'legacy-id',
				'player' => 'explicit-player',
				'defaultid' => 'pSsYTj9kCHE',
				'service' => 'youtube',
				'w' => '400',
				'h' => '200',
			],
			$parser,
			$this->getFrame( $parser ),
		);

		$this->assertIsArray( $output );
		$this->assertCount( 2, $output );
		$this->assertStringContainsString(
			'class="embedvideo evlplayer evlplayer-explicit-player"',
			$this->resolveHtml( $parser, $output )
		);
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo
	 * @dataProvider provideAutoplayPolicy
	 */
	public function testParseAutoplayPolicy( bool $requireConsent, string $wikitext, string $expectedUrl ): void {
		$this->overrideConfigValue( 'EmbedVideoRequireConsent', $requireConsent );
		$options = ParserOptions::newFromAnon();
		$options->setTargetLanguage( $this->getServiceContainer()->getContentLanguage() );
		$html = $this->getParser()->parse(
			$wikitext,
			Title::makeTitle( NS_MAIN, 'EmbedVideo parser test' ),
			$options
		)->getContentHolderText();

		$this->assertSame( $requireConsent, str_contains( $html, 'data-mw-iframeconfig=' ) );
		$this->assertStringContainsString( $expectedUrl, html_entity_decode( $html ) );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\AmericanArchive
	 */
	public function testParseAmericanArchiveEmbed(): void {
		$this->overrideConfigValue( 'EmbedVideoRequireConsent', true );
		$url = 'https://americanarchive.org/embed/cpb-aacip-28-901zc7s150?start=1585.76&end=1984';
		$options = ParserOptions::newFromAnon();
		$options->setTargetLanguage( $this->getServiceContainer()->getContentLanguage() );
		$html = $this->getParser()->parse(
			'{{#ev:americanarchive|' . $url . '}}',
			Title::makeTitle( NS_MAIN, 'EmbedVideo parser test' ),
			$options
		)->getContentHolderText();

		$this->assertStringContainsString( 'https://americanarchive.org/embed/cpb-aacip-28-901zc7s150?', $html );
		$this->assertStringContainsString( 'start=1585.76&end=1984', html_entity_decode( $html ) );
		$this->assertStringContainsString( '>Load content</button>', $html );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedService\Bandcamp
	 */
	public function testParseBandcampEmbedWithUrlArgs(): void {
		$this->overrideConfigValue( 'EmbedVideoRequireConsent', true );
		$urlArgs = 'size=small/bgcol=ffffff/linkcol=0687f5/track=4144869549/transparent=true/';
		$options = ParserOptions::newFromAnon();
		$options->setTargetLanguage( $this->getServiceContainer()->getContentLanguage() );
		$html = $this->getParser()->parse(
			'{{#ev:bandcamp|3805195925|urlArgs = ' . $urlArgs . '}}',
			Title::makeTitle( NS_MAIN, 'EmbedVideo parser test' ),
			$options
		)->getContentHolderText();

		$this->assertStringContainsString(
			'"src":"//bandcamp.com/EmbeddedPlayer/album=3805195925/' . $urlArgs . '"',
			html_entity_decode( $html )
		);
	}

	public static function provideAutoplayPolicy(): iterable {
		yield 'YouTube autoplay override' => [
			true,
			'{{#ev:youtube|pSsYTj9kCHE|urlArgs=autoplay=0}}',
			'/embed/pSsYTj9kCHE?autoplay=0',
		];
		yield 'YouTube legacy URL arguments' => [
			true,
			'{{#ev:youtube|pSsYTj9kCHE|||||start=12&autoplay=0}}',
			'/embed/pSsYTj9kCHE?start=12&autoplay=0',
		];
		yield 'empty legacy URL arguments keep the named override' => [
			true,
			'{{#ev:youtube|pSsYTj9kCHE|urlArgs=autoplay=0||||}}',
			'/embed/pSsYTj9kCHE?autoplay=0',
		];
		yield 'Twitch autoplay after consent' => [
			true,
			'{{#ev:twitchvod|v1831587602}}',
			'?video=v1831587602&autoplay=true&parent=',
		];
		yield 'Twitch paused without consent screen' => [
			false,
			'{{#ev:twitchvod|v1831587602}}',
			'?video=v1831587602&autoplay=false&parent=',
		];
		yield 'SOOP autoplay after consent' => [
			true,
			'{{#ev:soop|183880595}}',
			'/183880595/embed?autoPlay=true&',
		];
		yield 'SOOP paused without consent screen' => [
			false,
			'{{#ev:soop|183880595}}',
			'/183880595/embed?showChat=false&autoPlay=false&',
		];
		yield 'SOOP tag autoplay override' => [
			true,
			'<soop urlArgs="autoPlay=false">183880595</soop>',
			'/183880595/embed?autoPlay=false&',
		];
		yield 'SoundCloud tag autoplay override' => [
			true,
			'<soundcloud urlArgs="auto_play=false">https://soundcloud.com/forss/flickermood</soundcloud>',
			'&auto_play=false&',
		];
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo
	 * @dataProvider provideMusicAutoplayServices
	 */
	public function testParseMusicPlayerKeepsAutoplayPermission( string $service, string $id ): void {
		$this->overrideConfigValue( 'EmbedVideoRequireConsent', true );
		$options = ParserOptions::newFromAnon();
		$options->setTargetLanguage( $this->getServiceContainer()->getContentLanguage() );
		$output = $this->getParser()->parse(
			'{{#ev:' . $service . '|' . $id . '}}',
			Title::makeTitle( NS_MAIN, 'Music player permissions test' ),
			$options
		);
		$allow = $output->getJsConfigVars()["ev-$service-config"]['allow'];

		$this->assertContains( 'autoplay', explode( '; ', $allow ) );
		$this->assertContains( 'encrypted-media', explode( '; ', $allow ) );
	}

	public static function provideMusicAutoplayServices(): iterable {
		yield 'TIDAL' => [ 'tidaltrack', '32571291' ];
		yield 'Qobuz' => [ 'qobuztrack', '359452978' ];
		yield 'Deezer' => [ 'deezertrack', '144566568' ];
		yield 'Apple Music' => [ 'applemusictrack', '1498293072' ];
		yield 'Amazon Music' => [ 'amazonmusic', 'B00A9SD43S' ];
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo
	 * @dataProvider provideYouTubeUrlSyntax
	 */
	public function testParseYouTubeUrlWithQueryArguments( string $syntax, bool $relative = false ): void {
		$this->overrideConfigValue( 'EmbedVideoRequireConsent', true );
		$url = 'https://www.youtube.com/watch?v=pSsYTj9kCHE&start=12';
		$options = ParserOptions::newFromAnon();
		$options->setTargetLanguage( $this->getServiceContainer()->getContentLanguage() );
		$html = $this->getParser()->parse(
			sprintf( $syntax, $relative ? substr( $url, 6 ) : $url ),
			Title::makeTitle( NS_MAIN, 'EmbedVideo parser test' ),
			$options
		)->getContentHolderText();

		$this->assertStringContainsString( 'data-service="youtube"', $html );
		$this->assertStringContainsString( '/embed/pSsYTj9kCHE', $html );
	}

	public static function provideYouTubeUrlSyntax(): iterable {
		yield 'positional ID' => [ '{{#ev:youtube|%s}}' ];
		yield 'named ID after dimensions' => [ '{{#ev:youtube|dimensions=640|id=%s}}' ];
		yield 'named ID in the sixth slot' => [ '{{#ev:youtube||640||||id=%s}}' ];
		yield 'protocol-relative ID' => [ '{{#ev:youtube|%s}}', true ];
		yield 'positional player link' => [ '{{#evl:%s|Watch this video|service=youtube}}' ];
		yield 'named player link' => [ '{{#evl:id=%s|text=Watch this video|service=youtube}}' ];
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\EmbedVideo
	 * @dataProvider providePositionalArguments
	 */
	public function testParseEVPositionalArguments( array $args, array $expectedFragments ): void {
		$this->overrideConfigValues( [
			'EmbedVideoRequireConsent' => true,
			'EmbedVideoMinWidth' => 0,
			'EmbedVideoDefaultWidth' => 640,
		] );
		$parser = $this->getParser();
		$output = EmbedVideo::parseEV(
			$parser,
			$this->getFrame( $parser ),
			[ 'youtube', 'pSsYTj9kCHE', ...$args ],
			false
		);
		$html = $this->resolveHtml( $parser, $output );

		foreach ( $expectedFragments as $fragment ) {
			$this->assertStringContainsString( $fragment, $html );
		}
	}

	public static function providePositionalArguments(): iterable {
		yield 'zero uses the default width' => [ [ '0' ], [ 'style="width:640px"' ] ];
		yield 'raw URL arguments' => [ [ '', '', '', '', 'start=12&end=30' ], [ 'start=12&amp;end=30' ] ];
		yield 'named caption in the sixth slot' => [
			[ 'urlArgs=start=12', '', '', '', 'description=See urlArgs' ],
			[ 'See urlArgs', 'start=12' ],
		];
	}

	private function mockLocalPosterLookup( LocalFile|false $file ): void {
		$localRepo = $this->createMock( LocalRepo::class );
		$localRepo->method( 'findFile' )->willReturn( $file );
		$repoGroup = $this->createMock( RepoGroup::class );
		$repoGroup->method( 'getLocalRepo' )->willReturn( $localRepo );
		$this->setService( 'RepoGroup', $repoGroup );
	}

	/**
	 * Resolve a nowiki strip marker returned by parseEV/parseEVU/parseEVTag in $output[0]
	 * back to the HTML it represents.
	 *
	 * @param Parser $parser
	 * @param array $output Parser function return array
	 * @return string Resolved HTML
	 */
	private function resolveHtml( Parser $parser, array $output ): string {
		return $parser->getStripState()->unstripNoWiki( $output[0] );
	}

	/**
	 * Get a fresh parser
	 *
	 * @return Parser
	 * @throws Exception
	 */
	public function getParser(): Parser {
		$parser = $this->getServiceContainer()->getParserFactory()->create();
		$parser->setOptions( ParserOptions::newFromAnon() );
		$parser->clearState();
		$parser->setOutputType( Parser::OT_HTML );

		return $parser;
	}

	/**
	 * Get a frame
	 *
	 * @param Parser|null $parser
	 * @return PPFrame_Hash
	 * @throws Exception
	 */
	private function getFrame( ?Parser $parser ): PPFrame_Hash {
		if ( $parser === null ) {
			$parser = $this->getParser();
		}

		return new PPCustomFrame_Hash( $parser->getPreprocessor(), [] );
	}
}
