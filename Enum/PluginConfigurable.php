<?php

namespace DrupalCodeBuilder\Enum;

/**
 * Whether a plugin type's plugins can be configurable.
 */
enum PluginConfigurable: string {

  /**
   * The plugin type was not detected to be configurable.
   */
  case NotConfigurable = 'no_config';

  /**
   * The plugins are all configurable.
   *
   * This is the case if either the plugin interface or base class implement the
   * relevant interface.
   */
  case BaseConfigurable = 'config';

  /**
   * Plugins may be configurable.
   *
   * This is the case if only specific plugin instances implement the relevant
   * interface.
   */
  case OptionallyConfigurable = 'may_config';

}
