<?php

namespace DrupalCodeBuilder\Test\Unit;

use PHPUnit\Framework\Attributes\Group;
use DrupalCodeBuilder\Test\Unit\Parsing\PHPTester;
use DrupalCodeBuilder\Test\Unit\Parsing\YamlTester;
use Prophecy\Argument;
use Psr\Container\ContainerInterface;

/**
 * Tests for Hooks component on Drupal 11.
 */
#[Group('hooks')]
#[Group('attributes')]
class ComponentHooks11Test extends TestBase {

  /**
   * The Drupal core major version to set up for this test.
   *
   * @var int
   */
  protected $drupalMajorVersion = 11;

  /**
   * Tests hooks in a custom class, without legacy support.
   */
  public function testHookClassesOnlyOO(): void {
    $module_name = 'test_module';
    $module_data = [
      'base' => 'module',
      'root_name' => $module_name,
      'readable_name' => 'Test Module',
      'short_description' => 'Test Module description',
      'hook_implementation_type' => 'oo',

      'hook_classes' => [
        0 => [
          // Don't give a hooks class name to test the incrementing default.
          'injected_services' => [
            'current_user',
            'entity_type.manager',
            // Service that has no interface or class alias, and so needs an
            // autowire attribute.
            'cache.discovery',
          ],
          'hook_methods' => [
            0 => [
              'hook_name' => 'hook_form_alter',
            ],
            1 => [
              'hook_name' => 'hook_form_FORM_ID_alter',
              'hook_name_parameters' => [
                'node_form',
              ],
            ],
            2 => [
              'hook_name' => 'hook_form_FORM_ID_alter',
              'hook_name_parameters' => [
                'user_form',
              ],
            ],
            3 => [
              'hook_name' => 'hook_ENTITY_TYPE_view',
              'hook_name_parameters' => [
                'node',
              ],
            ],
          ],
        ],
        1 => [
          'hook_methods' => [
            0 => [
              'hook_name' => 'hook_form_alter',
            ],
          ],
        ],
      ],
      'readme' => FALSE,
    ];

    $files = $this->generateModuleFiles($module_data);

    $this->assertFiles([
      'test_module.info.yml',
      'src/Hook/TestModuleHooks.php',
      'src/Hook/TestModuleHooks2.php',
    ], $files);

    $hooks_file = $files['src/Hook/TestModuleHooks.php'];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $hooks_file);
    $php_tester->assertDrupalCodingStandards([
      // Temporarily exclude the sniff for comment lines being too long, as a
      // comment in hook_form_alter() violates this.
      // TODO: remove this when https://www.drupal.org/project/drupal/issues/2924184
      // is fixed.
      'Drupal.Files.LineLength.TooLong',
      // Sample code for hook_form_FORM_ID_alter() violates this.
      'Drupal.Commenting.InlineComment.SpacingAfter',
    ]);

    $constructor_tester = $php_tester->getMethodTester('__construct');
    $constructor_tester->assertParameterNotHasAttribute('current_user');
    $constructor_tester->assertParameterNotHasAttribute('entity_type_manager');
    $constructor_tester->assertParameterHasAttribute('cache_backend', 'Autowire');

    // Assert autowire attribute value hackily because I don't have the energy
    // to write a whole system for pulling the value from the PHPParser
    // structure.
    $this->assertStringContainsString("service: 'cache.discovery'", $hooks_file);

