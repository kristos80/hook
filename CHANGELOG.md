# [2.14.0](https://github.com/kristos80/hook/compare/v2.13.1...v2.14.0) (2026-12-21)


### Features

* emit E_USER_DEPRECATED when $acceptedArgs is passed ([4cc4f7b](https://github.com/kristos80/hook/commit/4cc4f7bf8bda203008c8299c855a60aee416f2b6))

## [2.13.1](https://github.com/kristos80/hook/compare/v2.13.0...v2.13.1) (2026-10-30)


### Bug Fixes

* avoid PHP 8.4 deprecation when reflecting string callables ([9f69585](https://github.com/kristos80/hook/commit/9f695859284aa62b60a72f685eec3e98fb053bd0))

# [2.13.0](https://github.com/kristos80/hook/compare/v2.12.0...v2.13.0) (2026-10-30)


### Features

* add registration and dispatch introspection ([6824057](https://github.com/kristos80/hook/commit/6824057e0733afd421a10bc0858eededcc74b64d))

# [2.12.0](https://github.com/kristos80/hook/compare/v2.11.0...v2.12.0) (2026-10-30)


### Features

* add deregistration API for actions and filters ([5299ea0](https://github.com/kristos80/hook/commit/5299ea000bcb012ae59fa2a807c1e1adac93b886))

# [2.11.0](https://github.com/kristos80/hook/compare/v2.10.0...v2.11.0) (2026-08-13)


### Features

* require PHP 8.2 minimum and enforce PHPStan at max level ([6ed46a4](https://github.com/kristos80/hook/commit/6ed46a4761d8866659e9bf0cc0f1d0a9d05a660b))

# [2.10.0](https://github.com/kristos80/hook/compare/v2.9.2...v2.10.0) (2026-06-16)


### Features

* validate priority is integer in addFilter ([ef4e49c](https://github.com/kristos80/hook/commit/ef4e49c458077955b0c723f680ab63e134d82734))

## [2.9.2](https://github.com/kristos80/hook/compare/v2.9.1...v2.9.2) (2026-05-08)


### Performance Improvements

* cache validation result instead of callback reflection ([7967d08](https://github.com/kristos80/hook/commit/7967d0880f3eba5bed299554de0255f8eb44e2a9))

## [2.9.1](https://github.com/kristos80/hook/compare/v2.9.0...v2.9.1) (2026-05-08)


### Performance Improvements

* cache callback reflections in type-hint validation ([cc05772](https://github.com/kristos80/hook/commit/cc05772fef03970e1eba4d67ee12369f28e7a398))

# [2.9.0](https://github.com/kristos80/hook/compare/v2.8.0...v2.9.0) (2026-02-20)


### Features

* add FIRST and LAST priority constants to HookInterface ([37d230d](https://github.com/kristos80/hook/commit/37d230dec39b62a9c9ea0706bc332d26dc3aa4f6))

# [2.8.0](https://github.com/kristos80/hook/compare/v2.7.0...v2.8.0) (2026-02-20)


### Features

* add getMinPriority and getMaxPriority methods ([ae47217](https://github.com/kristos80/hook/commit/ae472176b079ea6257fe01c0265d9d8cf569416b))

# [2.7.0](https://github.com/kristos80/hook/compare/v2.6.0...v2.7.0) (2026-02-10)


### Features

* support per-hook priority via int|array parameter ([be64915](https://github.com/kristos80/hook/commit/be649153e52ce5f77d288e3da59cb70ff4e849d7))

# [2.6.0](https://github.com/kristos80/hook/compare/v2.5.0...v2.6.0) (2026-02-03)


### Features

* deprecate acceptedArgs parameter ([6fe645e](https://github.com/kristos80/hook/commit/6fe645e5ce0e6ba2295795b49abfb0345c6ca383))

# [2.5.0](https://github.com/kristos80/hook/compare/v2.4.0...v2.5.0) (2026-02-03)


### Features

* add requireTypedParameters option for type hint enforcement ([d70045a](https://github.com/kristos80/hook/commit/d70045a7d8212e6e85069c3049947c52263d8ffe))

# [2.4.0](https://github.com/kristos80/hook/compare/v2.3.0...v2.4.0) (2026-02-02)


### Features

* instruct `Hook` class to implement a `HookInterface` interface ([306c67d](https://github.com/kristos80/hook/commit/306c67dcc08518b92c67f857705ac26a03c6e6c7))

# [2.3.0](https://github.com/kristos80/hook/compare/v2.2.0...v2.3.0) (2026-01-09)


### Features

* handle invalid number of arguments in a better way ([bf8ee54](https://github.com/kristos80/hook/commit/bf8ee5410cef9d58b0b883ee6fafa82962d5daf5))

# [2.2.0](https://github.com/kristos80/hook/compare/v2.1.0...v2.2.0) (2026-01-08)


### Features

* avoid circular dependency ([de1f7bc](https://github.com/kristos80/hook/commit/de1f7bc310a9b6465fd61ae0bf1a457a2f63a9d1))

# [2.1.0](https://github.com/kristos80/hook/compare/v2.0.0...v2.1.0) (2025-12-15)


### Features

* return the first argument on empty collection of filters/actions if exists ([3a69208](https://github.com/kristos80/hook/commit/3a692086b1a885e601b5314afc4583e5ca13c3c7))

# [2.0.0](https://github.com/kristos80/hook/compare/v1.1.0...v2.0.0) (2025-12-02)


### Features

* drop PHP7 support ([e28c25f](https://github.com/kristos80/hook/commit/e28c25ff7e1ee967dd53ace5a81903309ba7c6d2))


### BREAKING CHANGES

* Not compatible with PHP7 anymore

# [1.1.0](https://github.com/kristos80/hook/compare/v1.0.3...v1.1.0) (2025-11-20)


### Features

* extra array check is not needed ([5f4cc60](https://github.com/kristos80/hook/commit/5f4cc60c91c18391c044402e93af09a6d7f92bc7))

## [1.0.3](https://github.com/kristos80/hook/compare/v1.0.2...v1.0.3) (2025-10-03)


### Bug Fixes

* add `php` requirement version for compatibility ([c6564f1](https://github.com/kristos80/hook/commit/c6564f197aa7d240eaf4be2d2536e50c07ff9588))

## [1.0.2](https://github.com/kristos80/hook/compare/v1.0.1...v1.0.2) (2025-10-03)


### Bug Fixes

* add license for composer package ([5105b17](https://github.com/kristos80/hook/commit/5105b17d1c72b6c86fe6270ff16dc5d8de86d12f))

## [1.0.1](https://github.com/kristos80/hook/compare/v1.0.0...v1.0.1) (2025-10-03)


### Bug Fixes

* add licence template for composer package ([23bf96c](https://github.com/kristos80/hook/commit/23bf96c63dd39dc45c7f78a8583cad1f1ef35fa3))

# 1.0.0 (2025-10-03)


### Features

* initial release ([ee10cef](https://github.com/kristos80/hook/commit/ee10cefc633d1e7f25a3bf2aa91fa1a4a91fded8))
