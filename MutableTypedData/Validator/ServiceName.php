<?php

namespace DrupalCodeBuilder\MutableTypedData\Validator;

use MutableTypedData\Data\DataItem;
use MutableTypedData\Validator\ValidatorInterface;

/**
 * Validates a service name.
 *
 * A service name is the same as a machine name, but may also contain internal
 * periods.
 */
class ServiceName implements ValidatorInterface {

  /**
   * {@inheritdoc}
   */
  public function validate(DataItem $data): bool {
    return
      // First character must be a lowercase letter.
      preg_match('@^[[:lower:]]@', $data->value)
      &&
      // Only lowercase letters, numbers, and underscores, and periods are allowed.
      !preg_match('@[^a-z0-9_.]@', $data->value);
  }

  /**
   * {@inheritdoc}
   */
  public function message(DataItem $data): string {
    return "The @label may only contain lower-case letters, underscores, and periods, and must begin with a letter.";
  }

}
