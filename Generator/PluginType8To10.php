<?php

namespace DrupalCodeBuilder\Generator;

use DrupalCodeBuilder\Attribute\DrupalCoreVersion;
use DrupalCodeBuilder\Attribute\RelatedBaseClass;

#[DrupalCoreVersion(10)]
#[DrupalCoreVersion(9)]
#[DrupalCoreVersion(8)]
#[RelatedBaseClass('PluginType')]
class PluginType8To10 extends PluginType {

  /**
   * {@inheritdoc}
   */
  public function requiredComponents(): array {
    $components = parent::requiredComponents();

    // Remove the class '\Drupal\Core\Plugin\ConfigurablePluginBase', as it
    // doesn't exist on Drupal <11.
    // TODO Add the methods to the base class for this.
    if (isset($components['base_class']['parent_class_name'])) {
      $components['base_class']['parent_class_name'] = '\Drupal\Component\Plugin\PluginBase';
    }

    return $components;
  }

}
