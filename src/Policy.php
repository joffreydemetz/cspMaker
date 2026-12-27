<?php

/**
 * (c) Joffrey Demetz <joffrey.demetz@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace JDZ\CspMaker;

use JDZ\CspMaker\Exception\CspMakerException;

/**
 * A normalized Content Security Policy. It is mutable: every mutator changes the
 * instance and returns it, and {@see CspBuilder::policy()} hands out the live object
 * (a policy given to two builders is shared; clone it to fork).
 *
 * Holds directives keyed by their canonical name, each carrying a deduped,
 * normalized token list. Rendering applies a stable order and collapses a
 * `'none'` source list to just `'none'`. Every mutation validates the
 * directive name through {@see Directives}, so a misspelled category throws
 * rather than silently landing in a bucket nobody reads.
 *
 * @author  Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class Policy
{
    /** Keywords a fetch directive created on the fly does not copy from default-src. */
    private const NOT_SEEDED = ["'unsafe-inline'", "'unsafe-eval'", "'strict-dynamic'"];

    /**
     * canonical directive => list of tokens (normalized for source lists, raw for value directives)
     *
     * @var array<string,list<string>>
     */
    private array $directives = [];

    /**
     * @param array<mixed> $policy  directive => source(s), see {@see merge()}
     */
    public function __construct(array $policy = [])
    {
        $this->merge($policy);
    }

    /** The header value ({@see build()}). */
    public function __toString(): string
    {
        return $this->build();
    }

    /**
     * Add source(s) to a directive, keeping existing ones.
     *
     * @param string|array<mixed>|bool|null $sources  null (none given) adds nothing, but turns a
     *                                         standalone directive on; false turns it off
     */
    public function add(string $directive, string|array|bool|null $sources = null): static
    {
        return $this->put($directive, $sources, false);
    }

    /**
     * Replace a directive's source(s) outright.
     *
     * @param string|array<mixed>|bool|null $sources
     */
    public function set(string $directive, string|array|bool|null $sources = null): static
    {
        return $this->put($directive, $sources, true);
    }

    /**
     * Remove a whole directive, or just the given source(s) from it.
     *
     * @param string|array<mixed>|null $sources  null removes the directive entirely
     */
    public function remove(string $directive, string|array|null $sources = null): static
    {
        $canonical = Directives::canonical($directive);

        if (null === $sources) {
            unset($this->directives[$canonical]);
            return $this;
        }

        if (!isset($this->directives[$canonical])) {
            return $this;
        }

        $drop = $this->tokenize($canonical, $sources);
        $this->directives[$canonical] = array_values(array_diff($this->directives[$canonical], $drop));

        if ([] === $this->directives[$canonical] && Directives::isSourceList($canonical)) {
            unset($this->directives[$canonical]);
        }

        return $this;
    }

    /**
     * Merge a directive => source(s) map.
     *
     * An int or a float (a YAML `report-to: 1`) is taken as its string; for a standalone
     * directive any such value turns it on, only `false` (or an empty value) turns it off.
     *
     * @param array<mixed> $policy  directive => string, int, float, bool, null or list of strings
     */
    public function merge(array $policy): static
    {
        foreach ($policy as $directive => $sources) {
            if (is_int($sources) || is_float($sources)) {
                $sources = (string) $sources;
            }
            $this->add((string) $directive, $sources);
        }
        return $this;
    }

    /** Is the directive set (after alias resolution)? */
    public function has(string $directive): bool
    {
        return isset($this->directives[Directives::canonical($directive)]);
    }

    /**
     * Normalized tokens for a directive after `'none'` collapse (empty if unset).
     *
     * @return list<string>
     */
    public function get(string $directive): array
    {
        $canonical = Directives::canonical($directive);
        return $this->collapse($this->directives[$canonical] ?? []);
    }

    /**
     * Is this directive effectively constrained — either set explicitly, or a
     * fetch directive backed by `default-src`?
     */
    public function covers(string $directive): bool
    {
        $canonical = Directives::canonical($directive);

        if (isset($this->directives[$canonical])) {
            return true;
        }

        return Directives::isFetch($canonical) && isset($this->directives['default-src']);
    }

    /** @return array<string,list<string>> canonical directive => tokens, in render order */
    public function toArray(): array
    {
        $out = [];
        foreach ($this->orderedDirectives() as $canonical) {
            $out[$canonical] = $this->collapse($this->directives[$canonical]);
        }
        return $out;
    }

    /** Build the CSP header value (no header name, no surrounding quotes). */
    public function build(): string
    {
        $parts = [];

        foreach ($this->orderedDirectives() as $canonical) {
            $tokens = $this->collapse($this->directives[$canonical]);

            // standalone, or a restrictive value directive in its strictest form
            if (Directives::isStandalone($canonical) || ([] === $tokens && Directives::allowsEmptyValue($canonical))) {
                $parts[] = $canonical . ';';
                continue;
            }

            // Any other source-list / value directive with nothing in it is meaningless.
            if ([] === $tokens) {
                continue;
            }

            $parts[] = $canonical . ' ' . implode(' ', $tokens) . ';';
        }

        return implode(' ', $parts);
    }

    /**
     * Non-fatal advisories about the policy.
     *
     * @return string[]
     */
    public function lint(): array
    {
        $warnings = [];

        if (!isset($this->directives['default-src'])) {
            $warnings[] = 'No default-src set — fetch directives you did not list are unrestricted.';
        }

        // a fetch directive set without 'self' while default-src has it: the fallback is
        // gone for it, the site's own resources are blocked
        if (isset($this->directives['default-src']) && in_array("'self'", $this->directives['default-src'], true)) {
            foreach ($this->directives as $canonical => $tokens) {
                $collapsed = $this->collapse($tokens);
                if ('default-src' !== $canonical && Directives::isFetch($canonical) && [] !== $collapsed && ["'none'"] !== $collapsed && !in_array("'self'", $collapsed, true)) {
                    $warnings[] = sprintf("%s does not include 'self' while default-src does — the site's own resources are blocked for it.", $canonical);
                }
            }
        }

        foreach (['script-src', 'style-src'] as $d) {
            if (isset($this->directives[$d]) && in_array("'unsafe-inline'", $this->directives[$d], true)) {
                $warnings[] = sprintf("%s allows 'unsafe-inline' — weakens XSS protection.", $d);
            }
        }

        foreach ($this->directives as $canonical => $tokens) {
            if (Directives::isSourceList($canonical) && in_array("'unsafe-inline'", $tokens, true) && $this->hasNonceOrHash($tokens)) {
                $warnings[] = sprintf("%s has 'unsafe-inline' next to a nonce or hash — browsers that support them ignore 'unsafe-inline'.", $canonical);
            }
        }

        if (!$this->covers('object-src')) {
            $warnings[] = "object-src is not constrained — consider object-src 'none'.";
        }

        if (isset($this->directives['prefetch-src'])) {
            $warnings[] = 'prefetch-src was removed from the CSP specification — browsers ignore it.';
        }

        if (isset($this->directives['block-all-mixed-content'])) {
            $warnings[] = 'block-all-mixed-content is deprecated — upgrade-insecure-requests covers it.';
        }

        if (isset($this->directives['report-uri']) && !isset($this->directives['report-to'])) {
            $warnings[] = 'report-uri is deprecated — add report-to next to it (keep report-uri for the browsers without report-to).';
        }

        foreach ($this->directives as $canonical => $tokens) {
            // a source list, or a value directive that is neither standalone nor allowed empty
            $droppable = Directives::isSourceList($canonical)
                || (!Directives::isStandalone($canonical) && !Directives::allowsEmptyValue($canonical));
            if ($droppable && [] === $this->collapse($tokens)) {
                $warnings[] = sprintf('%s is present but empty — it will be dropped from output.', $canonical);
            }
        }

        return $warnings;
    }

    /** @param list<string> $tokens */
    private function hasNonceOrHash(array $tokens): bool
    {
        foreach ($tokens as $token) {
            if (5 === Source::rank($token)) {
                return true;
            }
        }

        return false;
    }

    /** @param string|array<mixed>|bool|null $sources */
    private function put(string $directive, string|array|bool|null $sources, bool $overwrite): static
    {
        $canonical = Directives::canonical($directive);

        if (Directives::isStandalone($canonical)) {
            // presence is the whole meaning; null (none given) turns it on, a falsey value removes it
            if (false === $sources || [] === $sources || '' === $sources) {
                unset($this->directives[$canonical]);
            } else {
                $this->directives[$canonical] = [];
            }
            return $this;
        }

        // `sandbox` / `trusted-types` with no value are their strictest form, so
        // `false` must switch them off rather than leave them bare
        if (false === $sources && Directives::allowsEmptyValue($canonical)) {
            unset($this->directives[$canonical]);
            return $this;
        }

        $tokens = $this->tokenize($canonical, $sources);

        // report-to names one reporting group (several were emitted, which browsers refuse): the last one given
        if ('report-to' === $canonical) {
            $tokens = array_slice($tokens, -1);
            $overwrite = true;
        }

        if ($overwrite || !isset($this->directives[$canonical])) {
            // a fetch directive created on the fly stops the default-src fallback for its
            // resources: it starts from default-src's sources (it started empty, so an
            // integration or allowInline() blocked the site's own scripts)
            // (not when nothing is added, nor when 'none' is: an explicit 'none' locks the directive down)
            // The seed never carries 'unsafe-inline', 'unsafe-eval' or 'strict-dynamic': those
            // loosen the directive they are written in, and only where they were written.
            $seed = !$overwrite && 'default-src' !== $canonical && Directives::isFetch($canonical)
                && [] !== $tokens && !in_array("'none'", $tokens, true);
            $this->directives[$canonical] = $seed
                ? array_values(array_diff($this->directives['default-src'] ?? [], self::NOT_SEEDED))
                : [];
        }

        foreach ($tokens as $token) {
            if ('' !== $token && !in_array($token, $this->directives[$canonical], true)) {
                $this->directives[$canonical][] = $token;
            }
        }

        return $this;
    }

    /**
     * Split + normalize sources for a directive. Source-list directives get the
     * full token normalization; value directives (report-uri, sandbox, …) keep
     * their raw tokens.
     *
     * @param string|array<mixed>|bool|null $sources
     * @return list<string>
     */
    private function tokenize(string $canonical, string|array|bool|null $sources): array
    {
        if (null === $sources || is_bool($sources)) {
            return [];
        }

        $raw = [];
        foreach ((array) $sources as $chunk) {
            if (is_array($chunk) || is_object($chunk)) {
                throw new CspMakerException(sprintf(
                    'Invalid sources for "%s": a string or a list of strings is expected, a nested %s was given.',
                    $canonical,
                    get_debug_type($chunk),
                ));
            }

            foreach (preg_split('/\s+/', trim((string) $chunk)) ?: [] as $piece) {
                if ('' !== $piece) {
                    // value directives skip normalize(), so guard every token here
                    Source::assertSafe($piece);
                    $raw[] = $piece;
                }
            }
        }

        if (!Directives::isSourceList($canonical)) {
            return array_values(array_unique($raw));
        }

        $tokens = [];
        foreach ($raw as $piece) {
            $tokens[] = Source::normalize($piece);
        }

        return array_values(array_unique($tokens));
    }

    /**
     * Normalize `'none'`: it is only meaningful as the sole source. Alongside
     * real sources it is a spec no-op, so drop it — never let a bare `'none'`
     * silently swallow a host someone added.
     *
     * @param  list<string> $tokens
     * @return list<string>
     */
    private function collapse(array $tokens): array
    {
        $others = array_values(array_filter($tokens, fn(string $t): bool => "'none'" !== $t));

        if ([] === $others) {
            return in_array("'none'", $tokens, true) ? ["'none'"] : [];
        }

        $tokens = $others;

        usort($tokens, function (string $a, string $b): int {
            $ra = Source::rank($a);
            $rb = Source::rank($b);
            return $ra === $rb ? strcmp($a, $b) : $ra <=> $rb;
        });

        return $tokens;
    }

    /** @return string[] canonical directive names present, in render order */
    private function orderedDirectives(): array
    {
        $names = array_keys($this->directives);
        usort($names, fn(string $a, string $b): int => Directives::order($a) <=> Directives::order($b));
        return $names;
    }
}
