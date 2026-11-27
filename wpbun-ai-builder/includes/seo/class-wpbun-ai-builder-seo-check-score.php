<?php
/**
 * The score of an SEO check: the share of the weights the items earn. A good item earns all of its weight, one to
 * improve half, a problem none. Pure: no WordPress function is called.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * The score of a list of check items.
 */
final class WPBun_AI_Builder_Seo_Check_Score {

	/**
	 * The score and the counts of a list of items.
	 *
	 * @param array[] $items The items.
	 * @return array `score` (0 to 100), `counts` (good, improve, problem), `lost` (the weight not earned).
	 */
	public static function score( array $items ): array {
		$total  = 0;
		$earned = 0.0;
		$counts = array(
			'good'    => 0,
			'improve' => 0,
			'problem' => 0,
		);
		foreach ( $items as $item ) {
			$total += (int) $item['weight'];
			++$counts[ $item['status'] ];
			$earned += 'good' === $item['status'] ? $item['weight'] : ( 'improve' === $item['status'] ? $item['weight'] / 2 : 0 );
		}

		return array(
			'score'  => $total > 0 ? (int) round( 100 * $earned / $total ) : 0,
			'counts' => $counts,
			'lost'   => $total - $earned,
		);
	}

	/**
	 * The items of each group that has any, in the order a screen shows the groups.
	 *
	 * @param array[] $items The items.
	 * @return array[] Each: `id`, `name`, `items`.
	 */
	public static function grouped( array $items ): array {
		$groups = array();
		foreach ( WPBun_AI_Builder_Seo_Check_Items::groups() as $id => $name ) {
			$in = array_values(
				array_filter(
					$items,
					static function ( array $item ) use ( $id ): bool {
						return $item['group'] === $id;
					}
				)
			);
			if ( array() !== $in ) {
				$groups[] = array(
					'id'    => $id,
					'name'  => $name,
					'items' => $in,
				);
			}
		}

		return $groups;
	}
}
