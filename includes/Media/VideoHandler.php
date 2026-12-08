<?php

declare( strict_types=1 );

namespace MediaWiki\Extension\EmbedVideo\Media;

use File;
use MediaTransformError;
use MediaTransformOutput;
use MediaWiki\Context\RequestContext;
use MediaWiki\Extension\EmbedVideo\Media\TransformOutput\VideoEmbedTransformOutput;
use MediaWiki\Extension\EmbedVideo\Media\TransformOutput\VideoTransformOutput;
use MediaWiki\MediaWikiServices;

class VideoHandler extends AudioHandler {
	protected string $defaultProbeStream = 'v:0';

	/**
	 * @inheritDoc
	 *
	 * @return array
	 */
	public function getParamMap(): array {
		return array_merge( parent::getParamMap(), [
			'gif' => 'gif',
			'cover' => 'poster',
			'poster' => 'poster',
			'lazy' => 'lazy',
			'title' => 'title',
			'description' => 'description',
			'autoresize' => 'autoresize',
		] );
	}

	/**
	 * Validate a thumbnail parameter at parse time.
	 * Return true to accept the parameter, and false to reject it.
	 * If you return false, the parser will do something quiet and forgiving.
	 *
	 * @param string $name
	 * @param mixed $value
	 * @return bool
	 */
	public function validateParam( $name, $value ): bool {
		if ( $name === 'width' || $name === 'height' ) {
			return $value > 0;
		}

		if ( in_array( $name, [ 'poster', 'gif', 'muted', 'title', 'description', 'lazy', 'autoresize' ], true ) ) {
			return true;
		}

		return parent::validateParam( $name, $value );
	}

	/**
	 * Changes the parameter array as necessary, ready for transformation.
	 * Should be idempotent.
	 * Returns false if the parameters are unacceptable and the transform should fail
	 *
	 * @param File $image File
	 * @param array &$params Parameters
	 * @return bool Success
	 */
	public function normaliseParams( $image, &$params ): bool {
		parent::normaliseParams( $image, $params );
		$config = MediaWikiServices::getInstance()
			->getConfigFactory()
			->makeConfig( 'EmbedVideo' );

		if ( isset( $params['lazy'] ) ) {
			$params['lazy'] = true;
		} else {
			$params['lazy'] = $config->get( 'EmbedVideoLazyLoadLocalVideos' );
		}

		$width = $image->getWidth();
		$height = $image->getHeight();

		if ( $width <= 0 || $height <= 0 ) {
			$width = $config->get( 'EmbedVideoDefaultWidth' );
			$height = (int)( $width / ( 16 / 9 ) );
		}

		$maxHeight = (int)( $params['height'] ?? 0 );
		if ( $maxHeight > 0 && $params['width'] === $maxHeight ) {
			// Preserve explicit square embeds.
			return true;
		}

		if ( $maxHeight > 0 ) {
			// Packed galleries pass a large width so that the height limits the thumbnail size.
			$heightLimitedWidth = (int)self::fitBoxWidth( $width, $height, $maxHeight );
			$params['width'] = max( 1, min( $params['width'], $width, $heightLimitedWidth ) );
		} elseif ( $params['width'] >= $width ) {
			$params['width'] = $config->get( 'EmbedVideoDefaultWidth' );
		}

		$params['height'] = File::scaleHeight( $width, $height, $params['width'] );

		return true;
	}

	/**
	 * @param string $poster File name
	 * @param int $width
	 * @return string|MediaTransformOutput|null Poster URL, transform error, or null without a local poster
	 */
	private function transformPoster( string $poster, int $width ): string|MediaTransformOutput|null {
		$services = MediaWikiServices::getInstance();
		$title = $services->getTitleFactory()->newFromText( $poster, NS_FILE );
		if ( $title === null || $title->isExternal() ) {
			return null;
		}

		$file = $services->getRepoGroup()->getLocalRepo()->findFile( $title );
		if ( $file === false ) {
			return null;
		}

		$transform = $file->transform( [ 'width' => $width ] );
		if ( $transform !== false && $transform->isError() ) {
			return $transform;
		}

		$url = $transform !== false ? $transform->getUrl() : false;
		$expandedUrl = is_string( $url ) && $url !== '' ? $services->getUrlUtils()->expand( $url ) : null;
		return $expandedUrl !== null && $expandedUrl !== ''
			? $expandedUrl
			: new MediaTransformError( 'thumbnail_error', $width, 0, $poster );
	}

