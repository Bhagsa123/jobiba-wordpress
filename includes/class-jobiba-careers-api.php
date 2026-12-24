<?php
/**
 * Every request this plugin makes. It talks to ONE service, jobiba.com, from
 * this site's server, with the account's API key. A visitor's browser sends
 * nothing to Jobiba.
 *
 * @package Jobiba_Careers
 */

defined( 'ABSPATH' ) || exit;

/**
 * The Jobiba client.
 */
final class Jobiba_Careers_API {

	const HOST = 'https://jobiba.com';

	/**
	 * Hosts a job link may be on: Jobiba's own sites.
	 *
	 * @var string[]
	 */
	const LINK_HOSTS = array( 'jobiba.com', 'www.jobiba.com', 'jobiba.in', 'www.jobiba.in' );

	/**
	 * Where requests go. Always jobiba.com, unless wp-config.php names a test
	 * copy with JOBIBA_CAREERS_API_BASE (https, or http on this computer only).
	 *
	 * @return string
	 */
	public static function base() {
		if ( defined( 'JOBIBA_CAREERS_API_BASE' ) && is_string( JOBIBA_CAREERS_API_BASE ) ) {
			$parts = wp_parse_url( JOBIBA_CAREERS_API_BASE );
			if ( is_array( $parts ) && ! empty( $parts['host'] ) && ! empty( $parts['scheme'] ) ) {
				$local = in_array( $parts['host'], array( '127.0.0.1', 'localhost' ), true );
				if ( 'https' === $parts['scheme'] || ( 'http' === $parts['scheme'] && $local ) ) {
					$port = empty( $parts['port'] ) ? '' : ':' . (int) $parts['port'];
					return $parts['scheme'] . '://' . $parts['host'] . $port;
				}
			}
		}
		return self::HOST;
	}

	/**
	 * True when the key comes from wp-config.php (JOBIBA_CAREERS_API_KEY).
	 *
	 * @return bool
	 */
	public static function key_from_config() {
		return defined( 'JOBIBA_CAREERS_API_KEY' ) && is_string( JOBIBA_CAREERS_API_KEY ) && '' !== trim( JOBIBA_CAREERS_API_KEY );
	}

	/**
	 * The account's API key.
	 *
	 * @return string
	 */
	public static function key() {
		if ( self::key_from_config() ) {
			return trim( JOBIBA_CAREERS_API_KEY );
		}
		$key = get_option( 'jobiba_careers_api_key', '' );
		return is_string( $key ) ? trim( $key ) : '';
	}

	/**
	 * @return bool
	 */
	public static function has_key() {
		return '' !== self::key();
	}

