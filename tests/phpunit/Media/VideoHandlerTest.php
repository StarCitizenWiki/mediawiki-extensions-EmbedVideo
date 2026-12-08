<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\Tests\Media;

use BadMethodCallException;
use LocalFile;
use LocalRepo;
use MediaTransformError;
use MediaTransformOutput;
use MediaWiki\Context\RequestContext;
use MediaWiki\Extension\EmbedVideo\Media\TransformOutput\VideoEmbedTransformOutput;
use MediaWiki\Extension\EmbedVideo\Media\TransformOutput\VideoTransformOutput;
use MediaWiki\Extension\EmbedVideo\Media\VideoHandler;
use MediaWiki\Interwiki\InterwikiLookup;
use MediaWiki\Title\Title;
use MediaWiki\Utils\UrlUtils;
use RepoGroup;

/**
 * @group EmbedVideo
 */
class VideoHandlerTest extends \MediaWikiIntegrationTestCase {
	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::getParamMap
	 * @return void
	 */
	public function testParamMap(): void {
		$handler = new VideoHandler();

		$this->assertIsArray( $handler->getParamMap() );
		$this->assertNotEmpty( $handler->getParamMap() );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::validateParam
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::parseTimeString
	 * @return void
	 */
	public function testValidateParam(): void {
		$handler = new VideoHandler();

		$test = [
			[ 'width', 0, false ],
			[ 'width', 100, true ],
			[ 'width', -100, false ],
			[ 'width', '-100', false ],

			[ 'start', '1:30', true ],
			[ 'start', ':30', true ],
			[ 'start', '0:30', true ],
			[ 'start', '', false ],

			[ 'end', '1:30', true ],
			[ 'end', ':05', true ],
			[ 'end', '0', true ],
			[ 'end', '', false ],

			[ 'autoplay', null, true ],
			[ 'loop', null, true ],
			[ 'nocontrols', null, true ],
			[ 'poster', null, true ],
			[ 'gif', null, true ],
			[ 'muted', null, true ],
			[ 'title', null, true ],
			[ 'description', null, true ],
			[ 'lazy', null, true ],
			[ 'autoresize', null, true ],

			[ 'explode', null, false ],
		];

		foreach ( $test as $toTest ) {
			$this->assertEquals( $toTest[2], $handler->validateParam( $toTest[0], $toTest[1] ) );
		}
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::normaliseParams
	 * @return void
	 */
	public function testNormaliseParamsSmallerWidth() {
		$this->overrideConfigValues( [
			'EmbedVideoLazyLoadLocalVideos' => 'custom-val',
		] );

		$handler = new VideoHandler();
		$params = [ 'width' => 1280 ];

		$file = $this->getVideoFileMock();

		$handler->normaliseParams( $file, $params );

		$this->assertEquals( 1280, $params['width'] );
		$this->assertEquals( 720, $params['height'] );
		$this->assertEquals( 'custom-val', $params['lazy'] );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::normaliseParams
	 * @return void
	 */
	public function testNormaliseParamsCalculatedSize() {
		$this->overrideConfigValues( [
			'EmbedVideoDefaultWidth' => 1280,
		] );

		$handler = new VideoHandler();
		$params = [];

		$file = $this->getVideoFileMock( [], 0, 0 );

		$handler->normaliseParams( $file, $params );

		$this->assertEquals( 1280, $params['width'] );
		$this->assertEquals( 720, $params['height'] );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::normaliseParams
	 * @return void
	 */
	public function testNormaliseParamsSquareVideo() {
		$handler = new VideoHandler();
		$params = [
			'width' => 200,
			'height' => 200,
		];

		$file = $this->getVideoFileMock( [], 200, 200 );

		$handler->normaliseParams( $file, $params );

		$this->assertEquals( 200, $params['width'] );
		$this->assertEquals( 200, $params['height'] );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::doTransform
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::normaliseParams
	 * @dataProvider provideBoundedTransforms
	 */
	public function testDoTransformFitsInsideBounds(
		int $sourceWidth, int $sourceHeight, array $params, int $width, int $height
	): void {
		$this->overrideConfigValues( [ 'EmbedVideoDefaultWidth' => 640 ] );
		$handler = new VideoHandler();
		$file = $this->getVideoFileMock( [], $sourceWidth, $sourceHeight );

		$output = $handler->doTransform( $file, '', '', $params );

		$this->assertSame( $width, $output->getWidth() );
		$this->assertSame( $height, $output->getHeight() );
	}

	public static function provideBoundedTransforms(): array {
		// A packed gallery with heights="100px" requests a 1650 × 150 thumbnail.
		$gallery = [ 'width' => 1650, 'height' => 150 ];

		return [
			'packed gallery, large video' => [ 1920, 1080, $gallery, 267, 150 ],
			'packed gallery, smaller video' => [ 1280, 720, $gallery, 267, 150 ],
			'packed gallery, portrait video' => [ 720, 900, $gallery, 120, 150 ],
			'packed gallery, missing metadata' => [ 0, 0, $gallery, 267, 150 ],
			'width is the smaller bound' => [ 1920, 1080, [ 'width' => 320, 'height' => 200 ], 320, 180 ],
			'video already fits' => [ 160, 90, [ 'width' => 320, 'height' => 200 ], 160, 90 ],
		];
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::doTransform
	 */
	public function testDoTransformRendersLocalPoster(): void {
		$this->overrideConfigValue( 'EmbedVideoUseEmbedStyleForLocalVideos', false );
		$this->setService( 'UrlUtils', new UrlUtils( [ UrlUtils::SERVER => 'https://media.example.test' ] ) );
		$this->mockPosterLookup( $this->makePosterThumbnail( '/poster.jpg' ) );

		$handler = new VideoHandler();
		$output = $handler->doTransform( $this->getVideoFileMock(), '', '', [
			'poster' => 'ExamplePoster.jpg',
			'width' => 320,
		] );

		$this->assertStringContainsString( 'poster="https://media.example.test/poster.jpg"', $output->toHtml() );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::doTransform
	 */
	public function testDoTransformDoesNotLookUpMissingPosterInOtherRepos(): void {
		$this->overrideConfigValue( 'EmbedVideoUseEmbedStyleForLocalVideos', false );
		$this->mockPosterLookup( null );

		$handler = new VideoHandler();
		$output = $handler->doTransform( $this->getVideoFileMock(), '', '', [
			'poster' => 'MissingPoster.jpg',
			'width' => 320,
		] );

		$this->assertInstanceOf( VideoTransformOutput::class, $output );
		$this->assertStringNotContainsString( 'poster=', $output->toHtml() );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::doTransform
	 */
	public function testDoTransformIgnoresInterwikiPoster(): void {
		$this->overrideConfigValue( 'EmbedVideoUseEmbedStyleForLocalVideos', false );
		$interwikiLookup = $this->createMock( InterwikiLookup::class );
		$interwikiLookup->method( 'isValidInterwiki' )->willReturnCallback(
			static fn ( string $prefix ) => $prefix === 'otherwiki'
		);
		$this->setService( 'InterwikiLookup', $interwikiLookup );
		$thumbnail = $this->makePosterThumbnail( 'https://media.example.test/poster.jpg' );
		$file = $this->createMock( LocalFile::class );
		$file->method( 'transform' )->willReturn( $thumbnail );
		$localRepo = $this->createMock( LocalRepo::class );
		$localRepo->method( 'findFile' )->willReturnCallback(
			static fn ( Title $title ) => $title->getDBkey() === 'ExamplePoster.jpg' ? $file : false
		);
		$this->mockPosterRepoGroup( $localRepo );

		$handler = new VideoHandler();
		$output = $handler->doTransform( $this->getVideoFileMock(), '', '', [
			'poster' => 'otherwiki:ExamplePoster.jpg',
			'width' => 320,
		] );

		$this->assertInstanceOf( VideoTransformOutput::class, $output );
		$this->assertStringNotContainsString( 'poster=', $output->toHtml() );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::doTransform
	 */
	public function testDoTransformPreservesPosterTransformError(): void {
		$error = new MediaTransformError( 'thumbnail_error', 320, 0, wfMessage( 'thumbnail-dest-create' ) );
		$this->mockPosterLookup( $error );

		$handler = new VideoHandler();
		$output = $handler->doTransform( $this->getVideoFileMock(), '', '', [
			'poster' => 'ExamplePoster.jpg',
			'width' => 320,
		] );

		$this->assertSame( $error, $output );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::doTransform
	 * @dataProvider provideUnusablePosterTransforms
	 */
	public function testDoTransformReportsUnusablePosterTransform( string|false|null $url ): void {
		$transform = $url === null ? false : $this->makePosterThumbnail( $url );
		$this->mockPosterLookup( $transform );

		$handler = new VideoHandler();
		$output = $handler->doTransform( $this->getVideoFileMock(), '', '', [
			'poster' => 'ExamplePoster.jpg',
			'width' => 320,
		] );

		$this->assertInstanceOf( MediaTransformError::class, $output );
		$this->assertSame( 'thumbnail_error', $output->getMsg()->getKey() );
	}

	public static function provideUnusablePosterTransforms(): iterable {
		yield 'transform failed' => [ null ];
		yield 'transform has no URL' => [ false ];
		yield 'transform has an empty URL' => [ '' ];
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::doTransform
	 */
	public function testDoTransformPropagatesPosterUrlExpansionException(): void {
		$this->setService( 'UrlUtils', new UrlUtils() );
		$this->mockPosterLookup( $this->makePosterThumbnail( '/poster.jpg' ) );

		$this->expectException( BadMethodCallException::class );
		( new VideoHandler() )->doTransform( $this->getVideoFileMock(), '', '', [
			'poster' => 'ExamplePoster.jpg',
			'width' => 320,
		] );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::doTransform
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::normaliseParams
	 * @return void
	 */
	public function testDoTransform() {
		$this->overrideConfigValues( [
			'EmbedVideoUseEmbedStyleForLocalVideos' => false,
		] );

		$handler = new VideoHandler();
		$file = $this->getVideoFileMock();

		$this->assertInstanceOf( VideoTransformOutput::class, $handler->doTransform( $file, '', '', [] ) );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::doTransform
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::normaliseParams
	 * @return void
	 */
	public function testDoTransformStyled() {
		$this->overrideConfigValues( [
			'EmbedVideoUseEmbedStyleForLocalVideos' => true,
		] );

		$title = $this->getTitleMock( NS_MAIN );

		$this->setMwGlobals( [
			'wgTitle' => $title,
		] );

		RequestContext::resetMain();
		RequestContext::getMain()->setTitle( $title );

		$handler = new VideoHandler();
		$file = $this->getVideoFileMock();

		$this->assertInstanceOf( VideoEmbedTransformOutput::class, $handler->doTransform( $file, '', '', [] ) );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::doTransform
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::normaliseParams
	 * @return void
	 */
	public function testDoTransformStyledOnFilePage(): void {
		$this->overrideConfigValues( [
			'EmbedVideoUseEmbedStyleForLocalVideos' => true,
			'EmbedVideoLazyLoadLocalVideos' => true,
		] );

		$title = $this->getTitleMock( NS_FILE );

		$this->setMwGlobals( [
			'wgTitle' => $title,
		] );

		RequestContext::resetMain();
		RequestContext::getMain()->setTitle( $title );

		$handler = new VideoHandler();
		$file = $this->getVideoFileMock();
		$output = $handler->doTransform( $file, '', '', [] );
		$parameters = ( new \ReflectionProperty(
			\MediaWiki\Extension\EmbedVideo\Media\TransformOutput\AudioTransformOutput::class,
			'parameters'
		) );

		$this->assertInstanceOf( VideoEmbedTransformOutput::class, $output );
		$this->assertFalse( $parameters->getValue( $output )['lazy'] );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::doTransform
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::normaliseParams
	 * @return void
	 */
	public function testDoTransformStyledWithoutRequestTitle(): void {
		$this->overrideConfigValues( [
			'EmbedVideoUseEmbedStyleForLocalVideos' => true,
		] );

		$this->setMwGlobals( [
			'wgTitle' => null,
		] );

		RequestContext::resetMain();
		RequestContext::getMain()->setTitle( null );

		$handler = new VideoHandler();
		$file = $this->getVideoFileMock();

		$this->assertInstanceOf( VideoEmbedTransformOutput::class, $handler->doTransform( $file, '', '', [] ) );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::doTransform
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::normaliseParams
	 * @return void
	 */
	public function testDoTransformStyledNotWhenGif() {
		$this->overrideConfigValues( [
			'EmbedVideoUseEmbedStyleForLocalVideos' => true,
		] );

		$title = $this->getTitleMock( NS_MAIN );

		$this->setMwGlobals( [
			'wgTitle' => $title,
		] );

		RequestContext::resetMain();
		RequestContext::getMain()->setTitle( $title );

		$handler = new VideoHandler();
		$file = $this->getVideoFileMock();

		$this->assertInstanceOf(
			VideoTransformOutput::class,
			$handler->doTransform( $file, '', '', [ 'gif' => true ] )
		);
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::getDimensionsString
	 * @return void
	 */
	public function testGetDimensionsString() {
		$handler = $this->getVideoHandlerWithoutProbe();

		$file = $this->getVideoFileMock( [ 'duration' => '10' ], 640, 320 );

		$result = $handler->getDimensionsString( $file );

		$this->assertStringContainsString( 'duration:10', $result );
		$this->assertStringContainsString( '640', $result );
		$this->assertStringContainsString( '320', $result );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::getDimensionsString
	 * @return void
	 */
	public function testGetDimensionsStringMissingMetadata() {
		$handler = $this->getVideoHandlerWithoutProbe();

		$file = $this->getVideoFileMock( [], 640, 320 );

		$result = $handler->getDimensionsString( $file );

		$this->assertStringNotContainsString( 'duration:', $result );
		$this->assertStringContainsString( '640', $result );
		$this->assertStringContainsString( '320', $result );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::getShortDesc
	 * @return void
	 */
	public function testGetShortDesc() {
		$handler = $this->getVideoHandlerWithoutProbe();

		$file = $this->getVideoFileMock( [ 'duration' => '10' ], 640, 320, 1000 );

		$result = $handler->getShortDesc( $file );

		$this->assertStringContainsString( 'duration:10', $result );
		$this->assertStringContainsString( '640', $result );
		$this->assertStringContainsString( '320', $result );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::getLongDesc
	 * @return void
	 */
	public function testGetLongDesc() {
		$handler = $this->getVideoHandlerWithoutProbe();

		$file = $this->getVideoFileMock(
			[
				'duration' => '10',
				'codec' => 'h264',
				'bitrate' => 100,
			],
			640,
			320,
			1000,
			'foo.mp4'
		);

		$result = $handler->getLongDesc( $file );

		$this->assertStringContainsString( 'MP4', $result );
		$this->assertStringContainsString( 'h264', $result );
		$this->assertStringContainsString( 'duration:10', $result );
		$this->assertStringContainsString( '640', $result );
		$this->assertStringContainsString( '320', $result );
		$this->assertStringContainsString( 'bitrate:100', $result );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::getLongDesc
	 * @return void
	 */
	public function testGetLongDescWithForeignApiFile(): void {
		$handler = $this->getVideoHandlerWithoutProbe();

		$file = $this->getMockBuilder( LocalFile::class )
			->disableOriginalConstructor()
			->onlyMethods( [
				'getMetadataItems',
				'getMetadataItem',
				'getWidth',
				'getHeight',
				'getSize',
				'getPath',
				'getFullUrl',
				'getExtension',
			] )
			->getMock();

		$metadata = [
			'duration' => '10',
			'codec' => 'h264',
			'bitrate' => 100,
		];

		$file->method( 'getMetadataItems' )
			->willReturnCallback(
				static fn( array $keys ) => array_intersect_key( $metadata, array_fill_keys( $keys, true ) )
			);
		$file->method( 'getMetadataItem' )
			->willReturnCallback( static fn( string $key ) => $metadata[$key] ?? null );
		$file->method( 'getWidth' )->willReturn( 640 );
		$file->method( 'getHeight' )->willReturn( 320 );
		$file->method( 'getSize' )->willReturn( 1000 );
		$file->method( 'getPath' )->willReturn( false );
		$file->method( 'getFullUrl' )->willReturn( 'https://example.org/foo.mp4' );
		$file->method( 'getExtension' )->willReturn( 'mp4' );

		$result = $handler->getLongDesc( $file );

		$this->assertStringContainsString( 'MP4', $result );
		$this->assertStringContainsString( 'h264', $result );
		$this->assertStringContainsString( 'duration:10', $result );
		$this->assertStringContainsString( '640', $result );
		$this->assertStringContainsString( '320', $result );
		$this->assertStringContainsString( 'bitrate:100', $result );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\VideoHandler::getLength
	 * @return void
	 */
	public function testGetLength() {
		$handler = new VideoHandler();

		$this->assertSame( 10.0, $handler->getLength( $this->getVideoFileMock( [ 'duration' => '10' ] ) ) );
		$this->assertSame( 0.0, $handler->getLength( $this->getVideoFileMock() ) );
	}

	private function makePosterThumbnail( string|false $url ): MediaTransformOutput {
		$transform = $this->createMock( MediaTransformOutput::class );
		$transform->method( 'isError' )->willReturn( false );
		$transform->method( 'getUrl' )->willReturn( $url );
		return $transform;
	}

	private function mockPosterLookup( MediaTransformOutput|false|null $transform ): void {
		$file = false;
		if ( $transform !== null ) {
			$file = $this->createMock( LocalFile::class );
			$file->expects( $this->once() )
				->method( 'transform' )
				->with( [ 'width' => 320 ] )
				->willReturn( $transform );
		}

		$localRepo = $this->createMock( LocalRepo::class );
		$localRepo->expects( $this->once() )->method( 'findFile' )->willReturn( $file );
		$this->mockPosterRepoGroup( $localRepo );
	}

	private function mockPosterRepoGroup( LocalRepo $localRepo ): void {
		$repoGroup = $this->createMock( RepoGroup::class );
		$repoGroup->expects( $this->never() )->method( 'findFile' );
		$repoGroup->method( 'getLocalRepo' )->willReturn( $localRepo );
		$this->setService( 'RepoGroup', $repoGroup );
	}

	/**
	 * @param array $metadata
	 * @param int $width
	 * @param int $height
	 * @param int $size
	 * @param string $path
	 * @return LocalFile
	 */
	private function getVideoFileMock(
		array $metadata = [],
		int $width = 1920,
		int $height = 1080,
		int $size = 1000,
		string $path = 'foo.mp4'
	): LocalFile {
		$file = $this->getMockBuilder( LocalFile::class )
			->disableOriginalConstructor()
			->onlyMethods( [
				'getMetadataItems',
				'getMetadataItem',
				'getWidth',
				'getHeight',
				'getSize',
				'getPath',
				'getFullUrl',
				'getExtension',
			] )
			->getMock();

		$file->method( 'getMetadataItems' )
			->willReturnCallback(
				static fn( array $keys ) => array_intersect_key( $metadata, array_fill_keys( $keys, true ) )
			);
		$file->method( 'getMetadataItem' )
			->willReturnCallback( static fn( string $key ) => $metadata[$key] ?? null );
		$file->method( 'getWidth' )->willReturn( $width );
		$file->method( 'getHeight' )->willReturn( $height );
		$file->method( 'getSize' )->willReturn( $size );
		$file->method( 'getPath' )->willReturn( $path );
		$file->method( 'getFullUrl' )->willReturn( 'https://example.org/' . basename( $path ) );
		$file->method( 'getExtension' )->willReturn( pathinfo( $path, PATHINFO_EXTENSION ) );

		return $file;
	}

	/**
	 * @param int $namespace
	 * @return Title
	 */
	private function getTitleMock( int $namespace ): Title {
		$title = $this->getMockBuilder( Title::class )
			->disableOriginalConstructor()
			->onlyMethods( [ 'getNamespace' ] )
			->getMock();

		$title->method( 'getNamespace' )->willReturn( $namespace );

		return $title;
	}

	/**
	 * @return VideoHandler
	 */
	private function getVideoHandlerWithoutProbe(): VideoHandler {
		$handler = new class extends VideoHandler {
			/**
			 * @param mixed $language
			 * @return void
			 */
			public function setContentLanguageForTest( $language ): void {
				$this->contentLanguage = $language;
			}

			/**
			 * @inheritDoc
			 */
			protected function getFFProbeResult( $file, ?string $select = null ): array {
				throw new \LogicException( 'FFProbe should not be called during metadata-only render methods.' );
			}
		};

		$handler->setContentLanguageForTest(
			new class {
				public function formatTimePeriod( $seconds ): string {
					return "duration:$seconds";
				}

				public function formatSize( $size ): string {
					return "size:$size";
				}

				public function formatBitrate( $bitrate ): string {
					return "bitrate:$bitrate";
				}

				public function commaList( array $list ): string {
					return implode( ', ', $list );
				}
			}
		);

		return $handler;
	}
}
