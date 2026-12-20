CHANGELOG
=========


2.1.0 (2026-12-20)
------------------

 - Require Flarum 2.1 and PHP 8.3.

`LanguagePackWithVariants`:

 - Added `code()`, `title()` and `direction()` methods, mirroring `Flarum\Extend\LanguagePack`.
   Declaring locale in `composer.json` (`extra.flarum-locale`) is deprecated since Flarum 2.1.


2.0.0 (2026-03-08)
------------------

 - Add support for Flarum 2.x.


1.0.1 (2023-06-13)
------------------

`LanguagePackWithVariants`:

 - Fixed refreshing cache after switching translations variant.


1.0.0 (2023-06-12)
------------------

Initial release with one extender: `LanguagePackWithVariants`.
