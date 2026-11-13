<?php

namespace DrupalCodeBuilder\Test\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use DrupalCodeBuilder\Test\Unit\Parsing\YamlTester;

/**
 * Tests the Permissions generator class.
 */
#[Group('yaml')]
class ComponentPermissions10Test extends TestBase {

  /**
   * The Drupal core major version to set up for this test.
   *
   * @var int
   */
  protected $drupalMajorVersion = 10;

  /**
   * Test Permissions component.
   */
  #[DataProvider('providerPermissionsGenerationTests')]
  function testPermissionsGenerationTests(string $permission_name, string $expected_title, string $expected_description) {
    // Create a module.
    $module_name = 'testmodule';
    $module_data = [
      'base' => 'module',
      'root_name' => $module_name,
      'readable_name' => 'Test module',
      'short_description' => 'Test Module description',
      'hooks' => [
      ],
      'permissions' => [
        0 => [
          'permission' => $permission_name,
        ],
      ],
      'readme' => FALSE,
    ];
    $files = $this->generateModuleFiles($module_data);
    $file_names = array_keys($files);

    $this->assertCount(2, $files, "Expected number of files is returned.");
    $this->assertArrayHasKey("$module_name.info.yml", $files, "The files list has a .info.yml file.");
    $this->assertArrayHasKey("$module_name.permissions.yml", $files, "The files list has a .permissions.yml file.");

    // Check the .permissions.yml file.
    $permissions_file = $files["$module_name.permissions.yml"];

    $yaml_tester = new YamlTester($permissions_file);
    $yaml_tester->assertPropertyHasValue([$permission_name, 'title'], $expected_title, "The permissions file declares the permission name.");
    $yaml_tester->assertPropertyHasValue([$permission_name, 'description'], $expected_description, "The permissions file declares the permission description.");
  }

  public static function providerPermissionsGenerationTests(): array {
    return [
      'simple' => [
        // Permission name.
        'my permission name',
        // Expected title.
        'My permission name',
        // Expected description.
        'Description for My permission name.',
      ],
    ];
  }

}
