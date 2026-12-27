# Changelog

All notable changes to `jdz/cspmaker`. Versions follow [semantic versioning](https://semver.org/).

## 2.0.0 (2026-12-27)

PHP >= 8.5, tested on 8.5 and 8.6. The 1.2 line stays open for fixes on PHP 8.2 to 8.4. How to move: [UPGRADE.md](UPGRADE.md).

- **Changed output — `recaptcha()`** allows the paths Google lists, `https://www.google.com/recaptcha/` and `https://www.gstatic.com/recaptcha/`, instead of the whole hosts.
- **Renamed**: the interface of the recipes is `Integration\IntegrationInterface` (it was `Integration\Integration`).
- `Policy` and `CspBuilder`: the fluent methods return `static`, and `create()`, `fromArray()` and `fromYaml()` build the class they are called on, so a subclass keeps its type in a chain.
- `Policy::$directives` is private.
- **Fixed**: `matomo` with a host that is not a string (`matomo: { host: [a, b] }`) throws `CspMakerException`; it emitted a warning and allowed a host named `Array`.
- `declare(strict_types=1)` in every file; array shapes documented.
- Development: PHPUnit 13, PER-CS formatting.

## 1.2.0 (2026-12-20)

PHP 8.2 to 8.6 compatibility; still `php >=8.2`. Read [UPGRADE.md](UPGRADE.md) for what 2.0.0 changes.

- **Changed output — `googleAnalytics()`** follows Google's list for Analytics without Ads features: `img-src` and `connect-src` allow `https://*.google-analytics.com`, `connect-src` also `https://*.google.com`. GA4 sends its hits to regional hosts (`region1.google-analytics.com`, `*.analytics.google.com`) that the recipe blocked. The recipe only gains hosts: the ones it named before are covered by the wildcards.
- **Changed output — `recaptcha()`** adds what Google's reCAPTCHA FAQ lists and the recipe lacked: `connect-src https://www.google.com/recaptcha/` and `frame-src https://recaptcha.google.com/recaptcha/`.
- **Changed output — `default-src` seeding** no longer copies `'unsafe-inline'`, `'unsafe-eval'` or `'strict-dynamic'` into a fetch directive created on the fly: they loosen only the directive they are written in.
- **Fixed**: a form feed around a source or a directive name is whitespace on every PHP version (PHP 8.6's `trim()` strips it, 8.2–8.5 refused it as a control character). Inside a token it is still refused.
- **Fixed**: `fromYaml()` with a path holding a NUL byte throws `CspMakerException` ("not found") on every version; PHP 8.6 threw a `ValueError`.
- **Fixed**: a nested list in a config (`script-src: [[self]]`) throws `CspMakerException`; it emitted a warning and added a host named `Array`.
- An int or a float in a config (`report-to: 1`) is taken as its string, explicitly.
- `lint()` warns on `prefetch-src` (removed from the specification), `block-all-mixed-content` (deprecated) and `report-uri` without `report-to`.
- Docblocks on every public method; README: the whole builder and `Policy` API, the config shapes; `Policy` documented as mutable (it said "immutable-ish").
- Development: `symfony/yaml ^7.4.23` (CVE-2026-123792), tests under `JDZ\CspMaker\Tests\`, tests fail on any PHP deprecation; run on PHP 8.2 to 8.6.

## 1.1.2 (2026-10-11)

- A fetch directive created on the fly starts from `default-src`'s sources (it started empty: an integration or `allowInline()` blocked the site's own scripts).
- `report-to` keeps one group, the last given (several were emitted).
- `lint()` warns on a fetch directive without `'self'` while `default-src` has it, on `'unsafe-inline'` next to a nonce or hash, and on an empty `report-to`.

## 1.1.1 (2026-10-10)

- `sandbox` and `trusted-types` keep their empty strictest form; `;` and `,` are refused in sources; an integration set to `false` is skipped (map shape accepted); `add()` turns a standalone directive on; quoted keywords are lowercased.

## 1.1.0 (2026-09-09)

- Documentation wording.

## 1.0.0 (2026-07-09)

- First release: fluent builder, array / YAML config, integration recipes, directive validation, token normalization.
