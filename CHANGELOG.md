# Changelog

## [0.4.0](https://github.com/communiqate/communiqate-php/compare/v0.3.0...v0.4.0) (2026-12-24)


### Features

* accept webhook events this version does not know ([#13](https://github.com/communiqate/communiqate-php/issues/13)) ([e30a872](https://github.com/communiqate/communiqate-php/commit/e30a872f557da477ca3aa8673534afdb2d9d1b86))
* add the contacts.created webhook event and document contact origins ([c59bc15](https://github.com/communiqate/communiqate-php/commit/c59bc157685f73b16a6c217408d3c4004b89f7c3))
* expose the contact that already has a phone number ([#10](https://github.com/communiqate/communiqate-php/issues/10)) ([551025a](https://github.com/communiqate/communiqate-php/commit/551025a16af6d1dff9084e70d7ae2f07c720b633))
* list contact lists and workspace members ([#9](https://github.com/communiqate/communiqate-php/issues/9)) ([914085d](https://github.com/communiqate/communiqate-php/commit/914085db7a30f87e801b0c27cfb95eac4feec69c))
* list forms and their submissions ([e8d289b](https://github.com/communiqate/communiqate-php/commit/e8d289b5b6c73e55abfae22dffd67e02684e61cf))
* manage conversation labels and receive conversation webhooks ([#8](https://github.com/communiqate/communiqate-php/issues/8)) ([ef2e000](https://github.com/communiqate/communiqate-php/commit/ef2e000c12f293c7ddda71e05d7e5b2af9b39011))
* read the response headers ([#12](https://github.com/communiqate/communiqate-php/issues/12)) ([7066e67](https://github.com/communiqate/communiqate-php/commit/7066e679a598c43ba2b44a65f0544b54b19342e0))
* receive the contacts.deleted webhook event ([#11](https://github.com/communiqate/communiqate-php/issues/11)) ([1d485dd](https://github.com/communiqate/communiqate-php/commit/1d485dd074c50edbe29ba86ce820f90c6b688089))
* receive the contacts.merged webhook event ([#14](https://github.com/communiqate/communiqate-php/issues/14)) ([1d3eb46](https://github.com/communiqate/communiqate-php/commit/1d3eb463f87e7fe6e335810f23f61edbc3a044e1))

## [0.3.0](https://github.com/communiqate/communiqate-php/compare/v0.2.0...v0.3.0) (2026-12-18)

### Features

* List website widgets with `$api->listWebsiteWidgets()` or iterate through all pages with `$api->iterateWebsiteWidgets()` using the `widgets:read` scope. Each result includes availability and an `edit_url` for opening the widget in CommuniQate. ([#5](https://github.com/communiqate/communiqate-php/issues/5)) ([6071a51](https://github.com/communiqate/communiqate-php/commit/6071a51271f7bf0caa54767b28d7411c7f0974f6))

## [0.2.0](https://github.com/communiqate/communiqate-php/compare/v0.1.0...v0.2.0) (2026-12-08)


### Features

* record workspace conversion events ([#2](https://github.com/communiqate/communiqate-php/issues/2)) ([3a53633](https://github.com/communiqate/communiqate-php/commit/3a536337c3ab13264438179004fdc15de5fdcbeb))

## 0.1.0 (2026-11-24)


### Features

* add the CommuniQate PHP SDK ([ad1caf8](https://github.com/communiqate/communiqate-php/commit/ad1caf822ae31da985acf2afd1fcf769708719cd))
