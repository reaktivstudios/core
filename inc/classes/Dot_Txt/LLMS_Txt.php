<?php
/**
 * Serve an editable llms.txt.
 *
 * @package rkv-core
 */

namespace RKV\Core\Dot_Txt;

/**
 * Serves llms.txt from a rewrite rule.
 *
 * Disabled by default. Enable with:
 * ```php
 * add_filter( 'rkv_enable_llms_txt', '__return_true' );
 * ( new \RKV\Core\Dot_Txt\LLMS_Txt() )->run();
 * ```
 */
class LLMS_Txt extends Base {

	/**
	 * Unique slug.
	 *
	 * @var string
	 */
	protected $slug = 'llms_txt';

	/**
	 * Settings page label.
	 *
	 * @var string
	 */
	protected $label = 'llms.txt';

	/**
	 * The file served from the site root.
	 *
	 * @var string
	 */
	protected $filename = 'llms.txt';
}
