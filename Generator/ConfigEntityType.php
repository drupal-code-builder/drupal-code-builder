<?php

namespace DrupalCodeBuilder\Generator;

use CaseConverter\CaseString;
use MutableTypedData\Definition\PropertyListInterface;
use DrupalCodeBuilder\Definition\PropertyDefinition;
use MutableTypedData\Definition\DefaultDefinition;
use MutableTypedData\Definition\OptionsSortOrder;

/**
 * Generator for a config entity type.
 */
class ConfigEntityType extends EntityTypeBase {

  /**
   * {@inheritdoc}
   */
  protected const string ANNOTATION_CLASS_NAME = 'ConfigEntityType';

  /**
   * {@inheritdoc}
   */
  protected $annotationTopLevelOrder = [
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
  ];

  /**
   * {@inheritdoc}
   */
  public static function addToGeneratorDefinition(PropertyListInterface $definition) {
    parent::addToGeneratorDefinition($definition);

    // Set up the entity type functionality preset options.
    $definition->getProperty('functionality')->setPresets([
      'plugin_collection' => [
        'label' => "Plugin collection - entities use plugins; implements EntityWithPluginCollectionInterface",
        'data' => [
          'force' => [
            'interface_parents' => [
              'value' => ['\Drupal\Core\Entity\EntityWithPluginCollectionInterface'],
            ],
          ],
        ],
      ],
    ]);

    $behaviour_plugins_property = PropertyDefinition::create('complex')
      ->setName('behaviour_plugins')
      ->setLabel('Behaviour plugins')
      ->setDescription("Associating a plugin type with a config entity allows different entities to have different behaviours, based on plugins. For example, blocks and media types in Drupal core.")
      ->setMultiple(TRUE)
      ->setProperties([
        'plugin_type_id' => PropertyDefinition::create('string')
          ->setLabel('Plugin type ID')
          ->setRequired(TRUE)
          ->setOptionSetDefinition(\DrupalCodeBuilder\Factory::getTask('ReportPluginData'))
          ->setOptionsSorting(OptionsSortOrder::Label),
        'label' => PropertyDefinition::create('string')
          ->setLabel('Plugin property label')
          ->setRequired(TRUE)
          ->setDefault(
            DefaultDefinition::create()
              ->setExpression("machineToLabel(get('..:plugin_type_id'))")
              ->setDependencies('..:plugin_type_id')
          ),
          // Make a property name from the plugin type ID, as it may contain
          // dots.
          'plugin_property_name' => PropertyDefinition::create('string')
            ->setInternal(TRUE)
            ->setCallableDefault(fn ($component_data) => str_replace('.', '_', $component_data->getParent()->plugin_type_id->value)),
          'plugin_collection_property_name' => PropertyDefinition::create('string')
            ->setInternal(TRUE)
            ->setCallableDefault(fn ($component_data) => CaseString::snake($component_data->getParent()->plugin_property_name->value)->camel() . 'PluginCollection'),
      ]);
    $definition->addPropertyAfter('interface_parents', $behaviour_plugins_property);

    $config_schema_property = PropertyDefinition::create('complex')
      ->setName('entity_properties')
      ->setLabel('Entity properties')
      ->setDescription("The config properties that are stored for each entity of this type. Properties are provided automatically for the plugin ID and label, and for behaviour plugins if any are configured.")
      ->setMultiple(TRUE)
      ->setProperties([
        'name' => PropertyDefinition::create('string')
          ->setLabel('Property name')
          ->setRequired(TRUE)
          ->setValidators('machine_name'),
        'label' => PropertyDefinition::create('string')
          ->setLabel('Property label')
          ->setRequired(TRUE)
          ->setDefault(
            DefaultDefinition::create()
              ->setExpression("machineToLabel(get('..:name'))")
            ->setDependencies('..:name')
          ),
        'type' => PropertyDefinition::create('string')
          ->setLabel('Data type')
          ->setRequired(TRUE)
          ->setOptionSetDefinition(\DrupalCodeBuilder\Factory::getTask('ReportDataTypes'))
          ->setOptionsSorting(OptionsSortOrder::Label),
      ]);
    $definition->addPropertyAfter('behaviour_plugins', $config_schema_property);

    $definition->getProperty('parent_class_name')
      ->setDefault(
        DefaultDefinition::create()
          ->setLiteral('\Drupal\Core\Config\Entity\ConfigEntityBase')
      );

    $definition->getProperty('interface_parents')
      ->setLiteralDefault(['\Drupal\Core\Config\Entity\ConfigEntityInterface']);

    // Change the computed value for entity keys.
    $definition->getProperty('entity_keys')
      ->setLiteralDefault([
      'id' => 'id',
      'label' => 'label',
    ]);
  }

