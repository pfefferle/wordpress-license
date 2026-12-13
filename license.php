<?php
/**
 * Plugin Name: License
 * Description: Minimal plugin for adding Creative Commons licensing information.
 * Version: 13.3.7
 * Author: Will Norris
 * Author URI: http://willnorris.com/
 * License: Apache 2.0
 * License URI: https://www.apache.org/licenses/LICENSE-2.0
 * Update URI: https://github.com/pfefferle/wordpress-license/
 */


/**
 * Get the license for the current context.
 *
 * @uses apply_filters calls 'cc_license' before returning value.
 */
function cc_license() {
	$license = defined( 'CC_LICENSE' ) ? CC_LICENSE : null;
	$license = apply_filters( 'cc_license', $license );
	return $license;
}


/**
 * Add license to site head.
 */
function cc_license_head() {
	$license = cc_license();
	if ( $license ) {
		echo '<link rel="license" href="' . $license . '" type="text/html" />' . PHP_EOL;
		echo '<link rel="license" href="' . trailingslashit( $license ) . 'rdf" type="application/rdf+xml" />' . PHP_EOL;
	}
}
add_action( 'wp_head', 'cc_license_head' );
add_action( 'atom_head', 'cc_license_head' );

/**
 * Add license to WebFinger and host-meta.
 */
function cc_license_jrd( $data ) {
	$license = cc_license();
	if ( $license ) {
		$data['links'][] = array( 'rel' => 'license', 'href' => $license, 'type' => 'text/html' );
		$data['links'][] = array( 'rel' => 'license', 'href' => trailingslashit( $license ) . 'rdf', 'type' => 'application/rdf+xml' );
	}

	return $data;
}
add_action( 'host_meta', 'cc_license_jrd', 10, 1 );
add_action( 'webfinger_post_data', 'cc_license_jrd', 10, 1 );

/**
 * Add the RSL license to the robots.txt.
 *
 * @link https://rslstandard.org/rsl#_4-4-robots-txt-license-association
 *
 * @param string $output The robots.txt output.
 */
function cc_license_robots_txt( $output ) {
	if ( cc_license() ) {
		// Before the first group, so that it applies to all clients.
		$output = 'License: ' . add_query_arg( 'rsl', '1.0', home_url( '/' ) ) . PHP_EOL . $output;
	}

	return $output;
}
add_filter( 'robots_txt', 'cc_license_robots_txt' );

/**
 * Add the query var of the RSL license.
 *
 * @param array $vars The public query vars.
 */
function cc_license_rsl_query_vars( $vars ) {
	$vars[] = 'rsl';

	return $vars;
}
add_filter( 'query_vars', 'cc_license_rsl_query_vars' );

/**
 * Render the RSL 1.0 license.
 *
 * @link https://rslstandard.org/rsl
 */
function cc_license_rsl() {
	$license = cc_license();
	if ( ! $license || '1.0' !== get_query_var( 'rsl' ) ) {
		return;
	}

	header( 'Content-Type: application/rsl+xml; charset=' . get_option( 'blog_charset' ), true );

	echo '<?xml version="1.0" encoding="' . esc_attr( get_option( 'blog_charset' ) ) . '"?' . '>' . PHP_EOL;
	?>
<rsl xmlns="https://rslstandard.org/rsl">
	<content url="<?php echo esc_attr( wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ); ?>">
		<license>
			<payment>
				<standard><?php echo esc_url( $license ); ?></standard>
			</payment>
		</license>
	</content>
</rsl>
	<?php
	exit;
}
add_action( 'template_redirect', 'cc_license_rsl' );

/**
 * Add license to NodeInfo and NodeInfo2.
 *
 * @param array $nodeinfo The NodeInfo data.
 */
function cc_license_nodeinfo( $nodeinfo ) {
	$license = cc_license();
	if ( $license ) {
		$nodeinfo['metadata']['license'] = $license;
	}

	return $nodeinfo;
}
add_filter( 'nodeinfo_data', 'cc_license_nodeinfo' );
add_filter( 'nodeinfo2_data', 'cc_license_nodeinfo' );

/**
 * Add license to ActivityPub content and actors.
 *
 * @link https://w3id.org/fep/6757
 *
 * @param array $data The array of the ActivityPub object.
 */
function cc_license_activitypub( $data ) {
	$license = cc_license();
	if ( ! $license ) {
		return $data;
	}

	// Only local content and actors, no remote objects.
	if (
		isset( $data['id'], $data['type'] ) &&
		is_string( $data['id'] ) &&
		wp_parse_url( $data['id'], PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST )
	) {
		if ( in_array( $data['type'], array( 'Article', 'Note' ), true ) ) {
			$data['license'] = $license;
		} elseif ( in_array( $data['type'], array( 'Person', 'Group' ), true ) ) {
			$data['preferredLicense'] = $license;
		}
	}

	// Declare the terms, also when they are used by a nested object.
	if ( isset( $data['@context'] ) && ! in_array( 'https://w3id.org/fep/6757', (array) $data['@context'], true ) ) {
		$object = $data;
		while ( is_array( $object ) ) {
			if ( isset( $object['license'] ) || isset( $object['preferredLicense'] ) ) {
				$data['@context']   = (array) $data['@context'];
				$data['@context'][] = 'https://w3id.org/fep/6757';
				break;
			}

			$object = isset( $object['object'] ) ? $object['object'] : null;
		}
	}

	return $data;
}
add_filter( 'activitypub_activity_object_array', 'cc_license_activitypub' );

/**
 * Add the Creative Commons XML namespaces.
 *
 * @since WordPress 7.2.0
 *
 * @param array  $namespaces Array of namespace URIs, keyed by their prefix.
 * @param string $type       Type of feed.
 */
function cc_license_feed_namespaces( $namespaces, $type ) {
	if ( ! cc_license() ) {
		return $namespaces;
	}

	switch ( $type ) {
		case 'rss2':
		case 'rss2-comments':
			$namespaces['creativeCommons'] = 'http://backend.userland.com/creativeCommonsRssModule';
			break;
		case 'rdf':
			$namespaces['cc'] = 'http://creativecommons.org/ns#';
			break;
	}

	return $namespaces;
}
add_filter( 'wp_feed_namespaces', 'cc_license_feed_namespaces', 10, 2 );

/**
 * Add the Creative Commons RSS 2.0 element.
 *
 * @link http://wiki.creativecommons.org/RSS_2.0
 */
function cc_license_rss2feed() {
	$license = cc_license();
	if ( $license ) {
		echo '<creativeCommons:license>' . $license . '</creativeCommons:license>' . PHP_EOL;
	}
}
add_action( 'rss2_head', 'cc_license_rss2feed' );

/**
 * Add the Creative Commons RDF (RSS 1.0) element.
 *
 * @link http://wiki.creativecommons.org/RSS_1.0
 */
function cc_license_rdffeed() {
	$license = cc_license();
	if ( $license ) {
		echo '<cc:license rdf:resource="' . $license . '" />' . PHP_EOL;
	}
}
add_action( 'rdf_header', 'cc_license_rdffeed' );
