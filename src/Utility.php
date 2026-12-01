<?php

namespace Drupal\dgi_image_discovery;

use Drupal\Islandora\IslandoraUtils;

/**
 * Utility class with constants to avoid hardcoding things.
 * 
 * @internal
 */
final class Utility {
  const THUMBNAIL_URI = 'http://pcdm.org/use#ThumbnailImage';
  const ORIGINAL_FILE_URI = 'http://pcdm.org/use#OriginalFile';
  const MEDIA_USE_URI_PROPERY_PATH = IslandoraUtils::MEDIA_USAGE_FIELD .
    '.entity:taxonomy_term.' .
    IslandoraUtils::EXTERNAL_URI_FIELD .
    '.uri';

}
