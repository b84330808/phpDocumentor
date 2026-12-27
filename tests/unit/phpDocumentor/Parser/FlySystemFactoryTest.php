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

namespace phpDocumentor\Parser;

use phpDocumentor\FileSystem\Dsn;
use phpDocumentor\FileSystem\FileSystem;
use phpDocumentor\FileSystem\FlySystemFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prophecy\PhpUnit\ProphecyTrait;

use function realpath;
use function rmdir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

use const DIRECTORY_SEPARATOR;

#[CoversClass(FlySystemFactory::class)]
final class FlySystemFactoryTest extends TestCase
{
    use ProphecyTrait;

    private FlySystemFactory $fixture;

    private Dsn $dsn;

    protected function setUp(): void
    {
        $this->dsn = Dsn::createFromString(sys_get_temp_dir());
        $this->fixture = new FlySystemFactory();
    }

    public function testCreateLocalFilesystemWithoutCache(): void
    {
        $result = $this->fixture->create($this->dsn);

        $this->assertInstanceOf(FileSystem::class, $result);
    }

    #[DataProvider('directoryNameProvider')]
    public function testFilesAreWrittenToADirectoryWithSpecialCharacters(string $directoryName): void
    {
        $directory = realpath(sys_get_temp_dir()) . DIRECTORY_SEPARATOR . uniqid('phpdoc') . $directoryName;

        try {
            $this->fixture->create(Dsn::createFromString($directory))->put('index.html', 'content');

            $this->assertFileExists($directory . DIRECTORY_SEPARATOR . 'index.html');
        } finally {
            @unlink($directory . DIRECTORY_SEPARATOR . 'index.html');
            @rmdir($directory);
        }
    }

    public static function directoryNameProvider(): array
    {
        return [
            'space' => [' my project'],
            'percent sign' => ['100%25'],
            'hash' => ['c#'],
            'unicode' => ['тест'],
        ];
    }

    public function testUnsupportedScheme(): void
    {
        $this->expectException('InvalidArgumentException');
        $dsn = Dsn::createFromString('git+http://github.com');

        $this->fixture->create($dsn);
    }
}
