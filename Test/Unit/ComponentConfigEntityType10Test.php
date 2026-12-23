<?php

namespace DrupalCodeBuilder\Test\Unit;

use PHPUnit\Framework\Attributes\Group;
use DrupalCodeBuilder\Test\Unit\Parsing\PHPTester;
use DrupalCodeBuilder\Test\Unit\Parsing\YamlTester;

/**
 * Tests the config entity type generator class.
 */
#[Group('yaml')]
#[Group('entity')]
class ComponentConfigEntityType10Test extends TestBase {

  /**
   * The Drupal core major version to set up for this test.
   *
   * @var int
   */
  protected $drupalMajorVersion = 10;

  /**
   * Test creating a config entity type.
   */
  public function testBasicConfigEntityType() {
    $module_name = 'test_module';
    $module_data = [
      'base' => 'module',
      'root_name' => $module_name,
      'readable_name' => 'Test module',
      'config_entity_types' => [
        0 => [
          // Use an ID string with an underscore to test class names and labels
          // correctly have it removed.
          'entity_type_id' => 'kitty_cat',
        ],
      ],
      'readme' => FALSE,
    ];

    $files = $this->generateModuleFiles($module_data);

    $this->assertFiles([
      'test_module.info.yml',
      'src/Entity/KittyCat.php',
      'src/Entity/KittyCatInterface.php',
      'config/schema/test_module.schema.yml',
    ], $files);

    $entity_class_file = $files['src/Entity/KittyCat.php'];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $entity_class_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasClass('Drupal\test_module\Entity\KittyCat');
    $php_tester->assertClassHasParent('Drupal\Core\Config\Entity\ConfigEntityBase');
    $php_tester->assertClassHasInterfaces(['Drupal\test_module\Entity\KittyCatInterface']);
    $php_tester->assertHasNoMethods();
    $php_tester->assertClassHasProtectedProperty('id', 'string', '');
    $php_tester->assertClassHasProtectedProperty('label', 'string', '');

    $annotation_tester = $php_tester->getAnnotationTesterForClass();
    $annotation_tester->assertAnnotationClass('ConfigEntityType');
    $annotation_tester->assertHasRootProperties([
      'id',
      'label',
      'label_collection',
      'label_singular',
      'label_plural',
      'label_count',
      'entity_keys',
      'config_prefix',
      'config_export',
    ]);
    $annotation_tester->assertPropertyHasValue('id', 'kitty_cat');
    $annotation_tester->assertPropertyHasValue('label', 'Kitty Cat');
    $annotation_tester->assertPropertyHasTranslation('label');
    $annotation_tester->assertPropertyHasValue('label_collection', 'Kitty Cats');
    $annotation_tester->assertPropertyHasTranslation('label_collection');
    $annotation_tester->assertPropertyHasValue('label_singular', 'kitty cat');
    $annotation_tester->assertPropertyHasTranslation('label_singular');
    $annotation_tester->assertPropertyHasValue('label_plural', 'kitty cats');
    $annotation_tester->assertPropertyHasTranslation('label_plural');
    $annotation_tester->assertPropertyHasAnnotationClass('label_count', 'PluralTranslation');
    $annotation_tester->assertPropertyHasValue(['label_count', 'singular'], '@count kitty cat');
    $annotation_tester->assertPropertyHasValue(['label_count', 'plural'], '@count kitty cats');
    $annotation_tester->assertPropertyHasValue(['entity_keys', 'id'], 'id');
    $annotation_tester->assertPropertyHasValue(['entity_keys', 'label'], 'label');
    $annotation_tester->assertPropertyHasValue('config_prefix', 'kitty_cat');
    $annotation_tester->assertPropertyHasValue('config_export', ['id', 'label']);

    $entity_interface_file = $files['src/Entity/KittyCatInterface.php'];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $entity_interface_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasInterface('Drupal\test_module\Entity\KittyCatInterface');

    $schema_file = $files['config/schema/test_module.schema.yml'];
    $yaml_tester = new YamlTester($schema_file);
    $yaml_tester->assertHasProperty('test_module.kitty_cat.*');
    $yaml_tester->assertPropertyHasValue(['test_module.kitty_cat.*', 'type'], 'config_entity');
    $yaml_tester->assertPropertyHasValue(['test_module.kitty_cat.*', 'label'], 'Kitty Cat');

    $yaml_tester->assertHasProperty(['test_module.kitty_cat.*', 'mapping', 'id']);
    $yaml_tester->assertHasProperty(['test_module.kitty_cat.*', 'mapping', 'label']);
  }

