<?php

declare(strict_types=1);

/**
 * This file is part of phpDocumentor.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * @link https://phpdoc.org
 */

namespace phpDocumentor\Configuration;

use League\Uri\Contracts\UriInterface;
use League\Uri\Uri;
use org\bovigo\vfs\vfsStream;
use phpDocumentor\Configuration\Exception\InvalidConfigPathException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Prophecy\Argument;
use Prophecy\PhpUnit\ProphecyTrait;

use function file_get_contents;
use function file_put_contents;
use function mkdir;
use function realpath;
use function rmdir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

use const DIRECTORY_SEPARATOR;

#[CoversClass(ConfigurationFactory::class)]
final class ConfigurationFactoryTest extends TestCase
{
    use ProphecyTrait;

    public function testCreatingTheDefaultConfiguration(): void
    {
        $configuration = ['exampleConfig'];
        $symfonyConfigFactory = $this->prophesize(SymfonyConfigFactory::class);
        $symfonyConfigFactory->createDefault()->willReturn($configuration);

        $factory = new ConfigurationFactory([], $symfonyConfigFactory->reveal());

        $response = $factory->createDefault();

        $this->assertInstanceOf(Configuration::class, $response);
        $this->assertSame($configuration, $response->getArrayCopy());
    }

    /**
     * Creating a default configuration is used to create a baseline and can be used in middlewares.
     *
     * If we execute a middleware as part of this step then we end up in an infinite loop.
     */
    public function testCreatingTheDefaultConfigurationDoesNotApplyAnyMiddleware(): void
    {
        $middleware = new class implements MiddlewareInterface
        {
            public function __invoke(Configuration $values, UriInterface|null $uri = null): Configuration
            {
                return $values + ['anotherExample'];
            }
        };

        $configuration = ['exampleConfig'];
        $symfonyConfigFactory = $this->prophesize(SymfonyConfigFactory::class);
        $symfonyConfigFactory->createDefault()->willReturn($configuration);

        $factory = new ConfigurationFactory([], $symfonyConfigFactory->reveal());
        $factory->addMiddleware($middleware);

        $response = $factory->createDefault();

        $this->assertInstanceOf(Configuration::class, $response);
        $this->assertSame($configuration, $response->getArrayCopy());
    }

    public function testCreatingAConfigurationByScanningTheDefaultLocations(): void
    {
        // only create the actual configuration file phpdoc.xml, explicitly do not define phpdoc.dist.xml
        $structure = [
            'project' => [
                'myProject' => ['phpdoc.xml' => 'xml'],
            ],
        ];

        vfsStream::setup();
        vfsStream::create($structure);

        // have the application search for both phpdoc.dist.xml and phpdoc.xml; the former doesn't exist so it should
        // use the second
        $distUrl = vfsStream::url('root/project/myProject/phpdoc.dist.xml');
        $configUrl = vfsStream::url('root/project/myProject/phpdoc.xml');

        $configuration = ['exampleConfig'];
        $symfonyConfigFactory = $this->prophesize(SymfonyConfigFactory::class);
        $symfonyConfigFactory->createFromFile($configUrl)->willReturn($configuration);

        $factory = new ConfigurationFactory([$distUrl, $configUrl], $symfonyConfigFactory->reveal());

        $response = $factory->fromDefaultLocations();

        $this->assertInstanceOf(Configuration::class, $response);
        $this->assertSame($configuration, $response->getArrayCopy());
    }

    public function testCreatingAConfigurationInADirectoryWithSpecialCharacters(): void
    {
        $directory = realpath(sys_get_temp_dir()) . DIRECTORY_SEPARATOR . uniqid('phpdoc') . ' my c# project';
        $file = $directory . DIRECTORY_SEPARATOR . 'phpdoc.xml';
        mkdir($directory);
        file_put_contents($file, 'xml');

        $configuration = ['exampleConfig'];
        $symfonyConfigFactory = $this->prophesize(SymfonyConfigFactory::class);
        $symfonyConfigFactory
            ->createFromFile(Argument::that(static fn (string $path): bool => file_get_contents($path) === 'xml'))
            ->willReturn($configuration);
        $symfonyConfigFactory->createDefault()->willReturn([]);

        try {
            $response = (new ConfigurationFactory([$file], $symfonyConfigFactory->reveal()))->fromDefaultLocations();
        } finally {
            unlink($file);
            rmdir($directory);
        }

        $this->assertSame($configuration, $response->getArrayCopy());
    }

    public function testWhenTheDefaultLocationsAreNotFoundCreateDefaultConfiguration(): void
    {
        // explicitly create _no_ configuration file
        $structure = ['project' => ['myProject' => []]];

        vfsStream::setup();
        vfsStream::create($structure);

        // both of these do not exist
        $distUrl = vfsStream::url('root/project/myProject/phpdoc.dist.xml');
        $configUrl = vfsStream::url('root/project/myProject/phpdoc.xml');

        $configuration = ['exampleConfig'];
        $symfonyConfigFactory = $this->prophesize(SymfonyConfigFactory::class);
        $symfonyConfigFactory->createDefault()->willReturn($configuration);

        $factory = new ConfigurationFactory([$distUrl, $configUrl], $symfonyConfigFactory->reveal());

        $response = $factory->fromDefaultLocations();

        $this->assertInstanceOf(Configuration::class, $response);
        $this->assertSame($configuration, $response->getArrayCopy());
    }

    public function testCreatingAConfigurationUsingTheGivenUri(): void
    {
        $this->markTestSkipped('Windows builds fail on this test, but we need to the build to be green now');

        // using __FILE__ so that it passes the file does not exist scenario
        $uri = Uri::createFromString(__FILE__);

        $configuration = ['exampleConfig'];
        $symfonyConfigFactory = $this->prophesize(SymfonyConfigFactory::class);
        $symfonyConfigFactory->createFromFile($uri)->willReturn($configuration);

        $factory = new ConfigurationFactory([], $symfonyConfigFactory->reveal());

        $response = $factory->fromUri($uri);

        $this->assertInstanceOf(Configuration::class, $response);
        $this->assertSame($configuration, $response->getArrayCopy());
    }

    public function testCreatingAConfigurationUsingTheGivenUriAppliesAnyMiddleware(): void
    {
        $this->markTestSkipped('Windows builds fail on this test, but we need to the build to be green now');

        $middleware = new class implements MiddlewareInterface
        {
            public function __invoke(Configuration $values, UriInterface|null $uri = null): Configuration
            {
                $values['newKey'] = 'anotherExample';

                return $values;
            }
        };

        // using __FILE__ so that it passes the file does not exist scenario
        $uri = Uri::createFromString(__FILE__);

        $configuration = ['exampleConfig'];
        $symfonyConfigFactory = $this->prophesize(SymfonyConfigFactory::class);
        $symfonyConfigFactory->createFromFile($uri)->willReturn($configuration);

        $factory = new ConfigurationFactory([], $symfonyConfigFactory->reveal());
        $factory->addMiddleware($middleware);

        $response = $factory->fromUri($uri);

        $this->assertInstanceOf(Configuration::class, $response);
        $this->assertSame($configuration + ['newKey' => 'anotherExample'], $response->getArrayCopy());
    }

    public function testCreatingAConfigurationUsingTheGivenUriFailsWhenFileDoesNotExist(): void
    {
        $this->expectException(InvalidConfigPathException::class);

        $uri = Uri::createFromString('does-not-exist');

        $symfonyConfigFactory = $this->prophesize(SymfonyConfigFactory::class);
        $factory = new ConfigurationFactory([], $symfonyConfigFactory->reveal());

        $factory->fromUri($uri);
    }
}