    $php_tester->assertHasClass('Drupal\test_module\Hook\TestModuleHooks');
    $php_tester->getMethodTester('formAlter')
      ->assertHasAttribute('\Drupal\Core\Hook\Attribute\Hook', ['form_alter']);
    $php_tester->getMethodTester('formNodeFormAlter')
      ->assertHasAttribute('\Drupal\Core\Hook\Attribute\Hook', ['form_node_form_alter']);
    $php_tester->getMethodTester('formUserFormAlter')
      ->assertHasAttribute('\Drupal\Core\Hook\Attribute\Hook', ['form_user_form_alter']);
    $php_tester->getMethodTester('nodeView')
      ->assertHasAttribute('\Drupal\Core\Hook\Attribute\Hook', ['node_view']);
  }

  /**
   * Tests hooks in a custom class, with legacy support.
   */
  public function testHookClassesWithLegacy(): void {
    $module_name = 'test_module';
    $module_data = [
      'base' => 'module',
      'root_name' => $module_name,
      'readable_name' => 'Test Module',
      'short_description' => 'Test Module description',
      'hook_implementation_type' => 'oo_legacy',
      'hook_classes' => [
        0 => [
          'plain_class_name' => 'AlphaHooks',
          'injected_services' => [
            'current_user',
            'entity_type.manager',
          ],
          'hook_methods' => [
            0 => [
              'hook_name' => 'hook_form_alter',
            ],
            1 => [
              'hook_name' => 'hook_form_FORM_ID_alter',
              'hook_name_parameters' => [
                'node_form',
              ],
            ],
            2 => [
              'hook_name' => 'hook_form_FORM_ID_alter',
              'hook_name_parameters' => [
                'user_form',
              ],
            ],
            3 => [
              'hook_name' => 'hook_ENTITY_TYPE_view',
              'hook_name_parameters' => [
                'node',
              ],
            ],
          ],
        ],
      ],
      'readme' => FALSE,
    ];

    $files = $this->generateModuleFiles($module_data);

    $this->assertFiles([
      'test_module.info.yml',
      'test_module.module',
      'test_module.services.yml',
      'src/Hook/AlphaHooks.php',
    ], $files);

    $hooks_file = $files['src/Hook/AlphaHooks.php'];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $hooks_file);
    $php_tester->assertDrupalCodingStandards([
      // Temporarily exclude the sniff for comment lines being too long, as a
      // comment in hook_form_alter() violates this.
      // TODO: remove this when https://www.drupal.org/project/drupal/issues/2924184
      // is fixed.
      'Drupal.Files.LineLength.TooLong',
      // Sample code for hook_form_FORM_ID_alter() violates this.
      'Drupal.Commenting.InlineComment.SpacingAfter',
    ]);

    $php_tester->assertHasClass('Drupal\test_module\Hook\AlphaHooks');
    $php_tester->getMethodTester('formAlter')
      ->assertHasAttribute('\Drupal\Core\Hook\Attribute\Hook', ['form_alter']);

    $module_file = $files['test_module.module'];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $module_file);
    $php_tester->assertDrupalCodingStandards([
      // Generated method name for hook with name tokens violates this.
      'Drupal.NamingConventions.ValidFunctionName.InvalidName',
    ]);
    $php_tester->assertFileDocblockHasLine("Contains hook implementations for the Test Module module.");

    $function_tester = $php_tester->getFunctionTester('test_module_form_alter');
    $function_tester->getDocBlockTester()->assertHasLine('Legacy hook implementation.');
    $function_tester->assertHasLine('\Drupal::service(AlphaHooks::class)->formAlter($form, $form_state, $form_id);');

    $function_tester = $php_tester->getFunctionTester('test_module_form_node_form_alter');
    $function_tester->getDocBlockTester()->assertHasLine('Legacy hook implementation.');
    $function_tester->assertHasLine('\Drupal::service(AlphaHooks::class)->formNodeFormAlter($form, $form_state, $form_id);');

    $function_tester = $php_tester->getFunctionTester('test_module_form_user_form_alter');
    $function_tester->getDocBlockTester()->assertHasLine('Legacy hook implementation.');
    $function_tester->assertHasLine('\Drupal::service(AlphaHooks::class)->formUserFormAlter($form, $form_state, $form_id);');

    $function_tester = $php_tester->getFunctionTester('test_module_node_view');
    $function_tester->getDocBlockTester()->assertHasLine('Legacy hook implementation.');
    $function_tester->assertHasLine('\Drupal::service(AlphaHooks::class)->nodeView($build, $entity, $display, $view_mode);');
  }

  /**
   * Tests procedural hooks can also be generated on 11.
   */
  public function testHookImplementationTypeProcedural() {
    $module_name = 'test_module';
    $module_data = [
      'base' => 'module',
      'root_name' => $module_name,
      'readable_name' => 'Test Module',
      'short_description' => 'Test Module description',
      'hook_implementation_type' => 'procedural',
      'hooks' => [
        'hook_block_access',
        'hook_form_alter',
      ],
      'readme' => FALSE,
    ];

    $files = $this->generateModuleFiles($module_data);

    $this->assertFiles([
      'test_module.info.yml',
      'test_module.module',
    ], $files);
  }

  /**
   * Tests generating OO hooks.
   */
  public function testOOHooks() {
    $module_name = 'test_module';
    $module_data = [
      'base' => 'module',
      'root_name' => $module_name,
      'readable_name' => 'Test Module',
      'short_description' => 'Test Module description',
      'hook_implementation_type' => 'oo',
      'hooks' => [
        'hook_block_access',
        'hook_form_alter',
        'hook_install',
      ],
      'readme' => FALSE,
    ];

    $files = $this->generateModuleFiles($module_data);

    $this->assertFiles([
      'test_module.info.yml',
      'test_module.install',
      'src/Hook/TestModuleHooks.php',
    ], $files);

    $hooks_file = $files['src/Hook/TestModuleHooks.php'];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $hooks_file);
    $php_tester->assertDrupalCodingStandards([
      // Temporarily exclude the sniff for comment lines being too long, as a
      // comment in hook_form_alter() violates this.
      // TODO: remove this when https://www.drupal.org/project/drupal/issues/2924184
      // is fixed.
      'Drupal.Files.LineLength.TooLong',
      // Probably hard to fix because of tokens, arrrgh.
      'SlevomatCodingStandard.Namespaces.AlphabeticallySortedUses.IncorrectlyOrderedUses',
    ]);

    $php_tester->assertHasClass('Drupal\test_module\Hook\TestModuleHooks');
    $php_tester->getMethodTester('formAlter')
      ->assertHasAttribute('\Drupal\Core\Hook\Attribute\Hook', ['form_alter']);
    $php_tester->getMethodTester('blockAccess')
      ->assertHasAttribute('\Drupal\Core\Hook\Attribute\Hook', ['block_access']);
    $php_tester->assertNotHasMethod('install');

    // Check the .install file has a procedural implementation for
    // hook_install().
    $install_file = $files['test_module.install'];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $install_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertFileDocblockHasLine("Contains install and update hooks for the Test Module module.");
    $php_tester->assertHasHookImplementation('hook_install', $module_name);
  }

  /**
   * Tests generating OO hooks requested indirectly.
   */
  public function testIndirectOOHooks() {
    // Same technique as testPluginsGenerationReplacePluginClass().
    $drupal_container = $this->prophesize(\Psr\Container\ContainerInterface::class);
    $drupal_container
      ->get('plugin.manager.element_info')
      ->willReturn(new class {
        public function getDefinition($plugin_id) {
          return [
            // The definition doesn't have the initial '\'.
            'class' => 'Drupal\somemodule\Element\ParentElement',
          ];
        }
      });
    $this->container->get('environment')->setContainer($drupal_container->reveal());

    $module_data = [
      'base' => 'module',
      'root_name' => 'test_module',
      'readable_name' => 'Test Module',
      'short_description' => 'Test Module description',
      // Request a plugin type so we get the plugin info alter hook requested
      // indirectly by the plugin type generator.
      'plugins' => [
        0 => [
          'plugin_type' => 'element_info',
          'plugin_name' => 'alpha',
          'parent_plugin_id' => 'parent',
          'replace_parent_plugin' => TRUE,
        ]
      ],
      'readme' => FALSE,
    ];

    $files = $this->generateModuleFiles($module_data);

    $this->assertArrayHasKey('src/Hook/TestModuleHooks.php', $files);

    $hooks_file = $files['src/Hook/TestModuleHooks.php'];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $hooks_file);
    $php_tester->assertDrupalCodingStandards([
      // Probably hard to fix because of tokens, arrrgh.
      'SlevomatCodingStandard.Namespaces.AlphabeticallySortedUses.IncorrectlyOrderedUses',
    ]);
    $php_tester->assertHasClass('Drupal\test_module\Hook\TestModuleHooks');
    $method_tester = $php_tester->getMethodTester('elementPluginAlter');
    // The OO hook has the generated code for plugin replacement.
    $method_tester->assertHasLine("\$info['parent']['class'] = Alpha::class;");

    // The legacy hook has the call to the OO hook.
    $module_file = $files['test_module.module'];
    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $module_file);
    $function_tester = $php_tester->getFunctionTester('test_module_element_plugin_alter');
    $function_tester->assertHasLine('\Drupal::service(TestModuleHooks::class)->elementPluginAlter($definitions);');
  }

  /**
   * Tests generation of legacy hooks.
   */
  public function testHookImplementationLegacy() {
    $module_name = 'test_module';
    $module_data = [
      'base' => 'module',
      'root_name' => $module_name,
      'readable_name' => 'Test Module',
      'short_description' => 'Test Module description',
      'hook_implementation_type' => 'oo_legacy',
      'hooks' => [
        'hook_block_access',
        'hook_block_view_alter',
      ],
      'readme' => FALSE,
    ];

    $files = $this->generateModuleFiles($module_data);

    $this->assertFiles([
      'test_module.info.yml',
      'test_module.module',
      'test_module.services.yml',
      'src/Hook/TestModuleHooks.php',
    ], $files);

    $services_file = $files["$module_name.services.yml"];

    $yaml_tester = new YamlTester($services_file);
    $yaml_tester->assertHasProperty('services');
    $yaml_tester->assertHasProperty(['services', 'Drupal\test_module\Hook\TestModuleHooks']);
    $yaml_tester->assertPropertyHasValue(['services', 'Drupal\test_module\Hook\TestModuleHooks', 'class'], 'Drupal\test_module\Hook\TestModuleHooks');
    $yaml_tester->assertPropertyHasValue(['services', 'Drupal\test_module\Hook\TestModuleHooks', 'autowire'], 'true');

    $module_file = $files['test_module.module'];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $module_file);
    $php_tester->assertDrupalCodingStandards([
      'SlevomatCodingStandard.Namespaces.AlphabeticallySortedUses.IncorrectlyOrderedUses',
    ]);
    $php_tester->assertFileDocblockHasLine("Contains hook implementations for the Test Module module.");

    $function_tester = $php_tester->getFunctionTester('test_module_block_access');
    $function_tester->getDocBlockTester()->assertHasLine('Legacy hook implementation.');
    $function_tester->assertHasLine('return \Drupal::service(TestModuleHooks::class)->blockAccess($block, $operation, $account);');

    $function_tester = $php_tester->getFunctionTester('test_module_block_view_alter');
    $function_tester->getDocBlockTester()->assertHasLine('Legacy hook implementation.');
    $function_tester->assertHasLine('\Drupal::service(TestModuleHooks::class)->blockViewAlter($build, $block);');
  }

   /**
   * Tests generation of legacy hooks with an explicit hooks class of same name.
   */
  public function testHookImplementationLegacyWithSameHooksClass() {
    $module_name = 'test_module';
    $module_data = [
      'base' => 'module',
      'root_name' => $module_name,
      'readable_name' => 'Test Module',
      'short_description' => 'Test Module description',
      'hook_implementation_type' => 'oo_legacy',
      'hooks' => [
        'hook_block_access',
        'hook_block_view_alter',
      ],
      'hook_classes' => [
        0 => [
          // Hooks class name is the same as the one that will be generated
          // automatically.
          'plain_class_name' => 'TestModuleHooks',
          'hook_methods' => [
            0 => [
              'hook_name' => 'hook_form_alter',
            ],
          ],
        ],
      ],
      'readme' => FALSE,
    ];

    $files = $this->generateModuleFiles($module_data);

    $this->assertFiles([
      'test_module.info.yml',
      'test_module.module',
      'test_module.services.yml',
      'src/Hook/TestModuleHooks.php',
    ], $files);
  }

  /**
   * Tests generation of legacy hooks merges with other generated services.
   */
  public function testOtherServicesHookImplementationLegacy() {
    $module_name = 'test_module';
    $module_data = [
      'base' => 'module',
      'root_name' => $module_name,
      'readable_name' => 'Test Module',
      'short_description' => 'Test Module description',
      'hook_implementation_type' => 'oo_legacy',
      'hooks' => [
        'hook_block_access',
      ],
      'services' => [
        0 => [
          'service_name' => 'my_service',
        ],
      ],
      'readme' => FALSE,
    ];

    $files = $this->generateModuleFiles($module_data);

    $this->assertFiles([
      'test_module.info.yml',
      'test_module.module',
      'test_module.services.yml',
      'src/MyService.php',
      'src/Hook/TestModuleHooks.php',
    ], $files);

    $services_file = $files["$module_name.services.yml"];

    $yaml_tester = new YamlTester($services_file);
    $yaml_tester->assertHasProperty('services');
    $yaml_tester->assertHasProperty(['services', 'Drupal\test_module\Hook\TestModuleHooks']);
    $yaml_tester->assertPropertyHasValue(['services', 'Drupal\test_module\Hook\TestModuleHooks', 'class'], 'Drupal\test_module\Hook\TestModuleHooks');
    $yaml_tester->assertPropertyHasValue(['services', 'Drupal\test_module\Hook\TestModuleHooks', 'autowire'], 'true');

    $yaml_tester->assertHasProperty(['services', "$module_name.my_service"]);
    $yaml_tester->assertPropertyHasValue(['services', "$module_name.my_service", 'class'], "Drupal\\$module_name\\MyService");
  }

  /**
   * Tests legacy hooks for those with a dedicated generator for the hook body.
   */
  public function testLegacyHookBodyGenerators(): void {
    $module_data = [
      'base' => 'module',
      'root_name' => 'test_module',
      'readable_name' => 'Test Module',
      'short_description' => 'Test Module description',
      'hook_implementation_type' => 'oo_legacy',
      'hooks' => [
        'hook_theme',
      ],
      'readme' => FALSE,
    ];

    $files = $this->generateModuleFiles($module_data);

    $this->assertFiles([
      'test_module.info.yml',
      'test_module.module',
      'test_module.services.yml',
      'src/Hook/TestModuleHooks.php',
    ], $files);

    $module_file = $files['test_module.module'];
    $php_tester = new PHPTester($this->drupalMajorVersion, $module_file);
    $hook_tester = $php_tester->getFunctionTester('test_module_theme');
    $hook_tester->assertHasLine('return \Drupal::service(TestModuleHooks::class)->theme', 'The legacy procedural hook calls the OO hook method.');

    $hooks_class_file = $files['src/Hook/TestModuleHooks.php'];
    $php_tester = new PHPTester($this->drupalMajorVersion, $hooks_class_file);
    $hook_tester = $php_tester->getMethodTester('theme');
    // The hook_theme() OO implementation returns only an empty array because
    // there are no theme hooks.
    $hook_tester->assertHasLine('return [];');
  }

  /**
   * Tests adoption of existing hooks class.
   */
  #[Group('adopt')]
  public function testExistingHooksClassAdoption(): void {
    // First pass: generate the files we'll mock as existing.
    $module_data = [
      'base' => 'module',
      'root_name' => 'existing',
      'readable_name' => 'Test Module',
      'short_description' => 'Test Module description',
      'module_package' => 'Test Package',
      'readme' => FALSE,
      'hook_classes' => [
        0 => [
          'injected_services' => [
            'current_user',
            'entity_type.manager',
          ],
          'hook_methods' => [
            0 => [
              'hook_name' => 'hook_form_alter',
            ],
            1 => [
              'hook_name' => 'hook_form_FORM_ID_alter',
              'hook_name_parameters' => [
                'node_form',
              ],
            ],
          ],
        ],
      ],
    ];

    $existing_files = $this->generateModuleFiles($module_data);
    $extension = $this->getMockedExtension('module');
    $extension->setCodeFiles($existing_files);

    // Now create the module data again, without the hooks value, and passing in
    // the mocked existing code.
    $component_data = $this->getRootComponentBlankData('module');
    // Stash this for later.
    $injected_service_names = $module_data['hook_classes'][0]['injected_services'];

    unset($module_data['hook_classes']);
    $component_data->set($module_data);

    $task_handler_adopt = \DrupalCodeBuilder\Factory::getTask('Adopt');
    $items = $task_handler_adopt->listAdoptableComponents($component_data, $extension);

    // Check the hooks class was found as an adoptable component.
    $this->assertArrayHasKey('module:hook_classes', $items);
    $this->assertArrayHasKey('src/Hook/ExistingHooks.php', $items['module:hook_classes']);

    // Mock the container, along with the reverse container and the services
    // that HooksClass needs to do reverse look up for.
    $drupal_container = $this->prophesize(ContainerInterface::class);

    $service_data_task = \DrupalCodeBuilder\Factory::getTask('ReportServiceData');
    $service_data = $service_data_task->listServiceData();

    // Mock the injected services.
    $mocked_services_reverse_lookup = [];
    foreach ($injected_service_names as $service_name) {
      // The service doesn't need to be the real class, it just needs to exist
      // as an object. Our mocked reverse container matches on the PHP object
      // ID.
      $mocked_service = $this->prophesize(\stdClass::class)->reveal();

      $service_interface = $service_data[$service_name]['interface'];
      $service_interface = ltrim($service_interface, '\\');

      // Mock the container to return the service from the interface (as that is
      // what the adoption code works with, rather than service names).
      $drupal_container->get($service_interface)->willReturn($mocked_service);

      $mocked_services_reverse_lookup[spl_object_id($mocked_service)] = $service_name;
    }

    // Mock the reverse container, passing it a lookup array of the mocked
    // services.
    $drupal_container
      ->get('Drupal\Component\DependencyInjection\ReverseContainer')
      ->willReturn(new class($mocked_services_reverse_lookup) {
        public function __construct(
          protected array $mocked_services_reverse_lookup,
        ) {}

        public function getId(object $service_object): string {
          return $this->mocked_services_reverse_lookup[spl_object_id($service_object)];
        }
      });
    $drupal_container->has(Argument::any())->willReturn(TRUE);

    $this->container->get('environment')->setContainer($drupal_container->reveal());

    $task_handler_adopt->adoptComponent($component_data, $extension, 'module:hook_classes', 'src/Hook/ExistingHooks.php');

    // The component data has the adopted component data.
    $this->assertEquals(1, $component_data->hook_classes->count());
    $this->assertEquals('ExistingHooks', $component_data->hook_classes[0]->plain_class_name->value);
    $this->assertEquals(['current_user', 'entity_type.manager'], $component_data->hook_classes[0]->injected_services->export());
    $this->assertEquals(2, $component_data->hook_classes[0]->hook_methods->count());
    $this->assertEquals('hook_form_alter', $component_data->hook_classes[0]->hook_methods[0]->hook_name->value);
    $this->assertEquals('hook_form_FORM_ID_alter', $component_data->hook_classes[0]->hook_methods[1]->hook_name->value);
    $this->assertEquals(['node_form'], $component_data->hook_classes[0]->hook_methods[1]->hook_name_parameters->values());
  }

  /**
   * Tests adoption of existing hooks class with merging.
   */
  #[Group('adopt')]
  public function testExistingHooksClassAdoptMerge(): void {
    // First pass: generate the files we'll mock as existing.
    $module_data = [
      'base' => 'module',
      'root_name' => 'existing',
      'readable_name' => 'Test Module',
      'short_description' => 'Test Module description',
      'module_package' => 'Test Package',
      'readme' => FALSE,
      'hook_classes' => [
        0 => [
          'plain_class_name' => 'FormHooks',
          // @todo merge services too.
          'hook_methods' => [
            0 => [
              'hook_name' => 'hook_form_alter',
            ],
            1 => [
              'hook_name' => 'hook_batch_alter',
            ],
          ],
        ],
      ],
    ];

    $existing_files = $this->generateModuleFiles($module_data);
    $extension = $this->getMockedExtension('module');
    $extension->setCodeFiles($existing_files);

    // Now create the module data again, with fewer things in the hooks class.
    $component_data = $this->getRootComponentBlankData('module');

    unset($module_data['hook_classes'][0]['injected_services'][1]);
    unset($module_data['hook_classes'][0]['hook_methods'][1]);
    $component_data->set($module_data);

    $task_handler_adopt = \DrupalCodeBuilder\Factory::getTask('Adopt');
    $items = $task_handler_adopt->listAdoptableComponents($component_data, $extension);

    // Check the hooks class was found as an adoptable component.
    $this->assertArrayHasKey('module:hook_classes', $items);
    $this->assertArrayHasKey('src/Hook/FormHooks.php', $items['module:hook_classes']);

    $task_handler_adopt->adoptComponent($component_data, $extension, 'module:hook_classes', 'src/Hook/FormHooks.php');

    // The component data has the adopted component data merged in.
    $this->assertEquals(1, $component_data->hook_classes->count());
    $this->assertEquals('FormHooks', $component_data->hook_classes[0]->plain_class_name->value);
    $this->assertEquals(2, $component_data->hook_classes[0]->hook_methods->count());
    $this->assertEquals('hook_form_alter', $component_data->hook_classes[0]->hook_methods[0]->hook_name->value);
    $this->assertEquals('hook_batch_alter', $component_data->hook_classes[0]->hook_methods[1]->hook_name->value);
  }

}
