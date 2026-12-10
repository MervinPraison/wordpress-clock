<?php
/**
 * Plugin Name: Live Clock Widget
 * Plugin URI: https://github.com/MervinPraison/wordpress-clock
 * Description: Displays a modern, responsive analog or digital clock using JavaScript. Use shortcode [wpclock] or widget.
 * Version: 2.3.1
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * Author: Mervin Praison
 * Author URI: https://mer.vin
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wordpress-clock
 *
 * @package Live Clock Widget
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WORDPRESS_CLOCK_VERSION', '2.3.1' );

/**
 * Enqueues clock scripts and styles.
 */
function wpclock_enqueue_assets() {
	wp_enqueue_style( 'wpclock-style', plugins_url( 'css/clock.css', __FILE__ ), array(), WORDPRESS_CLOCK_VERSION );
	wp_enqueue_script( 'wpclock-script', plugins_url( 'js/clock.js', __FILE__ ), array(), WORDPRESS_CLOCK_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'wpclock_enqueue_assets' );

/**
 * Renders the [wpclock] shortcode.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string Escaped clock markup.
 */
function wpclock_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'type'     => 'analog', // analog or digital.
			'size'     => '200',
			'timezone' => '',
		),
		$atts,
		'wpclock'
	);

	$raw_type = sanitize_text_field( (string) $atts['type'] );
	$type     = ( 'digital' === $raw_type ) ? 'digital' : 'analog';
	$size     = absint( $atts['size'] );
	if ( $size < 1 ) {
		$size = 200;
	}
	$timezone = sanitize_text_field( (string) $atts['timezone'] );
	$clock_id = function_exists( 'wp_unique_id' ) ? wp_unique_id( 'wpclock-' ) : uniqid( 'wpclock-' );

	ob_start();
	?>
	<div class="wpclock-container wpclock-<?php echo esc_attr( $type ); ?>"
		id="<?php echo esc_attr( $clock_id ); ?>"
		data-type="<?php echo esc_attr( $type ); ?>"
		data-size="<?php echo esc_attr( (string) $size ); ?>"
		data-timezone="<?php echo esc_attr( $timezone ); ?>"
		style="width: <?php echo esc_attr( (string) $size ); ?>px; height: <?php echo esc_attr( (string) $size ); ?>px;">
		<?php if ( 'analog' === $type ) : ?>
			<div class="wpclock-analog">
				<div class="wpclock-face">
					<div class="wpclock-hour-hand"></div>
					<div class="wpclock-minute-hand"></div>
					<div class="wpclock-second-hand"></div>
					<div class="wpclock-center"></div>
				</div>
			</div>
		<?php else : ?>
			<div class="wpclock-digital">
				<span class="wpclock-time">00:00:00</span>
				<span class="wpclock-date"></span>
			</div>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'wpclock', 'wpclock_shortcode' );

/**
 * Live Clock Widget class.
 */
class WPClock_Widget extends WP_Widget {
	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			'wpclock_widget',
			__( 'Live Clock Widget', 'wordpress-clock' ),
			array(
				'description' => __( 'Displays a modern analog or digital clock', 'wordpress-clock' ),
				'classname'   => 'wpclock-widget',
			)
		);
	}

	/**
	 * Renders widget frontend output.
	 *
	 * @param array $args     Display arguments.
	 * @param array $instance Saved widget settings.
	 */
	public function widget( $args, $instance ) {
		echo wp_kses_post( $args['before_widget'] );

		if ( ! empty( $instance['title'] ) ) {
			echo wp_kses_post( $args['before_title'] ) . esc_html( $instance['title'] ) . wp_kses_post( $args['after_title'] );
		}

		$type = ( ! empty( $instance['type'] ) && 'digital' === $instance['type'] ) ? 'digital' : 'analog';
		$size = ! empty( $instance['size'] ) ? absint( $instance['size'] ) : 200;

		echo wp_kses_post(
			wpclock_shortcode(
				array(
					'type' => $type,
					'size' => $size,
				)
			)
		);

		echo wp_kses_post( $args['after_widget'] );
	}

	/**
	 * Renders widget settings form in admin.
	 *
	 * @param array $instance Current widget settings.
	 */
	public function form( $instance ) {
		$title = ! empty( $instance['title'] ) ? $instance['title'] : '';
		$type  = ! empty( $instance['type'] ) ? $instance['type'] : 'analog';
		$size  = ! empty( $instance['size'] ) ? $instance['size'] : '200';
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>">
				<?php esc_html_e( 'Title:', 'wordpress-clock' ); ?>
			</label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>"
				type="text" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'type' ) ); ?>">
				<?php esc_html_e( 'Clock Type:', 'wordpress-clock' ); ?>
			</label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'type' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'type' ) ); ?>">
				<option value="analog" <?php selected( $type, 'analog' ); ?>><?php esc_html_e( 'Analog', 'wordpress-clock' ); ?></option>
				<option value="digital" <?php selected( $type, 'digital' ); ?>><?php esc_html_e( 'Digital', 'wordpress-clock' ); ?></option>
			</select>
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'size' ) ); ?>">
				<?php esc_html_e( 'Size (px):', 'wordpress-clock' ); ?>
			</label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'size' ) ); ?>"
				name="<?php echo esc_attr( $this->get_field_name( 'size' ) ); ?>"
				type="number" value="<?php echo esc_attr( $size ); ?>" min="100" max="500">
		</p>
		<?php
	}

	/**
	 * Sanitizes widget settings on save.
	 *
	 * @param array $new_instance New settings.
	 * @param array $old_instance Previous settings.
	 * @return array Sanitized settings.
	 */
	public function update( $new_instance, $old_instance ) {
		$instance          = array();
		$instance['title'] = ! empty( $new_instance['title'] ) ? sanitize_text_field( $new_instance['title'] ) : '';
		$raw_type          = ! empty( $new_instance['type'] ) ? sanitize_text_field( $new_instance['type'] ) : 'analog';
		$instance['type']  = ( 'digital' === $raw_type ) ? 'digital' : 'analog';
		$size              = ! empty( $new_instance['size'] ) ? absint( $new_instance['size'] ) : 200;
		$instance['size']  = $size > 0 ? $size : 200;
		return $instance;
	}
}

/**
 * Registers the Live Clock Widget.
 */
function wpclock_register_widget() {
	register_widget( 'WPClock_Widget' );
}
add_action( 'widgets_init', 'wpclock_register_widget' );
