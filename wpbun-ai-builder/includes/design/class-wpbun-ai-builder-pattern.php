<?php
/**
 * What a pattern file works with: the content of its section, the site's facts, and one method per block it may
 * write. A pattern file (<design folder>/patterns/<name>.php) returns markup built from these methods only, so the
 * markup of every block is written in one place and every value is escaped there.
 *
 * Blocks written: group, columns, column, heading, paragraph, buttons, button, image, list, list-item, details and
 * the site blocks (site-logo, site-title, navigation). Layout and colour come from class names and the design's
 * stylesheet, not from block attributes: fewer attributes means fewer ways for the editor to find a block invalid.
 *
 * This class is the one surface design files and add-ons call, `$h` inside a pattern file. It holds no markup: each
 * method hands on to the class that does the work, where its arguments are described in full:
 * WPBun_AI_Builder_Pattern_Content (reading), _Layout (section, group, columns, main), _Text (headings, paragraphs,
 * lists, details), _Links (link, buttons), _Media (image, site blocks), _Query (posts, the Query Loop, the blocks
 * WordPress draws) and _Fields (a field of the entry in view).
 *
 * @package WPBun_AI_Builder
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pattern helper, `$h` inside a pattern file.
 */
final class WPBun_AI_Builder_Pattern {

	/**
	 * The content of the section and the site's facts.
	 *
	 * @var WPBun_AI_Builder_Pattern_Content
	 */
	private $content;

	/**
	 * The containers.
	 *
	 * @var WPBun_AI_Builder_Pattern_Layout
	 */
	private $layout;

	/**
	 * The text blocks.
	 *
	 * @var WPBun_AI_Builder_Pattern_Text
	 */
	private $text;

	/**
	 * Links and buttons.
	 *
	 * @var WPBun_AI_Builder_Pattern_Links
	 */
	private $links;

	/**
	 * Pictures and site blocks.
	 *
	 * @var WPBun_AI_Builder_Pattern_Media
	 */
	private $media;

	/**
	 * The Query Loop and the blocks WordPress draws.
	 *
	 * @var WPBun_AI_Builder_Pattern_Query
	 */
	private $query;

	/**
	 * Fields of the entry in view.
	 *
	 * @var WPBun_AI_Builder_Pattern_Fields
	 */
	private $fields;

	/**
	 * Set up the helper for one section.
	 *
	 * @param array    $content The section's content.
	 * @param array    $site    The site's facts.
	 * @param callable $photos  fn( array $photo ): array with `url` and `id` (0 when not in the media library).
	 * @param string   $key     The section key, or ''.
	 * @param string   $anchor  The section anchor, or ''.
	 */
	public function __construct( array $content, array $site, callable $photos, string $key = '', string $anchor = '' ) {
		$this->content = new WPBun_AI_Builder_Pattern_Content( $content, $site );
		$this->layout  = new WPBun_AI_Builder_Pattern_Layout( $key, $anchor );
		$this->text    = new WPBun_AI_Builder_Pattern_Text( $key );
		$this->links   = new WPBun_AI_Builder_Pattern_Links( $key );
		$this->media   = new WPBun_AI_Builder_Pattern_Media( $photos );
		$this->query   = new WPBun_AI_Builder_Pattern_Query( $key, $this->layout, $this->text );
		$this->fields  = new WPBun_AI_Builder_Pattern_Fields();
	}

	/**
	 * A value of the content by dotted path (`badge.label`), or the fallback when there is no such value.
	 */
	public function get( string $path, $fallback = null ) {
		return $this->content->get( $path, $fallback );
	}

	/**
	 * A text of the content by dotted path ('' when missing or not text).
	 */
	public function str( string $path ): string {
		return $this->content->str( $path );
	}

	/**
	 * A list of the content by dotted path; only its array items.
	 */
	public function items( string $path ): array {
		return $this->content->items( $path );
	}

