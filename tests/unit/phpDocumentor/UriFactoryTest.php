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

namespace phpDocumentor;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(UriFactory::class)]
final class UriFactoryTest extends TestCase
{
    #[DataProvider('pathProvider')]
    public function testCreate(string $input, string|null $scheme, string $path): void
    {
        $uri = UriFactory::createUri($input);

        self::assertEquals($scheme, $uri->getScheme());
        self::assertEquals($path, $uri->getPath());
    }

    public static function pathProvider(): array
    {
        return [
            'absolute windows path without scheme ' => [
                'c:/my/path',
                'file',
                '/c:/my/path',
            ],
            'absolute windows path with scheme ' => [
                'file:///c:/my/path',
                'file',
                '/c:/my/path',
            ],
            'absolute path without scheme ' => [
                '/my/path',
                null,
                '/my/path',
            ],
            'absolute path with scheme ' => [
                'file:///my/path',
                'file',
                '/my/path',
            ],
            'phar path' => [
                'phar:///my/path',
                'phar',
                '/my/path',
            ],
            'phar windows path' => [
                'phar://c:/my/path',
                'phar',
                '/c:/my/path',
            ],
            'windows path with special characters' => [
                'c:/my path/c#/50%25/тест',
                'file',
                '/c:/my%20path/c%23/50%2525/%D1%82%D0%B5%D1%81%D1%82',
            ],
            'windows path with scheme and a space' => [
                'file:///c:/my path',
                'file',
                '/c:/my%20path',
            ],
            'windows path with scheme that is already encoded' => [
                'file:///c:/my%20path',
                'file',
                '/c:/my%20path',
            ],
            'absolute path with special characters' => [
                '/my path/c#/50%25/тест',
                null,
                '/my%20path/c%23/50%2525/%D1%82%D0%B5%D1%81%D1%82',
            ],
            'relative path with special characters' => [
                '../my path/c#',
                null,
                '../my%20path/c%23',
            ],
            'absolute path with scheme and a space' => [
                'file:///my path',
                'file',
                '/my%20path',
            ],
            'absolute path with scheme that is already encoded' => [
                'file:///my%20path',
                'file',
                '/my%20path',
            ],
            'phar path with special characters' => [
                'phar:///my path/50%25/phpDocumentor.phar',
                'phar',
                '/my%20path/50%2525/phpDocumentor.phar',
            ],
            'phar windows path with special characters' => [
                'phar://c:/my path/50%25/phpDocumentor.phar',
                'phar',
                '/c:/my%20path/50%2525/phpDocumentor.phar',
            ],
        ];
    }

    public function testInvalidUriThrowsInvalidArgumentException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        UriFactory::createUri('http:/aaads/@asa:aaa');
    }
}