  /**
   * Test a config entity type with custom properties.
   */
  public function testConfigEntityTypeWithProperties() {
    // Create a module.
    $module_name = 'test_module';
    $module_data = [
      'base' => 'module',
      'root_name' => $module_name,
      'readable_name' => 'Test module',
      'config_entity_types' => [
        0 => [
          // Use an ID string with an underscore to test class names and labels
          // correctly have it removed.
          'entity_type_id' => 'kitty_cat',
          'entity_properties' => [
            0 => [
              'name' => 'breed',
              'type' => 'text',
            ],
            1 => [
              'name' => 'colour',
              'type' => 'text',
            ],
          ],
        ],
      ],
      'readme' => FALSE,
    ];

    $files = $this->generateModuleFiles($module_data);

    $this->assertFiles([
      'test_module.info.yml',
      'src/Entity/KittyCat.php',
      'src/Entity/KittyCatInterface.php',
      'config/schema/test_module.schema.yml',
    ], $files);

    $entity_class_file = $files['src/Entity/KittyCat.php'];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $entity_class_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasClass('Drupal\test_module\Entity\KittyCat');
    $php_tester->assertClassHasParent('Drupal\Core\Config\Entity\ConfigEntityBase');
    $php_tester->assertClassHasInterfaces(['Drupal\test_module\Entity\KittyCatInterface']);
    $php_tester->assertHasNoMethods();
    $php_tester->assertClassHasProtectedProperty('breed', 'string', '');
    $php_tester->assertClassHasProtectedProperty('colour', 'string', '');

    $annotation_tester = $php_tester->getAnnotationTesterForClass();
    $annotation_tester->assertAnnotationClass('ConfigEntityType');
    $annotation_tester->assertHasRootProperties([
      'id',
      'label',
      'label_collection',
      'label_singular',
      'label_plural',
      'label_count',
      'entity_keys',
      'config_prefix',
      'config_export',
    ]);
    $annotation_tester->assertPropertyHasValue('id', 'kitty_cat');
    $annotation_tester->assertPropertyHasValue('label', 'Kitty Cat');
    $annotation_tester->assertPropertyHasTranslation('label');
    $annotation_tester->assertPropertyHasValue('label_collection', 'Kitty Cats');
    $annotation_tester->assertPropertyHasTranslation('label_collection');
    $annotation_tester->assertPropertyHasValue('label_singular', 'kitty cat');
    $annotation_tester->assertPropertyHasTranslation('label_singular');
    $annotation_tester->assertPropertyHasValue('label_plural', 'kitty cats');
    $annotation_tester->assertPropertyHasTranslation('label_plural');
    $annotation_tester->assertPropertyHasAnnotationClass('label_count', 'PluralTranslation');
    $annotation_tester->assertPropertyHasValue(['label_count', 'singular'], '@count kitty cat');
    $annotation_tester->assertPropertyHasValue(['label_count', 'plural'], '@count kitty cats');
    $annotation_tester->assertPropertyHasValue(['entity_keys', 'id'], 'id');
    $annotation_tester->assertPropertyHasValue(['entity_keys', 'label'], 'label');
    $annotation_tester->assertPropertyHasValue('config_export', ['id', 'label', 'breed', 'colour']);

    $entity_interface_file = $files['src/Entity/KittyCatInterface.php'];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $entity_interface_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasInterface('Drupal\test_module\Entity\KittyCatInterface');

    $schema_file = $files['config/schema/test_module.schema.yml'];
    $yaml_tester = new YamlTester($schema_file);
    $yaml_tester->assertHasProperty('test_module.kitty_cat.*');
    $yaml_tester->assertPropertyHasValue(['test_module.kitty_cat.*', 'type'], 'config_entity');
    $yaml_tester->assertPropertyHasValue(['test_module.kitty_cat.*', 'label'], 'Kitty Cat');

    $yaml_tester->assertHasProperty(['test_module.kitty_cat.*', 'mapping', 'id']);
    $yaml_tester->assertHasProperty(['test_module.kitty_cat.*', 'mapping', 'label']);

    $yaml_tester->assertHasProperty(['test_module.kitty_cat.*', 'mapping', 'breed']);
    $yaml_tester->assertPropertyHasValue(['test_module.kitty_cat.*', 'mapping', 'breed', 'type'], 'text');
    $yaml_tester->assertPropertyHasValue(['test_module.kitty_cat.*', 'mapping', 'breed', 'label'], 'Breed');

    $yaml_tester->assertHasProperty(['test_module.kitty_cat.*', 'mapping', 'colour']);
    $yaml_tester->assertPropertyHasValue(['test_module.kitty_cat.*', 'mapping', 'colour', 'type'], 'text');
    $yaml_tester->assertPropertyHasValue(['test_module.kitty_cat.*', 'mapping', 'colour', 'label'], 'Colour');
  }

