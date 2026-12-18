# Dot TXT files (robots.txt, llms.txt)

Edit and serve plain text files from **Settings > TXT File Settings**. Each file is its own class and is **disabled by default**. A feature only turns on when its filter returns `true`.

| Class | File | Enable filter |
| --- | --- | --- |
| `RKV\Core\Dot_Txt\Robots_Txt` | `robots.txt` | `rkv_enable_robots_txt` |
| `RKV\Core\Dot_Txt\LLMS_Txt` | `llms.txt` | `rkv_enable_llms_txt` |

The classes are used individually. Like `Comments\Disable`, call `run()` regardless; it only does anything when the filter is `true`. Add the filter first:

```php
add_filter( 'rkv_enable_llms_txt', '__return_true' );
add_filter( 'rkv_enable_robots_txt', '__return_true' );

( new \RKV\Core\Dot_Txt\LLMS_Txt() )->run();
( new \RKV\Core\Dot_Txt\Robots_Txt() )->run();
```

The filter is checked when `run()` is called, so add it before then and call `run()` on or before `init` (for example on `after_setup_theme`), since `llms.txt` adds its rewrite rule on `init`.

## How it fits together

- `Admin` builds the settings page. It is a singleton (`Admin::instance()`), so the menu and its hooks are added once no matter how many features are enabled. If nothing is enabled, no menu is added.
- Each enabled feature registers a section on that page with `Admin::instance()->register_section( $slug, $label, $render_cb, $sanitize_cb )`. You normally never call this yourself, `Base::run()` does.
- All content is stored in the `rkv_dot_txt_settings` option, keyed by slug. Saving only updates enabled features, so a disabled feature keeps its saved content.
- `Text::clean()` sanitizes values. It keeps characters that matter in these files (percent-encoding, `<`, `>`), unlike `sanitize_textarea_field()`.

## robots.txt

When an override is saved, it replaces what WordPress generates. Leave it empty to keep the default, including lines plugins add (such as Yoast's sitemap line). The settings page shows the current default for reference.

## llms.txt

Served from a rewrite rule. **Flush the rewrite rules after enabling it** (Settings > Permalinks > Save, or `wp rewrite flush`).

## Adding another .txt file

Extend `Base` and set a slug, label and filename. That's all that is needed for a file served from a rewrite rule:

```php
use RKV\Core\Dot_Txt\Base;

class Humans_Txt extends Base {
	protected $slug     = 'humans_txt';
	protected $label    = 'humans.txt';
	protected $filename = 'humans.txt';
}

add_filter( 'rkv_enable_humans_txt', '__return_true' );
( new Humans_Txt() )->run();
```

Override these when you need different behavior:

- `register_hooks()` to serve the file another way (see `Robots_Txt`, which hooks into core's `do_robots`).
- `render_field()` to change the admin field (see `Robots_Txt`, which shows the default output).
- `sanitize( $value )` for custom sanitizing.

## Other filters

- `rkv_dot_txt_capability` (default `manage_options`): capability needed to see the settings page.
