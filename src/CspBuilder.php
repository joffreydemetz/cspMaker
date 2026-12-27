<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\CspMaker;

use JDZ\CspMaker\Integration\IntegrationInterface;
use JDZ\CspMaker\Integration\Registry;
use JDZ\CspMaker\Exception\CspMakerException;

/**
 * Fluent builder for a {@see Policy}.
 *
 * Three ways in, one way out:
 *   - chain the per-directive methods (->scriptSrc('self','unsafe-inline')),
 *   - hand it a config array or YAML file (::fromArray / ::fromYaml),
 *   - apply named integration recipes (->matomo($host), ->googleFonts()),
 * then ->build() (or a cast to string) for the header value.
 *
 * A subclass keeps its type in a chain and is what create(), fromArray() and fromYaml()
 * build, so its constructor takes the same arguments.
 *
 * @phpstan-consistent-constructor
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class CspBuilder
{
    private Policy $policy;
    private Registry $registry;

    /**
     * @param  Policy|null    $policy    The policy to write into (a new one by default)
     * @param  Registry|null  $registry  The integration recipes (the built-in ones by default)
     */
    public function __construct(?Policy $policy = null, ?Registry $registry = null)
    {
        $this->policy = $policy ?? new Policy();
        $this->registry = $registry ?? new Registry();
    }

    /**
     * A builder on a new, empty policy.
     *
     * @param  Registry|null  $registry  The integration recipes (the built-in ones by default)
     */
    public static function create(?Registry $registry = null): static
    {
        return new static(null, $registry);
    }

    /**
     * From a config array. Accepts either a flat directive map
     * (['script-src' => "'self'", …]) or a structured
     * (['policy' => […], 'integrations' => […]]) shape.
     *
     * @param array<mixed> $config
     */
    public static function fromArray(array $config, ?Registry $registry = null): static
    {
        $builder = new static(null, $registry);

        if (isset($config['policy']) || isset($config['integrations'])) {
            $builder->merge((array) ($config['policy'] ?? []));
            $builder->applyIntegrationsConfig((array) ($config['integrations'] ?? []));
            return $builder;
        }

        return $builder->merge($config);
    }

    /**
     * From a YAML config file (structured or flat, same as {@see fromArray}).
     *
     * @throws CspMakerException when the file is missing (or the path holds a NUL byte)
     *                           or symfony/yaml is absent.
     */
    public static function fromYaml(string $path, ?Registry $registry = null): static
    {
        // is_file() throws a ValueError on a NUL byte from PHP 8.6
        if (str_contains($path, "\0") || !is_file($path)) {
            throw new CspMakerException(sprintf('CSP config file not found: %s', addcslashes($path, "\0..\37\177")));
        }

        if (!class_exists(\Symfony\Component\Yaml\Yaml::class)) {
            throw new CspMakerException('CspBuilder::fromYaml() needs symfony/yaml — run "composer require symfony/yaml".');
        }

        return static::fromArray((array) \Symfony\Component\Yaml\Yaml::parseFile($path), $registry);
    }

    // -- generic -----------------------------------------------------------

    /**
     * Add source(s) to a directive, keeping the existing ones ({@see Policy::add()}).
     *
     * @param  string|array<mixed>|bool|null  $sources  See Policy::add()
     * @throws CspMakerException  on an unknown directive or an unsafe token
     */
    public function add(string $directive, string|array|bool|null $sources = null): static
    {
        $this->policy->add($directive, $sources);
        return $this;
    }

    /**
     * Replace a directive's source(s) ({@see Policy::set()}).
     *
     * @param  string|array<mixed>|bool|null  $sources
     * @throws CspMakerException  on an unknown directive or an unsafe token
     */
    public function set(string $directive, string|array|bool|null $sources = null): static
    {
        $this->policy->set($directive, $sources);
        return $this;
    }

    /**
     * Remove a whole directive, or only the given source(s) ({@see Policy::remove()}).
     *
     * @param  string|array<mixed>|null  $sources  null removes the directive
     */
    public function remove(string $directive, string|array|null $sources = null): static
    {
        $this->policy->remove($directive, $sources);
        return $this;
    }

    /**
     * Merge a directive => source(s) map ({@see Policy::merge()}: an int or a float is taken as its string).
     *
     * @param array<mixed> $policy
     */
    public function merge(array $policy): static
    {
        $this->policy->merge($policy);
        return $this;
    }

    // -- per-directive sugar ----------------------------------------------

    /** Add sources to default-src. */
    public function defaultSrc(string ...$s): static
    {
        return $this->add('default-src', $s);
    }
    /** Add sources to script-src. */
    public function scriptSrc(string ...$s): static
    {
        return $this->add('script-src', $s);
    }
    /** Add sources to style-src. */
    public function styleSrc(string ...$s): static
    {
        return $this->add('style-src', $s);
    }
    /** Add sources to img-src. */
    public function imgSrc(string ...$s): static
    {
        return $this->add('img-src', $s);
    }
    /** Add sources to font-src. */
    public function fontSrc(string ...$s): static
    {
        return $this->add('font-src', $s);
    }
    /** Add sources to connect-src. */
    public function connectSrc(string ...$s): static
    {
        return $this->add('connect-src', $s);
    }
    /** Add sources to frame-src. */
    public function frameSrc(string ...$s): static
    {
        return $this->add('frame-src', $s);
    }
    /** Add sources to child-src. */
    public function childSrc(string ...$s): static
    {
        return $this->add('child-src', $s);
    }
    /** Add sources to media-src. */
    public function mediaSrc(string ...$s): static
    {
        return $this->add('media-src', $s);
    }
    /** Add sources to object-src. */
    public function objectSrc(string ...$s): static
    {
        return $this->add('object-src', $s);
    }
    /** Add sources to manifest-src. */
    public function manifestSrc(string ...$s): static
    {
        return $this->add('manifest-src', $s);
    }
    /** Add sources to worker-src. */
    public function workerSrc(string ...$s): static
    {
        return $this->add('worker-src', $s);
    }
    /** Add sources to base-uri. */
    public function baseUri(string ...$s): static
    {
        return $this->add('base-uri', $s);
    }
    /** Add sources to form-action. */
    public function formAction(string ...$s): static
    {
        return $this->add('form-action', $s);
    }
    /** Add sources to frame-ancestors. */
    public function frameAncestors(string ...$s): static
    {
        return $this->add('frame-ancestors', $s);
    }
    /** Add a report-uri endpoint (deprecated in CSP Level 3: add report-to next to it). */
    public function reportUri(string $uri): static
    {
        return $this->add('report-uri', $uri);
    }
    /** Set the report-to group: one group only, the last one given wins. */
    public function reportTo(string $group): static
    {
        return $this->add('report-to', $group);
    }

    /**
     * Turn upgrade-insecure-requests on (or off with false).
     */
    public function upgradeInsecureRequests(bool $on = true): static
    {
        return $this->add('upgrade-insecure-requests', $on);
    }

    // -- convenience -------------------------------------------------------

    /** Add 'unsafe-inline' to the given directives (default: script + style). */
    public function allowInline(string ...$directives): static
    {
        foreach ($directives ?: ['script-src', 'style-src'] as $d) {
            $this->add($d, "'unsafe-inline'");
        }
        return $this;
    }

    /** Add 'unsafe-eval' to the given directives (default: script). */
    public function allowEval(string ...$directives): static
    {
        foreach ($directives ?: ['script-src'] as $d) {
            $this->add($d, "'unsafe-eval'");
        }
        return $this;
    }

    /**
     * Whitelist one host across several directives at once — the primitive that
     * stops you adding a third party to script-src and forgetting connect-src.
     *
     * @param string[] $directives
     */
    public function allowHost(string $host, array $directives): static
    {
        foreach ($directives as $d) {
            $this->add($d, $host);
        }
        return $this;
    }

    /**
     * A sane locked-down baseline: default-src 'self', object-src 'none',
     * base-uri 'self', frame-ancestors 'self'.
     */
    public function lockedDownDefaults(): static
    {
        return $this
            ->defaultSrc("'self'")
            ->objectSrc("'none'")
            ->baseUri("'self'")
            ->frameAncestors("'self'");
    }

    // -- integrations ------------------------------------------------------

    /**
     * Apply a registered integration recipe by name.
     *
     * @param array<int|string,mixed> $options
     */
    public function with(string $name, array $options = []): static
    {
        $this->registry->get($name)->apply($this->policy, $options);
        return $this;
    }

    /**
     * Add (or replace, by name) an integration recipe in this builder's registry.
     */
    public function registerIntegration(IntegrationInterface $integration): static
    {
        $this->registry->register($integration);
        return $this;
    }

    /**
     * Apply integrations in config form — a list of "name" or ["name" => options],
     * or a map name => options (null/true = defaults, false = skip).
     *
     * @param array<int|string,mixed> $list
     */
    public function integrations(array $list): static
    {
        $this->applyIntegrationsConfig($list);
        return $this;
    }

    /** Allow a Matomo instance (script, image, connect and frame sources). */
    public function matomo(string $host): static
    {
        return $this->with('matomo', ['host' => $host]);
    }
    /** Allow Google Fonts (style-src, font-src). */
    public function googleFonts(): static
    {
        return $this->with('googleFonts');
    }
    /** Allow Google Analytics 4 without Ads features (Google's host list). */
    public function googleAnalytics(): static
    {
        return $this->with('googleAnalytics');
    }
    /** Allow Google Tag Manager (script-src, img-src, connect-src). */
    public function googleTagManager(): static
    {
        return $this->with('googleTagManager');
    }
    /** Allow YouTube embeds (frame-src, img-src). */
    public function youtube(): static
    {
        return $this->with('youtube');
    }
    /** Allow reCAPTCHA (script-src, frame-src, connect-src). */
    public function recaptcha(): static
    {
        return $this->with('recaptcha');
    }
    /** Allow Stripe.js and its frames (script-src, frame-src, connect-src). */
    public function stripe(): static
    {
        return $this->with('stripe');
    }

    // -- output ------------------------------------------------------------

    /**
     * The live policy (not a copy): changes made to it show in build().
     */
    public function policy(): Policy
    {
        return $this->policy;
    }

    /**
     * The Content-Security-Policy header value (no header name).
     */
    public function build(): string
    {
        return $this->policy->build();
    }

    /**
     * The header value ({@see build()}).
     */
    public function __toString(): string
    {
        return $this->policy->build();
    }

    /** @return string[] */
    public function lint(): array
    {
        return $this->policy->lint();
    }

    /**
     * Two shapes, freely mixed: list entries ("name" or ["name" => options]) and
     * map entries (name => options).
     *
     * @param array<int|string,mixed> $integrations
     */
    private function applyIntegrationsConfig(array $integrations): void
    {
        foreach ($integrations as $key => $entry) {
            if (is_string($key)) {
                $this->applyIntegrationEntry($key, $entry);
                continue;
            }

            if (is_string($entry)) {
                $this->with($entry);
                continue;
            }

            if (is_array($entry)) {
                foreach ($entry as $name => $opts) {
                    $this->applyIntegrationEntry((string) $name, $opts);
                }
            }
        }
    }

    /**
     * One name => options pair: null/true = the recipe's defaults, false = skip
     * it, an array = its options, any other value = its first positional option.
     */
    private function applyIntegrationEntry(string $name, mixed $opts): void
    {
        if (false === $opts) {
            return;
        }

        $options = is_array($opts)
            ? $opts
            : (null === $opts || true === $opts ? [] : [$opts]);
        $this->with($name, $options);
    }
}
