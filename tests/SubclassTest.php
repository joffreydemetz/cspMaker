<?php

declare(strict_types=1);

namespace JDZ\CspMaker\Tests;

use JDZ\CspMaker\CspBuilder;
use JDZ\CspMaker\Policy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A subclass keeps its type through the factories and through every fluent method.
 */
final class SubclassTest extends TestCase
{
    public function testTheFactoriesBuildTheSubclass(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'csp');
        file_put_contents($file, "default-src: self\n");

        try {
            $this->assertInstanceOf(SiteCspBuilder::class, SiteCspBuilder::create());
            $this->assertInstanceOf(SiteCspBuilder::class, SiteCspBuilder::fromArray(['default-src' => 'self']));
            $this->assertInstanceOf(SiteCspBuilder::class, SiteCspBuilder::fromArray(['policy' => ['default-src' => 'self']]));
            $this->assertInstanceOf(SiteCspBuilder::class, SiteCspBuilder::fromYaml($file));
        } finally {
            unlink($file);
        }
    }

    public function testAChainEndsOnTheSubclassMethod(): void
    {
        $builder = SiteCspBuilder::create()->defaultSrc('self')->googleFonts()->siteDefaults();

        $this->assertSame(
            "default-src 'self'; font-src 'self' https://fonts.gstatic.com; style-src 'self' https://fonts.googleapis.com; base-uri 'self';",
            $builder->build(),
        );
    }

    /**
     * @return iterable<string,array{class-string,string}>
     */
    public static function fluentMethodProvider(): iterable
    {
        foreach ([CspBuilder::class, Policy::class] as $class) {
            foreach ((new \ReflectionClass($class))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                if (in_array((string) $method->getReturnType(), ['self', 'static', $class], true)) {
                    yield $class . '::' . $method->getName() => [$class, $method->getName()];
                }
            }
        }
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('fluentMethodProvider')]
    public function testAFluentMethodDeclaresStatic(string $class, string $method): void
    {
        $this->assertSame('static', (string) (new \ReflectionMethod($class, $method))->getReturnType());
    }

    public function testThePolicyDirectivesArePrivate(): void
    {
        $this->assertTrue((new \ReflectionProperty(Policy::class, 'directives'))->isPrivate());
    }
}

final class SiteCspBuilder extends CspBuilder
{
    public function siteDefaults(): static
    {
        return $this->baseUri('self');
    }
}
