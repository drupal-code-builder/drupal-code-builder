<?php

namespace DrupalCodeBuilder\MutableTypedData\Validator;

use MutableTypedData\Data\DataItem;
use MutableTypedData\Validator\ValidatorInterface;

/**
 * Validates a string to be machine name with dots.
 */
class MachineNameWithDots implements ValidatorInterface {

  /**
   * {@inheritdoc}
   */
  public function validate(DataItem $data): bool {
    return
      // First character must be a lowercase letter.
      preg_match('@^[[:lower:]]@', $data->value)
      &&
      // Only lowercase letters, numbers, and underscores, and dots are allowed.
      !preg_match('@[^a-z0-9._]@', $data->value);
  }

  /**
   * {@inheritdoc}
   */
  public function message(DataItem $data): string {
    return "The @label may only contain lower-case letters, underscores, and dots.";
  }

}