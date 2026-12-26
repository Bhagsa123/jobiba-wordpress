<?php
/**
 * The settings screen (administrators only): the account's API key, the
 * careers page, how long this site keeps its copy of the jobs, and two
 * switches that are off until the site owner turns them on.
 *
 * @package Jobiba_Careers
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings.
 */
final class Jobiba_Careers_Settings {

	const PAGE  = 'jobiba-careers-settings';
	const NONCE = 'jobiba_careers_settings';
	/** The tags of a template's small drawing on this screen. */
	const ART_TAGS = array(
		'span' => array(
			'class'       => true,
			'aria-hidden' => true,
		),
		'i'    => array(),
	);

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_jobiba_careers_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_post_jobiba_careers_check', array( __CLASS__, 'check' ) );
		add_action( 'admin_post_jobiba_careers_refresh', array( __CLASS__, 'refresh' ) );
		add_action( 'admin_post_jobiba_careers_create_page', array( __CLASS__, 'create_page' ) );
	}

	/**
	 * The screen's address.
	 *
	 * @return string
	 */
	public static function url() {
		return admin_url( 'edit.php?post_type=' . Jobiba_Careers_Jobs::POST_TYPE . '&page=' . self::PAGE );
	}

	/**
	 * The menu entry, under "Jobiba".
	 */
	public static function menu() {
		add_submenu_page(
			'edit.php?post_type=' . Jobiba_Careers_Jobs::POST_TYPE,
			__( 'Jobiba Careers settings', 'jobiba-careers' ),
			__( 'Settings', 'jobiba-careers' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * The colour field of this screen uses WordPress's own colour picker.
	 *
	 * @param string $hook The admin screen's name.
	 */
	public static function assets( $hook ) {
		if ( ! is_string( $hook ) || '_page_' . self::PAGE !== substr( $hook, -strlen( '_page_' . self::PAGE ) ) ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', 'jQuery( function ( $ ) { $( ".jobiba-careers-colour" ).wpColorPicker(); } );' );
	}

	/**
	 * Only an administrator changes these settings. Each handler below also
	 * checks its own form's nonce, right before it reads anything.
	 */
	private static function administrators_only() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'jobiba-careers' ), '', array( 'response' => 403 ) );
		}
	}

	/**
	 * Back to the screen with one message.
	 *
	 * @param string $type    success | warning | error.
	 * @param string $message Plain text.
	 */
	private static function back( $type, $message ) {
		Jobiba_Careers_Jobs::notice( $type, $message );
		wp_safe_redirect( self::url() );
		exit;
	}

	/**
	 * Ask Jobiba whether the key works, in one sentence.
	 *
	 * @return array{0:string,1:string} type, message.
	 */
	private static function connection() {
		if ( ! Jobiba_Careers_API::has_key() ) {
			return array( 'warning', __( 'No API key is saved yet.', 'jobiba-careers' ) );
		}
		$result = Jobiba_Careers_API::careers( 1 );
		if ( is_wp_error( $result ) || 200 !== $result['status'] ) {
			return array( 'error', Jobiba_Careers_API::error_message( $result ) );
		}
		$company = isset( $result['data']['company']['name'] ) && is_string( $result['data']['company']['name'] ) ? sanitize_text_field( $result['data']['company']['name'] ) : '';
		$total   = isset( $result['data']['total'] ) ? max( 0, (int) $result['data']['total'] ) : 0;
		return array(
			'success',
			sprintf(
				/* translators: 1: company name, 2: number of open jobs. */
				_n( 'Connected to %1$s on Jobiba. %2$s open job.', 'Connected to %1$s on Jobiba. %2$s open jobs.', $total, 'jobiba-careers' ),
				'' === $company ? __( 'your account', 'jobiba-careers' ) : $company,
				number_format_i18n( $total )
			),
		);
	}

	/**
	 * Save the form.
	 */
	public static function save() {
		self::administrators_only();
		check_admin_referer( self::NONCE );

		$key_changed = false;
		if ( ! Jobiba_Careers_API::key_from_config() ) {
			$typed  = isset( $_POST['jobiba_api_key'] ) && is_string( $_POST['jobiba_api_key'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['jobiba_api_key'] ) ) ) : '';
			$remove = ! empty( $_POST['jobiba_remove_key'] );
			if ( $remove ) {
				update_option( 'jobiba_careers_api_key', '', false );
				$key_changed = true;
			} elseif ( '' !== $typed ) {
				if ( ! preg_match( '/^[A-Za-z0-9_-]{20,200}$/', $typed ) ) {
					self::back( 'error', __( 'That does not look like a Jobiba API key. Copy the whole key from your Jobiba account. Nothing was saved.', 'jobiba-careers' ) );
				}
				update_option( 'jobiba_careers_api_key', $typed, false );
				$key_changed = true;
			}
		}

		$page    = isset( $_POST['jobiba_careers_page'] ) ? absint( wp_unslash( $_POST['jobiba_careers_page'] ) ) : 0;
		$minutes = isset( $_POST['jobiba_cache_minutes'] ) ? absint( wp_unslash( $_POST['jobiba_cache_minutes'] ) ) : 15;
		$layout  = isset( $_POST['jobiba_layout'] ) && is_string( $_POST['jobiba_layout'] ) ? sanitize_key( wp_unslash( $_POST['jobiba_layout'] ) ) : '';
		$accent  = isset( $_POST['jobiba_accent'] ) && is_string( $_POST['jobiba_accent'] ) ? sanitize_text_field( wp_unslash( $_POST['jobiba_accent'] ) ) : '';
		$corners = isset( $_POST['jobiba_corners'] ) && is_string( $_POST['jobiba_corners'] ) ? sanitize_key( wp_unslash( $_POST['jobiba_corners'] ) ) : '';
		update_option(
			'jobiba_careers_settings',
			array(
				'careers_page'  => $page && 'page' === get_post_type( $page ) ? $page : 0,
				'cache_minutes' => min( 60, max( 5, $minutes ) ),
				'credit'        => ! empty( $_POST['jobiba_credit'] ),
				'shop_managers' => ! empty( $_POST['jobiba_shop_managers'] ) && class_exists( 'WooCommerce' ),
				'layout'        => Jobiba_Careers_Templates::layout_key( $layout ),
				'accent'        => Jobiba_Careers_Templates::clean_colour( $accent ),
				'corners'       => Jobiba_Careers_Templates::corners_key( $corners ),
			)
		);
		Jobiba_Careers_Data::flush();

		if ( $key_changed && Jobiba_Careers_API::has_key() ) {
			list( $type, $message ) = self::connection();
			/* translators: %s: what Jobiba answered. */
			self::back( $type, sprintf( __( 'Settings saved. %s', 'jobiba-careers' ), $message ) );
		}
		self::back( 'success', __( 'Settings saved.', 'jobiba-careers' ) );
	}

	/**
	 * "Check the connection".
	 */
	public static function check() {
		self::administrators_only();
		check_admin_referer( 'jobiba_careers_check' );
		list( $type, $message ) = self::connection();
		self::back( $type, $message );
	}

	/**
	 * "Refresh the jobs now".
	 */
	public static function refresh() {
		self::administrators_only();
		check_admin_referer( 'jobiba_careers_refresh' );
		Jobiba_Careers_Data::flush();
		delete_transient( 'jobiba_careers_states_read' );
		self::back( 'success', __( 'This site forgot its copy of the jobs. The next view of the careers page reads them from Jobiba again.', 'jobiba-careers' ) );
	}

	/**
	 * "Create a careers page": a page that holds the careers block, published at once.
	 */
	public static function create_page() {
		self::administrators_only();
		check_admin_referer( 'jobiba_careers_create_page' );
		if ( ! current_user_can( 'publish_pages' ) ) {
			self::back( 'error', __( 'You are not allowed to publish pages on this site.', 'jobiba-careers' ) );
		}
		$page = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Careers', 'jobiba-careers' ),
				'post_content' => '<!-- wp:' . Jobiba_Careers_Page::BLOCK . ' /-->',
			),
			true
		);
		if ( is_wp_error( $page ) || ! $page ) {
			self::back( 'error', __( 'The page could not be made. Nothing was changed.', 'jobiba-careers' ) );
		}
		$settings                 = jobiba_careers_settings();
		$settings['careers_page'] = (int) $page;
		update_option( 'jobiba_careers_settings', $settings );
		/* translators: %s: the new page's address. */
		self::back( 'success', sprintf( __( 'A page named "Careers" was made and published: %s', 'jobiba-careers' ), (string) get_permalink( $page ) ) );
	}

	/**
	 * A small form with one button.
	 *
	 * @param string $action The admin-post action (also its nonce's name).
	 * @param string $label  The button's words.
	 */
	private static function button_form( $action, $label ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="jobiba-careers-inline">';
		echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
		wp_nonce_field( $action );
		echo '<button type="submit" class="button">' . esc_html( $label ) . '</button></form> ';
	}

	/**
	 * The screen.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$settings    = jobiba_careers_settings();
		$from_config = Jobiba_Careers_API::key_from_config();
		$has_key     = Jobiba_Careers_API::has_key();
		$key         = Jobiba_Careers_API::key();
		$key_page    = Jobiba_Careers_API::HOST . '/employer/dashboard/api-key';

		echo '<div class="wrap jobiba-careers-settings">';
		echo '<h1>' . esc_html__( 'Jobiba Careers', 'jobiba-careers' ) . '</h1>';
		echo '<p>' . esc_html__( 'Your open jobs on Jobiba as a careers page on this site, and job posting from here. People apply on Jobiba.', 'jobiba-careers' ) . '</p>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="jobiba_careers_save">';
		wp_nonce_field( self::NONCE );
		echo '<table class="form-table" role="presentation"><tbody>';

		// The key.
		echo '<tr><th scope="row"><label for="jobiba_api_key">' . esc_html__( 'Jobiba API key', 'jobiba-careers' ) . '</label></th><td>';
		if ( $from_config ) {
			echo '<p>' . esc_html__( 'The key is set in wp-config.php (JOBIBA_CAREERS_API_KEY), so it cannot be changed here.', 'jobiba-careers' ) . '</p>';
		} else {
			$placeholder = $has_key
				/* translators: %s: last four characters of the saved key. */
				? sprintf( __( 'A key is saved (it ends in %s). Paste a new one to replace it.', 'jobiba-careers' ), substr( $key, -4 ) )
				: __( 'Paste your key here', 'jobiba-careers' );
			echo '<input type="password" class="regular-text" id="jobiba_api_key" name="jobiba_api_key" value="" autocomplete="off" spellcheck="false" placeholder="' . esc_attr( $placeholder ) . '">';
			if ( $has_key ) {
				echo '<p><label><input type="checkbox" name="jobiba_remove_key" value="1"> ' . esc_html__( 'Remove the saved key', 'jobiba-careers' ) . '</label></p>';
			}
		}
		echo '<p class="description">' . esc_html__( 'Make the key in your Jobiba employer account:', 'jobiba-careers' ) . ' <a href="' . esc_url( $key_page ) . '" target="_blank" rel="noopener">' . esc_html( $key_page ) . '</a>. ';
		echo esc_html__( 'It stays on this site\'s server and is sent only to jobiba.com.', 'jobiba-careers' ) . '</p>';
		echo '</td></tr>';

		// The careers page.
		echo '<tr><th scope="row"><label for="jobiba_careers_page">' . esc_html__( 'Careers page', 'jobiba-careers' ) . '</label></th><td>';
		wp_dropdown_pages(
			array(
				'name'              => 'jobiba_careers_page',
				'id'                => 'jobiba_careers_page',
				'selected'          => (int) $settings['careers_page'],
				'show_option_none'  => esc_html__( 'Not chosen', 'jobiba-careers' ),
				'option_none_value' => '0',
				'post_status'       => array( 'publish', 'draft', 'private' ),
			)
		);
		echo '<p class="description">' . esc_html__( 'The page that holds the block "Jobiba Careers" or the shortcode [jobiba_careers]. A job opens on the page that lists it. A list that is not in a page of its own (a sidebar or a footer) opens its jobs on this page.', 'jobiba-careers' ) . '</p>';
		echo '</td></tr>';

		// The template.
		echo '<tr><th scope="row">' . esc_html__( 'Template', 'jobiba-careers' ) . '</th><td>';
		echo '<fieldset class="jobiba-careers-templates"><legend class="screen-reader-text">' . esc_html__( 'Template of the careers page', 'jobiba-careers' ) . '</legend>';
		foreach ( Jobiba_Careers_Templates::layouts() as $layout_key => $layout ) {
			echo '<label class="jobiba-careers-template"><input type="radio" name="jobiba_layout" value="' . esc_attr( $layout_key ) . '"' . checked( $settings['layout'], $layout_key, false ) . '>';
			echo wp_kses( Jobiba_Careers_Templates::art( $layout_key ), self::ART_TAGS );
			echo '<strong>' . esc_html( $layout['name'] ) . '</strong><span>' . esc_html( $layout['about'] ) . '</span></label>';
		}
		echo '</fieldset>';
		echo '<p class="description">' . esc_html__( 'How the careers page looks. Every template lists the same jobs with the same facts. A block or a shortcode can name another template for one place.', 'jobiba-careers' ) . '</p>';
		echo '</td></tr>';

		// The colour and the corners.
		echo '<tr><th scope="row"><label for="jobiba_accent">' . esc_html__( 'Colour', 'jobiba-careers' ) . '</label></th><td>';
		echo '<input type="text" class="jobiba-careers-colour" id="jobiba_accent" name="jobiba_accent" value="' . esc_attr( $settings['accent'] ) . '" maxlength="7" placeholder="#0a7d4b">';
		echo '<p class="description">' . esc_html__( 'Your brand colour, for the buttons and marks of the careers page. The words on it are set to black or white, whichever reads better. Leave it empty to use your theme\'s own colours. The Classic list does not use it.', 'jobiba-careers' ) . '</p>';
		echo '</td></tr>';
		echo '<tr><th scope="row"><label for="jobiba_corners">' . esc_html__( 'Corners', 'jobiba-careers' ) . '</label></th><td><select id="jobiba_corners" name="jobiba_corners">';
		foreach ( Jobiba_Careers_Templates::corners() as $corner_key => $corner_name ) {
			echo '<option value="' . esc_attr( $corner_key ) . '"' . selected( $settings['corners'], $corner_key, false ) . '>' . esc_html( $corner_name ) . '</option>';
		}
		echo '</select></td></tr>';

		// The copy.
		echo '<tr><th scope="row"><label for="jobiba_cache_minutes">' . esc_html__( 'Keep the jobs for', 'jobiba-careers' ) . '</label></th><td>';
		echo '<input type="number" class="small-text" id="jobiba_cache_minutes" name="jobiba_cache_minutes" min="5" max="60" step="1" value="' . esc_attr( (string) $settings['cache_minutes'] ) . '"> ' . esc_html__( 'minutes', 'jobiba-careers' );
		echo '<p class="description">' . esc_html__( 'This site keeps its own copy of your open jobs for this long (5 to 60 minutes), so a page view never waits for Jobiba. A new or closed job can take that long to show.', 'jobiba-careers' ) . '</p>';
		echo '</td></tr>';

		// The credit line.
		echo '<tr><th scope="row">' . esc_html__( 'Link to Jobiba', 'jobiba-careers' ) . '</th><td>';
		echo '<label><input type="checkbox" name="jobiba_credit" value="1"' . checked( $settings['credit'], true, false ) . '> ' . esc_html__( 'Show the line "Jobs on Jobiba" with a link under the list of jobs', 'jobiba-careers' ) . '</label>';
		echo '<p class="description">' . esc_html__( 'Off unless you tick it. The Apply buttons always go to the job on Jobiba, because people apply there.', 'jobiba-careers' ) . '</p>';
		echo '</td></tr>';

		// WooCommerce.
		if ( class_exists( 'WooCommerce' ) ) {
			echo '<tr><th scope="row">' . esc_html__( 'WooCommerce', 'jobiba-careers' ) . '</th><td>';
			echo '<label><input type="checkbox" name="jobiba_shop_managers" value="1"' . checked( $settings['shop_managers'], true, false ) . '> ' . esc_html__( 'Shop managers may post and close jobs too', 'jobiba-careers' ) . '</label>';
			echo '<p class="description">' . esc_html__( 'Off unless you tick it. These settings stay for administrators only.', 'jobiba-careers' ) . '</p>';
			echo '</td></tr>';
		}

		echo '</tbody></table>';
		submit_button( __( 'Save settings', 'jobiba-careers' ) );
		echo '</form>';

		echo '<h2>' . esc_html__( 'Tools', 'jobiba-careers' ) . '</h2><p>';
		self::button_form( 'jobiba_careers_check', __( 'Check the connection', 'jobiba-careers' ) );
		self::button_form( 'jobiba_careers_refresh', __( 'Refresh the jobs now', 'jobiba-careers' ) );
		if ( ! $settings['careers_page'] || ! get_post( $settings['careers_page'] ) ) {
			self::button_form( 'jobiba_careers_create_page', __( 'Create a careers page', 'jobiba-careers' ) );
		}
		echo '</p>';
		if ( $settings['careers_page'] && get_post( $settings['careers_page'] ) ) {
			echo '<p><a href="' . esc_url( (string) get_permalink( $settings['careers_page'] ) ) . '">' . esc_html__( 'See the careers page', 'jobiba-careers' ) . '</a> · ';
			echo '<a href="' . esc_url( (string) get_edit_post_link( $settings['careers_page'] ) ) . '">' . esc_html__( 'Edit it', 'jobiba-careers' ) . '</a></p>';
		}

		echo '<h2>' . esc_html__( 'How it works', 'jobiba-careers' ) . '</h2><ul class="ul-disc">';
		$lines = array(
			__( 'This plugin talks to jobiba.com only, from this site\'s server, with your account\'s API key. A visitor\'s browser sends nothing to Jobiba until that person presses Apply.', 'jobiba-careers' ),
			__( 'The careers page lists your open jobs on Jobiba. A job that waits for Jobiba\'s review, or that you closed, is not on it.', 'jobiba-careers' ),
			__( 'People apply on Jobiba. No applicant\'s name, contact details, CV or answers are sent to this site.', 'jobiba-careers' ),
			__( 'A job you post from here is a normal Jobiba job: the same free jobs, the same plan limits and the same review by a person at Jobiba.', 'jobiba-careers' ),
			__( 'Nothing is sold inside this plugin, and it puts no link or credit to Jobiba on your site unless you switch that on above.', 'jobiba-careers' ),
			__( 'Deleting the plugin does not close your jobs on Jobiba. Close them first, here or in your Jobiba account.', 'jobiba-careers' ),
		);
		foreach ( $lines as $line ) {
			echo '<li>' . esc_html( $line ) . '</li>';
		}
		echo '</ul>';
		echo '<p>' . esc_html__( 'To put the list anywhere else, add the block "Jobiba Careers" or the shortcode:', 'jobiba-careers' ) . ' <code>[jobiba_careers]</code> ';
		echo esc_html__( 'Options:', 'jobiba-careers' ) . ' <code>[jobiba_careers limit="5" search="no" details="jobiba" layout="cards"]</code></p>';
		echo '</div>';
	}
}
