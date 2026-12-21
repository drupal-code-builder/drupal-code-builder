<?php

namespace DrupalCodeBuilder\Test\Integration\Installation;

use DrupalCodeBuilder\Environment\EnvironmentInterface;

/**
 * Tests collecting data from a plugin type we've generated.
 *
 * These need to be run from Drupal's PHPUnit, rather than ours:
 * @code
 *  [drupal]/core $ ../vendor/bin/phpunit ../vendor/drupal-code-builder/drupal-code-builder/Test/Integration/Installation/PluginTypeTest.php
 * @endcode
 */
class PluginTypeTest extends InstallationTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'user',
  ];

  /**
   * The DCB environment.
   */
  protected ?EnvironmentInterface $environment;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    \DrupalCodeBuilder\Factory::setEnvironmentLocalClass('TestsIntegrationCollection')
      ->setCoreVersionNumber(\Drupal::VERSION);

    $this->environment = \DrupalCodeBuilder\Factory::getEnvironment();

    parent::setUp();
  }

  /**
   * Tests a content entity type without bundles.
   */
  public function testConfigurablePluginType() {
    $module_name = 'test_module';

    $module_data = [
      'base' => 'module',
      'root_name' => $module_name,
      'readable_name' => 'Test module',
      'short_description' => 'Test Module description',
      'hooks' => [
      ],
      'plugin_types' => [
        0 => [
          'discovery_type' => 'attribute',
          'plugin_type' => 'cat_feeder',
          'functionality' => [
            'configurable',
            'form',
          ],
        ],
      ],
      'readme' => FALSE,
    ];
    $files = $this->generateModuleFiles($module_data);

    $this->writeModuleFiles($module_name, $files);

    $this->installModule($module_name);

    $plugin_types_collector = new \DrupalCodeBuilder\Task\Collect\PluginTypesCollector(
      \DrupalCodeBuilder\Factory::getEnvironment(),
      new \DrupalCodeBuilder\Task\Collect\ContainerBuilderGetter,
      new \DrupalCodeBuilder\Task\Collect\MethodCollector,
      new \DrupalCodeBuilder\Task\Collect\CodeAnalyser($this->environment)
    );

    // Hack the task handler so we can call the processing method with a subset
    // of plugin manager service IDs.
    $class = new \ReflectionObject($plugin_types_collector);
    $gather_plugin_type_info_method = $class->getMethod('gatherPluginTypeInfo');

    $job = [
      'service_id' => 'plugin.manager.test_module_cat_feeder',
      'type_id' => 'test_module_cat_feeder',
    ];

    $info = $gather_plugin_type_info_method->invoke($plugin_types_collector, [$job]);
    $plugin_type_info = $info['test_module_cat_feeder'];

    $this->assertEquals('test_module.cat_feeder_plugin', $plugin_type_info['config_schema_prefix']);
  }

}
