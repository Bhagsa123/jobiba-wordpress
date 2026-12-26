<?php
/**
 * The careers page's templates: how the list of open jobs and one job are
 * drawn. "Classic list" is the plain list in the theme's own look (drawn by
 * Jobiba_Careers_Page); the others are drawn here.
 *
 * Every template shows the same jobs with the same facts: a template never
 * adds a fact, a number or a claim of its own. Colours come from the theme
 * unless the site owner picks one colour in the settings; the text on that
 * colour is then black or white, whichever reads better.
 *
 * @package Jobiba_Careers
 */

defined( 'ABSPATH' ) || exit;

/**
 * Templates of the careers page.
 */
final class Jobiba_Careers_Templates {

	const DEFAULT_LAYOUT  = 'board';
	const DEFAULT_CORNERS = 'soft';
	/** A list this long gets a search box (when the box is switched on). */
	const SEARCH_FROM = 5;
	/** A list this long gets filter buttons, when its jobs differ in place or job type. */
	const FILTERS_FROM = 4;
	/** Up to this many places are offered as buttons; more become one select. */
	const PLACE_BUTTONS = 6;

	/**
	 * The templates, in the order the settings show them.
	 *
	 * @return array<string,array{name:string,about:string}>
	 */
	public static function layouts() {
		return array(
			'board'     => array(
				'name'  => __( 'Board', 'jobiba-careers' ),
				'about' => __( 'A panel with your numbers and the search, then one wide card for each job.', 'jobiba-careers' ),
			),
			'cards'     => array(
				'name'  => __( 'Cards', 'jobiba-careers' ),
				'about' => __( 'A grid of cards. The cards fill each row.', 'jobiba-careers' ),
			),
			'places'    => array(
				'name'  => __( 'By place', 'jobiba-careers' ),
				'about' => __( 'The jobs grouped under the place each one is in.', 'jobiba-careers' ),
			),
			'spotlight' => array(
				'name'  => __( 'Spotlight', 'jobiba-careers' ),
				'about' => __( 'Your newest job in a large panel, the others in a short list.', 'jobiba-careers' ),
			),
			'classic'   => array(
				'name'  => __( 'Classic list', 'jobiba-careers' ),
				'about' => __( 'A plain list that takes everything from your theme.', 'jobiba-careers' ),
			),
		);
	}

	/**
	 * A template's key, or the default for anything else.
	 *
	 * @param mixed  $value    What was stored or sent.
	 * @param string $fallback The key to use for an unknown value.
	 * @return string
	 */
	public static function layout_key( $value, $fallback = self::DEFAULT_LAYOUT ) {
		$key = is_string( $value ) ? strtolower( trim( $value ) ) : '';
		return in_array( $key, array( 'board', 'cards', 'places', 'spotlight', 'classic' ), true ) ? $key : $fallback;
	}

	/**
	 * The corner styles.
	 *
	 * @return array<string,string>
	 */
	public static function corners() {
		return array(
			'soft'   => __( 'Soft', 'jobiba-careers' ),
			'round'  => __( 'Round', 'jobiba-careers' ),
			'square' => __( 'Square', 'jobiba-careers' ),
		);
	}

	/**
	 * A corner style's key, or the default.
	 *
	 * @param mixed $value What was stored or sent.
	 * @return string
	 */
	public static function corners_key( $value ) {
		$key = is_string( $value ) ? strtolower( trim( $value ) ) : '';
		return in_array( $key, array( 'soft', 'round', 'square' ), true ) ? $key : self::DEFAULT_CORNERS;
	}

