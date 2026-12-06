<?php

declare(strict_types=1);

namespace Drupal\Tests\jsonapi_views\Kernel;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\Render\RenderContext;
use Drupal\KernelTests\KernelTestBase;
use Drupal\views\Tests\ViewTestData;
use Drupal\views\Views;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the preview URL uses the configured JSON:API base path.
 *
 * @group jsonapi_views
 */
#[Group('jsonapi_views')]
#[RunTestsInSeparateProcesses]
final class JsonapiViewsPreviewBasePathKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'text',
    'filter',
    'file',
    'node',
    'views',
    'serialization',
    'jsonapi',
    'jsonapi_resources',
    'jsonapi_views',
    'jsonapi_views_test',
  ];

  /**
   * Views used by this test.
   *
   * @var array
   */
  public static $testViews = ['jsonapi_views_test_node_view'];

  /**
   * {@inheritdoc}
   */
  public function register(ContainerBuilder $container): void {
    parent::register($container);
    $container->setParameter('jsonapi.base_path', '/api');
  }

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installConfig(['system', 'user', 'filter', 'node', 'jsonapi_views_test']);
    $this->config('views.settings')->set('display_extenders', ['jsonapi_views'])->save();
    ViewTestData::createTestViews(self::class, ['jsonapi_views_test']);
  }

  /**
   * Tests the preview link starts with the jsonapi.base_path parameter.
   */
  public function testPreviewUsesBasePath(): void {
    $view = Views::getView('jsonapi_views_test_node_view');
    $view->setDisplay('page_1');
    $view->initHandlers();

    $rows = [];
    $this->container->get('renderer')->executeInRenderContext(new RenderContext(), static function () use (&$rows, $view): void {
      jsonapi_views_views_preview_info_alter($rows, $view);
    });

    $markup = (string) $rows['query'][0][1]['data']['#markup'];
    $this->assertStringContainsString('>/api/views/jsonapi_views_test_node_view/page_1</a>', $markup);
  }

}
