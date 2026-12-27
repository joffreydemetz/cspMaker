# Upgrade Guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5** and runs on 8.6. On PHP 8.2 to 8.4, stay on `^1.2`: that line still gets
fixes, on the `1.2` branch.

For the same configuration the header is the same, except with the `recaptcha` recipe (below).

### Renamed

| 1.x | 2.0.0 |
|---|---|
| `JDZ\CspMaker\Integration\Integration` | `JDZ\CspMaker\Integration\IntegrationInterface` |

The two methods, `name()` and `apply()`, are the same: only your own recipes have a line to change.

### Changed

- **`recaptcha()`** allows `https://www.google.com/recaptcha/` and `https://www.gstatic.com/recaptcha/`
  (`script-src`), and `https://www.google.com/recaptcha/` (`frame-src`), as in Google's reCAPTCHA FAQ,
  instead of the whole hosts. If a page loads something else from those hosts, add it:
  `->allowHost('https://www.gstatic.com', ['script-src'])`.
- **`static` return types.** The fluent methods of `Policy` and `CspBuilder` return `static`. A
  subclass that overrides one of them must declare `static` too: `self` is a fatal error.
- **`create()`, `fromArray()` and `fromYaml()`** build the class they are called on. A subclass of
  `CspBuilder` with its own constructor must take the same arguments.
- **`Policy::$directives`** is private: a subclass reads with `get()`, `has()` and `toArray()`, and writes
  with `add()`, `set()` and `remove()`.
- **`matomo`** throws `CspMakerException` when the host is not a string.

### Also in 2.0.0

- `strict_types=1` in every file. Your own calls are not affected (strict mode follows the file that
  makes the call), and a config value that is an int or a float is still taken as its string.
- PHPUnit 13 for the package's own tests.

`jdz/htaccessmaker` 1.x requires `^1.2`: its `Csp` class extends `Policy`, so it follows with its own major.
