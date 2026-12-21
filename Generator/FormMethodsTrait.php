<?php

namespace DrupalCodeBuilder\Generator;

/**
 * Trait to provide components for form methods.
 */
trait FormMethodsTrait {

  /**
   * Produces components for form methods: build, validate, submit.
   *
   * @param string $component_name_prefix
   *   The prefix to add to each component name.
   * @param string $containing_component
   *   The containing component for all method components.
   * @param string $name_infix
   *   (optional) A string to insert into each method name.
   *
   * @return array
   *   An associative array of components.
   */
  protected function getFormMethodComponents(string $component_name_prefix, string $containing_component, string $name_infix = ''): array {
    $methods = [
      'build',
      'validate',
      'submit',
    ];

    $components = [];
    foreach ($methods as $key) {
      $method_name = $key . $name_infix . 'Form';

      $components[$component_name_prefix . $method_name] = [
        'component_type' => 'PHPFunction',
        'function_name' => $method_name,
        'prefixes' => ['public'],
        'containing_component' => $containing_component,
        'docblock_inherit' => TRUE,
        'parameters' => [
          0 => [
            'name' => 'form',
            'by_reference' => ($key != 'build'),
            'typehint' => 'array',
            ],
          1 => [
            'name' => 'form_state',
            'typehint' => '\Drupal\Core\Form\FormStateInterface',
          ],
        ],
        'body' => ($key == 'build') ? ['return £form;'] : [],
      ];
    }
    return $components;
  }

}
