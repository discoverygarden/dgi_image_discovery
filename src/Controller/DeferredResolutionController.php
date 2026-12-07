<?php

namespace Drupal\dgi_image_discovery\Controller;

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Cache\CacheableResponse;
use Drupal\Core\Cache\CacheableResponseInterface;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Http\Exception\CacheableHttpException;
use Drupal\Core\Render\RenderContext;
use Drupal\Core\Render\RendererInterface;
use Drupal\dgi_image_discovery\DeferredResolutionPluginManagerInterface;
use Drupal\image\ImageStyleInterface;
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Deferred image URL resolution controller.
 */
class DeferredResolutionController implements ContainerInjectionInterface {

  /**
   * @var bool $noStyleIfThumbnail
   */
  protected bool $noStyleIfThumbnail;

  /**
   * Constructor.
   */
  public function __construct(
    protected readonly DeferredResolutionPluginManagerInterface $deferredResolutionPluginManager,
    protected readonly RendererInterface $renderer,
    protected readonly string $pluginId,
  ) {
    // TODO: figure out how to get this set by the configuration from the search_api processor property.
    $this->noStyleIfThumbnail = TRUE;
  }

  /**
   * {@inheritDoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('plugin.manager.dgi_image_discovery.url_generator.deferred'),
      $container->get('renderer'),
      $container->getParameter('dgi_image_discovery.deferred.plugin'),
    );
  }

  /**
   * Resolve image for the given node and style.
   *
   * @param \Drupal\image\ImageStyleInterface $style
   *   The style of image to get.
   * @param \Drupal\node\NodeInterface $node
   *   The node of which to get an image.
   *
   * @return \Drupal\Core\Cache\CacheableResponseInterface
   *   A cacheable response.
   *
   * @throws \Drupal\Component\Plugin\Exception\PluginException
   */
  public function resolve(ImageStyleInterface $style, NodeInterface $node) : CacheableResponseInterface {
    $context = new RenderContext();
    $deferred_plugin_config = [
      'no_style_if_tn' => $this->noStyleIfThumbnail,
    ];
    /** @var \Drupal\Core\Cache\CacheableResponseInterface $response */
    $response = $this->renderer->executeInRenderContext($context, function () use ($style, $node, $deferred_plugin_config) {
      // @todo Make plugin configurable?
      /** @var \Drupal\dgi_image_discovery\DeferredResolutionInterface $plugin */
      $plugin = $this->deferredResolutionPluginManager->createInstance($this->pluginId, $deferred_plugin_config);

      try {
        return $plugin->resolve($node, $style);
      }
      catch (CacheableHttpException $e) {
        return (new CacheableResponse($e->getMessage(), $e->getStatusCode()))
          ->addCacheableDependency($e);
      }
    });

    if (!$context->isEmpty()) {
      $metadata = $context->pop();
      $response->addCacheableDependency($metadata);
    }

    // Add some additional contexts representing this particular request.
    $cache_meta = (new CacheableMetadata())
      ->addCacheContexts(['route', 'url.path']);

    return $response->addCacheableDependency($cache_meta);

  }

}