  /**
   * {@inheritdoc}
   */
  protected static function getHandlerTypes() {
    $handler_types = parent::getHandlerTypes();

    $handler_types['storage']['base_class'] = '\Drupal\Core\Config\Entity\ConfigEntityStorage';

    $handler_types['list_builder']['handler_properties']['entity_type_group'] = 'config';

    foreach (['form_default', 'form_add', 'form_edit'] as $form_handler_type) {
      $handler_types[$form_handler_type]['base_class'] = '\Drupal\Core\Entity\EntityForm';

      $handler_types[$form_handler_type]['handler_properties'] = [
        // Config entity forms redirect to the collection page.
        'redirect_link_template' => 'collection',
      ];
    }

    $handler_types['form_delete']['base_class'] = '\Drupal\Core\Entity\EntityDeleteForm';

    return $handler_types;
  }

  /**
   * {@inheritdoc}
   */
  public function requiredComponents(): array {
    $components = parent::requiredComponents();

    // Filthy hack.
    // Add entity properties for the plugin ID and label. We'll add more
    // properties once the form elements are made.
    $label = $this->component_data->entity_properties->insertBefore(0);
    $label->set([
      'name' => 'label',
      'label' => 'Name',
      'type' => 'label',
    ]);

    $id = $this->component_data->entity_properties->insertBefore(0);
    $id->set([
      'name' => 'id',
      'label' => 'Machine name',
      'type' => 'text',
    ]);

    // Add form elements for the form handlers, if present.
    $form_handlers_to_add_form_elements_to = [];
    if (isset($components['handler_form_default'])) {
      $form_handlers_to_add_form_elements_to[] = 'handler_form_default';
    }
    else {
      // Only add form elements to the add and edit form handlers if they are
      // not inheriting from the default form handler.
      foreach (['form_add', 'form_edit'] as $form_handler_key) {
        $data_key = "handler_{$form_handler_key}";
        if (isset($components[$data_key])) {
          $form_handlers_to_add_form_elements_to[] = $data_key;
        }
      }
    }

    $label_singular = strtolower($this->component_data->entity_type_label->value);

    foreach ($form_handlers_to_add_form_elements_to as $data_key) {
      // Special handling for the id and label properties.
      $components[$data_key . '-label'] = [
        'component_type' => 'FormElement',
        'containing_component' => "%requester:{$data_key}:form",
        'form_key' => 'label',
        'element_type' => 'textfield',
        'element_title' => "Name",
        'element_description' => "The human-readable name of this {$label_singular}.",
        'element_array' => [
          'default_value' => "£this->entity->get('label')",
          'required' => TRUE,
        ],
      ];

      $components[$data_key . '-id'] = [
        'component_type' => 'FormElement',
        'containing_component' => "%requester:{$data_key}:form",
        'form_key' => 'id',
        'element_type' => 'machine_name',
        'element_title' => 'Name',
        'element_description' => "A unique machine-readable name for this {$label_singular}. It must only contain lowercase letters, numbers, and underscores.",
        'element_array' => [
          'default_value' => "£this->entity->id()",
          'required' => TRUE,
          'machine_name' => [
            'exists' => "[\\{$this->component_data->qualified_class_name->value}::class, 'load']",
            'source' => "['label']",
          ],
        ],
      ];

      // Add a form element for each custom entity property.
      // This is done before plugin properties are added, as those don't get
      // elements.
      foreach ($this->component_data->entity_properties as $schema_item) {
        $property_name = $schema_item->name->value;

        // Skip id and label; done above.
        if ($property_name == 'id' || $property_name == 'label') {
          continue;
        }

        $components[$data_key . ':' . $property_name] = [
          'component_type' => 'FormElement',
          'containing_component' => "%requester:{$data_key}:form",
          'form_key' => $property_name,
          'element_type' => 'textfield',
          'element_title' => $schema_item->label->value,
          'element_description' => "TODO: enter a description.",
          'element_array' => [
            'default_value' => "£this->entity->get('{$property_name}')",
          ],
        ];
      }
    }

    if (!$this->component_data->behaviour_plugins->isEmpty()) {
      // Add the plugin collection interface, if not set explicitly.
      if (!in_array(
        '\Drupal\Core\Entity\EntityWithPluginCollectionInterface',
        $components["entity_type_{$this->component_data->entity_type_id->value}_interface"]['parent_interface_names']
      )) {
        $components["entity_type_{$this->component_data->entity_type_id->value}_interface"]['parent_interface_names'][] = '\Drupal\Core\Entity\EntityWithPluginCollectionInterface';
      }

      $task_report_plugins = \DrupalCodeBuilder\Factory::getTask('ReportPluginData');
      $plugin_types_data = $task_report_plugins->listPluginData();

      // Add entity properties for plugins. This needs to be done after the form
      // elements are made, as the form elements for plugins are different.
      foreach ($this->component_data->behaviour_plugins as $behaviour_plugin) {
        $plugin_type_data = $plugin_types_data[$behaviour_plugin->plugin_type_id->value];

        $this->component_data->entity_properties->add([
          [
            'name' => $behaviour_plugin->plugin_property_name->value,
            'label' => ucfirst($plugin_type_data['type_label']) . ' plugin',
            'type' => 'text',
          ],
          [
            'name' => $behaviour_plugin->plugin_property_name->value . '_config',
            'label' => ucfirst($plugin_type_data['type_label']) . ' plugin configuration',
            'type' => 'array',
          ],
        ]);
        // The class property for the plugin collection isn't added here, because
        // it's not an *entity* property (and so is not in the config export, or
        // the config schema).
      }

      $collection_return = [];

      $components['get_collections'] = [
        'component_type' => 'PHPFunction',
        'function_name' => 'getPluginCollections',
        'containing_component' => '%requester',
        'prefixes' => ['public'],
        'parameters' => [],
        'docblock_inherit' => TRUE,
        // The body is set later once it is built up.
      ];

      foreach ($this->component_data->behaviour_plugins as $behaviour_plugin) {
        $plugin_type_data = $plugin_types_data[$behaviour_plugin->plugin_type_id->value];

        $plugin_type_id = $behaviour_plugin->plugin_type_id->value;
        $plugin_type_machine_name = str_replace('.', '_', $behaviour_plugin->plugin_type_id->value);

        $collection_method_name = 'get' . CaseString::camel($behaviour_plugin->plugin_collection_property_name->value)->pascal();

        $collection_return[] = "  '{$behaviour_plugin->plugin_property_name->value}_config' => £this->{$collection_method_name}(),";

        $components['get_collection_' . $plugin_type_id] = [
          'component_type' => 'PHPFunction',
          'function_name' => $collection_method_name,
          'containing_component' => '%requester',
          'prefixes' => ['protected'],
          'parameters' => [],
          'return' => [
            'return_type' => '\Drupal\Component\Plugin\DefaultSingleLazyPluginCollection',
            'description' => 'The plugin collection.',
          ],
          'function_docblock_lines' => [
            "Encapsulates the creation of the {$plugin_type_data['type_label']} type plugin collection.",
          ],
          'body' => [
            "if (!£this->{$behaviour_plugin->plugin_collection_property_name->value}) {",
            "  £this->{$behaviour_plugin->plugin_collection_property_name->value} = new \Drupal\Component\Plugin\DefaultSingleLazyPluginCollection(",
            "    \Drupal::service('{$plugin_type_data['service_id']}'),",
            "    £this->{$behaviour_plugin->plugin_property_name->value},",
            "    £this->{$behaviour_plugin->plugin_property_name->value}_config,",
            "  );",
            "}",
            "return £this->{$behaviour_plugin->plugin_collection_property_name->value};",
          ],
        ];
      }

      // Add the body to the getPluginCollections() method.
      $components['get_collections']['body'] = [
        'return [',
        ...$collection_return,
        '];',
      ];
    }

    $entity_config_key = $this->component_data->entity_type_id->value;
    $module = $this->component_data->root_component_name->value;

    $schema_properties_yml = [];
    foreach ($this->component_data->entity_properties as $schema_item) {
      $schema_properties_yml[$schema_item->name->value] = [
        'type' => $schema_item->type->value,
        'label' => $schema_item->label->value,
      ];
    }
    foreach ($this->component_data->behaviour_plugins as $behaviour_plugin) {
      $plugin_type_id = $behaviour_plugin->plugin_type_id->value;
      $plugin_type_data = $plugin_types_data[$plugin_type_id];

      // Change the schema type of the plugin configugration property.
      $plugin_property_name = $behaviour_plugin->plugin_property_name->value;
      $config_schema_prefix = $plugin_type_data['config_schema_prefix'] ?? "{$module}.{$entity_config_key}.plugin.";
      $schema_properties_yml[$plugin_property_name . '_config']['type'] = "{$config_schema_prefix}[%parent.{$plugin_property_name}]";
    }

    $components["config/schema/%module.schema.yml"] = [
      'component_type' => 'ConfigSchema',
      'yaml_data' => [
        "{$module}.{$entity_config_key}.*"=> [
          'type' => 'config_entity',
          'label' => $this->component_data->entity_type_label->value,
          'mapping' => $schema_properties_yml,
        ],
      ],
    ];

    // Add menu plugins for the entity type if the UI option is set.
    if ($this->component_data->entity_ui->value) {
      // Name must be unique among the component type.
      $components['collection_menu_link_' . $this->component_data->entity_type_id->value] = [
        'component_type' => 'Plugin',
        'plugin_type' => 'menu.link',
        'prefix_name' => FALSE,
        'plugin_name' => "entity.{$this->component_data->entity_type_id->value}.collection",
        'plugin_properties' => [
          'title' => $this->component_data->entity_type_label->value . 's',
          'description' => "Create and manage {$this->component_data->entity_type_label->value}s.",
          'route_name' => "entity.{$this->component_data->entity_type_id->value}.collection",
          'parent' => 'system.admin_structure',
        ],
      ];

      // Make a local task (aka tab) for the edit route (so that Field UI
      // tabs can hang off it).
      $entity_tabs = [
        'edit_form' => 'Edit',
      ];
      foreach ($entity_tabs as $route_suffix => $title) {
        $components["collection_menu_task_{$route_suffix}_{$this->component_data->entity_type_id->value}"] = [
          'component_type' => 'Plugin',
          'plugin_type' => 'menu.local_task',
          'prefix_name' => FALSE,
          'plugin_name' => "entity.{$this->component_data->entity_type_id->value}.{$route_suffix}",
          'plugin_properties' => [
            'title' => $title,
            'route_name' => "entity.{$this->component_data->entity_type_id->value}.{$route_suffix}",
            // Unlike content entities, the base route is the same as the tab.
            'base_route' => "entity.{$this->component_data->entity_type_id->value}.{$route_suffix}",
          ],
        ];
      }
    }

    return $components;
  }

