<?php

namespace DrupalCodeBuilder\Test\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use DrupalCodeBuilder\Test\Unit\Parsing\PHPTester;
use DrupalCodeBuilder\Test\Unit\Parsing\YamlTester;

/**
 * Tests generation of plugin types.
 */
#[Group('yaml')]
#[Group('di')]
#[Group('attributes')]
class ComponentPluginType11Test extends TestBase {

  /**
   * The Drupal core major version to set up for this test.
   *
   * @var int
   */
  protected $drupalMajorVersion = 11;

  /**
   * Test a plugin type with attribute plugins.
   */
  function testAttributePluginTypeBasic() {
    // Create a module.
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
          'attribute_properties' => [
            0 => [
              'name' => 'fishiness',
              'type' => 'int',
              'description' => 'How fishy is it?',
            ],
          ],
        ]
      ],
      'readme' => FALSE,
    ];
    $files = $this->generateModuleFiles($module_data);

    $this->assertFiles([
      'test_module.info.yml',
      'src/CatFeederManager.php',
      'src/Attribute/CatFeeder.php',
      'src/Plugin/test_module/cat_feeder/CatFeederBase.php',
      'src/Plugin/test_module/cat_feeder/CatFeederInterface.php',
      'test_module.services.yml',
      'test_module.plugin_type.yml',
      'test_module.api.php',
    ], $files);

    // Check the attribute class file.
    $attribute_file = $files["src/Attribute/CatFeeder.php"];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $attribute_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasClass('Drupal\test_module\Attribute\CatFeeder');
    $php_tester->assertClassHasParent('Drupal\Component\Plugin\Attribute\Plugin');
    $docblock_tester = $php_tester->getClassDocBlockTester();
    $docblock_tester->assertHasLine('Defines a Cat Feeder attribute object.');
    $docblock_tester->assertHasLine('Plugin namespace: test_module\cat_feeder.');
    $php_tester->assertClassHasAttribute('\Attribute');

    $construct_tester = $php_tester->getMethodTester('__construct');
    $construct_tester->assertHasParameters([
      'id' => 'string',
      'label' => 'Drupal\Core\StringTranslation\TranslatableMarkup',
      'description' => 'Drupal\Core\StringTranslation\TranslatableMarkup',
      'fishiness' => 'int',
    ]);
    $construct_tester->assertPromotedParameters([
      'id' => 'public readonly',
      'label' => 'public readonly',
      'description' => 'public readonly',
      'fishiness' => 'public readonly',
    ]);

    // Check the services.yml file.
    $services_file = $files["test_module.services.yml"];

    $yaml_tester = new YamlTester($services_file);
    $yaml_tester->assertHasProperty('services');
    $yaml_tester->assertHasProperty(['services', "plugin.manager.test_module.cat_feeder"]);
    $yaml_tester->assertPropertyHasValue(['services', "plugin.manager.test_module.cat_feeder", 'class'], 'Drupal\test_module\CatFeederManager');
    $yaml_tester->assertPropertyHasValue(['services', "plugin.manager.test_module.cat_feeder", 'parent'], "default_plugin_manager");
    $yaml_tester->assertNotHasProperty(['services', "plugin.manager.test_module.cat_feeder", 'arguments'], "The plugin manager service has no injected arguments.");

    // TODO: Move/copy more testing from testAnnotationPluginTypeBasic().

    // Check the plugin manager file.
    $plugin_manager_file = $files["src/CatFeederManager.php"];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $plugin_manager_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasClass('Drupal\test_module\CatFeederManager');
    $php_tester->assertClassHasParent('Drupal\Core\Plugin\DefaultPluginManager');

    $constructor_tester = $php_tester->getMethodTester('__construct');
    // Check the __construct() method's parameters.
    $constructor_tester->assertHasParameters([
      'namespaces' => 'Traversable',
      'cache_backend' => 'Drupal\Core\Cache\CacheBackendInterface',
      'module_handler' => 'Drupal\Core\Extension\ModuleHandlerInterface',
    ]);
    $constructor_tester->assertPromotedParameters([], 'No plugin manager parameters are promoted.');

    // Check the __construct() method's statements.
    $php_tester->assertStatementIsParentCall('__construct', 0);
    $php_tester->assertCallHasArgs([
      'Plugin/test_module/cat_feeder' => 'string',
      'namespaces' => 'var',
      'module_handler' => 'var',
      'Drupal\test_module\Plugin\test_module\cat_feeder\CatFeederInterface' => 'class',
      'Drupal\test_module\Attribute\CatFeeder' => 'class',
    ],
    '__construct', 0);

    $php_tester->assertStatementIsLocalMethodCall('alterInfo', '__construct', 1);
    $php_tester->assertCallHasArgs([
      'cat_feeder_info' => 'string',
    ],
    '__construct', 1);

    $php_tester->assertStatementIsLocalMethodCall('setCacheBackend', '__construct', 2);
    $php_tester->assertCallHasArgs([
      'cache_backend' => 'var',
      'cat_feeder_plugins' => 'string',
    ],
    '__construct', 2);

    // Check the plugin manager's constructor parameters when property_promotion
    // is set.
    $module_data['configuration'] = [
      'property_promotion' => TRUE,
    ];
    $files = $this->generateModuleFiles($module_data);

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $plugin_manager_file);
    $constructor_tester = $php_tester->getMethodTester('__construct');
    // Check the __construct() method's parameters.
    $constructor_tester->assertHasParameters([
      'namespaces' => 'Traversable',
      'cache_backend' => 'Drupal\Core\Cache\CacheBackendInterface',
      'module_handler' => 'Drupal\Core\Extension\ModuleHandlerInterface',
    ]);
    $constructor_tester->assertPromotedParameters([], 'No plugin manager parameters are promoted.');

    // Test with values instead of defaults.
    $module_data = [
      'base' => 'module',
      'root_name' => 'test_module',
      'readable_name' => 'Test module',
      'short_description' => 'Test Module description',
      'hooks' => [
      ],
      'plugin_types' => [
        0 => [
          'discovery_type' => 'attribute',
          'plugin_type' => 'cat_feeder',
          'attribute_class' => 'Caaaaat',
          'attribute_properties' => [
            0 => [
              'name' => 'fishiness',
              'type' => 'int',
              'description' => 'How fishy is it?',
            ],
          ],
        ]
      ],
      'readme' => FALSE,
    ];
    $files = $this->generateModuleFiles($module_data);

    $this->assertArrayHasKey('src/Attribute/Caaaaat.php', $files);

    $plugin_manager_file = $files["src/CatFeederManager.php"];
    // We know the syntax is fine from the earlier assertion, so just check the
    // right class is there.
    $this->assertStringContainsString('Caaaaat::class', $plugin_manager_file);
  }

  /**
   * Test a plugin type with attribute plugins and configurable.
   */
  function testAttributePluginTypeConfigurable() {
    $module_data = [
      'base' => 'module',
      'root_name' => 'test_module',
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

    $this->assertFiles([
      'test_module.info.yml',
      'src/CatFeederManager.php',
      'src/Attribute/CatFeeder.php',
      'src/Plugin/test_module/cat_feeder/CatFeederBase.php',
      'src/Plugin/test_module/cat_feeder/CatFeederInterface.php',
      'config/schema/test_module.schema.yml',
      'test_module.services.yml',
      'test_module.plugin_type.yml',
      'test_module.api.php',
    ], $files);

    $plugin_interface_file = $files['src/Plugin/test_module/cat_feeder/CatFeederInterface.php'];
    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $plugin_interface_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasInterface('Drupal\test_module\Plugin\test_module\cat_feeder\CatFeederInterface');
    $php_tester->assertInterfaceHasParents([
      'Drupal\Component\Plugin\PluginInspectionInterface',
      'Drupal\Component\Plugin\DerivativeInspectionInterface',
      'Drupal\Component\Plugin\ConfigurableInterface',
      'Drupal\Core\Plugin\PluginFormInterface',
    ]);

    // Check the plugin base class file.
    $plugin_base_file = $files["src/Plugin/test_module/cat_feeder/CatFeederBase.php"];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $plugin_base_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertClassHasParent('Drupal\Core\Plugin\ConfigurablePluginBase');
    $php_tester->assertHasMethod('buildConfigurationForm');
    $php_tester->assertHasMethod('validateConfigurationForm');
    $php_tester->assertHasMethod('submitConfigurationForm');

    $schema_file = $files['config/schema/test_module.schema.yml'];

    $yaml_tester = new YamlTester($schema_file);
    $yaml_tester->assertHasProperty('test_module.cat_feeder_plugin.*');
    $yaml_tester->assertPropertyHasValue(['test_module.cat_feeder_plugin.*', 'type'], 'mapping');
    $yaml_tester->assertPropertyHasValue(['test_module.cat_feeder_plugin.*', 'label'], 'Cat Feeder configuration');
  }

  /**
   * Tests special cases for names.
   *
   * @param string $module_name
   *   The input module name.
   * @param string $plugin_type_name
   *   The input plugin type name.
   * @param string|null $plugin_subdirectory
   *   The input plugin subdirectory. NULL if not to be specified.
   * @param string $expected_type_name
   *   The expected plugin type name; also used to form the name of the plugin
   *   type manager.
   * @param string $expected_hook_name
   *   The expected alter hook name.
   * @param string $expected_attribute_name
   *   The expected short attribute name.
   * @param string $expected_subdir
   *   The expected plugin subfolder.
   * @param string $expected_class_root
   *   The expected root name of the base and interface classes.
   */
  #[DataProvider('providerPluginTypeManagerName')]
  function testPluginTypeManagerName(
    string $module_name,
    string $plugin_type_name,
    string|null $plugin_subdirectory,
    string $expected_type_name,
    string $expected_hook_name,
    string $expected_attribute_name,
    string $expected_subdir,
    string $expected_class_root,
  ) {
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
          'plugin_type' => $plugin_type_name,
        ]
      ],
      'readme' => FALSE,
    ];

    if ($plugin_subdirectory) {
      $module_data['plugin_types'][0]['plugin_subdirectory'] = $plugin_subdirectory;
    }

    $files = $this->generateModuleFiles($module_data);

    $services_file = $files["{$module_name}.services.yml"];
    $yaml_tester = new YamlTester($services_file);
    $yaml_tester->assertHasProperty('services');
    $yaml_tester->assertHasProperty(['services', "plugin.manager.{$expected_type_name}"]);

    // Manager service file.
    $this->assertArrayHasKey("src/{$expected_class_root}Manager.php", $files);

    // Plugin type definition.
    $plugin_type_file = $files["{$module_name}.plugin_type.yml"];
    $yaml_tester = new YamlTester($plugin_type_file);
    $yaml_tester->assertHasProperty($expected_type_name);

    // Alter hook name.
    $api_file = $files["{$module_name}.api.php"];
    $this->assertStringContainsString("function {$expected_hook_name}(", $api_file);

    // Annotation file.
    $this->assertArrayHasKey("src/Attribute/{$expected_attribute_name}.php", $files);

    // Base class and interface.
    $this->assertArrayHasKey("src/Plugin/{$expected_subdir}/{$expected_class_root}Base.php", $files);
    $this->assertArrayHasKey("src/Plugin/{$expected_subdir}/{$expected_class_root}Interface.php", $files);
  }

  /**
   * Data provider for testPluginTypeManagerName().
   */
  public static function providerPluginTypeManagerName(): array {
    return [
      'plugin-type-equals-module' => [
        // Module name.
        'cat_feeder',
        // Plugin type name.
        'cat_feeder',
        // Plugin subdir.
        NULL,
        // Expected type name.
        // This also forms the manager service name.
        'cat_feeder',
        // Expected hook name.
        'hook_cat_feeder_info_alter',
        // Expected attribute name.
        'CatFeeder',
        // Expected subdir.
        'cat_feeder/cat_feeder',
        // Expected class root.
        'CatFeeder',
      ],
      'plugin-type-distinct' => [
        'cat',
        'feeder',
        NULL,
        'cat.feeder',
        'hook_cat_feeder_info_alter',
        'Feeder',
        'cat/feeder',
        'Feeder',
      ],
      'plugin-type-contains-dot' => [
        'cat',
        'cat.feeder',
        NULL,
        'cat.feeder',
        'hook_cat_feeder_info_alter',
        'CatFeeder',
        'cat/feeder',
        'CatFeeder',
      ],
      'specify-prefixed-subdir' => [
        'cat',
        'feeder',
        // Specify the relative subdir with the module prefix.
        'cat/feeder',
        'cat.feeder',
        'hook_cat_feeder_info_alter',
        'Feeder',
        'cat/feeder',
        'Feeder',
      ],
      'specify-full-subdir' => [
        'cat',
        'feeder',
        'Plugin/CatFeeder',
        'cat.feeder',
        'hook_cat_feeder_info_alter',
        'Feeder',
        'CatFeeder',
        'Feeder',
      ],
    ];
  }

  /**
   * Tests a plugin type with attributes and BC handling for annotations.
   *
   * This relies on the
   * \Drupal\test_module_plugin_type_with_bc\Annotation\Unique fixture class at
   * the end of this file.
   */
  function testAttributePluginTypeBCHandling() {
    $module_data = [
      'base' => 'module',
      // Use unique names so the fixture doesn't clash.
      'root_name' => 'test_module_plugin_type_with_bc',
      'readable_name' => 'Test module',
      'short_description' => 'Test Module description',
      'hooks' => [],
      'plugin_types' => [
        0 => [
          'discovery_type' => 'attribute',
          'plugin_type' => 'unique',
        ],
      ],
      'readme' => FALSE,
    ];
    $files = $this->generateModuleFiles($module_data);

    $plugin_manager_file = $files["src/UniqueManager.php"];

    $this->assertStringContainsString('use Drupal\test_module_plugin_type_with_bc\Attribute\Unique as AttributeUnique;', $plugin_manager_file);
    $this->assertStringContainsString('use Drupal\test_module_plugin_type_with_bc\Annotation\Unique as AnnotationUnique;', $plugin_manager_file);

    $this->assertStringContainsString('AttributeUnique::class', $plugin_manager_file);
    $this->assertStringContainsString('AnnotationUnique::class', $plugin_manager_file);
  }

  /**
   * Test a plugin type for annotation plugins.
   */
  function testAnnotationPluginTypeBasic() {
    // Create a module.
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
          'discovery_type' => 'annotation',
          'plugin_type' => 'cat_feeder',
        ]
      ],
      'readme' => FALSE,
    ];
    $files = $this->generateModuleFiles($module_data);

    $this->assertFiles([
      'test_module.info.yml',
      'src/CatFeederManager.php',
      'src/Annotation/CatFeeder.php',
      'src/Plugin/test_module/cat_feeder/CatFeederBase.php',
      'src/Plugin/test_module/cat_feeder/CatFeederInterface.php',
      'test_module.services.yml',
      'test_module.plugin_type.yml',
      'test_module.api.php',
    ], $files);

    $this->assertArrayHasKey('src/CatFeederManager.php', $files, "The plugin manager class file is generated.");
    $this->assertArrayHasKey('src/Annotation/CatFeeder.php', $files, "The annotation class file is generated.");
    $this->assertArrayHasKey('src/Plugin/test_module/cat_feeder/CatFeederBase.php', $files, "The plugin base class file is generated.");
    $this->assertArrayHasKey('src/Plugin/test_module/cat_feeder/CatFeederInterface.php', $files, "The plugin interface file is generated.");
    $this->assertArrayHasKey('test_module.services.yml', $files, "The services file is generated.");
    $this->assertArrayHasKey('test_module.plugin_type.yml', $files, "The plugin type definition file is generated.");
    $this->assertArrayHasKey('test_module.api.php', $files, "The files list has an api.php file.");

    // Check the services.yml file.
    $services_file = $files["test_module.services.yml"];

    $yaml_tester = new YamlTester($services_file);
    $yaml_tester->assertHasProperty('services');
    $yaml_tester->assertHasProperty(['services', "plugin.manager.test_module.cat_feeder"]);
    $yaml_tester->assertPropertyHasValue(['services', "plugin.manager.test_module.cat_feeder", 'class'], 'Drupal\test_module\CatFeederManager');
    $yaml_tester->assertPropertyHasValue(['services', "plugin.manager.test_module.cat_feeder", 'parent'], "default_plugin_manager");
    $yaml_tester->assertNotHasProperty(['services', "plugin.manager.test_module.cat_feeder", 'arguments'], "The plugin manager service has no injected arguments.");

    // Check the plugin manager file.
    $plugin_manager_file = $files["src/CatFeederManager.php"];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $plugin_manager_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasClass('Drupal\test_module\CatFeederManager');
    $php_tester->assertClassHasParent('Drupal\Core\Plugin\DefaultPluginManager');

    $constructor_tester = $php_tester->getMethodTester('__construct');
    // Check the __construct() method's parameters.
    $constructor_tester->assertHasParameters([
      'namespaces' => 'Traversable',
      'cache_backend' => 'Drupal\Core\Cache\CacheBackendInterface',
      'module_handler' => 'Drupal\Core\Extension\ModuleHandlerInterface',
    ]);

    // Check the __construct() method's statements.
    $php_tester->assertStatementIsParentCall('__construct', 0);
    $php_tester->assertCallHasArgs([
      'Plugin/test_module/cat_feeder' => 'string',
      'namespaces' => 'var',
      'module_handler' => 'var',
      'Drupal\test_module\Plugin\test_module\cat_feeder\CatFeederInterface' => 'class',
      'Drupal\test_module\Annotation\CatFeeder' => 'class',
    ],
    '__construct', 0);

    $php_tester->assertStatementIsLocalMethodCall('alterInfo', '__construct', 1);
    $php_tester->assertCallHasArgs([
      'cat_feeder_info' => 'string',
    ],
    '__construct', 1);

    $php_tester->assertStatementIsLocalMethodCall('setCacheBackend', '__construct', 2);
    $php_tester->assertCallHasArgs([
      'cache_backend' => 'var',
      'cat_feeder_plugins' => 'string',
    ],
    '__construct', 2);

    // Check the getType() method.
    $get_type_tester = $php_tester->getMethodTester('getType');
    $get_type_tester->assertReturnsString('cat_feeder');

    // Check the annotation class file.
    $annotation_file = $files["src/Annotation/CatFeeder.php"];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $annotation_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasClass('Drupal\test_module\Annotation\CatFeeder');
    $php_tester->assertClassHasParent('Drupal\Component\Annotation\Plugin');
    $php_tester->assertClassHasPublicProperty('id', 'string');
    $php_tester->assertClassHasPublicProperty('label', 'Drupal\Core\Annotation\Translation');
    $docblock_tester = $php_tester->getClassDocBlockTester();
    $docblock_tester->assertHasLine('Defines the Cat Feeder plugin annotation object.');
    $docblock_tester->assertHasLine('Plugin namespace: test_module\cat_feeder.');
    $docblock_tester->assertHasLine('@Annotation');

    // Check the plugin base class file.
    $plugin_base_file = $files["src/Plugin/test_module/cat_feeder/CatFeederBase.php"];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $plugin_base_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasClass('Drupal\test_module\Plugin\test_module\cat_feeder\CatFeederBase');
    $php_tester->assertClassIsAbstract();
    $php_tester->assertClassHasInterfaces(['Drupal\test_module\Plugin\test_module\cat_feeder\CatFeederInterface']);

    // Check the plugin interface file.
    $plugin_interface_file = $files["src/Plugin/test_module/cat_feeder/CatFeederInterface.php"];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $plugin_interface_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasInterface('Drupal\test_module\Plugin\test_module\cat_feeder\CatFeederInterface');

    // Check the services file.
    $services_file = $files["$module_name.services.yml"];

    $yaml_tester = new YamlTester($services_file);
    $yaml_tester->assertHasProperty('services');
    $yaml_tester->assertHasProperty(['services', "plugin.manager.test_module.cat_feeder"]);
    $yaml_tester->assertPropertyHasValue(['services', "plugin.manager.test_module.cat_feeder", 'class'], 'Drupal\test_module\CatFeederManager');
    $yaml_tester->assertPropertyHasValue(['services', "plugin.manager.test_module.cat_feeder", 'parent'], "default_plugin_manager");

    // Check the api.php file.
    $api_file = $files["$module_name.api.php"];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $api_file);
    $php_tester->assertDrupalCodingStandards([
      'Drupal.Commenting.FunctionComment.MissingReturnType',
    ]);

    // TODO: expand the docblock assertion for these.
    $this->assertStringContainsString("Hooks provided by the Test module module.", $api_file, 'The API file contains the correct docblock header.');
    $this->assertStringContainsString("@addtogroup hooks", $api_file, 'The API file contains the addtogroup docblock tag.');
    $this->assertStringContainsString('@} End of "addtogroup hooks".', $api_file, 'The API file contains the closing addtogroup docblock tag.');

    $php_tester->assertHasFunction('hook_test_module_cat_feeder_info_alter');
    // Check the $info is by reference.
    $this->assertStringContainsString('@param array &$info', $api_file);
    $this->assertStringContainsString('function hook_test_module_cat_feeder_info_alter(array &$info)', $api_file);

    // Check the plugin type file.
    $plugin_type_file = $files['test_module.plugin_type.yml'];

    $yaml_tester = new YamlTester($plugin_type_file);
    $yaml_tester->assertHasProperty('test_module.cat_feeder');
    $yaml_tester->assertPropertyHasValue(['test_module.cat_feeder', 'label'], 'Cat Feeder');
    $yaml_tester->assertPropertyHasValue(['test_module.cat_feeder', 'plugin_manager_service_id'], 'plugin.manager.test_module.cat_feeder');
    $yaml_tester->assertPropertyHasValue(['test_module.cat_feeder', 'plugin_definition_decorator_class'], 'Drupal\plugin\PluginDefinition\ArrayPluginDefinitionDecorator');
  }

  /**
   * Test Plugin Type component with a nested plugin folder.
   */
  function testAnnotationPluginTypeGenerationWithNestedFolder() {
    // Create a module.
    $module_name = 'a_test_module';
    $module_data = [
      'base' => 'module',
      'root_name' => $module_name,
      'readable_name' => 'A test module',
      'short_description' => 'A Test Module description',
      'hooks' => [
      ],
      'plugin_types' => [
        0 => [
          'discovery_type' => 'annotation',
          'plugin_type' => 'cat_feeder',
          'plugin_subdirectory' => 'Animals/CatFeeder'
        ]
      ],
      'readme' => FALSE,
    ];
    $files = $this->generateModuleFiles($module_data);

    // Check the plugin manager file, as it mentions the interface.
    $plugin_manager_file = $files["src/CatFeederManager.php"];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $plugin_manager_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasClass('Drupal\a_test_module\CatFeederManager');

    // Check the files that go in the nested folder.
    // Check the plugin base class file.
    $plugin_base_file = $files["src/Plugin/a_test_module/Animals/CatFeeder/CatFeederBase.php"];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $plugin_base_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasClass('Drupal\a_test_module\Plugin\a_test_module\Animals\CatFeeder\CatFeederBase');
    $php_tester->assertClassHasInterfaces(['Drupal\a_test_module\Plugin\a_test_module\Animals\CatFeeder\CatFeederInterface']);

    // Check the plugin interface file.
    $plugin_interface_file = $files["src/Plugin/a_test_module/Animals/CatFeeder/CatFeederInterface.php"];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $plugin_interface_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasInterface('Drupal\a_test_module\Plugin\a_test_module\Animals\CatFeeder\CatFeederInterface');
  }

  /**
   * Test YAML plugin type.
   */
  function testYamlPluginTypeBasic() {
    // Create a module.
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
          'discovery_type' => 'yaml',
          'plugin_type' => 'cat_feeder',
        ]
      ],
      'readme' => FALSE,
    ];
    $files = $this->generateModuleFiles($module_data);

    $this->assertFiles([
      'test_module.info.yml',
      'src/CatFeederManager.php',
      'src/Plugin/test_module/cat_feeder/CatFeeder.php',
      'src/Plugin/test_module/cat_feeder/CatFeederInterface.php',
      'test_module.services.yml',
      'test_module.plugin_type.yml',
      'test_module.api.php',
    ], $files);

    // Check the services.yml file.
    $services_file = $files["test_module.services.yml"];

    $yaml_tester = new YamlTester($services_file);
    $yaml_tester->assertHasProperty('services');
    $yaml_tester->assertHasProperty(['services', "plugin.manager.test_module.cat_feeder"]);
    $yaml_tester->assertPropertyHasValue(['services', "plugin.manager.test_module.cat_feeder", 'class'], 'Drupal\test_module\CatFeederManager');
    $yaml_tester->assertNotHasProperty(['services', "plugin.manager.test_module.cat_feeder", 'parent']);
    $yaml_tester->assertPropertyHasValue(['services', "plugin.manager.test_module.cat_feeder", 'arguments', 0], '@cache.discovery');
    $yaml_tester->assertPropertyHasValue(['services', "plugin.manager.test_module.cat_feeder", 'arguments', 1], '@module_handler');

    // Check the plugin manager file.
    $plugin_manager_file = $files["src/CatFeederManager.php"];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $plugin_manager_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasClass('Drupal\test_module\CatFeederManager');
    $php_tester->assertClassHasParent('Drupal\Core\Plugin\DefaultPluginManager');

    $php_tester->assertClassHasProtectedProperty('defaults', 'array', [
      'class' => 'Drupal\test_module\Plugin\test_module\cat_feeder\CatFeeder',
    ]);
    $php_tester->assertClassHasProtectedProperty('moduleHandler', 'Drupal\Core\Extension\ModuleHandlerInterface');
    $php_tester->assertNotClassHasProperty('cacheDiscovery');

    $constructor_tester = $php_tester->getMethodTester('__construct');
    // Check the __construct() method's parameters.
    $constructor_tester->assertHasParameters([
      'cache_backend' => 'Drupal\Core\Cache\CacheBackendInterface',
      'module_handler' => 'Drupal\Core\Extension\ModuleHandlerInterface',
    ]);

    $php_tester->assertStatementIsLocalMethodCall('alterInfo', '__construct', 1);
    $php_tester->assertCallHasArgs([
      'cat_feeder_info' => 'string',
    ],
    '__construct', 1);

    $php_tester->assertStatementIsLocalMethodCall('setCacheBackend', '__construct', 2);
    $php_tester->assertCallHasArgs([
      'cache_backend' => 'var',
      'cat_feeder_plugins' => 'string',
    ],
    '__construct', 2);

    // Test the getDiscovery() method.
    $get_discovery_tester = $php_tester->getMethodTester('getDiscovery');
    $get_discovery_tester->assertHasNoParameters();
    // TODO: assertion doesn't handle properties.
    //$get_discovery_tester->assertReturnsVariable('discovery');

    // Check the getType() method.
    $get_type_tester = $php_tester->getMethodTester('getType');
    $get_type_tester->assertReturnsString('cat_feeder');

    // Check the plugin base class file.
    $plugin_base_file = $files["src/Plugin/test_module/cat_feeder/CatFeeder.php"];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $plugin_base_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasClass('Drupal\test_module\Plugin\test_module\cat_feeder\CatFeeder');
    $php_tester->assertClassNotAbstract();
    $php_tester->assertClassHasInterfaces(['Drupal\test_module\Plugin\test_module\cat_feeder\CatFeederInterface']);
  }

  /**
   * Tests multiple plugin types.
   *
   * Checks that no equivalent items for different plugin types get
   * accidentally smushed.
   */
  function testMultiplePluginTypes() {
    // Create a module.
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
          // Use attribute type for both, as that generates more things.
          'discovery_type' => 'attribute',
          'plugin_type' => 'alpha',
        ],
        1 => [
          'discovery_type' => 'attribute',
          'plugin_type' => 'beta',
        ],
      ],
      'readme' => FALSE,
    ];
    $files = $this->generateModuleFiles($module_data);

    $api_file = $files['test_module.api.php'];

    $api_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $api_file);
    $api_tester->assertDrupalCodingStandards([
      'Drupal.Commenting.FunctionComment.MissingReturnType',
    ]);
    $api_tester->assertHasFunction('hook_test_module_alpha_info_alter');
    $api_tester->assertHasFunction('hook_test_module_beta_info_alter');

    $services_file = $files["test_module.services.yml"];

    $yaml_tester = new YamlTester($services_file);
    $yaml_tester->assertHasProperty('services');
    $yaml_tester->assertHasProperty(['services', "plugin.manager.test_module.alpha"]);
    $yaml_tester->assertPropertyHasValue(['services', "plugin.manager.test_module.alpha", 'class'], 'Drupal\test_module\AlphaManager');
    $yaml_tester->assertHasProperty(['services', "plugin.manager.test_module.beta"]);
    $yaml_tester->assertPropertyHasValue(['services', "plugin.manager.test_module.beta", 'class'], 'Drupal\test_module\BetaManager');
  }

  /**
   * Test Plugin Type with DI in the plugin base class.
   */
  #[Group('di')]
  function testAttributePluginTypeWithServices() {
    $module_data = [
      'base' => 'module',
      'root_name' => 'test_module',
      'readable_name' => 'Test module',
      'short_description' => 'Test Module description',
      'hooks' => [
      ],
      'plugin_types' => [
        0 => [
          'discovery_type' => 'attribute',
          'plugin_type' => 'cat_feeder',
          'attribute_properties' => [
            0 => [
              'name' => 'fishiness',
              'type' => 'int',
              'description' => 'How fishy is it?',
            ],
          ],
          'base_class_injected_services' => [
            'entity_type.manager',
          ],
        ]
      ],
      'readme' => FALSE,
    ];
    $files = $this->generateModuleFiles($module_data);

    // Check the plugin base class file.
    $plugin_base_file = $files['src/Plugin/test_module/cat_feeder/CatFeederBase.php'];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $plugin_base_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasClass('Drupal\test_module\Plugin\test_module\cat_feeder\CatFeederBase');
    $php_tester->assertClassIsAbstract();
    $php_tester->assertClassHasInterfaces([
      'Drupal\test_module\Plugin\test_module\cat_feeder\CatFeederInterface',
      'Drupal\Core\Plugin\ContainerFactoryPluginInterface',
    ]);
    $php_tester->assertInjectedServicesWithFactory([
      [
        'typehint' => 'Drupal\Core\Entity\EntityTypeManagerInterface',
        'service_name' => 'entity_type.manager',
        'property_name' => 'entityTypeManager',
        'parameter_name' => 'entity_type_manager',
      ],
    ]);

    $create_tester = $php_tester->getMethodTester('create');
    $create_tester->assertHasParameters([
      'container' => 'Symfony\Component\DependencyInjection\ContainerInterface',
      'configuration' => 'array',
      'plugin_id' => NULL,
      'plugin_definition' => NULL,
    ]);
    $php_tester->assertConstructorBaseParameters([
      'configuration' => 'array',
      'plugin_id' => NULL,
      'plugin_definition' => NULL,
    ]);
  }

}

/**
 * Fixture class for testAttributePluginTypeBCHandling().
 */
namespace Drupal\test_module_plugin_type_with_bc\Annotation;
class Unique {}
