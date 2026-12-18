<?php
/**
 * Shared admin menu and settings page for the .txt file features.
 *
 * @package rkv-core
 */

namespace RKV\Core\Dot_Txt;

/**
 * Generates one settings page for every enabled .txt feature.
 *
 * This class is a singleton so the menu page and its hooks can only ever be
 * added once, no matter how many .txt features are enabled. Each feature
 * registers a section (a label, a render callback and a sanitize callback);
 * the page only contains the sections that were registered.
 *
 * `Base::run()` registers its section automatically. To add a section by hand:
 * ```php
 * Admin::instance()->register_section( 'humans_txt', 'humans.txt', $render_cb, $sanitize_cb );
 * ```
 */
class Admin {

	/**
	 * The option all of the .txt files are stored in, keyed by feature slug.
	 *
	 * @var string
	 */
	const OPTION = 'rkv_dot_txt_settings';

	/**
	 * The settings group.
	 *
	 * @var string
	 */
	const GROUP = 'rkv_dot_txt_settings_group';

	/**
	 * The settings page slug.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'rkv-dot-txt-settings';

	/**
	 * The single instance.
	 *
	 * @var Admin|null
	 */
	private static $instance = null;

	/**
	 * Whether the hooks have been added.
	 *
	 * @var bool
	 */
	private $booted = false;

	/**
	 * Registered sections, keyed by feature slug.
	 *
	 * @var array<string, array{label: string, render: callable, sanitize: callable}>
	 */
	private $sections = [];

	/**
	 * Get the single instance.
	 *
	 * @return Admin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Use Admin::instance().
	 */
	private function __construct() {}

	/**
	 * Add the hooks. Safe to call more than once.
	 *
	 * @return void
	 */
	public function run() {
		if ( $this->booted ) {
			return;
		}

		$this->booted = true;

		add_action( 'admin_menu', [ $this, 'admin_menu' ] );
		add_action( 'admin_init', [ $this, 'register_settings' ] );
	}

	/**
	 * Register a section (one .txt file) on the settings page.
	 *
	 * @param string        $slug     Unique feature slug. Also the key the value is stored under.
	 * @param string        $label    The field label, e.g. `robots.txt`.
	 * @param callable      $render   Callback that outputs the field's markup.
	 * @param callable|null $sanitize Callback that receives the submitted value and returns the value to store.
	 *                                Defaults to Text::clean().
	 * @return void
	 */
	public function register_section( $slug, $label, $render, $sanitize = null ) {
		$this->sections[ $slug ] = [
			'label'    => $label,
			'render'   => $render,
			'sanitize' => is_callable( $sanitize ) ? $sanitize : [ Text::class, 'clean' ],
		];

		$this->run();
	}

	/**
	 * Whether a section has been registered.
	 *
	 * @param string $slug The feature slug.
	 * @return bool
	 */
	public function has_section( $slug ) {
		return isset( $this->sections[ $slug ] );
	}

	/**
	 * Register the setting, its section and one field per registered feature.
	 *
	 * @return void
	 */
	public function register_settings() {
		if ( empty( $this->sections ) ) {
			return;
		}

		register_setting(
			self::GROUP,
			self::OPTION,
			[ 'sanitize_callback' => [ $this, 'sanitize_callback' ] ]
		);

		add_settings_section(
			'rkv_dot_txt_main_section',
			__( 'TXT Settings', 'rkv-core' ),
			null,
			self::PAGE_SLUG
		);

		foreach ( $this->sections as $slug => $section ) {
			add_settings_field(
				'rkv_dot_txt_' . $slug,
				$section['label'],
				$section['render'],
				self::PAGE_SLUG,
				'rkv_dot_txt_main_section',
				[ 'label_for' => 'rkv_dot_txt_' . $slug ]
			);
		}
	}

	/**
	 * Sanitize the submitted settings.
	 *
	 * Values for features that are not currently enabled are kept as they
	 * were, so turning a feature off and on again doesn't lose its content.
	 *
	 * @param mixed $input The submitted data.
	 * @return array The data to store.
	 */
	public function sanitize_callback( $input ) {
		$stored    = get_option( self::OPTION, [] );
		$sanitized = is_array( $stored ) ? $stored : [];
		$input     = is_array( $input ) ? $input : [];

		foreach ( $this->sections as $slug => $section ) {
			if ( isset( $input[ $slug ] ) ) {
				$sanitized[ $slug ] = call_user_func( $section['sanitize'], $input[ $slug ] );
			}
		}

		return $sanitized;
	}

	/**
	 * Add the settings page under Settings.
	 *
	 * @return void
	 */
	public function admin_menu() {
		if ( empty( $this->sections ) ) {
			return;
		}

		/**
		 * Filters the capability required to manage the .txt files.
		 *
		 * @param string $capability The capability. Default `manage_options`.
		 */
		$capability = apply_filters( 'rkv_dot_txt_capability', 'manage_options' );

		add_options_page(
			__( 'TXT File Settings', 'rkv-core' ),
			__( 'TXT File Settings', 'rkv-core' ),
			$capability,
			self::PAGE_SLUG,
			[ $this, 'render_page' ]
		);
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	public function render_page() {
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'TXT File Settings', 'rkv-core' ); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields( self::GROUP );
				do_settings_sections( self::PAGE_SLUG );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}
}
