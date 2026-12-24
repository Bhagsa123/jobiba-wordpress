<?php
/**
 * Jobs written in WordPress and posted on Jobiba.
 *
 * A job is a post of a type nobody but the people who may post jobs can see
 * (it has no public page of its own on this site: the careers page lists what
 * is OPEN ON JOBIBA). Publishing sends the job to Jobiba; Jobiba decides
 * whether it goes live (its free jobs, the account's plan and the review by a
 * person all apply there). Moving a job out of "Published" closes it on Jobiba.
 *
 * @package Jobiba_Careers
 */

defined( 'ABSPATH' ) || exit;

/**
 * The job post type and its hand-over to Jobiba.
 */
final class Jobiba_Careers_Jobs {

	const POST_TYPE = 'jobiba_job';
	const NONCE     = 'jobiba_careers_job';
	/** Seconds between two status reads for the jobs list. */
	const STATES_EVERY = 120;

	const JOB_TYPES = array( 'FULL_TIME', 'PART_TIME', 'CONTRACT', 'INTERNSHIP', 'FREELANCE' );
	const WORK_MODES = array( 'ONSITE', 'HYBRID', 'REMOTE' );
	const LEVELS     = array( 'ENTRY', 'MID', 'SENIOR', 'LEAD', 'EXECUTIVE' );
	const PERIODS    = array( 'HOUR', 'DAY', 'WEEK', 'MONTH', 'YEAR' );

