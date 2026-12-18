## Unreleased
### Added
- `Dot_Txt` classes (`Admin`, `Base`, `Robots_Txt`, `LLMS_Txt`) to edit and serve `robots.txt` and `llms.txt` from one settings page. Each feature is disabled by default and enabled with the `rkv_enable_robots_txt` / `rkv_enable_llms_txt` filters. Extend `Base` to add other .txt files.
- `Icons\Icon` class: `Icon::display()` / `Icon::get()` output icons registered with the WP 7.1 Icon API through a broader SVG allowlist, so stroke and clip-rule attributes are kept.


## [0.1.1](https://github.com/reaktivstudios/core/releases/tag/v0.1.1) - 2025-09-05
### Added
- `is_app` function for setting app context via a query parameter


## [0.1.0] - 2025-07-09
Initial release with a core set of utilities.