	/**
	 * A colour as #rrggbb, or '' (= the theme's own colours).
	 *
	 * @param mixed $value What was stored or sent.
	 * @return string
	 */
	public static function clean_colour( $value ) {
		$text = is_string( $value ) ? strtolower( trim( $value ) ) : '';
		if ( preg_match( '/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $text, $short ) ) {
			return '#' . $short[1] . $short[1] . $short[2] . $short[2] . $short[3] . $short[3];
		}
		return preg_match( '/^#[0-9a-f]{6}$/', $text ) ? $text : '';
	}

	/**
	 * How bright a colour is, 0 (black) to 1 (white), the way contrast is measured.
	 *
	 * @param string $hex #rrggbb.
	 * @return float
	 */
	private static function luminance( $hex ) {
		$sum = 0.0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $index => $weight ) {
			$part = hexdec( substr( $hex, 1 + 2 * $index, 2 ) ) / 255;
			$sum += $weight * ( $part <= 0.03928 ? $part / 12.92 : pow( ( $part + 0.055 ) / 1.055, 2.4 ) );
		}
		return $sum;
	}

	/**
	 * The text colour that reads on a colour: white or black, whichever has
	 * the larger contrast with it (always 4.5 to 1 or more).
	 *
	 * @param string $hex #rrggbb.
	 * @return string
	 */
	public static function on_colour( $hex ) {
		$light = self::luminance( $hex );
		return ( 1.05 / ( $light + 0.05 ) ) >= ( ( $light + 0.05 ) / 0.05 ) ? '#ffffff' : '#000000';
	}

	/**
	 * The wrapper's classes and inline style for a template.
	 *
	 * @param string $layout A template's key.
	 * @return array{class:string,style:string}
	 */
	public static function wrapper( $layout ) {
		if ( 'classic' === $layout ) {
			return array(
				'class' => 'jobiba-careers',
				'style' => '',
			);
		}
		$settings = jobiba_careers_settings();
		$classes  = array( 'jobiba-careers', 'jbc', 'jbc--' . $layout, 'jbc--' . $settings['corners'] );
		$style    = '';
		if ( '' !== $settings['accent'] ) {
			$classes[] = 'jbc--accent';
			$style     = '--jbc-accent:' . $settings['accent'] . ';--jbc-on-accent:' . self::on_colour( $settings['accent'] );
		}
		return array(
			'class' => implode( ' ', $classes ),
			'style' => $style,
		);
	}

	/**
	 * A small line drawing. Drawn here, loaded from nowhere.
	 *
	 * @param string $name place | type | mode | pay | search | arrow | out.
	 * @return string
	 */
	public static function icon( $name ) {
		$shapes = array(
			'place'  => '<path d="M12 21s-6.5-5.7-6.5-10.6a6.5 6.5 0 0 1 13 0C18.5 15.3 12 21 12 21z"/><circle cx="12" cy="10.4" r="2.3"/>',
			'type'   => '<rect x="3.5" y="7.5" width="17" height="12" rx="2"/><path d="M9 7.5V6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v1.5M3.5 13h17"/>',
			'mode'   => '<path d="M4.5 20V7.2L12 3.5l7.5 3.7V20M9.5 20v-5.5h5V20M2.5 20h19"/>',
			'pay'    => '<rect x="3" y="6.5" width="18" height="11" rx="2"/><circle cx="12" cy="12" r="2.4"/><path d="M6.6 9.6v.01M17.4 14.4v.01"/>',
			'search' => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>',
			'arrow'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
			'out'    => '<path d="M10 5H6a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-4M14 5h5v5M19 5l-8 8"/>',
		);
		if ( ! isset( $shapes[ $name ] ) ) {
			return '';
		}
		return '<svg class="jbc-ico jbc-ico--' . $name . '" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $shapes[ $name ] . '</svg>';
	}