  /**
   * Test creating a config entity type with plugins.
   */
  public function testConfigEntityTypeWithPlugins() {
    $module_data = [
      'base' => 'module',
      'root_name' => 'test_module',
      'readable_name' => 'Test module',
      'config_entity_types' => [
        0 => [
          // Use an ID string with an underscore to test class names and labels
          // correctly have it removed.
          'entity_type_id' => 'kitty_cat',
          'behaviour_plugins' => [
            0 => [
              'plugin_type_id' => 'filter',
              'label' => 'Alpha',
            ],
            // Plugin type with a dot in the ID.
            1 => [
              'plugin_type_id' => 'image.effect',
              'label' => 'Image',
            ],
          ],
        ],
      ],
      'readme' => FALSE,
    ];

    $files = $this->generateModuleFiles($module_data);
    $entity_class_file = $files['src/Entity/KittyCat.php'];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $entity_class_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasClass('Drupal\test_module\Entity\KittyCat');
    $php_tester->assertClassHasParent('Drupal\Core\Config\Entity\ConfigEntityBase');
    $php_tester->assertClassHasInterfaces(['Drupal\test_module\Entity\KittyCatInterface']);
    $php_tester->assertClassHasProtectedProperty('filter', 'string', '');
    $php_tester->assertClassHasProtectedProperty('filter_config', 'array', []);
    $php_tester->assertClassHasProtectedProperty('filterPluginCollection', 'Drupal\Component\Plugin\DefaultSingleLazyPluginCollection', NULL);
    $php_tester->assertClassHasProtectedProperty('image_effect', 'string', '');
    $php_tester->assertClassHasProtectedProperty('image_effect_config', 'array', []);
    $php_tester->assertClassHasProtectedProperty('imageEffectPluginCollection', 'Drupal\Component\Plugin\DefaultSingleLazyPluginCollection', NULL);
    $php_tester->assertHasMethod('getPluginCollections');
    $php_tester->assertHasMethod('getFilterPluginCollection');
    $php_tester->assertHasMethod('getImageEffectPluginCollection');

    $entity_interface_file = $files['src/Entity/KittyCatInterface.php'];
    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $entity_interface_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasInterface('Drupal\test_module\Entity\KittyCatInterface');
    $php_tester->assertInterfaceHasParents([
      'Drupal\Core\Config\Entity\ConfigEntityInterface',
      'Drupal\Core\Entity\EntityWithPluginCollectionInterface',
    ]);

    $schema_file = $files['config/schema/test_module.schema.yml'];
    $yaml_tester = new YamlTester($schema_file);
    $yaml_tester->assertHasProperty('test_module.kitty_cat.*');
    $yaml_tester->assertPropertyHasValue(['test_module.kitty_cat.*', 'type'], 'config_entity');
    $yaml_tester->assertPropertyHasValue(['test_module.kitty_cat.*', 'label'], 'Kitty Cat');

    $yaml_tester->assertHasProperty(['test_module.kitty_cat.*', 'mapping', 'id']);
    $yaml_tester->assertHasProperty(['test_module.kitty_cat.*', 'mapping', 'label']);
    $yaml_tester->assertPropertyHasValue(['test_module.kitty_cat.*', 'mapping', 'filter', 'type'], 'text');
    $yaml_tester->assertPropertyHasValue(['test_module.kitty_cat.*', 'mapping', 'filter_config', 'type'], 'filter_settings.[%parent.filter]');
    $yaml_tester->assertPropertyHasValue(['test_module.kitty_cat.*', 'mapping', 'image_effect', 'type'], 'text');
    $yaml_tester->assertPropertyHasValue(['test_module.kitty_cat.*', 'mapping', 'image_effect_config', 'type'], 'image.effect.[%parent.image_effect]');
  }

