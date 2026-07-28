<?php

declare(strict_types=1);

namespace SwoopDe\ContaoSsoBundle\Tests\DependencyInjection;

use PHPUnit\Framework\TestCase;
use SwoopDe\ContaoSsoBundle\DependencyInjection\Configuration;
use Symfony\Component\Config\Definition\Processor;

final class ConfigurationTest extends TestCase {
    public function testDefaults(): void {
        $config = (new Processor())->processConfiguration(new Configuration(), [[]]);

        self::assertTrue($config['auto_create_users']);
        self::assertFalse($config['link_by_username']);
        self::assertContains('openid', $config['scopes']);
    }
}
