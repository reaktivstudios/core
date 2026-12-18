<?php
/**
 * Override the robots.txt.
 *
 * @package rkv-core
 */

namespace RKV\Core\Dot_Txt;

/**
 * Replaces the robots.txt WordPress generates with a saved override.
 *
 * An empty override keeps the default output, including lines added by
 * plugins such as Yoast's sitemap line.
 *
 * Disabled by default. Enable with:
 * ```php
 * add_filter( 'rkv_enable_robots_txt', '__return_true' );
 * ( new \RKV\Core\Dot_Txt\Robots_Txt() )->run();
 * ```
 */
class Robots_Txt extends Base {

	/**
	 * Unique slug.
	 *
	 * @var string
	 */
	protected $slug = 'robots_txt';

	/**
	 * Settings page label.
	 *
	 * @var string
	 */
	protected $label = 'robots.txt';

	/**
	 * The file served from the site root.
	 *
	 * @var string
	 */
	protected $filename = 'robots.txt';

	/**
	 * WordPress already serves robots.txt, so hook into it rather than adding a rewrite.
	 *
	 * @return void
	 */
	protected function register_hooks() {
		add_action( 'template_redirect', [ $this, 'template_redirect' ] );
	}

	/**
	 * Take over robots.txt when an override is saved.
	 *
	 * @return void
	 */
	public function template_redirect() {
		// An empty value means "no override": keep the default.
		if ( '' === $this->get_content() ) {
			return;
		}

		remove_all_actions( 'do_robots' );
		add_action( 'do_robots', [ $this, 'serve_robots_txt' ] );
	}

	/**
	 * Serve the robots.txt content.
	 *
	 * @return void
	 */
	public function serve_robots_txt() {
		Text::serve( $this->get_content() );
	}

	/**
	 * Output the admin field: the default robots.txt for reference and the override.
	 *
	 * @return void
	 */
	public function render_field() {
		$override = $this->get_content();
		$active   = '' !== $override;

		// Build the default output the same way core's do_robots() does, so
		// filters such as Yoast's sitemap line are included.
		ob_start();
		do_action( 'do_robotstxt' );
		$default = ob_get_clean();
		$public  = (bool) get_option( 'blog_public' );

		$site_url = wp_parse_url( site_url() );
		$path     = ( ! empty( $site_url['path'] ) ) ? $site_url['path'] : '';
		$output   = "User-agent: *\n";
		$output  .= "Disallow: $path/wp-admin/\n";
		$output  .= "Allow: $path/wp-admin/admin-ajax.php\n";

		$default .= apply_filters( 'robots_txt', $output, $public ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.

		printf(
			'<p><strong>%1$s</strong></p>
			<div>
				<label for="rkv_dot_txt_default_robots_txt">%2$s</label>
				<textarea
					id="rkv_dot_txt_default_robots_txt"
					readonly
					rows="10"
					cols="50"
					class="large-text code"
				>%3$s</textarea>
			</div>
			<p><label for="rkv_dot_txt_robots_txt">%4$s</label></p>',
			$active
				? esc_html__( 'An override is saved, so the text below is what is served.', 'rkv-core' )
				: esc_html__( 'No override is saved, so the default below is what is served.', 'rkv-core' ),
			esc_html__( 'Default robots.txt (WordPress and plugins), used when the override is empty:', 'rkv-core' ),
			esc_textarea( $default ),
			esc_html__( 'Override (leave empty to use the default):', 'rkv-core' )
		);

		$this->render_textarea( 'rkv_dot_txt_robots_txt', $override );
	}
}