  /**
   * Test the formatting of the schema for multiple entity types.
   */
  public function testConfigEntityTypeSchemaFormatting() {
    // Create a module.
    $module_name = 'test_module';
    $module_data = [
      'base' => 'module',
      'root_name' => $module_name,
      'readable_name' => 'Test module',
      'config_entity_types' => [
        0 => [
          'entity_type_id' => 'alpha',
          'entity_properties' => [
            0 => [
              'name' => 'breed',
              'type' => 'text',
            ],
          ],
        ],
        1 => [
          'entity_type_id' => 'beta',
          'entity_properties' => [
            0 => [
              'name' => 'colour',
              'type' => 'text',
            ],
          ],
        ],
      ],
      'readme' => FALSE,
    ];

    $files = $this->generateModuleFiles($module_data);
    $schema_file = $files['config/schema/test_module.schema.yml'];

    $yaml_tester = new YamlTester($schema_file);
    $yaml_tester->assertPropertyHasBlankLineBefore(["test_module.beta.*"]);
  }

  /**
   * Test creating a config entity type with handlers.
   */
  public function testConfigEntityTypeWithHandlers() {
    // Create a module.
    $module_name = 'test_module';
    $module_data = [
      'base' => 'module',
      'root_name' => $module_name,
      'readable_name' => 'Test module',
      'config_entity_types' => [
        0 => [
          'entity_type_id' => 'kitty_cat',
          'handler_access' => TRUE,
          'handler_storage' => TRUE,
          'handler_list_builder' => 'custom',
        ],
      ],
      'readme' => FALSE,
    ];

    $files = $this->generateModuleFiles($module_data);

    $this->assertFiles([
      'test_module.info.yml',
      'src/Entity/KittyCat.php',
      'src/Entity/KittyCatInterface.php',
      'config/schema/test_module.schema.yml',
      'src/Entity/Handler/KittyCatAccess.php',
      'src/Entity/Handler/KittyCatStorage.php',
      'src/Entity/Handler/KittyCatListBuilder.php',
    ], $files);

    $entity_class_file = $files['src/Entity/KittyCat.php'];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $entity_class_file);

    // Test the entity annotation.
    $annotation_tester = $php_tester->getAnnotationTesterForClass();
    $annotation_tester->assertAnnotationClass('ConfigEntityType');
    $annotation_tester->assertHasRootProperties([
      'id',
      'label',
      'label_collection',
      'label_singular',
      'label_plural',
      'label_count',
      'handlers',
      'entity_keys',
      'config_prefix',
      'config_export',
    ]);
    $annotation_tester->assertPropertyHasValue(['handlers', 'access'], 'Drupal\test_module\Entity\Handler\KittyCatAccess');
    $annotation_tester->assertPropertyHasValue(['handlers', 'storage'], 'Drupal\test_module\Entity\Handler\KittyCatStorage');

    $access_class_file = $files['src/Entity/Handler/KittyCatAccess.php'];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $access_class_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasClass('Drupal\test_module\Entity\Handler\KittyCatAccess');
    $php_tester->assertClassHasParent('Drupal\Core\Entity\EntityAccessControlHandler');
    $php_tester->getClassDocBlockTester()->assertHasLine("Provides the access handler for the Kitty Cat entity.");

    $storage_class_file = $files['src/Entity/Handler/KittyCatStorage.php'];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $storage_class_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasClass('Drupal\test_module\Entity\Handler\KittyCatStorage');
    $php_tester->assertClassHasParent('Drupal\Core\Config\Entity\ConfigEntityStorage');
    $php_tester->getClassDocBlockTester()->assertHasLine("Provides the storage handler for the Kitty Cat entity.");