  /**
   * {@inheritdoc}
   */
  protected function collectSectionBlocks() {
    // Set up properties.
    foreach ($this->component_data->entity_properties as $schema_item) {
      // Just take the label as the description.
      // TODO: add a description property?
      $description = $schema_item->label->value;
      if (!str_ends_with($description, '.')) {
        $description .= '.';
      }

      // The PHP type is not the same as the config schema type!
      switch ($schema_item->type->value) {
        case 'label':
        case 'text':
          $php_type = 'string';
          $default = '';
          break;

        case 'array':
          $php_type = 'array';
          $default = [];
          break;

        default:
          $php_type = $schema_item->type->value;
          $default = NULL;
      }

      $this->properties[] = $this->createPropertyBlock(
        $schema_item->name->value,
        $php_type,
        [
          'docblock_first_line' => $schema_item->label->value . '.',
          'default' => $default,
        ]
      );
    }

    // Create properties for plugin collections.
    $task_report_plugins = \DrupalCodeBuilder\Factory::getTask('ReportPluginData');
    $plugin_types_data = $task_report_plugins->listPluginData();
    foreach ($this->component_data->behaviour_plugins as $behaviour_plugin) {
      $plugin_type_data = $plugin_types_data[$behaviour_plugin->plugin_type_id->value];

      $this->properties[] = $this->createPropertyBlock(
        $behaviour_plugin->plugin_collection_property_name->value,
        '\Drupal\Component\Plugin\DefaultSingleLazyPluginCollection',
        [
          'docblock_first_line' => "The plugin collection that holds the {$plugin_type_data['type_label']} plugin for this entity.",
        ],
      );
    }
  }

  /**
   * {@inheritdoc}
   */
  protected function getAnnotationData() {
    $annotation_data = parent::getAnnotationData();

    if (!empty($this->component_data->entity_ui->value)) {
      $annotation_data['links'] = [];
      $entity_path_component = $this->component_data->entity_type_id->value;
      // Config entities typically don't have a canonical link template.
      $annotation_data['links']["add-form"] = "/admin/structure/{$entity_path_component}/add";
      $annotation_data['links']["collection"] = "/admin/structure/{$entity_path_component}";
      $annotation_data['links']["edit-form"] = "/admin/structure/{$entity_path_component}/{{$entity_path_component}}/edit";
      $annotation_data['links']["delete-form"] = "/admin/structure/{$entity_path_component}/{{$entity_path_component}}/delete";
    }

    $annotation_data['config_prefix'] = $this->component_data->entity_type_id->value;

    $config_export_values = [];
    // Add a config export item for each entity property.
    foreach ($this->component_data->entity_properties as $schema_item) {
      $config_export_values[] = $schema_item->name->value;
    }
    if ($config_export_values) {
      $annotation_data['config_export'] = $config_export_values;
    }

    return $annotation_data;
  }

}
