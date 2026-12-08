<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use LocalFile;
use LocalRepo;
use MediaWiki\Extension\EmbedVideo\Media\AudioHandler;
use MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe;
use MediaWiki\Extension\EmbedVideo\Specials\SpecialRefreshEmbedVideoMetadata;
use MediaWiki\Http\HttpRequestFactory;
use MediaWiki\Request\FauxRequest;
use MediaWiki\SpecialPage\SpecialPage;
use MediaWiki\WikiMap\WikiMap;
use MWFileProps;
use PermissionsError;
use RepoGroup;
use Wikimedia\AtEase\AtEase;
use Wikimedia\FileBackend\FSFileBackend;

/**
 * @group Database
 * @group EmbedVideo
 * @covers \MediaWiki\Extension\EmbedVideo\Specials\SpecialRefreshEmbedVideoMetadata
 */
class SpecialRefreshEmbedVideoMetadataTest extends \SpecialPageTestBase {
	private RepoGroup $repoGroup;
	private LocalRepo $localRepo;

	protected function setUp(): void {
		parent::setUp();

		$this->repoGroup = $this->createMock( RepoGroup::class );
		$this->localRepo = $this->createMock( LocalRepo::class );
		$this->repoGroup->method( 'getLocalRepo' )->willReturn( $this->localRepo );
	}

	protected function newSpecialPage(): SpecialPage {
		return new SpecialRefreshEmbedVideoMetadata(
			$this->repoGroup,
			$this->getServiceContainer()->getTitleFactory()
		);
	}

	public function testGetRestrictionReturnsRequiredRight(): void {
		$this->assertSame( 'embedvideo-refreshmetadata', $this->newSpecialPage()->getRestriction() );
	}

	public function testUserWithoutRightIsDenied(): void {
		$performer = $this->getMutableTestUser()->getUser();
		$this->overrideUserPermissions( $performer, [] );

		$this->expectException( PermissionsError::class );
		$this->executeSpecialPage( '', null, 'qqx', $performer );
	}

	public function testUserWithoutRightCannotRefreshMetadata(): void {
		$performer = $this->getMutableTestUser()->getUser();
		$this->overrideUserPermissions( $performer, [] );

		// The permission check throws before the file is ever looked up, so these
		// expectations are not reached today. They are here to fail if the check is
		// ever moved below the form handling.
		$file = $this->createMock( LocalFile::class );
		$file->method( 'exists' )->willReturn( true );
		$file->method( 'isLocal' )->willReturn( true );
		$file->method( 'getRedirected' )->willReturn( null );
		$file->method( 'getHandler' )->willReturn( new AudioHandler() );
		$file->expects( $this->never() )->method( 'upgradeRow' );

		$this->localRepo->method( 'newFile' )->willReturn( $file );

		$this->expectException( PermissionsError::class );
		$this->executeSpecialPage( 'Test.ogg', new FauxRequest( [], true ), 'qqx', $performer );
	}

	public function testMissingTargetShowsError(): void {
		$performer = $this->getMutableTestUser()->getUser();
		$this->overrideUserPermissions( $performer, [ 'embedvideo-refreshmetadata' ] );

		[ $html ] = $this->executeSpecialPage( '', null, 'qqx', $performer );

		$this->assertStringContainsString( 'embedvideo-refreshmetadata-missing-target', $html );
	}

	public function testPostedRefreshCallsUpgradeRow(): void {
		$performer = $this->getMutableTestUser()->getUser();
		$this->overrideUserPermissions( $performer, [ 'embedvideo-refreshmetadata' ] );

		$file = $this->createMock( LocalFile::class );
		$file->method( 'exists' )->willReturn( true );
		$file->method( 'isLocal' )->willReturn( true );
		$file->method( 'getRedirected' )->willReturn( null );
		$file->method( 'getHandler' )->willReturn( new AudioHandler() );
		$file->expects( $this->once() )->method( 'upgradeRow' );

		$this->localRepo->method( 'newFile' )->willReturn( $file );

		$request = new FauxRequest( [], true );

		[ $html ] = $this->executeSpecialPage( 'Test.ogg', $request, 'qqx', $performer );

		$this->assertStringContainsString( 'embedvideo-refreshmetadata-success', $html );
	}

	/**
	 * @covers \MediaWiki\Extension\EmbedVideo\Media\FFProbe\FFProbe
	 */
	public function testShellboxFailurePreservesStoredMetadata(): void {
		$this->overrideConfigValue( 'FFProbeLocation', null );
		$repo = new LocalRepo( [
			'name' => 'local',
			'backend' => new FSFileBackend( [
				'name' => 'refresh-test-backend',
				'wikiId' => WikiMap::getCurrentWikiId(),
				'basePath' => $this->getNewTempDirectory(),
			] ),
		] );
		$performer = $this->getMutableTestUser()->getUser();
		$name = 'RefreshFailure.ogg';
		$source = MW_INSTALL_PATH . '/tests/phpunit/data/media/say-test.ogg';
		$existing = [
			'metadata' => [ 'duration' => '3.0' ],
			'width' => 320,
			'height' => 240,
		];
		$fileProps = new MWFileProps( $this->getServiceContainer()->getMimeAnalyzer() );
		$props = $existing + $fileProps->getPropsFromPath( $source, true );
		$file = $repo->newFile( $name );
		$this->assertStatusGood( $file->upload( $source, 'Test upload', '', 0, $props, false, $performer ) );
		$this->localRepo->method( 'newFile' )->willReturn( $repo->newFile( $name ) );

		$this->overrideConfigValues( [
			'EmbedVideoUseShellbox' => true,
			'FFProbeLocation' => '/remote/only/ffprobe',
			'ShellboxUrls' => [ FFProbe::SHELLBOX_SERVICE => 'http://shellbox.example.test' ],
			'ShellboxSecretKey' => 'test-key',
		] );
		$http = $this->createMock( HttpRequestFactory::class );
		$http->method( 'createGuzzleClient' )->willReturn( new Client( [
			'handler' => new MockHandler( [ new Response( 503 ) ] ),
		] ) );
		$this->setService( 'HttpRequestFactory', $http );
		$this->overrideUserPermissions( $performer, [ 'embedvideo-refreshmetadata' ] );

		// Do not let PHPUnit turn an ffprobe warning into an exception and hide a failed refresh.
		[ $html ] = AtEase::quietCall(
			fn () => $this->executeSpecialPage( $name, new FauxRequest( [], true ), 'qqx', $performer )
		);

		$stored = $repo->findFile( $name, [ 'latest' => true ] );
		$this->assertInstanceOf( LocalFile::class, $stored );
		$this->assertSame( $existing, [
			'metadata' => $stored->getMetadataArray(),
			'width' => $stored->getWidth(),
			'height' => $stored->getHeight(),
		] );
		$this->assertStringContainsString( 'embedvideo-refreshmetadata-failed', $html );
		$this->assertStringContainsString( 'status code 503', $html );
		$this->assertStringNotContainsString( 'embedvideo-refreshmetadata-success', $html );
	}
}
