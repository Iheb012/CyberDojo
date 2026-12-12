<?php

namespace App\Tests\Form;

use App\Form\LabType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LabTypeTest extends TestCase
{
    public function testValidScenarioHasNoError(): void
    {
        $json = json_encode([
            'files' => ['/home/student/a.txt' => 'flag {{FLAG}}'],
            'commands' => [['match' => '^nmap\b', 'output' => 'open']],
        ]);

        self::assertSame([], LabType::scenarioErrors($json));
    }

    #[DataProvider('brokenScenarios')]
    public function testBrokenScenariosAreRejected(?string $json, string $expectedFragment): void
    {
        $errors = LabType::scenarioErrors($json);

        self::assertNotSame([], $errors);
        self::assertStringContainsString($expectedFragment, implode(' | ', $errors));
    }

    /** @return iterable<string, array{0: ?string, 1: string}> */
    public static function brokenScenarios(): iterable
    {
        yield 'empty' => [null, 'scénario JSON'];
        yield 'not json' => ['{oops', 'JSON invalide'];
        yield 'list instead of object' => ['[1,2]', 'objet JSON'];
        yield 'relative path' => ['{"files":{"a.txt":"x {{FLAG}}"}}', 'chemin absolu'];
        yield 'bad regex' => ['{"files":{"/a":"{{FLAG}}"},"commands":[{"match":"(","output":"x"}]}', 'expression régulière'];
        yield 'missing match' => ['{"files":{"/a":"{{FLAG}}"},"commands":[{"output":"x"}]}', '« match »'];
        yield 'no flag placeholder' => ['{"files":{"/a":"nothing here"}}', '{{FLAG}}'];
    }

    #[DataProvider('composePaths')]
    public function testComposePathPattern(string $path, bool $allowed): void
    {
        self::assertSame($allowed, 1 === preg_match(LabType::COMPOSE_PATTERN, $path));
    }

    /** @return iterable<string, array{0: string, 1: bool}> */
    public static function composePaths(): iterable
    {
        yield 'example' => ['web-hidden-files/docker-compose.yml', true];
        yield 'yaml extension' => ['lab_1/compose.yaml', true];
        yield 'traversal' => ['../../.env', false];
        yield 'traversal in folder' => ['a/../b/docker-compose.yml', false];
        yield 'absolute' => ['/etc/passwd.yml', false];
        yield 'no folder' => ['docker-compose.yml', false];
        yield 'wrong extension' => ['web/shell.php', false];
        yield 'scheme' => ['http://evil.test/x.yml', false];
    }
}
