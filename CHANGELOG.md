# 1.x branch
## 1.1 branch
### 1.1.6
* added the `#[Override]` attribute to all overriding methods, now required by PHPStan
  (`checkMissingOverrideMethodAttribute`);
* updated the locked CakePHP version to 5.4.6 and removed a `@phpstan-ignore` no longer needed in the `paginator`
  element.

### 1.1.5
* added the `I18nExtractAllCommand` command (`i18n_extract_all`), which extracts the `.pot` files of the application
  and of all its plugins, and can be customized with the `--extract-core`, `--merge` and `--no-location` options;
* added the `Cake\Essentials\Core\Plugin` class, which extends the CakePHP `Plugin` class and provides the
  `appPlugins()` method.