	/**
	 * True while this class changes a post itself (so its own change is not handled as a person's).
	 *
	 * @var bool
	 */
	private static $busy = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'add_meta_boxes_' . self::POST_TYPE, array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'saved' ), 10, 2 );
		add_action( 'transition_post_status', array( __CLASS__, 'status_changed' ), 10, 3 );
		add_action( 'before_delete_post', array( __CLASS__, 'before_delete' ) );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_action( 'load-edit.php', array( __CLASS__, 'refresh_states' ) );
		add_filter( 'enter_title_here', array( __CLASS__, 'title_placeholder' ), 10, 2 );
		add_filter( 'post_updated_messages', array( __CLASS__, 'updated_messages' ) );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
	}

	/**
	 * The post type.
	 */
	public static function register() {
		$cap = jobiba_careers_jobs_capability();
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'               => __( 'Jobs', 'jobiba-careers' ),
					'singular_name'      => __( 'Job', 'jobiba-careers' ),
					'menu_name'          => __( 'Jobiba', 'jobiba-careers' ),
					'all_items'          => __( 'Jobs', 'jobiba-careers' ),
					'add_new'            => __( 'Post a job', 'jobiba-careers' ),
					'add_new_item'       => __( 'Post a job', 'jobiba-careers' ),
					'edit_item'          => __( 'Edit job', 'jobiba-careers' ),
					'new_item'           => __( 'New job', 'jobiba-careers' ),
					'search_items'       => __( 'Search jobs', 'jobiba-careers' ),
					'not_found'          => __( 'No jobs yet.', 'jobiba-careers' ),
					'not_found_in_trash' => __( 'No jobs in the bin.', 'jobiba-careers' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => false,
				'menu_position'       => 26,
				'menu_icon'           => 'dashicons-businessperson',
				'supports'            => array( 'title', 'editor' ),
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'can_export'          => true,
				'map_meta_cap'        => false,
				'capabilities'        => array(
					'edit_post'              => $cap,
					'read_post'              => $cap,
					'delete_post'            => $cap,
					'edit_posts'             => $cap,
					'edit_others_posts'      => $cap,
					'publish_posts'          => $cap,
					'read_private_posts'     => $cap,
					'delete_posts'           => $cap,
					'delete_private_posts'   => $cap,
					'delete_published_posts' => $cap,
					'delete_others_posts'    => $cap,
					'edit_private_posts'     => $cap,
					'edit_published_posts'   => $cap,
					'create_posts'           => $cap,
				),
			)
		);
	}

	/**
	 * This site's short name inside every reference, made once.
	 *
	 * @return string
	 */
	private static function site_id() {
		$id = get_option( 'jobiba_careers_site_id', '' );
		if ( ! is_string( $id ) || ! preg_match( '/^[a-z0-9]{6,12}$/', $id ) ) {
			$id = strtolower( wp_generate_password( 8, false, false ) );
			update_option( 'jobiba_careers_site_id', $id, false );
		}
		return $id;
	}

	/**
	 * The reference Jobiba knows this job by. It never changes for a post.
	 *
	 * @param int $post_id The job's post.
	 * @return string
	 */
	public static function reference( $post_id ) {
		$stored = get_post_meta( $post_id, '_jobiba_reference', true );
		if ( is_string( $stored ) && '' !== $stored ) {
			return $stored;
		}
		$reference = 'wp-' . self::site_id() . '-' . (int) $post_id;
		update_post_meta( $post_id, '_jobiba_reference', $reference );
		return $reference;
	}

	/**
	 * Words for the choices of the form.
	 *
	 * @return array<string,array<string,string>>
	 */
	private static function choices() {
		return array(
			'job_type'    => array(
				'FULL_TIME'  => __( 'Full time', 'jobiba-careers' ),
				'PART_TIME'  => __( 'Part time', 'jobiba-careers' ),
				'CONTRACT'   => __( 'Contract', 'jobiba-careers' ),
				'INTERNSHIP' => __( 'Internship', 'jobiba-careers' ),
				'FREELANCE'  => __( 'Freelance', 'jobiba-careers' ),
			),
			'remote_type' => array(
				'ONSITE' => __( 'At the workplace', 'jobiba-careers' ),
				'HYBRID' => __( 'Hybrid', 'jobiba-careers' ),
				'REMOTE' => __( 'Remote', 'jobiba-careers' ),
			),
			'level'       => array(
				'ENTRY'     => __( 'Entry level', 'jobiba-careers' ),
				'MID'       => __( 'Mid level', 'jobiba-careers' ),
				'SENIOR'    => __( 'Senior', 'jobiba-careers' ),
				'LEAD'      => __( 'Lead', 'jobiba-careers' ),
				'EXECUTIVE' => __( 'Executive', 'jobiba-careers' ),
			),
			'period'      => array(
				'YEAR'  => __( 'a year', 'jobiba-careers' ),
				'MONTH' => __( 'a month', 'jobiba-careers' ),
				'WEEK'  => __( 'a week', 'jobiba-careers' ),
				'DAY'   => __( 'a day', 'jobiba-careers' ),
				'HOUR'  => __( 'an hour', 'jobiba-careers' ),
			),
		);
	}

	/**
	 * The stored details of a job, with defaults.
	 *
	 * @param int $post_id The job's post.
	 * @return array
	 */
	private static function details( $post_id ) {
		$get = static function ( $key ) use ( $post_id ) {
			$value = get_post_meta( $post_id, $key, true );
			return is_string( $value ) ? $value : '';
		};
		$pick = static function ( $value, array $allowed, $fallback ) {
			return in_array( $value, $allowed, true ) ? $value : $fallback;
		};
		return array(
			'location'    => $get( '_jobiba_location' ),
			'job_type'    => $pick( $get( '_jobiba_job_type' ), self::JOB_TYPES, 'FULL_TIME' ),
			'remote_type' => $pick( $get( '_jobiba_remote_type' ), self::WORK_MODES, 'ONSITE' ),
			'level'       => $pick( $get( '_jobiba_level' ), self::LEVELS, 'MID' ),
			'salary_min'  => $get( '_jobiba_salary_min' ),
			'salary_max'  => $get( '_jobiba_salary_max' ),
			'currency'    => $get( '_jobiba_salary_currency' ),
			'period'      => $pick( $get( '_jobiba_salary_period' ), self::PERIODS, 'YEAR' ),
		);
	}

	/**
	 * The form's boxes.
	 */
	public static function meta_boxes() {
		add_meta_box( 'jobiba-careers-details', __( 'Job details', 'jobiba-careers' ), array( __CLASS__, 'details_box' ), self::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'jobiba-careers-state', __( 'On Jobiba', 'jobiba-careers' ), array( __CLASS__, 'state_box' ), self::POST_TYPE, 'side', 'high' );
	}

	/**
	 * One select of the form.
	 *
	 * @param string $name    Field name.
	 * @param string $label   Its label.
	 * @param array  $options value => words.
	 * @param string $current The stored value.
	 */
	private static function select( $name, $label, array $options, $current ) {
		echo '<p class="jobiba-careers-field"><label for="' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label>';
		echo '<select id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '">';
		foreach ( $options as $value => $words ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $current, $value, false ) . '>' . esc_html( $words ) . '</option>';
		}
		echo '</select></p>';
	}

	/**
	 * "Job details".
	 *
	 * @param WP_Post $post The job.
	 */
	public static function details_box( $post ) {
		$details = self::details( $post->ID );
		$choices = self::choices();
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );

		echo '<div class="jobiba-careers-form">';
		echo '<p class="jobiba-careers-field jobiba-careers-field--wide"><label for="jobiba_location">' . esc_html__( 'Place of work', 'jobiba-careers' ) . '</label>';
		echo '<input type="text" id="jobiba_location" name="jobiba_location" maxlength="255" value="' . esc_attr( $details['location'] ) . '" placeholder="' . esc_attr__( 'City, Country', 'jobiba-careers' ) . '">';
		echo '<span class="description">' . esc_html__( 'Needed. For a job done from anywhere, write the country.', 'jobiba-careers' ) . '</span></p>';

		self::select( 'jobiba_job_type', __( 'Job type', 'jobiba-careers' ), $choices['job_type'], $details['job_type'] );
		self::select( 'jobiba_remote_type', __( 'Where the work is done', 'jobiba-careers' ), $choices['remote_type'], $details['remote_type'] );
		self::select( 'jobiba_level', __( 'Level', 'jobiba-careers' ), $choices['level'], $details['level'] );

		echo '<fieldset class="jobiba-careers-field jobiba-careers-field--wide"><legend>' . esc_html__( 'Pay (leave empty to list none)', 'jobiba-careers' ) . '</legend>';
		echo '<label class="screen-reader-text" for="jobiba_salary_min">' . esc_html__( 'Lowest pay', 'jobiba-careers' ) . '</label>';
		echo '<input type="number" min="1" step="1" inputmode="numeric" id="jobiba_salary_min" name="jobiba_salary_min" value="' . esc_attr( $details['salary_min'] ) . '" placeholder="' . esc_attr__( 'From', 'jobiba-careers' ) . '"> ';
		echo '<label class="screen-reader-text" for="jobiba_salary_max">' . esc_html__( 'Highest pay', 'jobiba-careers' ) . '</label>';
		echo '<input type="number" min="1" step="1" inputmode="numeric" id="jobiba_salary_max" name="jobiba_salary_max" value="' . esc_attr( $details['salary_max'] ) . '" placeholder="' . esc_attr__( 'To', 'jobiba-careers' ) . '"> ';
		echo '<label class="screen-reader-text" for="jobiba_salary_currency">' . esc_html__( 'Currency (three letters)', 'jobiba-careers' ) . '</label>';
		echo '<input type="text" id="jobiba_salary_currency" name="jobiba_salary_currency" maxlength="3" size="4" value="' . esc_attr( $details['currency'] ) . '" placeholder="' . esc_attr__( 'USD', 'jobiba-careers' ) . '"> ';
		echo '<label class="screen-reader-text" for="jobiba_salary_period">' . esc_html__( 'Paid per', 'jobiba-careers' ) . '</label>';
		echo '<select id="jobiba_salary_period" name="jobiba_salary_period">';
		foreach ( $choices['period'] as $value => $words ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $details['period'], $value, false ) . '>' . esc_html( $words ) . '</option>';
		}
		echo '</select>';
		echo '<span class="description">' . esc_html__( 'Whole numbers. Pay needs its currency, as three letters (USD, EUR, INR).', 'jobiba-careers' ) . '</span></fieldset>';
		echo '</div>';

		echo '<p class="description">' . esc_html__( 'The title at the top of this screen is the job title, and the text under it is the job ad. Press Publish to send the job to Jobiba. People apply on Jobiba, and you read applications in your Jobiba account.', 'jobiba-careers' ) . '</p>';
	}

	/**
	 * What Jobiba last said about a job, in words.
	 *
	 * @param int $post_id The job's post.
	 * @return string
	 */
	private static function state_words( $post_id ) {
		$state = get_post_meta( $post_id, '_jobiba_state', true );
		switch ( $state ) {
			case 'published':
				return __( 'Open on Jobiba', 'jobiba-careers' );
			case 'in_review':
				return __( 'With Jobiba for review', 'jobiba-careers' );
			case 'not_approved':
				return __( 'Not approved by Jobiba', 'jobiba-careers' );
			case 'closed':
				return __( 'Closed on Jobiba', 'jobiba-careers' );
			case 'not_found':
				return __( 'Not on Jobiba', 'jobiba-careers' );
			default:
				return __( 'Not sent yet', 'jobiba-careers' );
		}
	}

	/**
	 * "On Jobiba".
	 *
	 * @param WP_Post $post The job.
	 */
	public static function state_box( $post ) {
		$state = get_post_meta( $post->ID, '_jobiba_state', true );
		$url   = get_post_meta( $post->ID, '_jobiba_url', true );
		$error = get_post_meta( $post->ID, '_jobiba_error', true );

		echo '<p><strong>' . esc_html( self::state_words( $post->ID ) ) . '</strong></p>';
		if ( 'in_review' === $state ) {
			echo '<p>' . esc_html__( 'A person at Jobiba reads each new job before it goes live. The careers page lists the job once it is approved.', 'jobiba-careers' ) . '</p>';
		}
		if ( 'not_approved' === $state ) {
			echo '<p>' . esc_html__( 'Jobiba emailed the account owner why. A job that was not approved is posted again as a new job.', 'jobiba-careers' ) . '</p>';
		}
		if ( 'published' === $state && Jobiba_Careers_API::is_jobiba_url( $url ) ) {
			echo '<p><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html__( 'See the job on Jobiba', 'jobiba-careers' ) . '</a></p>';
		}
		$applicants = get_post_meta( $post->ID, '_jobiba_applicants_url', true );
		if ( in_array( $state, array( 'published', 'closed' ), true ) && Jobiba_Careers_API::is_jobiba_url( $applicants ) ) {
			$count = (int) get_post_meta( $post->ID, '_jobiba_applications', true );
			/* translators: %s: number of applications. */
			$words = sprintf( _n( '%s application', '%s applications', $count, 'jobiba-careers' ), number_format_i18n( $count ) );
			echo '<p>' . esc_html( $words ) . ' · <a href="' . esc_url( $applicants ) . '" target="_blank" rel="noopener">' . esc_html__( 'Read them on Jobiba', 'jobiba-careers' ) . '</a></p>';
		}
		if ( is_string( $error ) && '' !== $error ) {
			echo '<p class="jobiba-careers-error">' . esc_html( $error ) . '</p>';
		}
		echo '<p class="description">' . esc_html__( 'Publish sends the job. Switching it to Draft, or moving it to the bin, closes it on Jobiba.', 'jobiba-careers' ) . '</p>';
	}

	/**
	 * A whole number of 1 to 100,000,000 from a form field, or ''.
	 *
	 * @param mixed $value The field.
	 * @return string
	 */
	private static function amount( $value ) {
		$text = is_string( $value ) ? preg_replace( '/[\s,]/', '', $value ) : '';
		if ( ! is_string( $text ) || ! preg_match( '/^\d{1,9}$/', $text ) ) {
			return '';
		}
		$number = (int) $text;
		return $number >= 1 && $number <= 100000000 ? (string) $number : '';
	}

	/**
	 * Keep the form's fields (only from the job form itself, by a person who may post jobs).
	 *
	 * @param int $post_id The job's post.
	 */
	private static function save_fields( $post_id ) {
		$nonce = isset( $_POST[ self::NONCE . '_nonce' ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE . '_nonce' ] ) ) : '';
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, self::NONCE ) || ! current_user_can( jobiba_careers_jobs_capability() ) ) {
			return;
		}
		$field = static function ( $name ) {
			// The nonce was checked just above.
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			return isset( $_POST[ $name ] ) && is_string( $_POST[ $name ] ) ? sanitize_text_field( wp_unslash( $_POST[ $name ] ) ) : '';
		};
		$pick = static function ( $value, array $allowed, $fallback ) {
			return in_array( $value, $allowed, true ) ? $value : $fallback;
		};
		$currency = strtoupper( $field( 'jobiba_salary_currency' ) );
		update_post_meta( $post_id, '_jobiba_location', mb_substr( $field( 'jobiba_location' ), 0, 255 ) );
		update_post_meta( $post_id, '_jobiba_job_type', $pick( $field( 'jobiba_job_type' ), self::JOB_TYPES, 'FULL_TIME' ) );
		update_post_meta( $post_id, '_jobiba_remote_type', $pick( $field( 'jobiba_remote_type' ), self::WORK_MODES, 'ONSITE' ) );
		update_post_meta( $post_id, '_jobiba_level', $pick( $field( 'jobiba_level' ), self::LEVELS, 'MID' ) );
		update_post_meta( $post_id, '_jobiba_salary_min', self::amount( $field( 'jobiba_salary_min' ) ) );
		update_post_meta( $post_id, '_jobiba_salary_max', self::amount( $field( 'jobiba_salary_max' ) ) );
		update_post_meta( $post_id, '_jobiba_salary_currency', preg_match( '/^[A-Z]{3}$/', $currency ) ? $currency : '' );
		update_post_meta( $post_id, '_jobiba_salary_period', $pick( $field( 'jobiba_salary_period' ), self::PERIODS, 'YEAR' ) );
	}

	/**
	 * The job ad as Jobiba takes it: paragraphs, lists and small headings, nothing else.
	 *
	 * @param string $content The post's text.
	 * @return string
	 */
	public static function ad_html( $content ) {
		$html = strip_shortcodes( (string) $content );
		$html = (string) preg_replace( '/<!--.*?-->/s', '', $html );
		$html = (string) preg_replace( '#<(/?)h[12]\b[^>]*>#i', '<$1h3>', $html );
		$html = wpautop( $html );
		$html = wp_kses(
			$html,
			array(
				'p'      => array(),
				'br'     => array(),
				'ul'     => array(),
				'ol'     => array(),
				'li'     => array(),
				'strong' => array(),
				'b'      => array(),
				'em'     => array(),
				'i'      => array(),
				'u'      => array(),
				'h3'     => array(),
				'h4'     => array(),
			)
		);
		return trim( $html );
	}

	/**
	 * The job in the fields of Jobiba's Jobs sync API, or the sentence that says what is missing.
	 *
	 * @param WP_Post $post The job.
	 * @return array|WP_Error
	 */
	private static function payload( WP_Post $post ) {
		$details = self::details( $post->ID );
		$title   = trim( wp_strip_all_tags( $post->post_title ) );
		$ad      = self::ad_html( $post->post_content );
		if ( mb_strlen( $title ) < 2 ) {
			return new WP_Error( 'jobiba_title', __( 'Give the job a title.', 'jobiba-careers' ) );
		}
		if ( mb_strlen( $title ) > 255 ) {
			return new WP_Error( 'jobiba_title', __( 'The job title is too long. Keep it under 255 characters.', 'jobiba-careers' ) );
		}
		if ( '' === trim( $details['location'] ) ) {
			return new WP_Error( 'jobiba_location', __( 'Add the place of work under "Job details".', 'jobiba-careers' ) );
		}
		if ( mb_strlen( wp_strip_all_tags( $ad ) ) < 20 ) {
			return new WP_Error( 'jobiba_text', __( 'Write the job ad: what the work is and what you ask for.', 'jobiba-careers' ) );
		}
		if ( strlen( $ad ) > 50000 ) {
			return new WP_Error( 'jobiba_text', __( 'The job ad is too long for Jobiba. Shorten it.', 'jobiba-careers' ) );
		}
		$min = '' === $details['salary_min'] ? null : (int) $details['salary_min'];
		$max = '' === $details['salary_max'] ? null : (int) $details['salary_max'];
		if ( ( null !== $min || null !== $max ) && '' === $details['currency'] ) {
			return new WP_Error( 'jobiba_pay', __( 'Pay needs its currency, as three letters (USD, EUR, INR).', 'jobiba-careers' ) );
		}
		if ( null !== $min && null !== $max && $min > $max ) {
			return new WP_Error( 'jobiba_pay', __( 'The lowest pay is above the highest pay.', 'jobiba-careers' ) );
		}
		$job = array(
			'reference'        => self::reference( $post->ID ),
			'title'            => $title,
			'location'         => trim( $details['location'] ),
			'description'      => $ad,
			'job_type'         => $details['job_type'],
			'remote_type'      => $details['remote_type'],
			'experience_level' => $details['level'],
			// Jobs from this plugin never carry a bid: nothing is sold here.
			'cpc_bid'          => '0.00',
		);
		if ( null !== $min ) {
			$job['salary_min'] = $min;
		}
		if ( null !== $max ) {
			$job['salary_max'] = $max;
		}
		if ( null !== $min || null !== $max ) {
			$job['salary_currency'] = $details['currency'];
			$job['salary_period']   = $details['period'];
		}
		return $job;
	}

	/**
	 * A message for the person, shown once on the next admin screen.
	 *
	 * @param string $type    success | warning | error.
	 * @param string $message Plain text.
	 */
	public static function notice( $type, $message ) {
		$user = get_current_user_id();
		if ( $user ) {
			set_transient(
				'jobiba_careers_notice_' . $user,
				array(
					'type'    => $type,
					'message' => $message,
				),
				5 * MINUTE_IN_SECONDS
			);
		}
	}

	/**
	 * Keep what Jobiba says about one job.
	 *
	 * @param int        $post_id The job's post.
	 * @param array|null $row     Jobiba's row for it, or null for "not on Jobiba".
	 */
	private static function keep_state( $post_id, $row ) {
		if ( ! is_array( $row ) ) {
			update_post_meta( $post_id, '_jobiba_state', 'not_found' );
			return;
		}
		$state = isset( $row['state'] ) && in_array( $row['state'], array( 'published', 'in_review', 'not_approved', 'closed' ), true ) ? $row['state'] : '';
		update_post_meta( $post_id, '_jobiba_state', $state );
		update_post_meta( $post_id, '_jobiba_url', isset( $row['url'] ) && Jobiba_Careers_API::is_jobiba_url( $row['url'] ) ? esc_url_raw( $row['url'] ) : '' );
		update_post_meta( $post_id, '_jobiba_applicants_url', isset( $row['applicants_url'] ) && Jobiba_Careers_API::is_jobiba_url( $row['applicants_url'] ) ? esc_url_raw( $row['applicants_url'] ) : '' );
		update_post_meta( $post_id, '_jobiba_applications', isset( $row['applications'] ) ? max( 0, (int) $row['applications'] ) : 0 );
	}

	/**
	 * Read from Jobiba what became of some jobs and keep it.
	 *
	 * @param int[] $post_ids Up to 100 job posts.
	 * @return bool False when Jobiba could not be read (nothing is changed then).
	 */
	private static function read_states( array $post_ids ) {
		$by_reference = array();
		foreach ( array_slice( $post_ids, 0, 100 ) as $post_id ) {
			$by_reference[ self::reference( $post_id ) ] = (int) $post_id;
		}
		if ( ! $by_reference ) {
			return true;
		}
		$result = Jobiba_Careers_API::job_states( array_keys( $by_reference ) );
		if ( is_wp_error( $result ) || 200 !== $result['status'] || ! isset( $result['data']['jobs'] ) || ! is_array( $result['data']['jobs'] ) ) {
			return false;
		}
		$seen = array();
		foreach ( $result['data']['jobs'] as $row ) {
			$reference = is_array( $row ) && isset( $row['reference'] ) && is_string( $row['reference'] ) ? $row['reference'] : '';
			if ( isset( $by_reference[ $reference ] ) ) {
				self::keep_state( $by_reference[ $reference ], $row );
				$seen[ $reference ] = true;
			}
		}
		foreach ( $by_reference as $reference => $post_id ) {
			if ( ! isset( $seen[ $reference ] ) ) {
				self::keep_state( $post_id, null );
			}
		}
		return true;
	}

	/**
	 * Put a job that Jobiba did not take back to Draft, without treating that as the person closing it.
	 *
	 * @param int $post_id The job's post.
	 */
	private static function back_to_draft( $post_id ) {
		self::$busy = true;
		wp_update_post(
			array(
				'ID'          => $post_id,
				'post_status' => 'draft',
			)
		);
		self::$busy = false;
	}

	/**
	 * A job was saved: keep its details and, when it is published, send it to Jobiba.
	 *
	 * @param int     $post_id The job's post.
	 * @param WP_Post $post    The job.
	 */
	public static function saved( $post_id, $post ) {
		if ( self::$busy || ! $post instanceof WP_Post || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		self::save_fields( $post_id );
		if ( 'publish' !== $post->post_status ) {
			return;
		}
		self::send( $post );
	}

	/**
	 * Send one published job to Jobiba and say what happened.
	 *
	 * @param WP_Post $post The job.
	 */
	private static function send( WP_Post $post ) {
		$post_id = (int) $post->ID;
		$known   = '' !== (string) get_post_meta( $post_id, '_jobiba_sent_at', true );
		$job     = self::payload( $post );
		$result  = is_wp_error( $job ) ? $job : Jobiba_Careers_API::sync_job( $job );
		$ok      = ! is_wp_error( $result ) && $result['status'] >= 200 && $result['status'] < 300 && ! empty( $result['data']['success'] );

		if ( ! $ok ) {
			$message = Jobiba_Careers_API::error_message( $result );
			update_post_meta( $post_id, '_jobiba_error', $message );
			if ( $known ) {
				/* translators: %s: the reason, in Jobiba's own words. */
				self::notice( 'error', sprintf( __( 'The change was not sent to Jobiba, so the job there is as it was. %s', 'jobiba-careers' ), $message ) );
				return;
			}
			self::back_to_draft( $post_id );
			/* translators: %s: the reason, in Jobiba's own words. */
			self::notice( 'error', sprintf( __( 'The job was not posted and is saved here as a draft. %s', 'jobiba-careers' ), $message ) );
			return;
		}

		delete_post_meta( $post_id, '_jobiba_error' );
		update_post_meta( $post_id, '_jobiba_sent_at', (string) time() );
		$read = self::read_states( array( $post_id ) );
		Jobiba_Careers_Data::flush();

		$state = get_post_meta( $post_id, '_jobiba_state', true );
		if ( ! $read ) {
			self::notice( 'success', __( 'The job was sent to Jobiba. Its state there could not be read just now; the jobs list shows it shortly.', 'jobiba-careers' ) );
		} elseif ( 'published' === $state ) {
			self::notice( 'success', __( 'The job is open on Jobiba. Your careers page lists it within a few minutes.', 'jobiba-careers' ) );
		} elseif ( 'in_review' === $state ) {
			self::notice( 'success', __( 'The job was sent and is with Jobiba for review. A person at Jobiba reads each new job; your careers page lists it once it is approved.', 'jobiba-careers' ) );
		} elseif ( 'not_approved' === $state ) {
			self::notice( 'warning', __( 'Jobiba did not approve this job earlier, so it stays offline. Post it again as a new job.', 'jobiba-careers' ) );
		} elseif ( 'closed' === $state ) {
			self::notice( 'warning', __( 'The job was sent, and it is closed on Jobiba. Open it again in your Jobiba account.', 'jobiba-careers' ) );
		} else {
			self::notice( 'success', __( 'The job was sent to Jobiba.', 'jobiba-careers' ) );
		}
	}

	/**
	 * Close a job on Jobiba (when it was sent there before).
	 *
	 * @param int $post_id The job's post.
	 */
	private static function close( $post_id ) {
		if ( '' === (string) get_post_meta( $post_id, '_jobiba_sent_at', true ) || ! Jobiba_Careers_API::has_key() ) {
			return;
		}
		$result = Jobiba_Careers_API::close_jobs( array( self::reference( $post_id ) ) );
		if ( is_wp_error( $result ) || 200 !== $result['status'] ) {
			/* translators: %s: the reason, in Jobiba's own words. */
			self::notice( 'error', sprintf( __( 'The job could not be closed on Jobiba, so it may still be open there. Close it in your Jobiba account. %s', 'jobiba-careers' ), Jobiba_Careers_API::error_message( $result ) ) );
			return;
		}
		self::read_states( array( $post_id ) );
		Jobiba_Careers_Data::flush();
		$data = $result['data'];
		if ( ! empty( $data['closed'] ) ) {
			self::notice( 'success', __( 'The job is closed on Jobiba.', 'jobiba-careers' ) );
		} elseif ( ! empty( $data['not_public'] ) ) {
			self::notice( 'warning', __( 'The job was not live on Jobiba yet, so there was nothing to close. If it still waits for review there, take it back in your Jobiba account.', 'jobiba-careers' ) );
		}
	}

	/**
	 * A job left "Published": close it on Jobiba.
	 *
	 * @param string  $new_status The status now.
	 * @param string  $old_status The status before.
	 * @param WP_Post $post       The post.
	 */
	public static function status_changed( $new_status, $old_status, $post ) {
		if ( self::$busy || ! $post instanceof WP_Post || self::POST_TYPE !== $post->post_type ) {
			return;
		}
		if ( 'publish' === $old_status && 'publish' !== $new_status ) {
			self::close( (int) $post->ID );
		}
	}

	/**
	 * A published job is deleted for good: close it on Jobiba first.
	 *
	 * @param int $post_id The post.
	 */
	public static function before_delete( $post_id ) {
		$post = get_post( $post_id );
		if ( $post instanceof WP_Post && self::POST_TYPE === $post->post_type && 'publish' === $post->post_status ) {
			self::close( (int) $post_id );
		}
	}

	/**
	 * @param array $columns The list's columns.
	 * @return array
	 */
	public static function columns( $columns ) {
		$out = array();
		foreach ( $columns as $key => $label ) {
			if ( 'date' === $key ) {
				$out['jobiba_state']      = __( 'On Jobiba', 'jobiba-careers' );
				$out['jobiba_applicants'] = __( 'Applications', 'jobiba-careers' );
			}
			$out[ $key ] = $label;
		}
		return $out;
	}

	/**
	 * @param string $column  The column.
	 * @param int    $post_id The job's post.
	 */
	public static function column( $column, $post_id ) {
		if ( 'jobiba_state' === $column ) {
			echo esc_html( self::state_words( $post_id ) );
			$error = get_post_meta( $post_id, '_jobiba_error', true );
			if ( is_string( $error ) && '' !== $error ) {
				echo '<br><span class="jobiba-careers-error">' . esc_html( $error ) . '</span>';
			}
		}
		if ( 'jobiba_applicants' === $column ) {
			$state = (string) get_post_meta( $post_id, '_jobiba_state', true );
			$url   = get_post_meta( $post_id, '_jobiba_applicants_url', true );
			if ( '' === $state || 'not_found' === $state ) {
				echo '<span aria-hidden="true">—</span><span class="screen-reader-text">' . esc_html__( 'None', 'jobiba-careers' ) . '</span>';
				return;
			}
			$count = number_format_i18n( (int) get_post_meta( $post_id, '_jobiba_applications', true ) );
			if ( Jobiba_Careers_API::is_jobiba_url( $url ) ) {
				echo '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $count ) . '</a>';
			} else {
				echo esc_html( $count );
			}
		}
	}

	/**
	 * The jobs list asks Jobiba what became of the jobs on this page, at most every two minutes.
	 */
	public static function refresh_states() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || self::POST_TYPE !== $screen->post_type || ! Jobiba_Careers_API::has_key() ) {
			return;
		}
		if ( ! current_user_can( jobiba_careers_jobs_capability() ) || get_transient( 'jobiba_careers_states_read' ) ) {
			return;
		}
		set_transient( 'jobiba_careers_states_read', 1, self::STATES_EVERY );
		$ids = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'orderby'        => 'modified',
				'order'          => 'DESC',
				// Only jobs that were sent to Jobiba at some time.
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_key'       => '_jobiba_sent_at',
				'no_found_rows'  => true,
			)
		);
		if ( $ids ) {
			self::read_states( array_map( 'intval', $ids ) );
		}
	}

	/**
	 * @param string  $text The placeholder.
	 * @param WP_Post $post The post.
	 * @return string
	 */
	public static function title_placeholder( $text, $post ) {
		return $post instanceof WP_Post && self::POST_TYPE === $post->post_type ? __( 'Job title', 'jobiba-careers' ) : $text;
	}

	/**
	 * WordPress's own "Post published" lines would say more than is true here:
	 * what happened on Jobiba is said by this plugin's own notice.
	 *
	 * @param array $messages Messages by post type.
	 * @return array
	 */
	public static function updated_messages( $messages ) {
		$saved                        = __( 'Job saved.', 'jobiba-careers' );
		$messages[ self::POST_TYPE ] = array(
			0  => '',
			1  => $saved,
			2  => $saved,
			3  => $saved,
			4  => $saved,
			5  => $saved,
			6  => $saved,
			7  => $saved,
			8  => $saved,
			9  => __( 'Job scheduled. It is sent to Jobiba when it is published.', 'jobiba-careers' ),
			10 => __( 'Draft saved.', 'jobiba-careers' ),
		);
		return $messages;
	}

	/**
	 * @param array   $actions The row's links.
	 * @param WP_Post $post    The post.
	 * @return array
	 */
	public static function row_actions( $actions, $post ) {
		if ( ! $post instanceof WP_Post || self::POST_TYPE !== $post->post_type ) {
			return $actions;
		}
		unset( $actions['view'], $actions['inline hide-if-no-js'] );
		$url = get_post_meta( $post->ID, '_jobiba_url', true );
		if ( 'published' === get_post_meta( $post->ID, '_jobiba_state', true ) && Jobiba_Careers_API::is_jobiba_url( $url ) ) {
			$actions['jobiba'] = '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html__( 'See on Jobiba', 'jobiba-careers' ) . '</a>';
		}
		return $actions;
	}

	/**
	 * The plugin's messages on its own screens.
	 */
	public static function notices() {
		$user   = get_current_user_id();
		$notice = $user ? get_transient( 'jobiba_careers_notice_' . $user ) : false;
		if ( is_array( $notice ) && ! empty( $notice['message'] ) ) {
			delete_transient( 'jobiba_careers_notice_' . $user );
			$type = in_array( $notice['type'], array( 'success', 'warning', 'error' ), true ) ? $notice['type'] : 'info';
			echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( $notice['message'] ) . '</p></div>';
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && self::POST_TYPE === $screen->post_type && ! Jobiba_Careers_API::has_key() && 'jobiba_job_page_jobiba-careers-settings' !== $screen->id ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Add your Jobiba API key first: without it nothing can be sent to Jobiba.', 'jobiba-careers' ) . ' ';
			if ( current_user_can( 'manage_options' ) ) {
				echo '<a href="' . esc_url( Jobiba_Careers_Settings::url() ) . '">' . esc_html__( 'Open the settings', 'jobiba-careers' ) . '</a>';
			} else {
				echo esc_html__( 'An administrator of this site adds it in the settings.', 'jobiba-careers' );
			}
			echo '</p></div>';
		}
	}

	/**
	 * The small stylesheet of the plugin's own admin screens.
	 */
	public static function admin_assets() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && self::POST_TYPE === $screen->post_type ) {
			wp_enqueue_style( 'jobiba-careers-admin', JOBIBA_CAREERS_URL . 'assets/admin.css', array(), JOBIBA_CAREERS_VERSION );
		}
	}
}
