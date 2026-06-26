<?php

namespace Drupal\jsonapi_views\Hook;

use Drupal\views\ViewExecutable;
use Drupal\jsonapi_views\Plugin\views\display_extender\JsonapiViews;
use Drupal\Core\Url;
use Drupal\Core\Link;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;
/**
 * Hook implementations for jsonapi_views.
 */
class JsonapiViewsHooks
{
    use StringTranslationTrait;
    /**
     * Implements hook_views_preview_info_alter().
     */
    #[Hook('views_preview_info_alter')]
    public function viewsPreviewInfoAlter(array &$rows, ViewExecutable $executable): void
    {
        // Build JSON:API View path for the current display.
        $jsonapi_base_path = \Drupal::getContainer()->getParameter('jsonapi.base_path');
        assert(is_string($jsonapi_base_path));
        $path = implode('/', [
            $jsonapi_base_path,
            'views',
            $executable->id(),
            $executable->current_display,
        ]);
        // Only show preview if view is allowed to be exposed via JSON:API.
        $extenders = $executable->getDisplay()->getExtenders();
        $jsonapi_extender = $extenders['jsonapi_views'] ?? NULL;
        if ($jsonapi_extender instanceof JsonapiViews && !$jsonapi_extender->isExposed()) {
            return;
        }
        // Build Exposed sort queries.
        $query = [
        ];
        $input = $executable->getExposedInput();
        if (isset($input['sort_by']) && $input['sort_by']) {
            $query['views-sort[sort_by]'] = $input['sort_by'];
        }
        if (isset($input['sort_order']) && $input['sort_order']) {
            $query['views-sort[sort_order]'] = $input['sort_order'];
        }
        // Build Exposed filter queries.
        $display_handler = $executable->getDisplay();
        foreach ($display_handler->view->filter as $filter) {
            if (!$filter->isExposed()) {
                continue;
            }
            $identifier = $filter->options['expose']['identifier'] ?? $filter->field;
            if (isset($input[$identifier])) {
                $query[sprintf('views-filter[%s]', $identifier)] = $input[$identifier];
            }
        }
        // Build Contextual filter queries.
        foreach ($executable->args as $index => $arg) {
            $query[sprintf('views-argument[%s]', $index)] = $arg;
        }
        // Build JSON:API View URL.
        $url = Url::fromUri('internal:' . $path);
        $url->setOptions([
            'query' => $query,
        ]);
        // Build render array.
        $rows['query'][] = [
            [
                'data' => [
                    '#prefix' => '<strong>',
                    '#markup' => $this->t('JSON:API Views'),
                    '#suffix' => '</strong>',
                ],
            ],
            [
                'data' => [
                    '#markup' => Link::fromTextAndUrl(urldecode($url->toString()), $url)->toString(),
                ],
            ],
        ];
    }
}