	/**
	 * True for a link on one of Jobiba's own sites (or the test copy named in wp-config.php).
	 *
	 * @param mixed $url The link.
	 * @return bool
	 */
	public static function is_jobiba_url( $url ) {
		if ( ! is_string( $url ) || '' === $url ) {
			return false;
		}
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['scheme'] ) ) {
			return false;
		}
		$host = strtolower( $parts['host'] );
		if ( 'https' === $parts['scheme'] && in_array( $host, self::LINK_HOSTS, true ) ) {
			return true;
		}
		$base = wp_parse_url( self::base() );
		return self::HOST !== self::base() && is_array( $base ) && isset( $base['host'] ) && $host === $base['host'];
	}

	/**
	 * One request.
	 *
	 * @param string     $method  GET or POST.
	 * @param string     $path    The address after the host, with its query.
	 * @param array|null $body    A JSON body for POST.
	 * @param int        $timeout Seconds.
	 * @return array{status:int,data:array}|WP_Error
	 */
	private static function request( $method, $path, $body = null, $timeout = 10 ) {
		$key = self::key();
		if ( '' === $key ) {
			return new WP_Error( 'jobiba_no_key', __( 'Add your Jobiba API key in the settings first.', 'jobiba-careers' ) );
		}
		$args = array(
			'method'      => $method,
			'timeout'     => $timeout,
			'redirection' => 0,
			// The plugin's own name and version. WordPress's default would also send this site's address.
			'user-agent'  => 'JobibaCareers/' . JOBIBA_CAREERS_VERSION . ' (WordPress plugin)',
			'headers'     => array(
				'Authorization' => 'Bearer ' . $key,
				'Accept'        => 'application/json',
			),
		);
		if ( null !== $body ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( $body );
		}
		$response = wp_remote_request( self::base() . $path, $args );
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'jobiba_unreachable', __( 'Jobiba could not be reached just now. Try again in a minute.', 'jobiba-careers' ) );
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		$data   = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		return array(
			'status' => $status,
			'data'   => is_array( $data ) ? $data : array(),
		);
	}

	/**
	 * The sentence to show for an answer that is not a success: Jobiba's own
	 * words when it sent some, else a plain one. Always plain text.
	 *
	 * @param array|WP_Error $result The answer of a request.
	 * @return string
	 */
	public static function error_message( $result ) {
		if ( is_wp_error( $result ) ) {
			return $result->get_error_message();
		}
		$status = isset( $result['status'] ) ? (int) $result['status'] : 0;
		$error  = isset( $result['data']['error'] ) && is_string( $result['data']['error'] ) ? sanitize_text_field( $result['data']['error'] ) : '';
		if ( 401 === $status || ( 403 === $status && 'Invalid API key.' === $error ) ) {
			return __( 'Jobiba did not accept the API key. Check the key in the settings.', 'jobiba-careers' );
		}
		if ( '' !== $error ) {
			return $error;
		}
		return __( 'Jobiba could not answer just now. Try again in a minute.', 'jobiba-careers' );
	}

	/**
	 * The account's open jobs.
	 *
	 * @param int $limit How many, newest first (1 to 100).
	 * @return array{status:int,data:array}|WP_Error
	 */
	public static function careers( $limit = 100 ) {
		return self::request( 'GET', '/api/v1/site/careers?limit=' . min( 100, max( 1, (int) $limit ) ) );
	}

	/**
	 * One open job with its text.
	 *
	 * @param string $slug The job's address part.
	 * @return array{status:int,data:array}|WP_Error
	 */
	public static function job( $slug ) {
		return self::request( 'GET', '/api/v1/site/careers/job/' . rawurlencode( $slug ) );
	}

	/**
	 * What became of jobs this site sent.
	 *
	 * @param string[] $references Up to 100 references.
	 * @return array{status:int,data:array}|WP_Error
	 */
	public static function job_states( array $references ) {
		$query = array();
		foreach ( array_slice( array_values( array_unique( $references ) ), 0, 100 ) as $reference ) {
			$query[] = 'reference=' . rawurlencode( (string) $reference );
		}
		if ( ! $query ) {
			return array(
				'status' => 200,
				'data'   => array(
					'jobs'      => array(),
					'not_found' => array(),
				),
			);
		}
		return self::request( 'GET', '/api/v1/site/jobs?' . implode( '&', $query ) );
	}

	/**
	 * Close published jobs this site sent.
	 *
	 * @param string[] $references The references.
	 * @return array{status:int,data:array}|WP_Error
	 */
	public static function close_jobs( array $references ) {
		return self::request(
			'POST',
			'/api/v1/site/jobs',
			array(
				'action'     => 'close',
				'references' => array_values( array_unique( array_map( 'strval', $references ) ) ),
			)
		);
	}

	/**
	 * Send one job (new, changed, or to be opened again). Jobiba decides: the
	 * free jobs of the account, its plan and the review by a person all apply.
	 *
	 * @param array $job The job in the Jobs sync API's own fields.
	 * @return array{status:int,data:array}|WP_Error
	 */
	public static function sync_job( array $job ) {
		return self::request( 'POST', '/api/v1/jobs/sync', array( 'jobs' => array( $job ) ), 20 );
	}
}
