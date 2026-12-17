<?php

namespace DrupalCodeBuilder\Enum;

/**
 * Whether a plugin type's plugins can be configurable.
 */
enum PluginConfigurable {

  /**
   * The plugin type was not detected to be configurable.
   */
  case NotConfigurable;

  /**
   * The plugins are all configurable.
   *
   * This is the case if either the plugin interface or base class implement the
   * relevant interface.
   */
  case BaseConfigurable;

  /**
   * Plugins may be configurable.
   *
   * This is the case if only specific plugin instances implement the relevant
   * interface.
   */
  case OptionallyConfigurable;

}
