<?php

namespace Tests\Unit;

use Tests\TestCase;

final class PermissionLocaleParityTest extends TestCase
{
    /**
     * Every permission route name and group translated in the backend catalogue
     * must also exist in the Vue i18n locale used by the roles screens.
     */
    public function test_every_permission_route_and_group_has_a_vue_locale_translation(): void
    {
        foreach (['en-US', 'es-ES'] as $locale) {
            /** @var array{groups: array<string, string>, items: array<string, array{title: string, description: string}>} $permissions */
            $permissions = require lang_path($locale.'/permissions.php');
            $vue = (string) file_get_contents(resource_path("js/locales/{$locale}.ts"));

            foreach (array_keys($permissions['groups']) as $group) {
                $pattern = '/^\s*(?:\''.preg_quote($group, '/').'\'|'.preg_quote($group, '/').')\s*:\s*/m';

                $this->assertMatchesRegularExpression(
                    $pattern,
                    $vue,
                    "Missing Vue locale group [{$group}] in [{$locale}]."
                );
            }

            foreach (array_keys($permissions['items']) as $routeName) {
                $pattern = '/^\s*(?:\''.preg_quote($routeName, '/').'\'|'.preg_quote($routeName, '/').')\s*:\s*\{/m';

                $this->assertMatchesRegularExpression(
                    $pattern,
                    $vue,
                    "Missing Vue locale permission [{$routeName}] in [{$locale}]."
                );
            }
        }
    }
}
