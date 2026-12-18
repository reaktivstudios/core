<?php
/**
 * Base class for serving an editable .txt file.
 *
 * @package rkv-core
 */

namespace RKV\Core\Dot_Txt;

/**
 * Extend this class to manage a .txt file from the admin and serve it from the site root.
 *
 * Every feature is disabled by default and is only turned on when the
 * `rkv_enable_{$slug}` filter returns true when `run()` is called. Once
 * enabled, the feature registers its own section on the shared settings page (see Admin) and
 * adds its front end hooks.
 *
 * Only `$slug`, `$label` and `$filename` are required for a file that is
 * served through a rewrite rule, such as llms.txt:
 * ```php
 * class Humans_Txt extends Base {
 *     protected $slug     = 'humans_txt';
 *     protected $label    = 'humans.txt';
 *     protected $filename = 'humans.txt';
 * }
 *
 * add_filter( 'rkv_enable_humans_txt', '__return_true' );
 * ( new Humans_Txt() )->run();
 * ```
 *
 * Override `register_hooks()` to serve the file another way (see Robots_Txt)
 * and `render_field()` to change the admin field.
 */
abstract class Base {

	/**
	 * Unique slug. Used as the stored option key, the query var and in the enable filter.
	 *
	 * @var string
	 */
	protected $slug = '';

	/**
	 * The label shown on the settings page, e.g. `llms.txt`.
	 *
	 * @var string
	 */
	protected $label = '';

	/**
	 * The file name served from the site root, e.g. `llms.txt`.
	 *
	 * @var string
	 */
	protected $filename = '';

	/**
	 * Add the hooks if the feature is enabled.
	 *
	 * Always safe to call: it does nothing unless the `rkv_enable_{$slug}`
	 * filter returns true, so add that filter before calling this.
	 *
	 * @return void
	 */
	public function run() {
		if ( ! $this->is_enabled() ) {
			return;
		}

		Admin::instance()->register_section(
			$this->slug,
			$this->label,
			[ $this, 'render_field' ],
			[ $this, 'sanitize' ]
		);

		$this->register_hooks();
	}

	/**
	 * Whether this feature has been enabled. Disabled by default.
	 *
	 * The dynamic portion of the hook name, `$slug`, is the feature slug, for
	 * example `rkv_enable_llms_txt` or `rkv_enable_robots_txt`.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		/**
		 * Filters whether the feature is enabled.
		 *
		 * @param bool $enabled Whether the feature is enabled. Default false.
		 */
		return (bool) apply_filters( "rkv_enable_{$this->slug}", false );
	}

	/**
	 * Add the hooks that serve the file.
	 *
	 * By default the file is served from a rewrite rule matching the file name.
	 * Remember to flush the rewrite rules after enabling a feature that uses it.
	 *
	 * @return void
	 */
	protected function register_hooks() {
		add_action( 'init', [ $this, 'add_rewrite_rule' ] );
		add_filter( 'query_vars', [ $this, 'add_query_var' ] );
		// Priority 0 so we serve before core's canonical redirect adds a trailing slash.
		add_action( 'template_redirect', [ $this, 'maybe_serve' ], 0 );
	}

	/**
	 * Add the rewrite rule for the file.
	 *
	 * @return void
	 */
	public function add_rewrite_rule() {
		add_rewrite_rule( '^' . preg_quote( $this->filename, '/' ) . '$', 'index.php?' . $this->slug . '=1', 'top' );
	}

	/**
	 * Add the query var for the file.
	 *
	 * @param array $vars The existing query vars.
	 * @return array Modified query vars.
	 */
	public function add_query_var( $vars ) {
		$vars[] = $this->slug;
		return $vars;
	}

	/**
	 * Serve the file when it was requested.
	 *
	 * @return void
	 */
	public function maybe_serve() {
		if ( get_query_var( $this->slug ) ) {
			Text::serve( $this->get_content() );
		}
	}

	/**
	 * The saved content for this file.
	 *
	 * @return string
	 */
	public function get_content() {
		$settings = get_option( Admin::OPTION );

		return ( is_array( $settings ) && isset( $settings[ $this->slug ] ) ) ? (string) $settings[ $this->slug ] : '';
	}

	/**
	 * Sanitize the submitted value for storage.
	 *
	 * @param mixed $value The submitted value.
	 * @return string
	 */
	public function sanitize( $value ) {
		return Text::clean( $value );
	}

	/**
	 * Output the admin field. Defaults to a single textarea.
	 *
	 * @return void
	 */
	public function render_field() {
		$this->render_textarea( 'rkv_dot_txt_' . $this->slug, $this->get_content() );
	}

	/**
	 * Output a textarea that saves into this feature's slot of the shared option.
	 *
	 * @param string $id    The element id.
	 * @param string $value The current value.
	 * @return void
	 */
	protected function render_textarea( $id, $value ) {
		printf(
			'<textarea
				id="%1$s"
				name="%2$s"
				rows="10"
				cols="50"
				class="large-text code"
			>%3$s</textarea>',
			esc_attr( $id ),
			esc_attr( Admin::OPTION . '[' . $this->slug . ']' ),
			esc_textarea( $value )
		);
	}
}
