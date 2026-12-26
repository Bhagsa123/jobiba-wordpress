<?php
/**
 * The careers page: the block "Jobiba Careers" and the shortcode
 * [jobiba_careers]. Both draw the same thing, in the template the site
 * chose (Jobiba_Careers_Templates; "Classic list" is drawn here):
 *
 *   {page}                    the account's open jobs
 *   {page}?jobiba_job={slug}  one job with its text and an Apply button
 *
 * Apply always goes to the job's page on Jobiba, where people apply.
 *
 * @package Jobiba_Careers
 */

defined( 'ABSPATH' ) || exit;

/**
 * The public careers page.
 */
final class Jobiba_Careers_Page {

	const SHORTCODE = 'jobiba_careers';
	const BLOCK     = 'jobiba/careers';
	const JOB_QUERY = 'jobiba_job';
	/** A list this long gets a search box (when the box is switched on). */
	const SEARCH_FROM = 8;

	/**
	 * The job view of this request, looked up once.
	 *
	 * @var array|null
	 */
	private static $view = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'template_redirect', array( __CLASS__, 'job_view_headers' ) );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
		add_filter( 'document_title_parts', array( __CLASS__, 'title_parts' ) );
	}

	/**
	 * The block, the shortcode and their files.
	 */
	public static function register() {
		wp_register_style( 'jobiba-careers', JOBIBA_CAREERS_URL . 'assets/careers.css', array(), JOBIBA_CAREERS_VERSION );
		wp_register_script( 'jobiba-careers', JOBIBA_CAREERS_URL . 'assets/careers.js', array(), JOBIBA_CAREERS_VERSION, true );
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'shortcode' ) );
		register_block_type(
			JOBIBA_CAREERS_DIR . 'blocks/careers',
			array( 'render_callback' => array( __CLASS__, 'block' ) )
		);
	}

	/**
	 * The job a visitor asked for in the address, or '' for the list.
	 *
	 * @return string
	 */
	public static function requested_job() {
		// A public read of a public job: there is no form and no nonce to check.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET[ self::JOB_QUERY ] ) || ! is_string( $_GET[ self::JOB_QUERY ] ) ) {
			return '';
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$slug = sanitize_key( wp_unslash( $_GET[ self::JOB_QUERY ] ) );
		return preg_match( '/^[a-z0-9][a-z0-9-]{1,200}$/', $slug ) ? $slug : '';
	}

	/**
	 * True when this page holds the careers block or shortcode.
	 *
	 * @param int $post_id A page.
	 * @return bool
	 */
	public static function page_has_careers( $post_id ) {
		$post = $post_id ? get_post( $post_id ) : null;
		if ( ! $post instanceof WP_Post ) {
			return false;
		}
		$settings = jobiba_careers_settings();
		if ( (int) $post->ID === $settings['careers_page'] ) {
			return true;
		}
		return has_shortcode( $post->post_content, self::SHORTCODE ) || has_block( self::BLOCK, $post );
	}

	/**
	 * The page a job opens on: the careers page the owner chose when this page
	 * is another one, else this page. '' = no such page (links then go to Jobiba).
	 *
	 * @return string
	 */
	private static function careers_url() {
		$settings = jobiba_careers_settings();
		$chosen   = $settings['careers_page'];
		$here     = is_singular() ? (int) get_queried_object_id() : 0;
		if ( $here && ( $here === $chosen || self::page_has_careers( $here ) ) ) {
			return (string) get_permalink( $here );
		}
		if ( $chosen && 'publish' === get_post_status( $chosen ) ) {
			return (string) get_permalink( $chosen );
		}
		return '';
	}

	/**
	 * The job view of this request: null for the list.
	 *
	 * @return array|null
	 */
	private static function view() {
		if ( null === self::$view ) {
			$slug       = self::requested_job();
			self::$view = '' === $slug ? array( 'state' => 'list' ) : Jobiba_Careers_Data::job( $slug );
		}
		return 'list' === self::$view['state'] ? null : self::$view;
	}

	/**
	 * True when this request shows one job on a page that holds the careers page.
	 *
	 * @return bool
	 */
	private static function is_job_request() {
		return '' !== self::requested_job() && is_singular() && self::page_has_careers( (int) get_queried_object_id() );
	}

	/**
	 * A job view is a copy of the job's own page on Jobiba: search engines are
	 * told not to index the copy. A job that is no longer open answers 404; one
	 * that could not be read answers 503, never "not found".
	 */
	public static function job_view_headers() {
		if ( ! self::is_job_request() || ! Jobiba_Careers_API::has_key() || headers_sent() ) {
			return;
		}
		$view = self::view();
		header( 'X-Robots-Tag: noindex, follow' );
		if ( $view && 'gone' === $view['state'] ) {
			status_header( 404 );
			nocache_headers();
		} elseif ( $view && 'failed' === $view['state'] ) {
			status_header( 503 );
			header( 'Retry-After: 60' );
			nocache_headers();
		}
	}

	/**
	 * @param array $robots The page's robots directives.
	 * @return array
	 */
	public static function robots( $robots ) {
		if ( self::is_job_request() ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
			unset( $robots['index'] );
		}
		return $robots;
	}

	/**
	 * The browser title of a job view names the job.
	 *
	 * @param array $parts The title's parts.
	 * @return array
	 */
	public static function title_parts( $parts ) {
		if ( self::is_job_request() && Jobiba_Careers_API::has_key() ) {
			$view = self::view();
			if ( $view && 'open' === $view['state'] && ! empty( $view['job']['title'] ) ) {
				$parts['title'] = $view['job']['title'];
			}
		}
		return $parts;
	}

	/**
	 * [jobiba_careers limit="0" search="yes" details="site" layout=""]
	 *
	 * @param array|string $atts The shortcode's attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'limit'   => 0,
				'search'  => 'yes',
				'details' => 'site',
				'layout'  => '',
			),
			is_array( $atts ) ? $atts : array(),
			self::SHORTCODE
		);
		return self::render(
			array(
				'limit'   => (int) $atts['limit'],
				'search'  => ! in_array( strtolower( (string) $atts['search'] ), array( 'no', '0', 'false', 'off' ), true ),
				'details' => 'jobiba' === strtolower( (string) $atts['details'] ) ? 'jobiba' : 'site',
				'layout'  => (string) $atts['layout'],
			),
			false
		);
	}

	/**
	 * The block.
	 *
	 * @param array $attributes The block's attributes.
	 * @return string
	 */
	public static function block( $attributes ) {
		$attributes = is_array( $attributes ) ? $attributes : array();
		return self::render(
			array(
				'limit'   => isset( $attributes['limit'] ) ? (int) $attributes['limit'] : 0,
				'search'  => ! isset( $attributes['search'] ) || (bool) $attributes['search'],
				'details' => isset( $attributes['details'] ) && 'jobiba' === $attributes['details'] ? 'jobiba' : 'site',
				'layout'  => isset( $attributes['layout'] ) && is_string( $attributes['layout'] ) ? $attributes['layout'] : '',
			),
			true
		);
	}

	/**
	 * A note only the site's administrators see.
	 *
	 * @param string $text Plain text.
	 * @return string
	 */
	private static function admin_note( $text ) {
		if ( ! current_user_can( 'manage_options' ) || '' === $text ) {
			return '';
		}
		$link = '<a href="' . esc_url( Jobiba_Careers_Settings::url() ) . '">' . esc_html__( 'Jobiba Careers settings', 'jobiba-careers' ) . '</a>';
		return '<p class="jobiba-careers__admin">' . esc_html( $text ) . ' ' . $link . ' ' . esc_html__( '(Only administrators see this note.)', 'jobiba-careers' ) . '</p>';
	}

	/**
	 * The facts line of one job: place, job type, work mode.
	 *
	 * @param array $job A cleaned job.
	 * @return string Plain text.
	 */
	private static function facts( array $job ) {
		return implode( ' · ', array_filter( array( $job['place'], $job['job_type'], $job['work_mode'] ) ) );
	}

	/**
	 * The wrapper element's attributes for a template (escaped).
	 *
	 * @param string $layout   A template's key.
	 * @param bool   $is_block Drawn as the block (it then takes the block's own classes and styles too).
	 * @return string
	 */
	private static function wrapper( $layout, $is_block ) {
		$look = Jobiba_Careers_Templates::wrapper( $layout );
		if ( $is_block ) {
			$extra = array( 'class' => $look['class'] );
			if ( '' !== $look['style'] ) {
				$extra['style'] = $look['style'];
			}
			return get_block_wrapper_attributes( $extra );
		}
		return 'class="' . esc_attr( $look['class'] ) . '"' . ( '' === $look['style'] ? '' : ' style="' . esc_attr( $look['style'] ) . '"' );
	}

	/**
	 * The careers page.
	 *
	 * @param array $options  limit, search, details, layout ('' = the template chosen in the settings).
	 * @param bool  $is_block Drawn as the block.
	 * @return string
	 */
	private static function render( array $options, $is_block ) {
		wp_enqueue_style( 'jobiba-careers' );

		$settings          = jobiba_careers_settings();
		$options['layout'] = Jobiba_Careers_Templates::layout_key( isset( $options['layout'] ) ? $options['layout'] : '', $settings['layout'] );
		$wrapper           = self::wrapper( $options['layout'], $is_block );

		if ( ! Jobiba_Careers_API::has_key() ) {
			$note = self::admin_note( __( 'Jobiba Careers: add your Jobiba API key to show your open jobs here.', 'jobiba-careers' ) );
			return '' === $note ? '' : '<div ' . $wrapper . '>' . $note . '</div>';
		}

		$base = self::careers_url();
		$view = '' !== $base && self::is_job_request() ? self::view() : null;
		if ( $view ) {
			return '<div ' . $wrapper . '>' . self::render_job( $view, $base, $options['layout'] ) . '</div>';
		}
		return '<div ' . $wrapper . ' data-jobiba-careers>' . self::render_list( $options, $base ) . '</div>';
	}

	/**
	 * The list of open jobs.
	 *
	 * @param array  $options limit, search, details, layout.
	 * @param string $base    The careers page's address, or ''.
	 * @return string
	 */
	private static function render_list( array $options, $base ) {
		$list = Jobiba_Careers_Data::jobs_list();
		$html = '';

		if ( ! $list['ok'] ) {
			// Jobiba could not be read and this site holds no earlier copy: say so, never "no open jobs".
			$html .= '<p class="jobiba-careers__notice">' . esc_html__( 'Our open jobs cannot be shown just now. Please try again in a few minutes.', 'jobiba-careers' ) . '</p>';
			return $html . self::admin_note( $list['message'] );
		}
		if ( $list['stale'] ) {
			$html .= self::admin_note( __( 'Visitors see the list from earlier, because the newest one could not be read.', 'jobiba-careers' ) . ' ' . $list['message'] );
		}

		$jobs = $list['jobs'];
		if ( ! $jobs ) {
			return $html . '<p class="jobiba-careers__notice">' . esc_html__( 'There are no open jobs right now.', 'jobiba-careers' ) . '</p>';
		}

		$limit = $options['limit'] > 0 ? min( 100, $options['limit'] ) : 0;
		$shown = $limit ? array_slice( $jobs, 0, $limit ) : $jobs;
		$total = max( (int) $list['total'], count( $jobs ) );

		if ( 'classic' !== $options['layout'] ) {
			return $html . Jobiba_Careers_Templates::jobs( $options['layout'], $list, $shown, $total, $options, $base ) . self::list_foot( $list, count( $shown ), $total );
		}

		$html .= '<p class="jobiba-careers__count">' . esc_html(
			sprintf(
				/* translators: %s: number of open jobs. */
				_n( '%s open job', '%s open jobs', $total, 'jobiba-careers' ),
				number_format_i18n( $total )
			)
		) . '</p>';

		if ( $options['search'] && count( $shown ) >= self::SEARCH_FROM ) {
			wp_enqueue_script( 'jobiba-careers' );
			$field = wp_unique_id( 'jobiba-careers-search-' );
			$html .= '<p class="jobiba-careers__search"><label for="' . esc_attr( $field ) . '">' . esc_html__( 'Search these jobs', 'jobiba-careers' ) . '</label> ';
			$html .= '<input type="search" id="' . esc_attr( $field ) . '" data-jobiba-search autocomplete="off" placeholder="' . esc_attr__( 'Job title or place', 'jobiba-careers' ) . '"></p>';
			$html .= '<p class="jobiba-careers__notice" data-jobiba-none hidden aria-live="polite">' . esc_html__( 'No job matches these words.', 'jobiba-careers' ) . '</p>';
		}

		$html .= '<ul class="jobiba-careers__list">';
		foreach ( $shown as $job ) {
			$href  = 'site' === $options['details'] && '' !== $base ? add_query_arg( self::JOB_QUERY, $job['slug'], $base ) : $job['url'];
			$own   = 'site' === $options['details'] && '' !== $base;
			$facts = self::facts( $job );
			$html .= '<li class="jobiba-careers__item" data-jobiba-job="' . esc_attr( strtolower( $job['title'] . ' ' . $facts ) ) . '">';
			$html .= '<div class="jobiba-careers__main">';
			$html .= '<a class="jobiba-careers__title" href="' . esc_url( $href ) . '"' . ( $own ? '' : ' target="_blank" rel="noopener"' ) . '>' . esc_html( $job['title'] ) . '</a>';
			if ( $job['is_new'] ) {
				$html .= ' <span class="jobiba-careers__new">' . esc_html__( 'New', 'jobiba-careers' ) . '</span>';
			}
			if ( '' !== $facts ) {
				$html .= '<span class="jobiba-careers__facts">' . esc_html( $facts ) . '</span>';
			}
			if ( '' !== $job['pay'] ) {
				$html .= '<span class="jobiba-careers__pay">' . esc_html( $job['pay'] ) . '</span>';
			}
			$html .= '</div>';
			$html .= '<a class="jobiba-careers__apply wp-element-button" href="' . esc_url( $job['apply_url'] ) . '" target="_blank" rel="noopener"';
			/* translators: %s: job title. */
			$html .= ' aria-label="' . esc_attr( sprintf( __( 'Apply for %s (opens Jobiba in a new tab)', 'jobiba-careers' ), $job['title'] ) ) . '">' . esc_html__( 'Apply', 'jobiba-careers' ) . '</a>';
			$html .= '</li>';
		}
		$html .= '</ul>';

		return $html . self::list_foot( $list, count( $shown ), $total );
	}

	/**
	 * What every template ends with: how many jobs are listed, where people
	 * apply, and the link to Jobiba when the site owner switched it on.
	 *
	 * @param array $list  From Jobiba_Careers_Data::jobs_list().
	 * @param int   $shown Jobs on the page.
	 * @param int   $total All open jobs.
	 * @return string
	 */
	private static function list_foot( array $list, $shown, $total ) {
		$html = '';
		if ( $total > $shown && '' !== $list['profile_url'] ) {
			$html .= '<p class="jobiba-careers__more">' . esc_html(
				sprintf(
					/* translators: 1: jobs listed here, 2: all open jobs. */
					__( 'The newest %1$s of %2$s open jobs are listed here.', 'jobiba-careers' ),
					number_format_i18n( $shown ),
					number_format_i18n( $total )
				)
			) . ' <a href="' . esc_url( $list['profile_url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'See all of them on Jobiba', 'jobiba-careers' ) . '</a></p>';
		}

		$html    .= self::apply_note();
		$settings = jobiba_careers_settings();
		if ( $settings['credit'] ) {
			// Shown only when the site owner switched it on in the settings.
			$html .= '<p class="jobiba-careers__credit"><a href="' . esc_url( Jobiba_Careers_API::HOST ) . '" target="_blank" rel="noopener">' . esc_html__( 'Jobs on Jobiba', 'jobiba-careers' ) . '</a></p>';
		}
		return $html;
	}

	/**
	 * Where people apply.
	 *
	 * @return string
	 */
	private static function apply_note() {
		return '<p class="jobiba-careers__note">' . esc_html__( 'You apply on Jobiba. It opens in a new tab.', 'jobiba-careers' ) . '</p>';
	}

	/**
	 * One job.
	 *
	 * @param array  $view   state, job, html.
	 * @param string $base   The careers page's address.
	 * @param string $layout A template's key.
	 * @return string
	 */
	private static function render_job( array $view, $base, $layout = 'classic' ) {
		$back = '<p class="jobiba-careers__back"><a href="' . esc_url( $base ) . '">' . esc_html__( '← All open jobs', 'jobiba-careers' ) . '</a></p>';
		if ( 'open' !== $view['state'] || empty( $view['job'] ) ) {
			$text = 'gone' === $view['state']
				? __( 'This job is no longer open.', 'jobiba-careers' )
				: __( 'This job cannot be shown just now. Please try again in a minute.', 'jobiba-careers' );
			return '<p class="jobiba-careers__notice">' . esc_html( $text ) . '</p>' . $back;
		}
		$job = $view['job'];
		if ( 'classic' !== $layout ) {
			return Jobiba_Careers_Templates::job( $job, (string) $view['html'], $back, self::apply_note() );
		}
		$facts = self::facts( $job );
		/* translators: %s: job title. */
		$label = sprintf( __( 'Apply for %s (opens Jobiba in a new tab)', 'jobiba-careers' ), $job['title'] );
		$apply = '<p class="jobiba-careers__actions"><a class="jobiba-careers__apply wp-element-button" href="' . esc_url( $job['apply_url'] ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $label ) . '">' . esc_html__( 'Apply for this job', 'jobiba-careers' ) . '</a></p>';

		$html  = $back;
		$html .= '<h2 class="jobiba-careers__job-title">' . esc_html( $job['title'] ) . '</h2>';
		if ( '' !== $facts ) {
			$html .= '<p class="jobiba-careers__facts">' . esc_html( $facts ) . '</p>';
		}
		if ( '' !== $job['pay'] ) {
			/* translators: %s: pay as the job ad lists it. */
			$html .= '<p class="jobiba-careers__pay">' . esc_html( sprintf( __( 'Pay: %s', 'jobiba-careers' ), $job['pay'] ) ) . '</p>';
		}
		$html .= $apply;
		if ( '' !== $view['html'] ) {
			// Cleaned in Jobiba_Careers_Data::clean_ad(): plain text tags only.
			$html .= '<div class="jobiba-careers__ad">' . $view['html'] . '</div>';
			$html .= $apply;
		}
		return $html . self::apply_note();
	}
}
