# Upgrade Guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5**. Until you move, stay on `^1.2`: 1.2.0 runs on PHP 8.2 to 8.6 without a
deprecation and keeps receiving fixes on the `1.2` branch.

### Requirements

- `"php": ">=8.5"`; the test suite moves to PHPUnit 13.

### Strict types

Every file declares `strict_types=1`. Your own calls are not affected (strict mode follows the file
that makes the call), and a config value that is an int or a float keeps being taken as its string.

### Changed

- **`static` return types.** The fluent methods of `Policy` and `CspBuilder` return `static`, and
  `create()`, `fromArray()` and `fromYaml()` build `static`: a subclass keeps its type in a chain.
  A subclass that overrides one of them must change its return type.
- **`Policy::$directives`** becomes private. jdz/htaccessMaker's `Csp` (deprecated there) is the only
  known subclass; it goes in htaccessMaker's own major.

### Planned, settled with the release

- `Integration` renamed `IntegrationInterface`, as in the other jdz packages, and a typed options
  shape for `apply()`.
- `recaptcha()` narrowed to the paths Google lists (`https://www.google.com/recaptcha/`,
  `https://www.gstatic.com/recaptcha/`) instead of the whole hosts.
