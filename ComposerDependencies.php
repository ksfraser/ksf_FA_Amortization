<?php

declare(strict_types=1);

/**
 * Composer bootstrap guard — per-module copy for ksf_FA_Amortization.
 *
 * Renamed to namespace ksfraser\FrontAccounting\Amortization\Utils so it can
 * never collide with sibling module copies.
 *
 * Call at the VERY TOP of hooks.php:
 *
 *     require_once __DIR__ . '/ComposerDependencies.php';
 *     \ksfraser\FrontAccounting\Amortization\Utils\ComposerDependencies::ensure(__DIR__);
 */

namespace ksfraser\FrontAccounting\Amortization\Utils;

$ksfModuleComposerDepsNamespace = __NAMESPACE__;
$ksfModuleComposerDepsClass = 'ComposerDependencies';
$ksfModuleComposerDepsSentinel = 'KSF_FA_COMPOSER_DEPENDENCIES_' . md5($ksfModuleComposerDepsNamespace);
$ksfModuleComposerDepsWasDeclared = class_exists($ksfModuleComposerDepsNamespace . '\\' . $ksfModuleComposerDepsClass, false);

if (!defined($ksfModuleComposerDepsSentinel) && !$ksfModuleComposerDepsWasDeclared) {
    define($ksfModuleComposerDepsSentinel, true);

    final class ComposerDependencies
    {
        public static function ensure(string $moduleDir): bool
        {
            $autoloadPath = $moduleDir . '/vendor/autoload.php';
            if (file_exists($autoloadPath)) {
                return true;
            }

            $composerPath = $moduleDir . '/composer.json';
            if (!file_exists($composerPath)) {
                return false;
            }

            $cwd = getcwd();
            chdir($moduleDir);
            $output = [];
            $returnCode = 0;
            exec('composer install --no-dev --no-interaction --prefer-dist 2>&1', $output, $returnCode);
            if ($returnCode !== 0) {
                if (function_exists('hook_invoke_all')) {
                    $payload = [
                        'module' => 'ksf_FA_Amortization',
                        'level' => 'error',
                        'message' => 'composer install failed',
                        'context' => ['output' => implode("\n", $output)],
                    ];
                    hook_invoke_all('ksf_log', $payload);
                }
            }
            chdir($cwd);

            return file_exists($autoloadPath);
        }
    }
}