    $list_builder_class_file = $files['src/Entity/Handler/KittyCatListBuilder.php'];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $list_builder_class_file);
    $php_tester->assertDrupalCodingStandards();
    $php_tester->assertHasClass('Drupal\test_module\Entity\Handler\KittyCatListBuilder');
    $php_tester->assertClassHasParent('Drupal\Core\Entity\EntityListBuilder');
    $php_tester->getClassDocBlockTester()->assertHasLine("Provides the list builder handler for the Kitty Cat entity.");
    $php_tester->assertHasMethods(['buildHeader', 'buildRow']);

    // TODO: add some more precise assertions for these.
    $header_builder_tester = $php_tester->getMethodTester('buildHeader');
    $header_builder_tester->assertHasLine("\$header['name'] = \$this->t('Name');");
    $header_builder_tester->assertHasLine("return \$header + parent::buildHeader();");

    $row_builder_tester = $php_tester->getMethodTester('buildRow');
    $row_builder_tester->assertHasLine("\$row['name'] = \$entity->label();");
    $row_builder_tester->assertHasLine("return \$row + parent::buildRow(\$entity);");
  }

  /**
   * Test creating a config entity type with a UI.
   */
  #[Group('entity_ui')]
  #[Group('form')]
  public function testConfigEntityTypeWithUI() {
    // Create a module.
    $module_name = 'test_module';
    $module_data = [
      'base' => 'module',
      'root_name' => $module_name,
      'readable_name' => 'Test module',
      'config_entity_types' => [
        0 => [
          'entity_type_id' => 'kitty_cat',
          // Requesting an entity UI should trigger various other things:
          // - default form handler
          // - admin permission
          // - menu link plugin
          'entity_ui' => 'admin',
          // Check these get overridden.
          'handler_route_provider' => 'none',
          'admin_permission' => FALSE,
          'entity_properties' => [
            0 => [
              'name' => 'breed',
              'type' => 'text',
            ],
          ],
        ],
      ],
      'readme' => FALSE,
    ];

    $files = $this->generateModuleFiles($module_data);

    $this->assertFiles([
      'test_module.info.yml',
      'src/Entity/KittyCat.php',
      'src/Entity/KittyCatInterface.php',
      'test_module.permissions.yml',
      'config/schema/test_module.schema.yml',
      'src/Form/KittyCatForm.php',
      'src/Entity/Handler/KittyCatListBuilder.php',
      'test_module.links.menu.yml',
      'test_module.links.task.yml',
      'test_module.links.action.yml',
    ], $files);

    $entity_class_file = $files['src/Entity/KittyCat.php'];
    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $entity_class_file);

    // Test the entity annotation.
    $annotation_tester = $php_tester->getAnnotationTesterForClass();
    $annotation_tester->assertAnnotationClass('ConfigEntityType');
    $annotation_tester->assertPropertyHasValue(['handlers', 'route_provider', 'html'], 'Drupal\Core\Entity\Routing\AdminHtmlRouteProvider');
    $annotation_tester->assertPropertyHasValue(['handlers', 'form', 'default'], 'Drupal\test_module\Form\KittyCatForm', 'The entity type has a default form handler.');
    $annotation_tester->assertPropertyHasValue(['handlers', 'form', 'delete'], "Drupal\Core\Entity\EntityDeleteForm");

    // Check the links are declared.
    $entity_class_file = $files['src/Entity/KittyCat.php'];
    $annotation_tester = $php_tester->getAnnotationTesterForClass();
    $annotation_tester->assertHasRootProperties([
      'id',
      'label',
      'label_collection',
      'label_singular',
      'label_plural',
      'label_count',
      'handlers',
      'admin_permission',
      'entity_keys',
      'config_prefix',
      'config_export',
      'links',
    ]);
    $annotation_tester->assertPropertyHasValue(['links', 'collection'], "/admin/structure/kitty_cat");
    $annotation_tester->assertPropertyHasValue(['links', 'add-form'], "/admin/structure/kitty_cat/add");
    $annotation_tester->assertPropertyHasValue(['links', 'edit-form'], "/admin/structure/kitty_cat/{kitty_cat}/edit");
    $annotation_tester->assertPropertyHasValue(['links', 'delete-form'], "/admin/structure/kitty_cat/{kitty_cat}/delete");

    // Check the permissions file.
    $permissions_file = $files["$module_name.permissions.yml"];
    $yaml_tester = new YamlTester($permissions_file);

    $yaml_tester->assertHasProperty('administer kitty_cat entities', "The permissions file declares the entity admin permission.");
    $yaml_tester->assertPropertyHasValue(['administer kitty_cat entities', 'title'], 'Administer Kitty cat entities', "The permission has the expected title.");
    $yaml_tester->assertPropertyHasValue(['administer kitty_cat entities', 'description'], 'Description for Administer Kitty cat entities.', "The permission has the expected description.");

    // Check the menu links file.
    $menu_links_file = $files["test_module.links.menu.yml"];

    $yaml_tester = new YamlTester($menu_links_file);
    $yaml_tester->assertHasProperty('entity.kitty_cat.collection', 'The entity type has a collection menu link.');
    $yaml_tester->assertPropertyHasValue(['entity.kitty_cat.collection', 'title'], 'Kitty Cats');
    $yaml_tester->assertPropertyHasValue(['entity.kitty_cat.collection', 'description'], 'Create and manage Kitty Cats.');
    $yaml_tester->assertPropertyHasValue(['entity.kitty_cat.collection', 'route_name'], 'entity.kitty_cat.collection');
    $yaml_tester->assertPropertyHasValue(['entity.kitty_cat.collection', 'parent'], 'system.admin_structure');

    // Check the task links file.
    $task_links_file = $files["test_module.links.task.yml"];

    $yaml_tester = new YamlTester($task_links_file);
    $yaml_tester->assertHasProperty('entity.kitty_cat.edit_form', 'The entity type has an edit form task.');
    $yaml_tester->assertPropertyHasValue(['entity.kitty_cat.edit_form', 'route_name'], 'entity.kitty_cat.edit_form');
    $yaml_tester->assertPropertyHasValue(['entity.kitty_cat.edit_form', 'base_route'], 'entity.kitty_cat.edit_form');

    // Check the action links file.
    $action_links_file = $files["test_module.links.action.yml"];

    $yaml_tester = new YamlTester($action_links_file);
    $yaml_tester->assertHasProperty('entity.kitty_cat.add', 'The entity type has an add action link.');
    $yaml_tester->assertPropertyHasValue(['entity.kitty_cat.add', 'title'], 'Add kitty cat');
    $yaml_tester->assertPropertyHasValue(['entity.kitty_cat.add', 'route_name'], 'entity.kitty_cat.add_form');
    $yaml_tester->assertPropertyHasValue(['entity.kitty_cat.add', 'appears_on'], ['entity.kitty_cat.collection']);

    // Check the form file.
    $entity_form_file = $files['src/Form/KittyCatForm.php'];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $entity_form_file);
    // We override formSubmit() empty so it's there for the developer to add to,
    // so disable the sniff for empty overrides.
    $php_tester->assertDrupalCodingStandards(['Generic.CodeAnalysis.UselessOverridingMethod.Found']);
    $php_tester->assertHasClass('Drupal\test_module\Form\KittyCatForm');
    $php_tester->assertClassHasParent('Drupal\Core\Entity\EntityForm');
    $php_tester->assertHasMethods(['form', 'validateForm']);
    $php_tester->assertHasMethods(['form', 'submitForm']);

    // Check the form elements in the entity's form handler.
    $form_builder_tester = $php_tester->getFormBuilderTester('form');
    $form_builder_tester->assertElementCount(3);
    $form_builder_tester->assertAllElementsHaveDefaultValue();
    $form_builder_tester->assertElementType('id', 'machine_name');
    $form_builder_tester->assertElementIsRequired('id');
    $form_builder_tester->assertElementType('label', 'textfield');
    $form_builder_tester->assertElementIsRequired('label');
    $form_builder_tester->assertElementType('breed', 'textfield');

    // Check the list builder file.
    $list_builder_file = $files['src/Entity/Handler/KittyCatListBuilder.php'];

    $php_tester = PHPTester::fromCodeFile($this->drupalMajorVersion, $list_builder_file);
    $php_tester->assertHasMethods(['buildHeader', 'buildRow']);
  }

}
