<?php
/**
 * This site's copy of the account's open jobs.
 *
 * The list is kept for a few minutes (the site owner sets 5 to 60) so a page
 * view never waits for Jobiba. When Jobiba cannot be reached, the last good
 * list (kept a day) is shown: a careers page must not say "no open jobs"
 * because a request failed.
 *
 * Everything that arrives is cleaned here, once, before any page uses it.
 *
 * @package Jobiba_Careers
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cached reads.
 */
final class Jobiba_Careers_Data {

	const LIST_KEY  = 'jobiba_careers_list';
	const KEEP_KEY  = 'jobiba_careers_list_keep';
	const WAIT_KEY  = 'jobiba_careers_list_wait';
	const JOB_KEY   = 'jobiba_careers_job_';
	const KEEP_TIME = DAY_IN_SECONDS;
	/** Seconds before Jobiba is asked again after a failed read. */
	const WAIT_TIME = 60;
	/** Seconds a "this job is not open" answer is kept. */
	const GONE_TIME = 300;

	/**
	 * @return int Seconds this site keeps its copy.
	 */
	public static function keep_seconds() {
		$settings = jobiba_careers_settings();
		return $settings['cache_minutes'] * MINUTE_IN_SECONDS;
	}

	/**
	 * One job as pages use it. null when the row is not usable.
	 *
	 * @param mixed $row What Jobiba sent.
	 * @return array|null
	 */
	private static function clean_job( $row ) {
		if ( ! is_array( $row ) ) {
			return null;
		}
		$slug  = isset( $row['slug'] ) && is_string( $row['slug'] ) ? strtolower( $row['slug'] ) : '';
		$title = isset( $row['title'] ) && is_string( $row['title'] ) ? sanitize_text_field( $row['title'] ) : '';
		$url   = isset( $row['url'] ) && is_string( $row['url'] ) ? $row['url'] : '';
		if ( ! preg_match( '/^[a-z0-9][a-z0-9-]{1,200}$/', $slug ) || '' === $title || ! Jobiba_Careers_API::is_jobiba_url( $url ) ) {
			return null;
		}
		$apply = isset( $row['apply_url'] ) && Jobiba_Careers_API::is_jobiba_url( $row['apply_url'] ) ? $row['apply_url'] : $url . '#apply';
		$text  = static function ( $key ) use ( $row ) {
			return isset( $row[ $key ] ) && is_string( $row[ $key ] ) ? sanitize_text_field( $row[ $key ] ) : '';
		};
		return array(
			'slug'      => $slug,
			'title'     => $title,
			'place'     => $text( 'place' ),
			'job_type'  => $text( 'job_type' ),
			'work_mode' => $text( 'work_mode' ),
			'pay'       => $text( 'pay' ),
			'posted_at' => $text( 'posted_at' ),
			'is_new'    => ! empty( $row['is_new'] ),
			'url'       => esc_url_raw( $url ),
			'apply_url' => esc_url_raw( $apply ),
		);
	}

