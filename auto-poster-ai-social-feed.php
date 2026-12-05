<?php
/**
 * Plugin Name:       Auto Poster AI – Social Feed
 * Plugin URI:        https://autoposter.ai/wordpress
 * Description:       Show your latest social posts on your site in a feed that updates itself. Add the block or shortcode and paste your Auto Poster AI widget ID.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Auto Poster AI
 * Author URI:        https://autoposter.ai
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       auto-poster-ai-social-feed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const APAI_SOCIAL_FEED_OPTION    = 'apai_social_feed_floating';
const APAI_SOCIAL_FEED_HOST      = 'https://cdn.autoposter.ai';
const APAI_SOCIAL_FEED_SHORTCODE = 'autoposter_social_feed';

// Override with the AUTOPOSTERAI_WIDGET_HOST constant or the apai_social_feed_widget_host filter (staging, dev).
function apai_social_feed_host() {
	$host = defined( 'AUTOPOSTERAI_WIDGET_HOST' ) ? AUTOPOSTERAI_WIDGET_HOST : APAI_SOCIAL_FEED_HOST;
	return untrailingslashit( apply_filters( 'apai_social_feed_widget_host', $host ) );
}

function apai_social_feed_id( $id ) {
	return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $id );
}

function apai_social_feed_enqueue() {
	wp_enqueue_script(
		'apai-social-feed-embed',
		apai_social_feed_host() . '/widgets/v1/embed.js',
		array(),
		null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- the CDN file is versioned by its /v1/ path.
		array(
			'in_footer' => true,
			'strategy'  => 'async',
		)
	);
}

// embed.js reads a non-default widget host from its own script tag.
add_filter( 'script_loader_tag', 'apai_social_feed_script_tag', 10, 2 );
function apai_social_feed_script_tag( $tag, $handle ) {
	$host = apai_social_feed_host();
	if ( 'apai-social-feed-embed' !== $handle || APAI_SOCIAL_FEED_HOST === $host ) {
		return $tag;
	}
	return preg_replace( '/<script\b/', '<script data-apai-cdn="' . esc_attr( $host ) . '"', $tag, 1 );
}

add_shortcode( APAI_SOCIAL_FEED_SHORTCODE, 'apai_social_feed_shortcode' );
function apai_social_feed_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'id' => '' ), $atts, APAI_SOCIAL_FEED_SHORTCODE );
	$id   = apai_social_feed_id( $atts['id'] );
	if ( ! $id ) {
		return '';
	}
	apai_social_feed_enqueue();
	return '<div data-apai-widget="' . esc_attr( $id ) . '"></div>';
}

add_action( 'init', 'apai_social_feed_register_block' );
function apai_social_feed_register_block() {
	register_block_type(
		__DIR__ . '/block',
		array(
			'render_callback' => static function ( $attributes ) {
				return apai_social_feed_shortcode( array( 'id' => isset( $attributes['widgetId'] ) ? $attributes['widgetId'] : '' ) );
			},
		)
	);
}

/* ---------- Floating widget on every page ---------- */

add_action( 'wp_enqueue_scripts', 'apai_social_feed_enqueue_floating' );
function apai_social_feed_enqueue_floating() {
	if ( apai_social_feed_id( get_option( APAI_SOCIAL_FEED_OPTION, '' ) ) ) {
		apai_social_feed_enqueue();
	}
}

// data-apai-floating loads the widget right away instead of when it scrolls into view.
add_action( 'wp_footer', 'apai_social_feed_floating' );
function apai_social_feed_floating() {
	$id = apai_social_feed_id( get_option( APAI_SOCIAL_FEED_OPTION, '' ) );
	if ( $id ) {
		echo '<div data-apai-widget="' . esc_attr( $id ) . '" data-apai-floating="' . esc_attr( $id ) . '"></div>';
	}
}

/* ---------- Settings ---------- */

add_action( 'admin_init', 'apai_social_feed_admin_init' );
function apai_social_feed_admin_init() {
	register_setting(
		'apai_social_feed',
		APAI_SOCIAL_FEED_OPTION,
		array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'apai_social_feed_id',
		)
	);
}

add_action( 'admin_menu', 'apai_social_feed_admin_menu' );
function apai_social_feed_admin_menu() {
	add_options_page(
		__( 'Auto Poster AI – Social Feed', 'auto-poster-ai-social-feed' ),
		__( 'Social Feed', 'auto-poster-ai-social-feed' ),
		'manage_options',
		'auto-poster-ai-social-feed',
		'apai_social_feed_render_page'
	);
}

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'apai_social_feed_action_links' );
function apai_social_feed_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=auto-poster-ai-social-feed' ) ) . '">' . esc_html__( 'Settings', 'auto-poster-ai-social-feed' ) . '</a>' );
	return $links;
}

function apai_social_feed_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Auto Poster AI – Social Feed', 'auto-poster-ai-social-feed' ); ?></h1>
		<p>
			<?php
			echo wp_kses(
				sprintf(
					/* translators: %s: link to the Widgets page in Auto Poster AI */
					__( 'Design your feed in <a href="%s" target="_blank" rel="noopener">Auto Poster AI → Widgets</a> and copy its widget ID. Then add the Auto Poster AI Social Feed block to any page, or use the shortcode below.', 'auto-poster-ai-social-feed' ),
					'https://app.autoposter.ai/widgets'
				),
				array(
					'a' => array(
						'href'   => array(),
						'target' => array(),
						'rel'    => array(),
					),
				)
			);
			?>
		</p>
		<p><code>[<?php echo esc_html( APAI_SOCIAL_FEED_SHORTCODE ); ?> id="wgt_..."]</code></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'apai_social_feed' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="apai-social-feed-floating"><?php esc_html_e( 'Floating widget ID', 'auto-poster-ai-social-feed' ); ?></label></th>
					<td>
						<input id="apai-social-feed-floating" type="text" class="regular-text" placeholder="wgt_..." name="<?php echo esc_attr( APAI_SOCIAL_FEED_OPTION ); ?>" value="<?php echo esc_attr( get_option( APAI_SOCIAL_FEED_OPTION, '' ) ); ?>">
						<p class="description"><?php esc_html_e( 'Optional. Shows a floating widget on every page of your site. Leave empty to show widgets only where you add the block or shortcode.', 'auto-poster-ai-social-feed' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
