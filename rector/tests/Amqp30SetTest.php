<?php

declare(strict_types=1);

namespace PhpAmqp\Rector\Tests;

use Iterator;
use PhpAmqp\Rector\Set\AmqpSetList;
use PHPUnit\Framework\Attributes\DataProvider;
use Rector\Testing\PHPUnit\AbstractRectorTestCase;

final class Amqp30SetTest extends AbstractRectorTestCase
{
    #[DataProvider('provideData')]
    public function test(string $filePath): void
    {
        $this->doTestFile($filePath);
    }

    public static function provideData(): Iterator
    {
        return self::yieldFilesFromDirectory(__DIR__ . '/Fixture');
    }

    public function provideConfigFilePath(): string
    {
        return AmqpSetList::AMQP_30;
    }
}
