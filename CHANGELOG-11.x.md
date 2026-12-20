# Changes for 11.x

This changelog references the relevant changes (bug and security fixes) done to `orchestra/testbench-dusk`.

## 11.7.1

Released: 2026-12-20

### Changes

* Update minimum support for Testbench v11.5.0+. ([v11.4.1...v11.5.0](https://github.com/orchestral/testbench/compare/v11.4.1...v11.5.0))
* Update minimum support for Testbench Core v11.8.0+. ([v11.7.1...v11.8.0](https://github.com/orchestral/testbench-core/compare/v11.7.1...v11.8.0))

## 11.7.0

Released: 2026-12-18

### Changes

* Update minimum support for Testbench v11.4.1+. ([v11.4.0...v11.4.1](https://github.com/orchestral/testbench/compare/v11.4.0...v11.4.1))
* Update minimum support for Testbench Core v11.7.1+. ([v11.6.0...v11.7.1](https://github.com/orchestral/testbench-core/compare/v11.6.0...v11.7.1))
* Refactor `Orchestra\Testbench\Dusk\DuskServer`.
* Serve static files before building the application in `server.php`.
* Stop PHP CLI server workers along with the Dusk server.
* Wait for PHP CLI server workers to release the port when stopping.
* Improves support for Pest.
* Use `waitUntilWebserverIsStopped()` from `RemoteWebServer`.

## 11.6.0

Released: 2026-10-27

### Changes

* Update minimum support for Testbench v11.4.0+. ([v11.3.0...v11.4.0](https://github.com/orchestral/testbench/compare/v11.3.0...v11.4.0))
* Update minimum support for Testbench Core v11.6.0+. ([v11.5.0...v11.6.0](https://github.com/orchestral/testbench-core/compare/v11.5.0...v11.6.0))

## 11.5.0

Released: 2026-09-24

### Changes

* Update minimum support for Testbench v11.3.0+. ([v11.2.0...v11.3.0](https://github.com/orchestral/testbench/compare/v11.2.0...v11.3.0))
* Update minimum support for Testbench Core v11.5.0+. ([v11.4.0...v11.5.0](https://github.com/orchestral/testbench-core/compare/v11.4.0...v11.5.0))
* Add `--pretend` option to `package:dusk-purge` command.
* Update skeleton.

## 11.4.1

Released: 2026-08-11

### Changes

* Update skeleton.

## 11.4.0

Released: 2026-08-11

### Changes

* Update minimum support for Testbench v11.2.0+. ([v11.1.0...v11.2.0](https://github.com/orchestral/testbench/compare/v11.1.0...v11.2.0))
* Update minimum support for Testbench Core v11.4.0+. ([v11.3.5...v11.4.0](https://github.com/orchestral/testbench-core/compare/v11.3.5...v11.4.0))

## 11.3.0

Released: 2026-08-05

### Changes

* Update minimum support for Testbench v11.1.0+. ([v11.0.0...v11.1.0](https://github.com/orchestral/testbench/compare/v11.0.0...v11.1.0))
* Update minimum support for Testbench Core v11.3.5+. ([v11.3.0...v11.3.5](https://github.com/orchestral/testbench-core/compare/v11.3.0...v11.3.5))
* Prevents `Orchestra\Testbench\Dusk\DuskServer` hang when `php -S` pipe fills.

## 11.2.0

Released: 2026-04-23

### Changes

* Update minimum support for Testbench Core v11.3.0+. ([v11.1.0...v11.3.0](https://github.com/orchestral/testbench-core/compare/v11.1.0...v11.3.0))

## 11.1.0

Released: 2026-04-09

### Changes

* Update minimum support for Testbench Core v11.1.0+. ([v11.0.0...v11.1.0](https://github.com/orchestral/testbench-core/compare/v11.0.0...v11.1.0))
* Update minimum support for Laravel Dusk v8.5.0+. ([v8.3.5...v8.5.0](https://github.com/laravel/dusk/compare/v8.3.5...v8.5.0))

## 11.0.0

Released: 2026-03-16

### Changes

* Update support for Laravel Framework v13.
* Update minimum support for Testbench v11.0.0+. ([v10.10.0...v11.0.0](https://github.com/orchestral/testbench/compare/v10.10.0...v11.0.0))
* Update minimum support for Testbench Core v11.0.0+. ([v10.10.0...v11.0.0](https://github.com/orchestral/testbench-core/compare/v10.10.0...v11.0.0))
* Update minimum support for Laravel Dusk v8.3.5+. ([v8.3.4...v8.3.5](https://github.com/laravel/dusk/compare/v8.3.4...v8.3.5))
