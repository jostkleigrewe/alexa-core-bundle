<?php

declare(strict_types=1);

namespace Jostkleigrewe\AlexaCoreBundle\Tests;

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Jostkleigrewe\AlexaCoreBundle\JostkleigreweAlexaCoreBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;

/**
 * DE: Kleinste Anwendung mit diesem Bundle; die Datenbank arbeitet im Speicher.
 * EN: Smallest application using this bundle; the database works in memory.
 */
final class TestKernel extends Kernel implements CompilerPassInterface
{
    public const string APPLICATION_ID = 'test-application';

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new DoctrineBundle();
        yield new JostkleigreweAlexaCoreBundle();
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(static function (ContainerBuilder $container): void {
            $container->loadFromExtension('framework', [
                'secret' => 'test-secret',
                'test' => true,
                'http_method_override' => false,
                'handle_all_throwables' => true,
                'php_errors' => ['log' => false],
                'property_info' => ['with_constructor_extractor' => true],
                'serializer' => true,
                'validation' => ['email_validation_mode' => 'html5'],
            ]);
            $container->loadFromExtension('doctrine', [
                'dbal' => ['driver' => 'pdo_sqlite', 'memory' => true],
                'orm' => [
                    'mappings' => [
                        'AlexaCoreBundle' => [
                            'type' => 'attribute',
                            'is_bundle' => false,
                            'dir' => \dirname(__DIR__) . '/src/Entity',
                            'prefix' => 'Jostkleigrewe\AlexaCoreBundle\Entity',
                        ],
                    ],
                ],
            ]);
            $container->loadFromExtension('jostkleigrewe_alexa_core', [
                'allowed_application_ids' => [self::APPLICATION_ID],
            ]);
        });
    }

    /**
     * DE: Macht alle Dienste des Bundles abrufbar; ungenutzte private Dienste entfernt Symfony sonst.
     * EN: Makes every service of the bundle retrievable; Symfony removes unused private services otherwise.
     */
    public function process(ContainerBuilder $container): void
    {
        foreach ($container->getDefinitions() as $id => $definition) {
            if (str_starts_with($id, 'Jostkleigrewe\\')) {
                $definition->setPublic(true);
            }
        }
    }

    /**
     * DE: Nicht das Repo selbst, sonst legt Symfony dort erzeugte Konfigurationsdateien ab.
     * EN: Not the repository itself, otherwise Symfony writes generated config files into it.
     */
    public function getProjectDir(): string
    {
        return \dirname(__DIR__) . '/var/test';
    }

    public function getCacheDir(): string
    {
        return $this->getProjectDir() . '/cache';
    }

    public function getLogDir(): string
    {
        return $this->getProjectDir() . '/log';
    }
}