	/**
	 * Text in lower case, for the search and the filters.
	 *
	 * @param string $text Any text.
	 * @return string
	 */
	public static function key( $text ) {
		$text = trim( (string) $text );
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text ) : strtolower( $text );
	}

	/**
	 * The first letter of a job title, for the small tile beside it.
	 *
	 * @param string $title A job title.
	 * @return string
	 */
	private static function letter( $title ) {
		$found = preg_match( '/[\p{L}\p{N}]/u', (string) $title, $match );
		if ( ! $found || ! isset( $match[0] ) ) {
			return '';
		}
		return function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $match[0] ) : strtoupper( $match[0] );
	}

	/**
	 * The small tile beside a job: its first letter, else a drawing.
	 *
	 * @param array $job A cleaned job.
	 * @return string
	 */
	private static function tile( array $job ) {
		$letter = self::letter( $job['title'] );
		return '<span class="jbc-tile" aria-hidden="true">' . ( '' === $letter ? self::icon( 'type' ) : esc_html( $letter ) ) . '</span>';
	}

	/**
	 * "New", when Jobiba marks the job as new.
	 *
	 * @param array $job A cleaned job.
	 * @return string
	 */
	private static function badge( array $job ) {
		return $job['is_new'] ? ' <span class="jbc-new">' . esc_html__( 'New', 'jobiba-careers' ) . '</span>' : '';
	}

	/**
	 * Place, job type and work mode, each with its drawing.
	 *
	 * @param array  $job   A cleaned job.
	 * @param string $class More classes for the list.
	 * @return string
	 */
	private static function meta( array $job, $class = '' ) {
		$parts = '';
		foreach ( array(
			'place' => $job['place'],
			'type'  => $job['job_type'],
			'mode'  => $job['work_mode'],
		) as $name => $value ) {
			if ( '' !== (string) $value ) {
				$parts .= '<li>' . self::icon( $name ) . '<span>' . esc_html( $value ) . '</span></li>';
			}
		}
		return '' === $parts ? '' : '<ul class="jbc-meta' . ( '' === $class ? '' : ' ' . esc_attr( $class ) ) . '">' . $parts . '</ul>';
	}

	/**
	 * The pay, exactly as the job ad lists it.
	 *
	 * @param array $job A cleaned job.
	 * @return string
	 */
	private static function pay( array $job ) {
		if ( '' === (string) $job['pay'] ) {
			return '';
		}
		return '<p class="jbc-pay">' . self::icon( 'pay' ) . '<span class="jbc-sr">' . esc_html__( 'Pay:', 'jobiba-careers' ) . ' </span><span>' . esc_html( $job['pay'] ) . '</span></p>';
	}

	/**
	 * The Apply button. It always opens the job on Jobiba.
	 *
	 * @param array  $job   A cleaned job.
	 * @param string $words The button's words.
	 * @return string
	 */
	private static function apply( array $job, $words ) {
		/* translators: %s: job title. */
		$label = sprintf( __( 'Apply for %s (opens Jobiba in a new tab)', 'jobiba-careers' ), $job['title'] );
		return '<a class="jbc-btn jobiba-careers__apply wp-element-button" href="' . esc_url( $job['apply_url'] ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $label ) . '">' . esc_html( $words ) . self::icon( 'out' ) . '</a>';
	}

	/**
	 * Where a job's title leads: its view on this site, or the job on Jobiba.
	 *
	 * @param array  $job     A cleaned job.
	 * @param array  $options The page's options.
	 * @param string $base    The careers page's address, or ''.
	 * @return array{href:string,attrs:string,own:bool}
	 */
	private static function link( array $job, array $options, $base ) {
		$own = 'site' === $options['details'] && '' !== $base;
		return array(
			'href'  => $own ? add_query_arg( Jobiba_Careers_Page::JOB_QUERY, $job['slug'], $base ) : $job['url'],
			'attrs' => $own ? '' : ' target="_blank" rel="noopener"',
			'own'   => $own,
		);
	}

	/**
	 * A job's title as a heading with its link.
	 *
	 * @param array  $job  A cleaned job.
	 * @param array  $link From link().
	 * @param string $tag  h2 | h3 | h4.
	 * @return string
	 */
	private static function title( array $job, array $link, $tag ) {
		$tag = in_array( $tag, array( 'h2', 'h3', 'h4' ), true ) ? $tag : 'h3';
		return '<' . $tag . ' class="jbc-title"><a href="' . esc_url( $link['href'] ) . '"' . $link['attrs'] . '>' . esc_html( $job['title'] ) . '</a>' . self::badge( $job ) . '</' . $tag . '>';
	}

	/**
	 * "View job": the same place the title leads to.
	 *
	 * @param array $job  A cleaned job.
	 * @param array $link From link().
	 * @return string
	 */
	private static function more( array $job, array $link ) {
		/* translators: %s: job title. */
		$label = sprintf( __( 'View the job %s', 'jobiba-careers' ), $job['title'] );
		return '<a class="jbc-more" href="' . esc_url( $link['href'] ) . '"' . $link['attrs'] . ' aria-label="' . esc_attr( $label ) . '">' . esc_html__( 'View job', 'jobiba-careers' ) . self::icon( 'arrow' ) . '</a>';
	}

	/**
	 * What the search and the filters read from one job.
	 *
	 * @param array $job A cleaned job.
	 * @return string Attributes, already escaped.
	 */
	private static function marks( array $job ) {
		$text = self::key( implode( ' ', array_filter( array( $job['title'], $job['place'], $job['job_type'], $job['work_mode'] ) ) ) );
		return ' data-jobiba-job="' . esc_attr( $text ) . '" data-jobiba-place="' . esc_attr( self::key( $job['place'] ) ) . '" data-jobiba-type="' . esc_attr( self::key( $job['job_type'] ) ) . '"';
	}

	/**
	 * A count in a sentence, with the number in its own element.
	 *
	 * @param string $sentence A translated sentence that holds {n}.
	 * @param int    $number   The count.
	 * @return string
	 */
	private static function counted( $sentence, $number ) {
		return str_replace( '{n}', '<strong>' . esc_html( number_format_i18n( $number ) ) . '</strong>', esc_html( $sentence ) );
	}

	/**
	 * How often each value of one fact occurs, most often first.
	 *
	 * @param array  $jobs  Cleaned jobs.
	 * @param string $field place | job_type.
	 * @return array<string,array{label:string,count:int}> Keyed by the lower-case value.
	 */
	private static function tally( array $jobs, $field ) {
		$found = array();
		foreach ( $jobs as $job ) {
			$label = trim( (string) $job[ $field ] );
			if ( '' === $label ) {
				continue;
			}
			$key = self::key( $label );
			if ( ! isset( $found[ $key ] ) ) {
				$found[ $key ] = array(
					'label' => $label,
					'count' => 0,
				);
			}
			++$found[ $key ]['count'];
		}
		uasort(
			$found,
			static function ( $one, $two ) {
				return $two['count'] === $one['count'] ? strcmp( $one['label'], $two['label'] ) : $two['count'] - $one['count'];
			}
		);
		return $found;
	}

	/**
	 * One row of filter buttons (or one select, for a long list of places).
	 *
	 * @param string $kind   place | type.
	 * @param string $label  The row's name, for a screen reader.
	 * @param string $all    The words of "all".
	 * @param array  $values From tally().
	 * @return string
	 */
	private static function filter_row( $kind, $label, $all, array $values ) {
		if ( count( $values ) < 2 ) {
			return '';
		}
		if ( 'place' === $kind && count( $values ) > self::PLACE_BUTTONS ) {
			$field = wp_unique_id( 'jobiba-careers-place-' );
			$html  = '<p class="jbc-pick"><label class="jbc-sr" for="' . esc_attr( $field ) . '">' . esc_html( $label ) . '</label>';
			$html .= '<select id="' . esc_attr( $field ) . '" class="jbc-select" data-jobiba-filter="' . esc_attr( $kind ) . '"><option value="">' . esc_html( $all ) . '</option>';
			foreach ( $values as $key => $value ) {
				$html .= '<option value="' . esc_attr( $key ) . '">' . esc_html( $value['label'] . ' (' . number_format_i18n( $value['count'] ) . ')' ) . '</option>';
			}
			return $html . '</select></p>';
		}
		$html  = '<div class="jbc-chips" role="group" aria-label="' . esc_attr( $label ) . '">';
		$html .= '<button type="button" class="jbc-chip" data-jobiba-filter="' . esc_attr( $kind ) . '" data-jobiba-value="" aria-pressed="true">' . esc_html( $all ) . '</button>';
		foreach ( $values as $key => $value ) {
			$html .= '<button type="button" class="jbc-chip" data-jobiba-filter="' . esc_attr( $kind ) . '" data-jobiba-value="' . esc_attr( $key ) . '" aria-pressed="false">' . esc_html( $value['label'] ) . ' <span class="jbc-chip__n">' . esc_html( number_format_i18n( $value['count'] ) ) . '</span></button>';
		}
		return $html . '</div>';
	}

	/**
	 * The search box and the filters. They only hide jobs that are already
	 * on the page; nothing is sent anywhere. Without scripts the page shows
	 * every job, so the tools stay hidden until the page's script starts.
	 *
	 * @param array $jobs    The jobs on the page.
	 * @param array $options The page's options.
	 * @param bool  $places  Offer the places as a filter.
	 * @return string
	 */
	private static function tools( array $jobs, array $options, $places = true ) {
		if ( ! $options['search'] ) {
			return '';
		}
		$count  = count( $jobs );
		$search = '';
		if ( $count >= self::SEARCH_FROM ) {
			$field   = wp_unique_id( 'jobiba-careers-search-' );
			$search  = '<p class="jbc-search"><label class="jbc-sr" for="' . esc_attr( $field ) . '">' . esc_html__( 'Search these jobs', 'jobiba-careers' ) . '</label>' . self::icon( 'search' );
			$search .= '<input type="search" id="' . esc_attr( $field ) . '" data-jobiba-search autocomplete="off" placeholder="' . esc_attr__( 'Job title or place', 'jobiba-careers' ) . '"></p>';
		}
		$filters = '';
		if ( $count >= self::FILTERS_FROM ) {
			if ( $places ) {
				$filters .= self::filter_row( 'place', __( 'Place', 'jobiba-careers' ), __( 'All places', 'jobiba-careers' ), self::tally( $jobs, 'place' ) );
			}
			$filters .= self::filter_row( 'type', __( 'Job type', 'jobiba-careers' ), __( 'All job types', 'jobiba-careers' ), self::tally( $jobs, 'job_type' ) );
		}
		if ( '' === $search && '' === $filters ) {
			return '';
		}
		wp_enqueue_script( 'jobiba-careers' );
		// The block editor draws this list without the page's script: show the tools there as visitors will see them.
		$shown = defined( 'REST_REQUEST' ) && REST_REQUEST;
		/* translators: 1: jobs that match, 2: jobs on the page. */
		$showing = sprintf( __( 'Showing %1$s of %2$s jobs', 'jobiba-careers' ), '{n}', number_format_i18n( $count ) );
		$html    = '<div class="jbc-tools" data-jobiba-tools' . ( $shown ? '' : ' hidden' ) . '>' . $search;
		$html   .= '' === $filters ? '' : '<div class="jbc-filters">' . $filters . '</div>';
		$html   .= '<p class="jbc-shown"><span data-jobiba-shown aria-live="polite" data-jobiba-text="' . esc_attr( $showing ) . '" data-jobiba-nomatch="' . esc_attr__( 'No job matches.', 'jobiba-careers' ) . '"></span> ';
		$html   .= '<button type="button" class="jbc-reset" data-jobiba-reset hidden>' . esc_html__( 'Show all jobs', 'jobiba-careers' ) . '</button></p>';
		return $html . '</div>';
	}

	/**
	 * The heading above a list: whose jobs these are.
	 *
	 * @param array $list From Jobiba_Careers_Data::jobs_list().
	 * @return string Plain text.
	 */
	private static function heading( array $list ) {
		if ( '' === (string) $list['company'] ) {
			return __( 'Open jobs', 'jobiba-careers' );
		}
		/* translators: %s: company name. */
		return sprintf( __( 'Open jobs at %s', 'jobiba-careers' ), $list['company'] );
	}

	/**
	 * "6 open jobs".
	 *
	 * @param int $total All open jobs.
	 * @return string A sentence that holds {n}.
	 */
	private static function total_words( $total ) {
		/* translators: %s: number of open jobs. */
		return sprintf( _n( '%s open job', '%s open jobs', $total, 'jobiba-careers' ), '{n}' );
	}

	/**
	 * One job as a wide row.
	 *
	 * @param array  $job     A cleaned job.
	 * @param array  $options The page's options.
	 * @param string $base    The careers page's address, or ''.
	 * @param string $tag     The title's heading level.
	 * @param bool   $tile    Draw the letter tile.
	 * @return string
	 */
	private static function row( array $job, array $options, $base, $tag = 'h3', $tile = true ) {
		$link  = self::link( $job, $options, $base );
		$html  = '<li class="jbc-row"' . self::marks( $job ) . '>';
		$html .= $tile ? self::tile( $job ) : '';
		$html .= '<div class="jbc-row__main">' . self::title( $job, $link, $tag ) . self::meta( $job ) . self::pay( $job ) . '</div>';
		$html .= '<div class="jbc-row__side">' . self::apply( $job, __( 'Apply', 'jobiba-careers' ) ) . '</div>';
		return $html . '</li>';
	}

	/**
	 * Board: a panel with the numbers and the tools, then one row for each job.
	 *
	 * @param array  $list    From Jobiba_Careers_Data::jobs_list().
	 * @param array  $jobs    The jobs on the page.
	 * @param int    $total   All open jobs.
	 * @param array  $options The page's options.
	 * @param string $base    The careers page's address, or ''.
	 * @return string
	 */
	private static function board( array $list, array $jobs, $total, array $options, $base ) {
		$stats = '<li>' . self::counted( self::total_words( $total ), $total ) . '</li>';
		if ( $total === count( $jobs ) ) {
			// These two are counted from the jobs on the page, so they are shown only when the page holds every open job.
			$places = count( self::tally( $jobs, 'place' ) );
			$new    = count(
				array_filter(
					$jobs,
					static function ( $job ) {
						return ! empty( $job['is_new'] );
					}
				)
			);
			if ( $places > 1 ) {
				/* translators: %s: number of places. */
				$stats .= '<li>' . self::counted( sprintf( _n( '%s place', '%s places', $places, 'jobiba-careers' ), '{n}' ), $places ) . '</li>';
			}
			if ( $new > 0 ) {
				/* translators: %s: number of new jobs. */
				$stats .= '<li>' . self::counted( sprintf( _n( '%s new job', '%s new jobs', $new, 'jobiba-careers' ), '{n}' ), $new ) . '</li>';
			}
		}
		$html  = '<div class="jbc-hero"><div class="jbc-hero__text"><h2 class="jbc-heading">' . esc_html( self::heading( $list ) ) . '</h2>';
		$html .= '<ul class="jbc-stats">' . $stats . '</ul></div>' . self::tools( $jobs, $options ) . '</div>';
		$html .= '<ul class="jbc-rows">';
		foreach ( $jobs as $job ) {
			$html .= self::row( $job, $options, $base );
		}
		return $html . '</ul>';
	}

	/**
	 * The heading and the count above the Cards and By place templates.
	 *
	 * @param array $list  From Jobiba_Careers_Data::jobs_list().
	 * @param int   $total All open jobs.
	 * @return string
	 */
	private static function head( array $list, $total ) {
		return '<div class="jbc-head"><h2 class="jbc-heading">' . esc_html( self::heading( $list ) ) . '</h2><p class="jbc-count">' . self::counted( self::total_words( $total ), $total ) . '</p></div>';
	}

	/**
	 * Cards: a grid.
	 *
	 * @param array  $list    From Jobiba_Careers_Data::jobs_list().
	 * @param array  $jobs    The jobs on the page.
	 * @param int    $total   All open jobs.
	 * @param array  $options The page's options.
	 * @param string $base    The careers page's address, or ''.
	 * @return string
	 */
	private static function cards( array $list, array $jobs, $total, array $options, $base ) {
		$html = self::head( $list, $total ) . self::tools( $jobs, $options ) . '<ul class="jbc-grid">';
		foreach ( $jobs as $job ) {
			$link  = self::link( $job, $options, $base );
			$html .= '<li class="jbc-card"' . self::marks( $job ) . '>';
			$html .= '<div class="jbc-card__top">' . self::tile( $job ) . self::badge( $job ) . '</div>';
			$html .= self::title( array_merge( $job, array( 'is_new' => false ) ), $link, 'h3' ) . self::meta( $job, 'jbc-meta--stack' ) . self::pay( $job );
			$html .= '<div class="jbc-card__foot">' . self::apply( $job, __( 'Apply', 'jobiba-careers' ) ) . self::more( $job, $link ) . '</div></li>';
		}
		return $html . '</ul>';
	}

	/**
	 * By place: the jobs under the place each one is in, as Jobiba lists it.
	 *
	 * @param array  $list    From Jobiba_Careers_Data::jobs_list().
	 * @param array  $jobs    The jobs on the page.
	 * @param int    $total   All open jobs.
	 * @param array  $options The page's options.
	 * @param string $base    The careers page's address, or ''.
	 * @return string
	 */
	private static function places( array $list, array $jobs, $total, array $options, $base ) {
		$groups = array();
		foreach ( self::tally( $jobs, 'place' ) as $key => $value ) {
			$groups[ $key ] = array(
				'label' => $value['label'],
				'jobs'  => array(),
			);
		}
		$other = array();
		foreach ( $jobs as $job ) {
			$key = self::key( $job['place'] );
			if ( '' !== $key && isset( $groups[ $key ] ) ) {
				$groups[ $key ]['jobs'][] = $job;
			} else {
				$other[] = $job;
			}
		}
		if ( $other ) {
			$groups[''] = array(
				'label' => __( 'Place not listed', 'jobiba-careers' ),
				'jobs'  => $other,
			);
		}

		$nav  = '';
		$body = '';
		foreach ( $groups as $key => $group ) {
			$id    = wp_unique_id( 'jobiba-careers-place-' );
			$count = count( $group['jobs'] );
			$nav  .= '<li><a class="jbc-chip" href="#' . esc_attr( $id ) . '">' . ( '' === $key ? '' : self::icon( 'place' ) ) . esc_html( $group['label'] ) . ' <span class="jbc-chip__n">' . esc_html( number_format_i18n( $count ) ) . '</span></a></li>';
			/* translators: %s: number of open jobs. */
			$words = sprintf( _n( '%s open job', '%s open jobs', $count, 'jobiba-careers' ), number_format_i18n( $count ) );
			$body .= '<section class="jbc-group" id="' . esc_attr( $id ) . '" data-jobiba-group><h3 class="jbc-group__title">' . ( '' === $key ? '' : self::icon( 'place' ) ) . '<span>' . esc_html( $group['label'] ) . '</span> <span class="jbc-group__n">' . esc_html( $words ) . '</span></h3><ul class="jbc-rows jbc-rows--plain">';
			foreach ( $group['jobs'] as $job ) {
				// The place is the group's heading: the row lists the other facts.
				$body .= self::row( array_merge( $job, array( 'place' => '' ) ), $options, $base, 'h4', false );
			}
			$body .= '</ul></section>';
		}
		$html = self::head( $list, $total ) . self::tools( $jobs, $options, false );
		if ( count( $groups ) > 1 ) {
			$html .= '<nav class="jbc-places" aria-label="' . esc_attr__( 'Places', 'jobiba-careers' ) . '"><ul class="jbc-chips">' . $nav . '</ul></nav>';
		}
		return $html . $body;
	}

	/**
	 * Spotlight: the newest job in a large panel, the others in a short list.
	 *
	 * @param array  $jobs    The jobs on the page, newest first.
	 * @param int    $total   All open jobs.
	 * @param array  $options The page's options.
	 * @param string $base    The careers page's address, or ''.
	 * @return string
	 */
	private static function spotlight( array $jobs, $total, array $options, $base ) {
		$first = $jobs[0];
		$rest  = array_slice( $jobs, 1 );
		$link  = self::link( $first, $options, $base );
		if ( $total > 1 ) {
			/* translators: %s: number of open jobs. */
			$eyebrow = sprintf( _n( 'The newest of %s open job', 'The newest of %s open jobs', $total, 'jobiba-careers' ), number_format_i18n( $total ) );
		} else {
			$eyebrow = __( 'Our open job', 'jobiba-careers' );
		}
		$html  = '<div class="jbc-spot"' . self::marks( $first ) . '><p class="jbc-eyebrow">' . esc_html( $eyebrow ) . '</p>';
		$html .= self::title( $first, $link, 'h2' ) . self::meta( $first ) . self::pay( $first );
		$html .= '<p class="jbc-spot__actions">' . self::apply( $first, __( 'Apply for this job', 'jobiba-careers' ) ) . self::more( $first, $link ) . '</p></div>';
		if ( ! $rest ) {
			return $html;
		}
		$html .= '<div class="jbc-head"><h2 class="jbc-heading">' . esc_html__( 'More open jobs', 'jobiba-careers' ) . '</h2></div>' . self::tools( $jobs, $options ) . '<ul class="jbc-rows jbc-rows--plain">';
		foreach ( $rest as $job ) {
			$html .= self::row( $job, $options, $base, 'h3', false );
		}
		return $html . '</ul>';
	}

	/**
	 * The list of open jobs in one of the templates drawn here.
	 *
	 * @param string $layout  board | cards | places | spotlight.
	 * @param array  $list    From Jobiba_Careers_Data::jobs_list().
	 * @param array  $jobs    The jobs on the page (never empty).
	 * @param int    $total   All open jobs.
	 * @param array  $options The page's options.
	 * @param string $base    The careers page's address, or ''.
	 * @return string
	 */
	public static function jobs( $layout, array $list, array $jobs, $total, array $options, $base ) {
		if ( 'cards' === $layout ) {
			return self::cards( $list, $jobs, $total, $options, $base );
		}
		if ( 'places' === $layout ) {
			return self::places( $list, $jobs, $total, $options, $base );
		}
		if ( 'spotlight' === $layout ) {
			return self::spotlight( $jobs, $total, $options, $base );
		}
		return self::board( $list, $jobs, $total, $options, $base );
	}

	/**
	 * One job, in the look of the templates drawn here.
	 *
	 * @param array  $job  A cleaned job.
	 * @param string $ad   The ad's text (already cleaned), or ''.
	 * @param string $back The link back to the list (already built).
	 * @param string $note The sentence about where people apply (already built).
	 * @return string
	 */
	public static function job( array $job, $ad, $back, $note ) {
		$apply = self::apply( $job, __( 'Apply for this job', 'jobiba-careers' ) );
		$html  = $back . '<div class="jbc-jobhead"><div class="jbc-jobhead__main">';
		$html .= '<h2 class="jbc-title jobiba-careers__job-title">' . esc_html( $job['title'] ) . self::badge( $job ) . '</h2>' . self::meta( $job ) . self::pay( $job );
		$html .= '</div><div class="jbc-jobhead__side">' . $apply . $note . '</div></div>';
		if ( '' !== $ad ) {
			// Cleaned in Jobiba_Careers_Data::clean_ad(): plain text tags only.
			$html .= '<div class="jbc-ad jobiba-careers__ad">' . $ad . '</div>';
			$html .= '<div class="jbc-applybar"><p class="jbc-applybar__title">' . esc_html( $job['title'] ) . '</p>' . $apply . '</div>';
		}
		return $html;
	}

	/**
	 * A small drawing of a template, for the settings screen.
	 *
	 * @param string $layout A template's key.
	 * @return string
	 */
	public static function art( $layout ) {
		return '<span class="jobiba-careers-art jobiba-careers-art--' . esc_attr( self::layout_key( $layout ) ) . '" aria-hidden="true"><i></i><i></i><i></i><i></i></span>';
	}
}