	/**
	 * A list of texts of the content by dotted path.
	 */
	public function strings( string $path ): array {
		return $this->content->strings( $path );
	}

	/**
	 * A fact of the site by dotted path, for example `phone` ('' when missing).
	 */
	public function site( string $path ) {
		return $this->content->site( $path );
	}

	/**
	 * A text, escaped for HTML.
	 */
	public function esc( $text ): string {
		return $this->content->esc( $text );
	}

	/**
	 * A link to the site's phone number, or ''.
	 */
	public function tel(): string {
		return $this->content->tel();
	}

	/**
	 * A full-width section, the outermost block of a pattern: class names, the name shown in the editor's list view,
	 * the markup of the blocks inside.
	 */
	public function section( string $class, string $name, array $children ): string {
		return $this->layout->section( $class, $name, $children );
	}

	/**
	 * A group: class names, the markup of the blocks inside, and an id a link can point at ('' for none).
	 */
	public function group( string $class, array $children, string $anchor = '' ): string {
		return $this->layout->group( $class, $children, $anchor );
	}

	/**
	 * Columns: class names of the row, and one list of block markup per column.
	 */
	public function columns( string $class, array $columns ): string {
		return $this->layout->columns( $class, $columns );
	}

	/**
	 * A heading ('' for an empty text): plain words, level 1 to 6, class names, the name of this text inside the
	 * section (for update_block_text), and an address when the words are a link.
	 */
	public function heading( string $text, int $level = 2, string $class = '', string $name = '', string $href = '' ): string {
		return $this->text->heading( $text, $level, $class, $name, $href );
	}

	/**
	 * A heading whose words are already HTML (escaped by the caller; only em, strong, br and a).
	 */
	public function heading_html( string $html, int $level = 2, string $class = '', string $name = '' ): string {
		return $this->text->heading_html( $html, $level, $class, $name );
	}

	/**
	 * A paragraph of plain text ('' for an empty text): the words, class names, the name of this text inside the
	 * section.
	 */
	public function text( string $text, string $class = '', string $name = '' ): string {
		return $this->text->text( $text, $class, $name );
	}

	/**
	 * A paragraph whose words are already HTML (escaped by the caller; only em, strong, br and a).
	 */
	public function html( string $html, string $class = '', string $name = '' ): string {
		return $this->text->html( $html, $class, $name );
	}

	/**
	 * A paragraph WordPress fills in when the page is shown: the words stored in the page, the binding source
	 * (`wpbun-ai-builder/copyright`), class names.
	 */
	public function bound( string $text, string $source, string $class = '' ): string {
		return $this->text->bound( $text, $source, $class );
	}

	/**
	 * A link as HTML, for use inside html() and bullets(): the words, and where it goes.
	 */
	public function link( string $label, $href ): string {
		return $this->links->link( $label, $href );
	}

	/**
	 * A list: the items, each HTML already escaped by the caller, and class names.
	 */
	public function bullets( array $items, string $class = '' ): string {
		return $this->text->bullets( $items, $class );
	}

	/**
	 * A question that opens to show its answer.
	 */
	public function details( string $question, string $answer ): string {
		return $this->text->details( $question, $answer );
	}

	/**
	 * A row of buttons, with class names of the row. Each button is array( label, href, class, name ); one without a
	 * label or address is left out.
	 */
	public function buttons( array $buttons, string $class = '' ): string {
		return $this->links->buttons( $buttons, $class );
	}

	/**
	 * A button for buttons() from a content value {label, href}: where it is in the content (`primary`), and class
	 * names of the button.
	 */
	public function cta( string $path, string $class = '' ): array {
		return $this->content->cta( $path, $class );
	}

	/**
	 * The "call us" button for buttons(), or an empty button when the site has no phone number.
	 */
	public function phone_button(): array {
		return $this->content->phone_button();
	}

	/**
	 * A picture ('' when the photo has no address): {src, alt} from the content or {id, alt} for a picture of the
	 * media library, and class names.
	 */
	public function image( $photo, string $class = '' ): string {
		return $this->media->image( $photo, $class );
	}

