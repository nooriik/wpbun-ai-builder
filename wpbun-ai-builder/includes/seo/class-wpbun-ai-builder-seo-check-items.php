<?php
/**
 * The items of the SEO check: which there are, the group and the weight of each, the limits the rules measure
 * against, and the list one check of a page fills.
 *
 * Every item has a status (good, improve, problem), one sentence that says what is wrong and what to do, a weight,
 * and where possible a `fix` (SEO fields the screen or the AI can save as they are) or an `ask` (a message for the
 * AI, when the fix needs writing).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The items one check of a page gives. One object per check; the rules add to it.
 */
final class WPBun_AI_Builder_Seo_Check_Items {

	/**
	 * Most pages one check of the site reads.
	 */
	const MAX_PAGES = 300;

	/**
	 * Two pages whose words overlap this much are near-identical.
	 */
	const NEAR = 0.8;

	/**
	 * Words below which a page says too little.
	 */
	const THIN = 80;

	const SHORT = 250;

	/**
	 * A picture file above this many bytes slows the page down.
	 */
	const HEAVY = 400000;

	const VERY_HEAVY = 1000000;

	/**
	 * Item => group, weight.
	 */
	const ITEMS = array(
		'title_present'       => array( 'basics', 8 ),
		'title_length'        => array( 'basics', 6 ),
		'title_unique'        => array( 'basics', 8 ),
		'description_present' => array( 'basics', 8 ),
		'description_length'  => array( 'basics', 5 ),
		'description_unique'  => array( 'basics', 6 ),
		'h1'                  => array( 'content', 8 ),
		'heading_order'       => array( 'content', 3 ),
		'content_length'      => array( 'content', 6 ),
		'content_duplicate'   => array( 'content', 8 ),
		'images_alt'          => array( 'content', 5 ),
		'images_weight'       => array( 'content', 3 ),
		'focus_title'         => array( 'focus', 3 ),
		'focus_h1'            => array( 'focus', 3 ),
		'focus_intro'         => array( 'focus', 2 ),
		'focus_slug'          => array( 'focus', 2 ),
		'links_internal'      => array( 'links', 5 ),
		'links_broken'        => array( 'links', 8 ),
		'links_in'            => array( 'links', 6 ),
		'depth'               => array( 'links', 2 ),
		'indexable'           => array( 'engines', 10 ),
		'canonical'           => array( 'engines', 6 ),
		'slug'                => array( 'engines', 3 ),
		'structured_data'     => array( 'engines', 5 ),
		'social_image'        => array( 'sharing', 4 ),
	);

	/**
	 * The items added so far, by id.
	 *
	 * @var array[]
	 */
	private $items = array();

	/**
	 * Add an item.
	 *
	 * @param string     $id      An item of ITEMS.
	 * @param string     $status  good, improve or problem.
	 * @param string     $message What is wrong and what to do.
	 * @param array|null $fix     `label` and `fields` to save as they are, or null.
	 * @param string     $ask     A message for the AI, or ''.
	 */
	public function add( string $id, string $status, string $message, $fix = null, string $ask = '' ): void {
		$this->items[ $id ] = array(
			'id'      => $id,
			'group'   => self::ITEMS[ $id ][0],
			'weight'  => self::ITEMS[ $id ][1],
			'status'  => $status,
			'message' => $message,
			'fix'     => $fix,
			'ask'     => $ask,
		);
	}

	/**
	 * The items, in the order of ITEMS.
	 *
	 * @return array[]
	 */
	public function all(): array {
		$out = array();
		foreach ( array_keys( self::ITEMS ) as $id ) {
			if ( isset( $this->items[ $id ] ) ) {
				$out[] = $this->items[ $id ];
			}
		}

		return $out;
	}

	/**
	 * The names of the groups, in the order a screen shows them.
	 *
	 * @return array
	 */
	public static function groups(): array {
		return array(
			'basics'  => __( 'Title and description', 'wpbun-ai-builder' ),
			'content' => __( 'Content', 'wpbun-ai-builder' ),
			'focus'   => __( 'Focus phrase', 'wpbun-ai-builder' ),
			'links'   => __( 'Links', 'wpbun-ai-builder' ),
			'engines' => __( 'Search engines', 'wpbun-ai-builder' ),
			'sharing' => __( 'Sharing', 'wpbun-ai-builder' ),
		);
	}

	/**
	 * Up to three names in quotes, for a sentence: "About", "Contact".
	 *
	 * @param string[] $names The names.
	 */
	public static function quoted( array $names ): string {
		$names = array_slice( array_values( array_unique( $names ) ), 0, 3 );

		return '"' . implode( '", "', $names ) . '"';
	}
}