	/**
	 * The account's open jobs.
	 *
	 * @return array{ok:bool,stale:bool,message:string,company:string,profile_url:string,total:int,jobs:array}
	 */
	public static function jobs_list() {
		$empty = array(
			'ok'          => false,
			'stale'       => false,
			'message'     => '',
			'company'     => '',
			'profile_url' => '',
			'total'       => 0,
			'jobs'        => array(),
		);
		$fresh = get_transient( self::LIST_KEY );
		if ( is_array( $fresh ) && isset( $fresh['jobs'] ) ) {
			return $fresh;
		}
		$kept = get_transient( self::KEEP_KEY );
		$kept = is_array( $kept ) && isset( $kept['jobs'] ) ? $kept : null;

		$message = get_transient( self::WAIT_KEY );
		if ( ! is_string( $message ) || '' === $message ) {
			$result = Jobiba_Careers_API::careers( 100 );
			if ( ! is_wp_error( $result ) && 200 === $result['status'] && isset( $result['data']['jobs'] ) && is_array( $result['data']['jobs'] ) ) {
				$jobs = array();
				foreach ( $result['data']['jobs'] as $row ) {
					$job = self::clean_job( $row );
					if ( $job ) {
						$jobs[] = $job;
					}
				}
				$company = isset( $result['data']['company'] ) && is_array( $result['data']['company'] ) ? $result['data']['company'] : array();
				$profile = isset( $company['profile_url'] ) && Jobiba_Careers_API::is_jobiba_url( $company['profile_url'] ) ? esc_url_raw( $company['profile_url'] ) : '';
				$list    = array(
					'ok'          => true,
					'stale'       => false,
					'message'     => '',
					'company'     => isset( $company['name'] ) && is_string( $company['name'] ) ? sanitize_text_field( $company['name'] ) : '',
					'profile_url' => $profile,
					'total'       => isset( $result['data']['total'] ) ? max( count( $jobs ), (int) $result['data']['total'] ) : count( $jobs ),
					'jobs'        => $jobs,
				);
				set_transient( self::LIST_KEY, $list, self::keep_seconds() );
				set_transient( self::KEEP_KEY, $list, self::KEEP_TIME );
				return $list;
			}
			$message = Jobiba_Careers_API::error_message( $result );
			set_transient( self::WAIT_KEY, $message, self::WAIT_TIME );
		}
		if ( $kept ) {
			$kept['stale']   = true;
			$kept['message'] = $message;
			return $kept;
		}
		$empty['message'] = $message;
		return $empty;
	}

	/**
	 * One open job with its text.
	 *
	 * @param string $slug The job's address part.
	 * @return array{state:string,job:array|null,html:string} state = open | gone | failed.
	 */
	public static function job( $slug ) {
		$slug = strtolower( (string) $slug );
		if ( ! preg_match( '/^[a-z0-9][a-z0-9-]{1,200}$/', $slug ) ) {
			return array(
				'state' => 'gone',
				'job'   => null,
				'html'  => '',
			);
		}
		$key    = self::JOB_KEY . self::generation() . '_' . md5( $slug );
		$cached = get_transient( $key );
		if ( is_array( $cached ) && isset( $cached['state'] ) ) {
			return $cached;
		}
		$result = Jobiba_Careers_API::job( $slug );
		if ( ! is_wp_error( $result ) && 200 === $result['status'] && isset( $result['data']['job'] ) ) {
			$job = self::clean_job( $result['data']['job'] );
			if ( $job ) {
				$html = isset( $result['data']['description_html'] ) && is_string( $result['data']['description_html'] ) ? $result['data']['description_html'] : '';
				$view = array(
					'state' => 'open',
					'job'   => $job,
					'html'  => self::clean_ad( $html ),
				);
				set_transient( $key, $view, self::keep_seconds() );
				return $view;
			}
		}
		if ( ! is_wp_error( $result ) && 404 === $result['status'] ) {
			$view = array(
				'state' => 'gone',
				'job'   => null,
				'html'  => '',
			);
			set_transient( $key, $view, self::GONE_TIME );
			return $view;
		}
		// Not kept: the next view asks again.
		return array(
			'state' => 'failed',
			'job'   => null,
			'html'  => '',
		);
	}

	/**
	 * The ad's text: only plain text tags survive, links open in a new tab and are not followed.
	 *
	 * @param string $html What Jobiba sent (already cleaned there).
	 * @return string
	 */
	public static function clean_ad( $html ) {
		$allowed = array(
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
			'a'      => array( 'href' => true ),
		);
		$clean   = wp_kses( (string) $html, $allowed, array( 'http', 'https', 'mailto' ) );
		return (string) preg_replace( '/<a\s+href=/i', '<a target="_blank" rel="nofollow noopener noreferrer" href=', $clean );
	}

	/**
	 * The number that names this site's current set of per-job copies. A
	 * flush moves it on, so the old copies are never read again and run out by
	 * themselves (this also works when transients live in an object cache).
	 *
	 * @return int
	 */
	private static function generation() {
		return max( 1, (int) get_option( 'jobiba_careers_generation', 1 ) );
	}

	/**
	 * Forget this site's copies (after the key changed, or on "Refresh now").
	 */
	public static function flush() {
		delete_transient( self::LIST_KEY );
		delete_transient( self::KEEP_KEY );
		delete_transient( self::WAIT_KEY );
		update_option( 'jobiba_careers_generation', self::generation() + 1, false );
	}
}