	/**
	 * The site's latest posts as cards (core's Query Loop): class names by part (`query`, `list`, `card`, `image`,
	 * `date`, `title`, `excerpt`, `empty`), how many posts (1 to 12), the line shown while the site has no posts, the
	 * heading level of a post's title (2 to 4).
	 */
	public function posts( array $classes = array(), int $count = 3, string $empty = '', int $level = 3 ): string {
		return $this->query->posts( $classes, $count, $empty, $level );
	}

	/**
	 * Core blocks WordPress fills in when the page is shown, which a template or a listing section may hold.
	 */
	const DYNAMIC = array(
		'post-title',
		'post-content',
		'post-excerpt',
		'post-featured-image',
		'post-terms',
		'post-author-name',
		'post-navigation-link',
		'query-title',
		'term-description',
		'query-pagination-previous',
		'query-pagination-numbers',
		'query-pagination-next',
		'search',
		'categories',
		'template-part',
	);

	/**
	 * A block WordPress draws itself, one of DYNAMIC ('' for any other): the name without `core/`, block attributes,
	 * class names.
	 */
	public function dynamic( string $name, array $attrs = array(), string $class = '' ): string {
		return $this->query->dynamic( $name, $attrs, $class );
	}

	/**
	 * The date of the post in view, written the way the editor of WordPress 7 saves it.
	 */
	public function post_date( string $class = '' ): string {
		return $this->query->post_date( $class );
	}

	/**
	 * The main part of a template: a group written as `<main>`.
	 */
	public function main( string $class, array $children ): string {
		return $this->layout->main( $class, $children );
	}

	/**
	 * A number for a Query Loop that is the same for the same section and differs between sections; the salt tells two
	 * lists of one section apart.
	 */
	public function query_id( string $salt = '' ): int {
		return $this->query->query_id( $salt );
	}

	/**
	 * Core's Query Loop. Arguments: `type`, `count` (1 to 24), `order`, `order_by`, `offset`, `terms`, `parents`,
	 * `inherit`, `exclude_current`, `id`. Then the blocks inside (post_template(), pagination(), no_results()) and
	 * class names.
	 */
	public function query( array $args, array $children, string $class = '' ): string {
		return $this->query->query( $args, $children, $class );
	}

	/**
	 * What a Query Loop repeats for every post it finds: the blocks of one post, and class names of the list.
	 */
	public function post_template( array $children, string $class = '' ): string {
		return $this->query->post_template( $children, $class );
	}

	/**
	 * The page links under a Query Loop: previous, the page numbers, next.
	 */
	public function pagination( string $class = '' ): string {
		return $this->query->pagination( $class );
	}

	/**
	 * What a Query Loop shows when it finds nothing.
	 */
	public function no_results( array $children ): string {
		return $this->query->no_results( $children );
	}

	/**
	 * A paragraph that shows a field of the entry in view: the post meta key, class names, and the binding source
	 * (`core/post-meta`, or one of this plugin).
	 */
	public function field( string $key, string $class = '', string $source = 'core/post-meta' ): string {
		return $this->fields->field( $key, $class, $source );
	}

	/**
	 * A button whose address is a field of the entry in view: the words, the post meta key, class names of the button
	 * and of the row.
	 */
	public function field_button( string $label, string $key, string $class = '', string $row = '' ): string {
		return $this->fields->field_button( $label, $key, $class, $row );
	}

	/**
	 * A block WordPress fills in itself (site-logo, site-title, site-tagline, navigation).
	 */
	public function site_block( string $name, array $attrs = array() ): string {
		return $this->media->site_block( $name, $attrs );
	}

	/**
	 * Blocks one after the other, empty ones left out.
	 */
	public function join( array $children ): string {
		return WPBun_AI_Builder_Pattern_Layout::join( $children );
	}
}
