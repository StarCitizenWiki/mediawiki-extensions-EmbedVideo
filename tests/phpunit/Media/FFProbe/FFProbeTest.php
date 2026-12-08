<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\Tests\Media\FFProbe;

use Exception;
use JsonException;
use MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe;
use MediaWiki\Extension\EmbedVideo\Media\FFProbe\FormatInfo;
use MediaWiki\Extension\EmbedVideo\Media\FFProbe\StreamInfo;
use MediaWiki\Shell\Command;
use MediaWiki\Shell\CommandFactory;
use MediaWiki\Shell\Shell;
use MediaWiki\Shell\ShellboxClientFactory;
use MediaWikiIntegrationTestCase;
use RuntimeException;
use Shellbox\Command\BoxedCommand;
use Shellbox\Command\BoxedResult;
use Shellbox\Command\UnboxedResult;
use UnexpectedValueException;
use UnregisteredLocalFile;

/**
 * @group EmbedVideo
 */
class FFProbeTest extends MediaWikiIntegrationTestCase {
	/**
	 * Set FFProbe to an existing invalid location
	 * @return void
	 */
	protected function setUp(): void {
		$this->overrideConfigValues( [
			'FFProbeLocation' => '/dev/null',
			'EmbedVideoUseShellbox' => false,
		] );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe
	 * @return void
	 */
	public function testConstructor() {
		$probe = new FFProbe( 'foo', UnregisteredLocalFile::newFromPath( '/dev/null', 'video/mp4' ) );

		$this->assertInstanceOf( FFProbe::class, $probe );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::loadMetaData
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::invokeFFProbe
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::getFilePath
	 * @return void
	 */
	public function testLoadMetadata() {
		$this->overrideConfigValues( [
			'CommandLineMode' => false,
		] );

		$this->mockFFProbeCommand();

		$probe = new FFProbe( 'foo', UnregisteredLocalFile::newFromPath( '/dev/null', 'video/mp4' ) );

		$this->assertTrue( $probe->loadMetaData() );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::loadMetaData
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::invokeFFProbe
	 * @return void
	 */
	public function testLoadMetadataNoFfProbe() {
		$this->overrideConfigValues( [
			'FFProbeLocation' => null,
		] );

		$probe = new FFProbe( 'foo', UnregisteredLocalFile::newFromPath( '/dev/null', 'video/mp4' ) );

		$this->assertFalse( $probe->loadMetaData() );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::loadMetaData
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::invokeFFProbe
	 * @dataProvider provideFailedProbeResults
	 * @param int $exitCode
	 * @param string $stdout
	 * @param class-string<Exception> $exception
	 */
	public function testLoadMetadataRejectsFailedProbe( int $exitCode, string $stdout, string $exception ): void {
		$result = ( new UnboxedResult() )->exitCode( $exitCode )->stdout( $stdout );
		$this->mockFFProbeCommand( $result );

		$probe = new FFProbe( 'foo', UnregisteredLocalFile::newFromPath( '/dev/null', 'video/mp4' ) );

		$this->expectException( $exception );
		$probe->loadMetaData();
	}

	public static function provideFailedProbeResults(): array {
		return [
			'nonzero exit code with valid JSON' => [ 1, '{}', RuntimeException::class ],
			'malformed JSON' => [ 0, '<false>', JsonException::class ],
			'non-array JSON' => [ 0, 'null', UnexpectedValueException::class ],
		];
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::getFormat
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::loadMetaData
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::invokeFFProbe
	 * @return void
	 * @throws Exception
	 */
	public function testGetFormat() {
		$result = ( new UnboxedResult() )->exitCode( 0 );
		$result->stdout( json_encode( [
			'format' => [
				'filename' => 'foobar',
			]
		] ) );

		$this->mockFFProbeCommand( $result );

		$probe = new FFProbe( 'foo', UnregisteredLocalFile::newFromPath( '/dev/null', 'video/mp4' ) );

		$info = $probe->getFormat();

		$this->assertInstanceOf( FormatInfo::class, $info );
		$this->assertEquals( 'foobar', $info->getFilePath() );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::getFormat
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::loadMetaData
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::invokeFFProbe
	 * @return void
	 * @throws Exception
	 */
	public function testGetFormatFalse() {
		$result = ( new UnboxedResult() )->exitCode( 0 );
		$result->stdout( '[]' );

		$this->mockFFProbeCommand( $result );

		$probe = new FFProbe( 'foo', UnregisteredLocalFile::newFromPath( '/dev/null', 'video/mp4' ) );

		$this->assertFalse( $probe->getFormat() );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::getStream
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::loadMetaData
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::invokeFFProbe
	 * @return void
	 * @throws Exception
	 */
	public function testGetStream() {
		$result = ( new UnboxedResult() )->exitCode( 0 );
		$result->stdout( json_encode( [
			'streams' => [
				[
					'codec_type' => 'video',
					'codec_name' => 'some-name',
				],
			]
		] ) );

		$this->mockFFProbeCommand( $result );

		$probe = new FFProbe( 'foo', UnregisteredLocalFile::newFromPath( '/dev/null', 'video/mp4' ) );

		$info = $probe->getStream( 'v:0' );

		$this->assertInstanceOf( StreamInfo::class, $info );
		$this->assertEquals( 'some-name', $info->getCodecName() );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::getStream
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::loadMetaData
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::invokeFFProbe
	 * @return void
	 * @throws Exception
	 */
	public function testGetStreamCodecFalse() {
		$result = ( new UnboxedResult() )->exitCode( 0 );
		$result->stdout( json_encode( [
			'streams' => [
				[
					'codec_type' => false,
					'codec_name' => 'some-name',
				],
				[
					'codec_type' => false,
					'codec_name' => 'some-name',
				],
			]
		] ) );

		$this->mockFFProbeCommand( $result );

		$probe = new FFProbe( 'foo', UnregisteredLocalFile::newFromPath( '/dev/null', 'video/mp4' ) );

		$this->assertFalse( $probe->getStream( 'v:0' ) );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::getFormat
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::getStream
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::loadMetaData
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::invokeFFProbe
	 * @return void
	 */
	public function testProbeMemoizedWithinInstance() {
		$result = ( new UnboxedResult() )->exitCode( 0 );
		$result->stdout( json_encode( [
			'streams' => [
				[
					'codec_type' => 'audio',
					'codec_name' => 'opus',
				],
			],
			'format' => [
				'filename' => 'foobar',
			],
		] ) );

		$this->mockFFProbeCommand( $result );

		$probe = new FFProbe( 'foo', UnregisteredLocalFile::newFromPath( '/dev/null', 'audio/ogg' ) );

		$this->assertInstanceOf( StreamInfo::class, $probe->getStream( 'a:0' ) );
		$this->assertInstanceOf( FormatInfo::class, $probe->getFormat() );
	}

	/**
	 * Mock the invocations used by invokeFFProbe
	 *
	 * @param UnboxedResult|null $result
	 * @return void
	 * @throws Exception
	 */
	private function mockFFProbeCommand( ?UnboxedResult $result = null ) {
		if ( $result === null ) {
			$result = ( new UnboxedResult() )->exitCode( 0 );
			$result->stdout( json_encode( [
				'streams' => [],
				'format' => [],
			] ) );
		}

		$commandMock = $this->getMockBuilder( Command::class )->disableOriginalConstructor()->getMock();
		$commandMock->expects( $this->once() )->method( 'params' );
		$commandMock->expects( $this->once() )->method( 'unsafeParams' );
		$commandMock->expects( $this->once() )->method( 'execute' )->willReturn( $result );

		$shellMock = $this->getMockBuilder( CommandFactory::class )->disableOriginalConstructor()->getMock();
		$shellMock->expects( $this->once() )->method( 'create' )->willReturn( $commandMock );

		$this->setService( 'ShellCommandFactory', $shellMock );
	}

	/**
	 * With a remote Shellbox, ffprobe is not required to exist locally and the file is sent as a boxed input.
	 *
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::loadMetaData
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::invokeFFProbe
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::executeBoxed
	 * @return void
	 */
	public function testLoadMetadataShellboxRemote() {
		$this->overrideConfigValues( [
			'FFProbeLocation' => '/remote/only/ffprobe',
			'EmbedVideoUseShellbox' => true,
		] );

		$this->mockShellboxEnabled( true );

		$result = ( new BoxedResult() )->exitCode( 0 );
		$result->stdout( json_encode( [
			'streams' => [
				[
					'codec_type' => 'video',
					'codec_name' => 'h264',
				],
			],
			'format' => [
				'filename' => 'input.mp4',
			],
		] ) );

		$boxedMock = $this->getMockBuilder( BoxedCommand::class )->disableOriginalConstructor()->getMock();
		$boxedMock->method( 'disableNetwork' )->willReturnSelf();
		$boxedMock->method( 'firejailDefaultSeccomp' )->willReturnSelf();
		$boxedMock->expects( $this->once() )->method( 'routeName' )
			->with( 'embedvideo-ffprobe' )->willReturnSelf();
		$boxedMock->expects( $this->once() )->method( 'params' )
			->with(
				'/remote/only/ffprobe',
				'-v', 'quiet',
				'-print_format', 'json',
				'-show_format',
				'-show_streams',
				'input.mp4'
			)
			->willReturnSelf();
		$boxedMock->expects( $this->once() )->method( 'inputFileFromFile' )
			->with( 'input.mp4', '/tmp/some-upload.MP4' )->willReturnSelf();
		$boxedMock->expects( $this->once() )->method( 'execute' )->willReturn( $result );

		$shellMock = $this->getMockBuilder( CommandFactory::class )->disableOriginalConstructor()->getMock();
		$shellMock->expects( $this->never() )->method( 'create' );
		$shellMock->expects( $this->once() )->method( 'createBoxed' )
			->with( FFProbe::SHELLBOX_SERVICE )->willReturn( $boxedMock );

		$this->setService( 'ShellCommandFactory', $shellMock );

		$probe = new FFProbe( '/tmp/some-upload.MP4', UnregisteredLocalFile::newFromPath( '/dev/null', 'video/mp4' ) );
		$this->assertTrue( $probe->loadMetaData() );
		$this->assertEquals( 'h264', $probe->getStream( 'v:0' )->getCodecName() );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::getFormat
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::invokeFFProbe
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::executeBoxed
	 */
	public function testLoadMetadataShellboxLocalFallback(): void {
		if ( Shell::isDisabled() || !is_executable( '/bin/sh' ) ) {
			$this->markTestSkipped( 'Local boxed execution requires a shell.' );
		}

		$ffprobe = $this->getNewTempFile();
		file_put_contents( $ffprobe, <<<'SH'
			#!/bin/sh
			test -f input.ogg || exit 1
			printf '%s' '{"format":{"duration":"3.0"}}'
			SH
		);
		chmod( $ffprobe, 0700 );

		$this->overrideConfigValues( [
			'EmbedVideoUseShellbox' => true,
			'FFProbeLocation' => $ffprobe,
			'ShellboxUrls' => [],
			'ShellRestrictionMethod' => false,
		] );

		$path = MW_INSTALL_PATH . '/tests/phpunit/data/media/say-test.ogg';
		$format = ( new FFProbe( $path, $path ) )->getFormat();
		$this->assertInstanceOf( FormatInfo::class, $format );
		$this->assertSame( '3.0', $format->getDuration() );
	}

	/**
	 * Without a remote Shellbox URL, the boxed command runs locally, so the binary must exist.
	 *
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::loadMetaData
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::invokeFFProbe
	 * @return void
	 */
	public function testLoadMetadataShellboxLocalFallbackMissingBinary() {
		$this->overrideConfigValues( [
			'FFProbeLocation' => '/remote/only/ffprobe',
			'EmbedVideoUseShellbox' => true,
		] );

		$this->mockShellboxEnabled( false );

		$shellMock = $this->getMockBuilder( CommandFactory::class )->disableOriginalConstructor()->getMock();
		$shellMock->expects( $this->never() )->method( 'create' );
		$shellMock->expects( $this->never() )->method( 'createBoxed' );

		$this->setService( 'ShellCommandFactory', $shellMock );

		$probe = new FFProbe( 'foo', UnregisteredLocalFile::newFromPath( '/dev/null', 'video/mp4' ) );

		$this->assertFalse( $probe->loadMetaData() );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe::getBoxedFileName
	 * @dataProvider provideBoxedFileNames
	 * @param string $path
	 * @param string $expected
	 * @return void
	 */
	public function testGetBoxedFileName( string $path, string $expected ) {
		$this->assertSame( $expected, FFProbe::getBoxedFileName( $path ) );
	}

	public static function provideBoxedFileNames(): array {
		return [
			'simple extension' => [ '/tmp/foo.webm', 'input.webm' ],
			'uppercase extension' => [ '/tmp/foo.MP4', 'input.mp4' ],
			'no extension' => [ '/tmp/localcopy_abc123', 'input' ],
			'unsafe extension' => [ '/tmp/foo.m$4', 'input' ],
			'overlong extension' => [ '/tmp/foo.' . str_repeat( 'a', 17 ), 'input' ],
		];
	}

	/**
	 * @param bool $enabled
	 * @return void
	 */
	private function mockShellboxEnabled( bool $enabled ) {
		$clientFactoryMock = $this->getMockBuilder( ShellboxClientFactory::class )
			->disableOriginalConstructor()
			->getMock();
		$clientFactoryMock->method( 'isEnabled' )
			->with( FFProbe::SHELLBOX_SERVICE )
			->willReturn( $enabled );

		$this->setService( 'ShellboxClientFactory', $clientFactoryMock );
	}
}
