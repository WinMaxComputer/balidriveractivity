<?php

namespace Tests\Feature;

use Symfony\Component\Process\Process;
use Tests\TestCase;

class RecaptchaConfigurationTest extends TestCase
{
    public function test_recaptcha_configuration_supports_both_environment_variable_names(): void
    {
        $script = <<<'PHP'
            require 'vendor/autoload.php';
            foreach (['RECAPTCHA_SITE_KEY', 'RECAPTCHA_SECRET_KEY', 'RECAPTCHAV3_SITEKEY', 'RECAPTCHAV3_SECRET'] as $index => $key) {
                unset($_ENV[$key], $_SERVER[$key]);
                putenv($argv[$index + 1] === '-' ? $key : $key.'='.$argv[$index + 1]);
            }
            $config = require 'config/recaptchav3.php';
            echo json_encode([$config['sitekey'], $config['secret']]);
            PHP;

        foreach ([
            ['-', '-', ['new-site', 'new-secret']],
            ['legacy-site', 'legacy-secret', ['legacy-site', 'legacy-secret']],
        ] as [$legacySite, $legacySecret, $expected]) {
            $process = new Process([PHP_BINARY, '-r', $script, 'new-site', 'new-secret', $legacySite, $legacySecret], base_path());
            $process->mustRun();
            $this->assertSame($expected, json_decode($process->getOutput(), true));
        }
    }
}