	/**
	 * Get a MediaTransformOutput object representing the transformed output. Does the
	 * transform unless $flags contains self::TRANSFORM_LATER.
	 *
	 * @param File $file The image object
	 * @param string $dstPath Filesystem destination path
	 * @param string $dstUrl Destination URL to use in output HTML
	 * @param array $params Arbitrary set of parameters validated by $this->validateParam()
	 *                          Note: These parameters have *not* gone through
	 *                          $this->normaliseParams()
	 * @param int $flags A bitfield, may contain self::TRANSFORM_LATER
	 * @return MediaTransformOutput
	 */
	public function doTransform( $file, $dstPath, $dstUrl, $params, $flags = 0 ) {
		$this->normaliseParams( $file, $params );

		if ( isset( $params['poster'] ) ) {
			$poster = $this->transformPoster( $params['poster'], (int)$params['width'] );
			if ( $poster instanceof MediaTransformOutput ) {
				return $poster;
			}

			$params['posterUrl'] = $poster;
			unset( $params['poster'] );
		}

		$styledLocalFiles = MediaWikiServices::getInstance()
			->getConfigFactory()
			->makeConfig( 'EmbedVideo' )
			->get( 'EmbedVideoUseEmbedStyleForLocalVideos' );

		$request = RequestContext::getMain();
		$title = $request->getTitle();

		if ( $title !== null && $title->getNamespace() === NS_FILE ) {
			// Always preload if is file page
			$params['lazy'] = false;
		}

		// If local files are globally styled AND no gif or autoplay parameter is set
		if ( $styledLocalFiles === true &&
			!( isset( $params['gif'] ) || isset( $params['autoplay'] ) ) ) {
			return new VideoEmbedTransformOutput( $file, $params );
		}

		return new VideoTransformOutput( $file, $params );
	}

	/**
	 * Shown in file history box on image description page.
	 *
	 * @param File $file
	 * @return string Dimensions
	 */
	public function getDimensionsString( $file ): string {
		$metadata = $file->getMetadataItems( [ 'duration' ] );
		$duration = $metadata['duration'] ?? null;
		$width = $file->getWidth();
		$height = $file->getHeight();
		$parts = [];

		if ( $duration !== null && $duration !== false && $duration !== '' ) {
			$parts[] = $this->contentLanguage->formatTimePeriod( (float)$duration );
		}

		if ( $width > 0 && $height > 0 ) {
			$parts[] = $width . 'x' . $height;
		}

		if ( !$parts ) {
			return '';
		}

		return $this->contentLanguage->commaList( $parts );
	}

	/**
	 * Short description. Shown on Special:Search results.
	 *
	 * @param File $file
	 * @return string
	 */
	public function getShortDesc( $file ): string {
		$metadata = $file->getMetadataItems( [ 'duration' ] );
		$duration = $metadata['duration'] ?? null;
		$width = $file->getWidth();
		$height = $file->getHeight();
		$parts = [];

		if ( $duration !== null && $duration !== false && $duration !== '' ) {
			$parts[] = $this->contentLanguage->formatTimePeriod( (float)$duration );
		}

		if ( $width > 0 && $height > 0 ) {
			$parts[] = $width . 'x' . $height;
		}

		if ( !$parts ) {
		// The general fallbacks are user-language, matching what core used before it
		// took an explicit $lang; the branches above deliberately stay content-language.
			return self::getGeneralShortDesc( $file, RequestContext::getMain()->getLanguage() );
		}

		return $this->contentLanguage->commaList( $parts );
	}

	/**
	 * Long description. Shown under image on image description page surrounded by ().
	 *
	 * @param File $file
	 * @return string
	 */
	public function getLongDesc( $file ): string {
		$metadata = $file->getMetadataItems( [ 'duration', 'codec', 'bitrate' ] );
		$duration = $metadata['duration'] ?? null;
		$codec = $metadata['codec'] ?? null;
		$bitrate = $metadata['bitrate'] ?? null;
		$width = $file->getWidth();
		$height = $file->getHeight();
		$extension = $file->getExtension();
		$parts = [ strtoupper( $extension ) ];

		if ( $codec !== null && $codec !== false && $codec !== '' ) {
			$parts[] = $codec;
		}

		if ( $duration !== null && $duration !== false && $duration !== '' ) {
			$parts[] = $this->contentLanguage->formatTimePeriod( (float)$duration );
		}

		if ( $width > 0 && $height > 0 ) {
			$parts[] = $width . 'x' . $height;
		}

		if ( $bitrate !== null && $bitrate !== false && $bitrate !== '' ) {
			$parts[] = $this->contentLanguage->formatBitrate( $bitrate );
		}

		if ( count( $parts ) === 1 ) {
		// The general fallbacks are user-language, matching what core used before it
		// took an explicit $lang; the branches above deliberately stay content-language.
			return self::getGeneralLongDesc( $file, RequestContext::getMain()->getLanguage() );
		}

		return $this->contentLanguage->commaList( $parts );
	}

	/**
	 * @inheritDoc
	 */
	public function getSizeAndMetadata( $state, $path ): ?array {
		$data = parent::getSizeAndMetadata( $state, $path );

		if ( !isset( $data['width'] ) ) {
			$data['width'] = 0;
			$data['height'] = 0;
		}

		return $data;
	}
}
