<?php

namespace Drupal\dgi_image_discovery\Plugin\dgi_image_discovery\url_generator;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\GeneratedUrl;
use Drupal\Core\Http\Exception\CacheableNotFoundHttpException;
use Drupal\dgi_image_discovery\ImageDiscoveryInterface;
use Drupal\dgi_image_discovery\Utility;
use Drupal\image\ImageStyleInterface;
use Drupal\Islandora\IslandoraUtils;
use Drupal\node\NodeInterface;

/**
 * Styled image URL generation trait.
 */
trait UrlGenerationTrait {

  /**
   * @var bool $noStyleIfThumbnail
   *   Flag to not apply image style to thumbnails.
   */
  public bool $noStyleIfThumbnail = FALSE;

  /**
   * Get our image discovery service.
   *
   * @return \Drupal\dgi_image_discovery\ImageDiscoveryInterface
   *   Our image discovery service.
   */
  abstract protected function getImageDiscovery() : ImageDiscoveryInterface;

  /**
   * Get Drupal's entity type manager service.
   *
   * @return \Drupal\Core\Entity\EntityTypeManagerInterface
   *   Drupal's entity type manager service.
   */
  abstract protected function getEntityTypeManager() : EntityTypeManagerInterface;

  /**
   * Generate URL for the image of the given node in the given style.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The node of which to return an image.
   * @param \Drupal\image\ImageStyleInterface $style
   *   The style of the image to be returned.
   *
   * @return \Drupal\Core\GeneratedUrl
   *   The generated URL.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   * @throws \Drupal\Core\Http\Exception\CacheableNotFoundHttpException
   */
  public function getGeneratedUrl(NodeInterface $node, ImageStyleInterface $style) : GeneratedUrl {
    $generated_url = (new GeneratedUrl())
      ->addCacheableDependency($node)
      ->addCacheableDependency($style);

    $event = $this->getImageDiscovery()->getImage($node);
    $generated_url->addCacheableDependency($event);
    $media = $event->getMedia();
    if (empty($media)) {
      throw new CacheableNotFoundHttpException($generated_url, "No media discovered for node ({$node->id()}).");
    }

    $generated_url->addCacheableDependency($media);

    $media_source = $media->getSource();
    $file_id = $media_source->getSourceFieldValue($media);
    if (empty($file_id)) {
      throw new CacheableNotFoundHttpException($generated_url, "No file ID for discovered media ({$media->id()}) for node ({$node->id()}).");
    }
    /** @var \Drupal\file\FileInterface|null $image */
    $image = $this->getEntityTypeManager()->getStorage('file')->load($file_id);
    if (empty($image)) {
      throw new CacheableNotFoundHttpException($generated_url, "File ID ({$file_id}) discovered for node ({$node->id()}) could not be loaded.");
    }

    $generated_url->addCacheableDependency($image);
    if ($this->noStyleIfThumbnail) {
      // Ignore image style if we found a Thumbnail media derivative.
      $media_use_uri = $media
        ->{IslandoraUtils::MEDIA_USAGE_FIELD}
        ->entity->{IslandoraUtils::EXTERNAL_URI_FIELD}
        ->uri;
      if ($media_use_uri == Utility::THUMBNAIL_URI) {
        return $generated_url->setGeneratedUrl($image->createFileUrl(FALSE));
      }
    }

    return $generated_url->setGeneratedUrl($style->buildUrl($image->getFileUri()));
  }

}
