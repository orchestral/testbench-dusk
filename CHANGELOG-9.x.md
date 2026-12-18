# Changes for 9.x

This changelog references the relevant changes (bug and security fixes) done to `orchestra/testbench-dusk`.

## 9.22.0

Released: 2026-12-18

### Changes

* Update minimum support for Testbench v9.20.1+. ([v9.18.0...v9.20.1](https://github.com/orchestral/testbench/compare/v9.18.0...v9.20.1))
* Update minimum support for Testbench Core v9.25.2+. ([v9.23.0...v9.25.2](https://github.com/orchestral/testbench-core/compare/v9.23.0...v9.25.2))
* Serve static files before building the application in `server.php`.
* Stop PHP CLI server workers along with the Dusk server.
* Wait for PHP CLI server workers to release the port when stopping.
* Improves support for Pest.
* Refactor `Orchestra\Testbench\Dusk\DuskServer`.
* Use `waitUntilWebserverIsStopped()` from `RemoteWebServer`.

## 9.21.0

Released: 2026-09-24

### Changes

* Update minimum support for Testbench v9.18.0+. ([v9.17.0...v9.18.0](https://github.com/orchestral/testbench/compare/v9.17.0...v9.18.0))
* Update minimum support for Testbench Core v9.23.0+. ([v9.22.1...v9.23.0](https://github.com/orchestral/testbench-core/compare/v9.22.1...v9.23.0))
* Add `--pretend` option to `package:dusk-purge` command.

## 9.20.0

Released: 2026-08-05

### Changes

* Update minimum support for Testbench v9.17.0+. ([v9.16.0...v9.17.0](https://github.com/orchestral/testbench/compare/v9.16.0...v9.17.0))
* Update minimum support for Testbench Core v9.22.1+. ([v9.18.0...v9.22.1](https://github.com/orchestral/testbench-core/compare/v9.18.0...v9.22.1))
* Prevents `Orchestra\Testbench\Dusk\DuskServer` hang when `php -S` pipe fills.

## 9.19.0

Released: 2026-01-14

### Changes

* Update minimum support for Testbench v9.16.0+. ([v9.15.0...v9.16.0](https://github.com/orchestral/testbench/compare/v9.15.0...v9.16.0))
* Update minimum support for Testbench Core v9.18.0+. ([v9.16.0...v9.18.0](https://github.com/orchestral/testbench-core/compare/v9.16.0...v9.18.0))

## 9.18.0

Released: 2025-08-21

### Changes

* Update minimum support for Testbench v9.15.0+. ([v9.14.0...v9.15.0](https://github.com/orchestral/testbench/compare/v9.14.0...v9.15.0))
* Update minimum support for Testbench Core v9.16.0+. ([v9.14.0...v9.16.0](https://github.com/orchestral/testbench-core/compare/v9.14.0...v9.16.0))

## 9.17.0

Released: 2025-05-12

### Changes

* Update minimum support for Testbench v9.14.0+. ([v9.13.1...v9.14.0](https://github.com/orchestral/testbench/compare/v9.13.1...v9.14.0))
* Update minimum support for Testbench Core v9.14.0+. ([v9.13.3...v9.14.0](https://github.com/orchestral/testbench-core/compare/v9.13.3...v9.14.0))

## 9.16.1

Released: 2025-04-27

### Changes

* Update minimum support for Testbench v9.13.1+. ([v9.13.0...v9.13.1](https://github.com/orchestral/testbench/compare/v9.13.0...v9.13.1))
* Update minimum support for Testbench Core v9.13.3+. ([v9.13.0...v9.13.3](https://github.com/orchestral/testbench-core/compare/v9.13.0...v9.13.3))

## 9.16.0

Released: 2025-04-06

### Changes

* Update minimum support for Testbench v9.13.0+. ([v9.12.0...v9.13.0](https://github.com/orchestral/testbench/compare/v9.12.0...v9.13.0))
* Update minimum support for Testbench Core v9.13.0+. ([v9.12.0...v9.13.0](https://github.com/orchestral/testbench-core/compare/v9.12.0...v9.13.0))
* Add supports for PHPUnit 12.0 and 12.1.

### Deprecated

* Deprecate `tweakApplication()` method and use `beforeServingApplication()` method instead.
* Deprecate `removeApplicationTweaks()` method and use `afterServingApplication()` method instead.

## 9.15.0

Released: 2025-03-06

### Changes

* Update minimum support for Testbench v9.12.0+. ([v9.11.0...v9.12.0](https://github.com/orchestral/testbench/compare/v9.11.0...v9.12.0))
* Update minimum support for Testbench Core v9.12.0+. ([v9.11.1...v9.12.0](https://github.com/orchestral/testbench-core/compare/v9.11.1...v9.12.0))
* Improves vendor detection on the default skeleton.

## 9.14.0

Released: 2025-02-25

### Changes

* Update minimum support for Testbench Core v9.11.1+. ([v9.11.0...v9.11.1](https://github.com/orchestral/testbench-core/compare/v9.11.0...v9.11.1))
* Ensure `--disable-search-engine-choice-screen` and `--disable-smooth-scrolling` options applied by default.

## 9.13.0

Released: 2024-12-19

### Changes

* Update minimum support for Testbench v9.11.0+. ([v9.10.0...v9.11.0](https://github.com/orchestral/testbench/compare/v9.10.0...v9.11.0))
* Update minimum support for Testbench Core v9.11.0+. ([v9.10.0...v9.11.0](https://github.com/orchestral/testbench-core/compare/v9.10.0...v9.11.0))
* Use `orchestra/sidekick`.

## 9.12.1

Released: 2024-12-16

### Changes

* Supports `orchestra/dusk-updater` v3.

## 9.12.0

Released: 2025-02-15

### Changes

* Allow support for Testbench Core v9.10.0+.
* Update `config/database.php` configuration file.

## 9.11.2

Released: 2025-01-22

### Changes

* Update `config/filesystems.php` configuration file.
* Update `config/mail.php` configuration file.
* Update `config/session.php` configuration file.

## 9.11.1

Released: 2024-12-26

### Changes

* Allow support for Testbench Core v9.9.0+.

## 9.11.0

Released: 2024-12-16

### Added

* Override Laravel's `vendor:publish` command.

### Changes

* Update minimum support for Testbench v9.8.0+. ([v9.7.0...v9.8.0](https://github.com/orchestral/testbench/compare/v9.7.0...v9.8.0))
* Update minimum support for Testbench Core v9.8.0+. ([v9.7.0...v9.8.0](https://github.com/orchestral/testbench-core/compare/v9.7.0...v9.8.0))

## 9.10.0

Released: 2024-12-01

### Added

* Added `Orchestra\Testbench\Dusk\Bootstrap\LoadConfigurationWithWorkbench` class based on `Orchestra\Testbench\Bootstrap\LoadConfigurationWithWorkbench`.
* Added `artisan` file to the default skeleton.

### Changes

* Update minimum support for Testbench v9.7.0+. ([v9.6.1...v9.7.0](https://github.com/orchestral/testbench/compare/v9.6.1...v9.7.0))
* Update minimum support for Testbench Core v9.7.0+. ([v9.6.2...v9.7.0](https://github.com/orchestral/testbench-core/compare/v9.6.2...v9.7.0))
* Change `Orchestra\Testbench\Dusk\Bootstrap\LoadConfiguration` class to extends `Orchestra\Testbench\Bootstrap\LoadConfiguration`.
* Refactor `Orchestra\Testbench\Dusk\Console\Commander` based on Testbench Core.
* Add multiple environment variables to Laravel 10 skeleton's configuration files based on changes made for Laravel 11.

### Fixes

* Fixed `bootstrap/app.php` to correctly extends `Orchestra\Testbench\Dusk\Foundation\Application`.

## 9.9.1

Released: 2024-11-20

### Changes

* Update minimum support for Testbench v9.6.1+. ([v9.6.0...v9.6.1](https://github.com/orchestral/testbench/compare/v9.6.0...v9.6.1))
* Update minimum support for Testbench Core v9.6.2+. ([v9.6.0...v9.6.2](https://github.com/orchestral/testbench-core/compare/v9.6.0...v9.6.2))

## 9.9.0

Released: 2024-11-19

### Added

* Added support for `laravel/serializable-closure` v2.

### Changes

* Update minimum support for Testbench v9.6.0+. ([v9.5.0...v9.6.0](https://github.com/orchestral/testbench/compare/v9.5.0...v9.6.0))
* Update minimum support for Testbench Core v9.6.0+. ([v9.5.1...v9.6.0](https://github.com/orchestral/testbench-core/compare/v9.5.1...v9.6.0))

### Fixes

* Fixes default migrations for Laravel 11.

## 9.8.1

Released: 2024-10-26

### Changes

* Add optional support for `Illuminate\Support\php_binary` function.

## 9.8.0

Released: 2024-09-25

### Changes

* Update minimum support for Testbench v9.5.0+. ([v9.4.0...v9.5.0](https://github.com/orchestral/testbench/compare/v9.4.0...v9.5.0))
* Update minimum support for Testbench Core v9.5.1+. ([v9.4.0...v9.5.1](https://github.com/orchestral/testbench-core/compare/v9.4.0...v9.5.1))
* Update `Orchestra\Testbench\default_skeleton_path()` to accept `array`.

### Removed

* Removed `Orchestra\Testbench\Dusk\find_test_directory()` function.

## 9.7.1

Released: 2024-09-12

### Changes

* Add `concurrency.php` configuration based on Laravel Framework 11.23.

## 9.7.0

Released: 2024-08-26

### Added

* Added `Orchestra\Testbench\Dusk\TestCase::$chromeDriverPort` property with `9515` port as default.

### Changes

* Update minimum support for Testbench v9.4.0+. ([v9.3.0...v9.4.0](https://github.com/orchestral/testbench/compare/v9.3.0...v9.4.0))
* Update minimum support for Testbench Core v9.4.0+. ([v9.3.0...v9.4.0](https://github.com/orchestral/testbench-core/compare/v9.3.0...v9.4.0))
* Utilise `Orchestra\Testbench\join_paths()` function.
* Use `Laravel\SerializableClosure\SerializableClosure::unsigned()`.

## 9.6.0

Released: 2024-08-14

### Changes

* Update minimum support for Testbench v9.3.0+. ([v9.2.0...v9.3.0](https://github.com/orchestral/testbench/compare/v9.2.0...v9.3.0))
* Update minimum support for Testbench Core v9.3.0+. ([v9.2.1...v9.3.0](https://github.com/orchestral/testbench-core/compare/v9.2.1...v9.3.0))

## 9.5.0

Released: 2024-07-30

### Added

* Added `Orchestra\Testbench\Dusk\Options::fullscreen()` helper method.
* Added `--disable-search-engine-choice-screen` as default argument to ChromeOptions.

### Changes

* Bump minimum Dusk Updater versions to support ChromeDriver 127 and above.

## 9.4.0

Released: 2024-07-13

### Added

* Added `Orchestra\Testbench\Dusk\Options::using()` method to interacts with `Facebook\WebDriver\Chrome\ChromeOptions`.

### Changes

* Update minimum support for Testbench v9.2.0+. ([v9.1.2...v9.2.0](https://github.com/orchestral/testbench/compare/v9.1.2...v9.2.0))
* Update minimum support for Testbench Core v9.2.1+. ([v9.1.3...v9.2.1](https://github.com/orchestral/testbench-core/compare/v9.1.3...v9.2.1))

## 9.3.1

Released: 2024-06-28

### Changes

* Update minimum support for Testbench v9.1.2+. ([v9.1.1...v9.1.2](https://github.com/orchestral/testbench/compare/v9.1.1...v9.1.2))
* Update minimum support for Testbench Core v9.1.3+. ([v9.1.2...v9.1.3](https://github.com/orchestral/testbench-core/compare/v9.1.2...v9.1.3))
* Provide Process's `$commandline` as `array` to leverage `proc_open()` on Symfony Process 7.1.

## 9.3.0

Released: 2024-06-02

### Changes

* Update minimum support for Testbench v9.1.1+. ([v9.1.0...v9.1.1](https://github.com/orchestral/testbench/compare/v9.1.0...v9.1.1))
* Update minimum support for Testbench Core v9.1.2+. ([v9.1.0...v9.1.2](https://github.com/orchestral/testbench-core/compare/v9.1.0...v9.1.2))
* Update configuration to match Laravel Framework v11.8.0.

## 9.2.0

Released: 2024-05-21

### Changes

* Update minimum support for Testbench v9.1.0+. ([v9.0.3...v9.1.0](https://github.com/orchestral/testbench/compare/v9.0.3...v9.1.0))
* Update minimum support for Testbench Core v9.1.0+. ([v9.0.9...v9.1.0](https://github.com/orchestral/testbench-core/compare/v9.0.9...v9.1.0))
* Uses `TESTBENCH_WORKING_PATH` from environment variable before fallback to `getcwd()`.
* PHPStan Improvements.

## 9.1.2

Released: 2024-05-09

### Changes

* Update skeleton to match v11.0.7.

## 9.1.1

Released: 2024-04-07

### Changes

* Append `APP_ENV`, `TESTBENCH_PACKAGE_TESTER`, `TESTBENCH_WORKING_PATH` and `TESTBENCH_APP_BASE_PATH` to `package:dusk` command.

## 9.1.0

Released: 2024-03-31

### Added

* Add `defineChromeDriver()` method by @joshhanley in [#94](https://github.com/orchestral/testbench-dusk/pull/94).

<!--
#### New Contributors
* @joshhanley made their first contribution in https://github.com/orchestral/testbench-dusk/pull/94
-->

## 9.0.2

Released: 2024-03-29

### Changes

* Update minimum support for Testbench v9.0.3+. ([v9.0.0...v9.0.3](https://github.com/orchestral/testbench/compare/v9.0.0...v9.0.3))
* Update minimum support for Testbench Core v9.0.9+. ([v9.0.4...v9.0.9](https://github.com/orchestral/testbench-core/compare/v9.0.4...v9.0.9))

## 9.0.1

Released: 2024-03-18

### Changes

* Update minimum support for Testbench Core v9.0.4+. ([v9.0.0...v9.0.4](https://github.com/orchestral/testbench-core/compare/v9.0.0...v9.0.4))
* Update skeleton to match v11.0.4.

## 9.0.0

Released: 2024-03-13

### Changes

* Update support for Laravel Framework v11.
* Update minimum support for Testbench v9.0.0+. ([v8.22.0...v9.0.0](https://github.com/orchestral/testbench/compare/v8.22.0...v9.0.0))
* Update minimum support for Laravel Dusk v8.0.0+. ([v7.13.0...v8.0.0](https://github.com/laravel/dusk/compare/v7.13.0...v8.0.0))
* Increase minimum PHP version to 8.2 and above (tested with 8.2 and 8.3).
