<?php
/**
 * Connect Claude: the part of the design guide that says how to rebuild what Claude sees, in a screenshot or on
 * another website, from this design's sections: which section fits which kind of layout, and how the colours and
 * shapes seen become the fields of set_look. Only sections the design in use has are named.
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Part "matching" of get_design_guide.
 */
final class WPBun_AI_Builder_Mcp_Guide_Match {

	/**
	 * What is seen => the sections that rebuild it, best first.
	 */
	const SEEN = array(
		'Top of the home page: headline and buttons over a full-width photo'                         => array( 'hero-photo', 'hero-split' ),
		'Top of the home page: headline centred on a band or card of colour, no photo'                => array( 'hero-card', 'hero-centred' ),
		'Top of the home page: headline on the left, a photo or a contact card on the right'          => array( 'hero-split', 'hero-statement' ),
		'Top of an inner page: the page title and a sentence'                                         => array( 'page-header' ),
		'A row of three or four short points with small signs, right under the top'                   => array( 'trust-strip', 'highlights' ),
		'A row of customer or partner logos or names'                                                 => array( 'carousel-logos' ),
		'A grid of cards, one per service or product, each a link'                                    => array( 'service-cards', 'service-list' ),
		'A grid of three to six features or benefits: a title and a sentence each'                    => array( 'feature-grid', 'highlights' ),
		'Features in turn beside large pictures, left then right'                                     => array( 'feature-rows', 'about-split' ),
		'Numbered steps or "how it works"'                                                            => array( 'steps-round', 'steps' ),
		'A block of story text beside a photo or a list of points'                                    => array( 'about-split', 'statement' ),
		'One large sentence or quote on its own'                                                      => array( 'statement' ),
		'Plans or packages side by side with prices'                                                  => array( 'plan-cards', 'price-list' ),
		'A list of items with prices (a menu, a rate card)'                                           => array( 'price-list' ),
		'Customer quotes with names'                                                                  => array( 'testimonials', 'carousel-quotes' ),
		'Cards for kinds of customers or uses ("for writers", "for teams")'                           => array( 'portrait-cards', 'offer-pair', 'feature-grid' ),
		'Two offers side by side'                                                                     => array( 'offer-pair' ),
		'People of the team with their roles'                                                         => array( 'team' ),
		'A grid or row of photos'                                                                     => array( 'gallery', 'carousel-photos' ),
		'Questions and answers'                                                                       => array( 'faq-open', 'faq' ),
		'A list of towns or areas served, or columns of links'                                        => array( 'link-list', 'area-list' ),
		'Address, phone, opening hours, a map or a contact form'                                      => array( 'contact-details', 'visit' ),
		'A closing band or card with a heading and one or two buttons'                                => array( 'cta-gradient', 'cta-card', 'cta-band' ),
		'A long article, guide or policy'                                                             => array( 'long-text' ),
		'The newest blog posts'                                                                       => array( 'post-list', 'listing-grid' ),
	);

	/**
	 * Things to know about a section that its entry in the design does not say: design => section => the tip.
	 */
	const TIPS = array(
		'base' => array(
			'gallery' => 'The grid has three columns and the first photo is two rows high, so it is full with 2, 5, 8 or 11 photos. Another number leaves empty places in the last row on a wide screen: give one of these, or use carousel-photos for any number.',
		),
	);

	/**
	 * The part.
	 *
	 * @param WPBun_AI_Builder_Design $design The design in use.
	 */
	public static function part( WPBun_AI_Builder_Design $design ): array {
		$have = WPBun_AI_Builder_Mcp_Guide::sections( $design );
		$seen = array();
		foreach ( self::SEEN as $what => $names ) {
			$fit = array_values( array_intersect( $names, array_keys( $have ) ) );
			if ( array() !== $fit ) {
				$seen[] = array(
					'you_see' => $what,
					'use'     => $fit,
				);
			}
		}

		return array(
			'how'      => array(
				'Go down the screenshot or the page outline from top to bottom and name each band: what it is for, not how it is drawn. Pick the section for each band from "sections_for" and keep the order.',
				'The header and footer are the design\'s own: do not rebuild them as sections. Give the menu with set_menu and the name, phone and address with start_site.',
				'A band with no section that fits is left out or told with the nearest section. Never force content into a section whose fields do not match; say what you left out.',
				'From a screenshot you can read the layout, the colours and the kind of words, not the facts. Use the words the owner gave you. Where the picture shows reviews, numbers, logos or prices the owner did not give, leave that section out and say so.',
				'From another website take its words and pictures: shorten texts to each field\'s limit rather than inventing new ones, import the logo and the photos you will show with import_image, and keep its page names and menu order.',
				'Set the look once, with set_look, before or after the pages: it changes every page. It needs a design whose look can change (list_designs says which); choose that design before the first page when the owner wants the site to look like something.',
				'The logo: import it with import_image and give its id to start_site as "logo". read_website names the picture it takes for the logo.',
			),
			'look_for' => array(
				'primary'       => 'The colour of the main button and the links. Buttons and bands of colour use it exactly. Small text in it (eyebrow lines, links) is shown in the same hue, darker or lighter, when the colour itself would not read at 4.5 to 1 on the page; the answer of set_look then has "adjusted" with both colours. Tell the owner when that happens. If the owner insists on the exact colour, exact_colour true keeps it for small text and button labels too (a label down to 3 to 1); pass on every warning of the answer.',
				'secondary'     => 'A second colour used for accents or the second button.',
				'page / panel'  => 'The page\'s background and the tint of its bands. Both must be light: on a dark design choose a light page and bring the darkness in with the primary colour, a gradient and the hero.',
				'radius'        => 'Corners of cards and pictures: square 0, soft 8, round 16, very round 24 or more.',
				'button_shape'  => 'Fully round ends: pill. Otherwise rounded.',
				'heading_size'  => 'Headlines that fill the width: large or very-large. Quiet, small headlines: small.',
				'gradient'      => 'A band or a card of two or more colours blending: give its colours in order.',
				'cards'         => 'Cards with a shadow, a thin line around them, or flat.',
				'spacing'       => 'Much empty room between sections: airy. Dense: tight.',
				'hero'          => 'The top of the home page: centred on colour (centred), a card of colour (card), or words beside a picture (statement).',
				'fonts'         => 'The font pairing of the design nearest to the type you see (list_designs names them): a serif headline, a geometric sans, a rounded sans.',
			),
			'sections_for' => $seen,
			'next'         => 'Call get_design_guide with part "sections" and the names you picked for their content shape and limits.',
		);
	}
}
