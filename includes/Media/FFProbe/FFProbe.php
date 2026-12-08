<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\Media\FFProbe;

use MediaWiki\FileRepo\File\File;
use MediaWiki\MediaWikiServices;
use MediaWiki\Shell\Shell;
use RuntimeException;
use Shellbox\Command\BoxedResult;
use Shellbox\Command\UnboxedResult;
use UnexpectedValueException;
use Wikimedia\FileBackend\FSFile\FSFile;

class FFProbe {
	/**
	 * Shellbox service name, used as the key in $wgShellboxUrls.
	 */
	public const SHELLBOX_SERVICE = 'embedvideo';

	/**
	 * MediaWiki File
	 *
	 * @var string
	 */
	private $filename;

	/**
	 * Meta Data Cache
	 *
	 * @var array|null
	 */
	private $metadata;

	/**
	 * @var bool
	 */
	private $metadataLoaded = false;

	/**
	 * Main Constructor
	 *
	 * @param string $filename MediaWiki File name
	 * @param FSFile|File|string $file
	 * @return void
	 */
	public function __construct( $filename, $file ) {
		$this->filename = $filename;
	}

	/**
	 * Return the entire cache of metadata.
	 *
	 * @return bool Flag if loading did succeed
	 */
	public function loadMetaData(): bool {
		if ( $this->metadataLoaded ) {
			return is_array( $this->metadata );
		}

		$loaded = $this->setMetadata( $this->invokeFFProbe() );
		$this->metadataLoaded = true;

		return $loaded;
	}

	/**
	 * Get a selected stream.  Follows ffmpeg's stream selection style.
	 *
	 * @param string $select Stream identifier
	 * Examples:
	 *		"v:0" - Select the first video stream
	 * 		"a:1" - Second audio stream
	 * 		"i:0" - First stream, whatever it is.
	 * 		"s:2" - Third subtitle
	 * 		"d:0" - First generic data stream
	 * 		"t:1" - Second attachment
	 * @return false|StreamInfo StreamInfo object or false if does not exist.
	 */
	public function getStream( string $select ) {
		$this->loadMetaData();

		$types = [
			'v'	=> 'video',
			'a'	=> 'audio',
			'i'	=> false,
			's'	=> 'subtitle',
			'd'	=> 'data',
			't'	=> 'attachment'
		];

		if ( !isset( $this->metadata['streams'] ) ) {
			return false;
		}

		[ $type, $index ] = explode( ":", $select );
		$index = (int)$index;

		$type = ( $types[$type] ?? false );

		$i = 0;
		foreach ( $this->metadata['streams'] as $stream ) {
			if ( $type !== false && isset( $stream['codec_type'] ) ) {
				if ( $index === $i && $stream['codec_type'] === $type ) {
					return new StreamInfo( $stream );
				}
			}
			if ( $type === false || $stream['codec_type'] === $type ) {
				$i++;
			}
		}
		return false;
	}

	/**
	 * Get the FormatInfo object.
	 *
	 * @return false|FormatInfo FormatInfo object or false if does not exist.
	 */
	public function getFormat() {
		$this->loadMetaData();

		if ( !isset( $this->metadata['format'] ) ) {
			return false;
		}

		return new FormatInfo( $this->metadata['format'] );
	}

	/**
	 * @return bool|string
	 */
	private function getFilePath() {
		return $this->filename;
	}

	/**
	 * @param array|null $result
	 * @return bool
	 */
	private function setMetadata( ?array $result ): bool {
		if ( !is_array( $result ) ) {
			$this->metadata = null;
			return false;
		}

		$this->metadata = [
			'streams' => $result['streams'] ?? null,
			'format' => $result['format'] ?? null,
		];

		return true;
	}

	/**
	 * Invoke ffprobe on the command line.
	 *
	 * @return array|null Probe metadata, or null if no probe can run
	 */
	private function invokeFFProbe(): ?array {
		$services = MediaWikiServices::getInstance();
		$config = $services->getConfigFactory()->makeConfig( 'EmbedVideo' );
		$ffprobeLocation = $config->get( 'FFProbeLocation' );
		$useShellbox = (bool)$config->get( 'EmbedVideoUseShellbox' );

		if ( empty( $ffprobeLocation ) ) {
			return null;
		}

		$remote = $useShellbox && $services->getShellboxClientFactory()->isEnabled( self::SHELLBOX_SERVICE );
		if ( !$remote && ( Shell::isDisabled() || !file_exists( $ffprobeLocation ) ) ) {
			return null;
		}

		$result = $useShellbox
			? $this->executeBoxed( $ffprobeLocation )
			: $this->executeUnboxed( $ffprobeLocation );
		$exitCode = $result->getExitCode();
		if ( $exitCode !== 0 ) {
			throw new RuntimeException( 'ffprobe failed (exit code ' . ( $exitCode ?? 'unknown' ) . ')' );
		}

		$stdout = $result->getStdout();
		if ( $stdout === null ) {
			throw new UnexpectedValueException( 'ffprobe returned no output.' );
		}
		$metadata = json_decode( $stdout, true, 512, JSON_THROW_ON_ERROR );
		if ( !is_array( $metadata ) ) {
			throw new UnexpectedValueException( 'ffprobe did not return structured metadata.' );
		}

		return $metadata;
	}

	/**
	 * Run ffprobe as a local, unboxed shell command.
	 *
	 * @param string $ffprobeLocation
	 * @return UnboxedResult
	 */
	private function executeUnboxed( string $ffprobeLocation ): UnboxedResult {
		$command = MediaWikiServices::getInstance()->getShellCommandFactory()->create();
		$command->params( $ffprobeLocation );

		$command->unsafeParams( [
			'-v quiet',
			'-print_format json',
			'-show_format',
			'-show_streams',
			Shell::escape( $this->getFilePath() ),
		] );

		return $command->execute();
	}

	/**
	 * Run ffprobe as a boxed command.
	 *
	 * @param string $ffprobeLocation Path to ffprobe where the command runs
	 * @return BoxedResult
	 */
	private function executeBoxed( string $ffprobeLocation ): BoxedResult {
		$boxedName = self::getBoxedFileName( (string)$this->getFilePath() );

		return MediaWikiServices::getInstance()->getShellCommandFactory()
			->createBoxed( self::SHELLBOX_SERVICE )
			->disableNetwork()
			->firejailDefaultSeccomp()
			->routeName( 'embedvideo-ffprobe' )
			->params(
				$ffprobeLocation,
				'-v', 'quiet',
				'-print_format', 'json',
				'-show_format',
				'-show_streams',
				$boxedName
			)
			->inputFileFromFile( $boxedName, (string)$this->getFilePath() )
			->execute();
	}

	/**
	 * Build a Shellbox-safe relative file name for the probed file, keeping the original
	 * extension (when it is simple enough) as a hint for ffprobe's format detection.
	 *
	 * @param string $path
	 * @return string
	 */
	public static function getBoxedFileName( string $path ): string {
		$extension = pathinfo( $path, PATHINFO_EXTENSION );

		if ( is_string( $extension ) && preg_match( '/^[0-9a-zA-Z]{1,16}$/', $extension ) ) {
			return 'input.' . strtolower( $extension );
		}

		return 'input';
	}
}
