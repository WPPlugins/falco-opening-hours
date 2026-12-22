<?php
/**
 * Falco Opening Hours for WordPress: locations, week with more time slots, special days, live preview, Google data, block and shortcode.
 * The hours and the "open now" status are drawn by the Falco Opening Hours engine (assets/motore), the same on every platform.
 *
 * @package FalcoOpeningHours
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * General settings.
 *
 * @return array
 */
function falcooh_default_settings() {
	return array(
		'style'   => 'table',
		'color'   => '#0f8f86',
		'schema'  => 1,
		'network' => 0,
	);
}

/**
 * Clean general settings.
 *
 * @param array $data    Posted data.
 * @param array $current Current.
 * @return array
 */
function falcooh_sanitize_settings( $data, $current ) {
	$current['style']  = isset( $data['style'] ) && in_array( $data['style'], array( 'table', 'line', 'status' ), true ) ? $data['style'] : 'table';
	$color             = isset( $data['color'] ) ? sanitize_hex_color( $data['color'] ) : '';
	$current['color']  = $color ? $color : '#0f8f86';
	$current['schema'] = falcooh_posted_bool( $data, 'schema' );
	return $current;
}

/**
 * Tagline.
 *
 * @return string
 */
function falcooh_tagline() {
	return __( 'Your opening hours with "Open now", holidays and special days. Google reads them too.', 'falco-opening-hours' );
}

/**
 * Kinds of business for Google.
 *
 * @return array
 */
function falcooh_business_types() {
	return array(
		'LocalBusiness'         => __( 'Business', 'falco-opening-hours' ),
		'Store'                 => __( 'Shop', 'falco-opening-hours' ),
		'Restaurant'            => __( 'Restaurant', 'falco-opening-hours' ),
		'CafeOrCoffeeShop'      => __( 'Bar or café', 'falco-opening-hours' ),
		'HomeAndConstructionBusiness' => __( 'Craftsman (plumber, electrician...)', 'falco-opening-hours' ),
		'HealthAndBeautyBusiness' => __( 'Hairdresser or beauty salon', 'falco-opening-hours' ),
		'MedicalBusiness'       => __( 'Doctor or clinic', 'falco-opening-hours' ),
		'ProfessionalService'   => __( 'Office or professional', 'falco-opening-hours' ),
		'SportsActivityLocation' => __( 'Gym or sports center', 'falco-opening-hours' ),
		'LodgingBusiness'       => __( 'Hotel or B&B', 'falco-opening-hours' ),
	);
}

/**
 * Ready-made week patterns (minutes from midnight; 1 = Monday).
 *
 * @return array key => [ icon, label, description, week ]
 */
function falcooh_patterns() {
	$split = array( array( 540, 780 ), array( 900, 1140 ) );
	$cont  = array( array( 540, 1140 ) );
	return array(
		'shop'       => array( '🏪', __( 'Shop', 'falco-opening-hours' ), __( 'Mon-Fri 9-13 and 15-19, Saturday morning', 'falco-opening-hours' ), array( 1 => $split, 2 => $split, 3 => $split, 4 => $split, 5 => $split, 6 => array( array( 540, 780 ) ), 7 => array() ) ),
		'office'     => array( '🏢', __( 'Office', 'falco-opening-hours' ), __( 'Mon-Fri 9-18', 'falco-opening-hours' ), array( 1 => array( array( 540, 1080 ) ), 2 => array( array( 540, 1080 ) ), 3 => array( array( 540, 1080 ) ), 4 => array( array( 540, 1080 ) ), 5 => array( array( 540, 1080 ) ), 6 => array(), 7 => array() ) ),
		'continuous' => array( '🕘', __( 'Always open by day', 'falco-opening-hours' ), __( 'Mon-Sat 9-19 without break', 'falco-opening-hours' ), array( 1 => $cont, 2 => $cont, 3 => $cont, 4 => $cont, 5 => $cont, 6 => $cont, 7 => array() ) ),
		'restaurant' => array( '🍝', __( 'Restaurant', 'falco-opening-hours' ), __( 'Lunch and dinner, closed on Monday', 'falco-opening-hours' ), array( 1 => array(), 2 => array( array( 720, 900 ), array( 1140, 1380 ) ), 3 => array( array( 720, 900 ), array( 1140, 1380 ) ), 4 => array( array( 720, 900 ), array( 1140, 1380 ) ), 5 => array( array( 720, 900 ), array( 1140, 1410 ) ), 6 => array( array( 720, 900 ), array( 1140, 1410 ) ), 7 => array( array( 720, 900 ), array( 1140, 1380 ) ) ) ),
	);
}

/**
 * Locations.
 *
 * @return array
 */
function falcooh_locations() {
	$l = get_option( 'falcooh_locations', array() );
	return is_array( $l ) ? $l : array();
}

/**
 * One location (or the first).
 *
 * @param string $id Id.
 * @param bool   $strict Unknown code = null.
 * @return array|null
 */
function falcooh_location( $id = '', $strict = false ) {
	$all = falcooh_locations();
	if ( '' !== $id && isset( $all[ $id ] ) ) {
		return $all[ $id ];
	}
	if ( $strict && '' !== $id ) {
		/* a code that does not exist any more (deleted): show nothing, never another content */
		return null;
	}
	return $all ? reset( $all ) : null;
}

/**
 * New location.
 *
 * @param string $pattern Pattern key.
 * @param array  $data    name, phone, address...
 * @return array
 */
function falcooh_create( $pattern = 'shop', $data = array() ) {
	$p   = falcooh_patterns();
	$all = falcooh_locations();
	$n   = 1;
	while ( isset( $all[ 'l' . $n ] ) ) {
		++$n;
	}
	$loc = falcooh_sanitize(
		array_merge(
			array(
				'name' => get_bloginfo( 'name' ),
				'type' => 'LocalBusiness',
				'week' => isset( $p[ $pattern ] ) ? $p[ $pattern ][3] : $p['shop'][3],
			),
			$data
		),
		'l' . $n
	);
	$all[ $loc['id'] ] = $loc;
	update_option( 'falcooh_locations', $all, false );
	return $loc;
}

/**
 * Clean a location.
 *
 * @param array  $in Raw.
 * @param string $id Id.
 * @return array
 */
function falcooh_sanitize( $in, $id ) {
	$in   = is_array( $in ) ? $in : array();
	$slot = function ( $s ) {
		if ( ! is_array( $s ) || count( $s ) < 2 ) {
			return null;
		}
		$a = max( 0, min( 1440, (int) $s[0] ) );
		$b = max( 0, min( 1440, (int) $s[1] ) );
		return $a === $b && 0 !== $a ? null : array( $a, $b );
	};
	$week = array();
	for ( $d = 1; $d <= 7; $d++ ) {
		$week[ $d ] = array();
		$raw        = isset( $in['week'][ $d ] ) && is_array( $in['week'][ $d ] ) ? $in['week'][ $d ] : ( isset( $in['week'][ (string) $d ] ) && is_array( $in['week'][ (string) $d ] ) ? $in['week'][ (string) $d ] : array() );
		foreach ( array_slice( $raw, 0, 4 ) as $s ) {
			$s = $slot( $s );
			if ( $s ) {
				$week[ $d ][] = $s;
			}
		}
	}
	$special = array();
	if ( isset( $in['special'] ) && is_array( $in['special'] ) ) {
		foreach ( array_slice( $in['special'], 0, 60 ) as $sp ) {
			if ( ! is_array( $sp ) || ! isset( $sp['from'] ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $sp['from'] ) ) {
				continue;
			}
			$to    = isset( $sp['to'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $sp['to'] ) && $sp['to'] >= $sp['from'] ? (string) $sp['to'] : (string) $sp['from'];
			$slots = array();
			foreach ( isset( $sp['slots'] ) && is_array( $sp['slots'] ) ? array_slice( $sp['slots'], 0, 4 ) : array() as $s ) {
				$s = $slot( $s );
				if ( $s ) {
					$slots[] = $s;
				}
			}
			$special[] = array(
				'from'   => (string) $sp['from'],
				'to'     => $to,
				'closed' => empty( $sp['closed'] ) ? 0 : 1,
				'slots'  => $slots,
				'note'   => isset( $sp['note'] ) ? sanitize_text_field( (string) $sp['note'] ) : '',
			);
		}
		usort(
			$special,
			function ( $a, $b ) {
				return strcmp( $a['from'], $b['from'] );
			}
		);
	}
	$types = falcooh_business_types();
	$get   = function ( $k ) use ( $in ) {
		return isset( $in[ $k ] ) ? sanitize_text_field( (string) $in[ $k ] ) : '';
	};
	return array(
		'id'      => $id,
		'name'    => '' !== $get( 'name' ) ? $get( 'name' ) : __( 'Opening hours', 'falco-opening-hours' ),
		'type'    => isset( $in['type'], $types[ $in['type'] ] ) ? $in['type'] : 'LocalBusiness',
		'address' => $get( 'address' ),
		'city'    => $get( 'city' ),
		'zip'     => $get( 'zip' ),
		'country' => strtoupper( substr( preg_replace( '/[^a-zA-Z]/', '', $get( 'country' ) ), 0, 2 ) ),
		'phone'   => preg_replace( '/[^0-9+ ().\-]/', '', $get( 'phone' ) ),
		'bar'     => empty( $in['bar'] ) ? 0 : 1,
		'week'    => $week,
		'special' => $special,
	);
}

/* ---------------------------------------------------------------------------
 * Engine and site.
 * ------------------------------------------------------------------------- */

/**
 * Time zone for the engine.
 *
 * @return array tz or offset.
 */
function falcooh_tz() {
	$tz = wp_timezone_string();
	if ( preg_match( '/^[+-]\d{2}:\d{2}$/', $tz ) ) {
		return array( 'offset' => (int) round( (float) get_option( 'gmt_offset' ) * 60 ) );
	}
	return array( 'tz' => $tz );
}

/**
 * Engine texts.
 *
 * @return array
 */
function falcooh_texts() {
	return array(
		'open'          => __( 'Open now', 'falco-opening-hours' ),
		'closed'        => __( 'Closed', 'falco-opening-hours' ),
		/* translators: %s: minutes */
		'closesIn'      => __( 'Closes in %s min', 'falco-opening-hours' ),
		/* translators: %s: time */
		'until'         => __( 'until %s', 'falco-opening-hours' ),
		/* translators: %s: time */
		'opensToday'    => __( 'Opens today at %s', 'falco-opening-hours' ),
		/* translators: %s: time */
		'opensTomorrow' => __( 'Opens tomorrow at %s', 'falco-opening-hours' ),
		/* translators: 1: day, 2: time */
		'opensOn'       => __( 'Opens %1$s at %2$s', 'falco-opening-hours' ),
		'closedDay'     => __( 'Closed', 'falco-opening-hours' ),
		'allDay'        => __( 'Open 24 hours', 'falco-opening-hours' ),
		'today'         => __( 'Today', 'falco-opening-hours' ),
		'special'       => __( 'Special hours', 'falco-opening-hours' ),
		/* translators: %s: date */
		'closedUntil'   => __( 'Closed until %s', 'falco-opening-hours' ),
	);
}

/**
 * Engine configuration of a location.
 *
 * @param array  $loc   Location.
 * @param string $style Style.
 * @param string $title Title.
 * @return array
 */
function falcooh_config( $loc, $style = '', $title = '' ) {
	$s = falcooh_settings();
	return array_merge(
		falcooh_tz(),
		array(
			'week'    => $loc['week'],
			'special' => $loc['special'],
			'style'   => '' !== $style ? $style : $s['style'],
			'title'   => $title,
			'color'   => $s['color'],
			'locale'  => str_replace( '_', '-', determine_locale() ),
			'texts'   => falcooh_texts(),
		)
	);
}

/**
 * Engine files.
 */
function falcooh_register_engine() {
	wp_register_style( 'falco-opening-hours', FALCOOH_URL . 'assets/motore/falco-hours.css', array(), FALCOOH_VERSION );
	wp_register_script(
		'falco-opening-hours',
		FALCOOH_URL . 'assets/motore/falco-hours.js',
		array(),
		FALCOOH_VERSION,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'init', 'falcooh_register_engine' );

/**
 * [falco_hours location="l1" style="table|line|status" title="..."] and the block.
 *
 * @param array $atts Attributes.
 * @return string
 */
function falcooh_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'location' => '',
			'style'    => '',
			'title'    => '',
		),
		$atts,
		'falco_hours'
	);
	$loc  = falcooh_location( sanitize_key( (string) $atts['location'] ), true );
	if ( ! $loc ) {
		return current_user_can( 'manage_options' ) ? '<p>' . esc_html__( 'Falco Opening Hours: write your hours in the plugin page.', 'falco-opening-hours' ) . '</p>' : '';
	}
	$style = in_array( $atts['style'], array( 'table', 'line', 'status' ), true ) ? $atts['style'] : '';
	wp_enqueue_style( 'falco-opening-hours' );
	wp_enqueue_script( 'falco-opening-hours' );
	$tag = 'status' === $style ? 'span' : 'div';
	return '<' . $tag . ' class="falco-hours" data-falco-hours="' . esc_attr( wp_json_encode( falcooh_config( $loc, $style, sanitize_text_field( (string) $atts['title'] ) ) ) ) . '"></' . $tag . '>';
}
add_shortcode( 'falco_hours', 'falcooh_shortcode' );

/**
 * Block with location and style in the side panel.
 */
function falcooh_register_block() {
	wp_register_script( 'falco-opening-hours-block', FALCOOH_URL . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'falco-opening-hours' ), FALCOOH_VERSION, true );
	register_block_type(
		'falco-opening-hours/hours',
		array(
			'api_version'     => 2,
			'editor_script'   => 'falco-opening-hours-block',
			'editor_style'    => 'falco-opening-hours',
			'render_callback' => 'falcooh_shortcode',
			'attributes'      => array(
				'location' => array(
					'type'    => 'string',
					'default' => '',
				),
				'style'    => array(
					'type'    => 'string',
					'default' => '',
				),
				'title'    => array(
					'type'    => 'string',
					'default' => '',
				),
			),
		)
	);
}
add_action( 'init', 'falcooh_register_block' );

/**
 * Data for the block side panel.
 */
function falcooh_block_data() {
	$locs = array();
	foreach ( falcooh_locations() as $l ) {
		$locs[] = array(
			'value' => $l['id'],
			'label' => $l['name'],
		);
	}
	wp_add_inline_script(
		'falco-opening-hours-block',
		'window.falcoohBlock = ' . wp_json_encode(
			array(
				'title'     => __( 'Opening hours', 'falco-opening-hours' ),
				'location'  => __( 'Location', 'falco-opening-hours' ),
				'style'     => __( 'Style', 'falco-opening-hours' ),
				'heading'   => __( 'Title', 'falco-opening-hours' ),
				'locations' => $locs,
				'styles'    => array(
					array(
						'value' => '',
						'label' => __( 'As in the settings', 'falco-opening-hours' ),
					),
					array(
						'value' => 'table',
						'label' => __( 'Table of the week', 'falco-opening-hours' ),
					),
					array(
						'value' => 'line',
						'label' => __( 'One line: today', 'falco-opening-hours' ),
					),
					array(
						'value' => 'status',
						'label' => __( 'Only "Open now"', 'falco-opening-hours' ),
					),
				),
			)
		) . ';',
		'before'
	);
}
add_action( 'enqueue_block_editor_assets', 'falcooh_block_data' );

/**
 * Bar during special closures (only for locations that ask for it).
 */
function falcooh_front_bar() {
	if ( is_admin() ) {
		return;
	}
	foreach ( falcooh_locations() as $loc ) {
		if ( ! empty( $loc['bar'] ) && $loc['special'] ) {
			wp_enqueue_style( 'falco-opening-hours' );
			wp_enqueue_script( 'falco-opening-hours' );
			$cfg        = falcooh_config( $loc );
			$cfg['bar'] = 1;
			wp_add_inline_script( 'falco-opening-hours', 'window.falcoHoursBar = ' . wp_json_encode( $cfg ) . ';', 'before' );
			return;
		}
	}
}
add_action( 'wp_enqueue_scripts', 'falcooh_front_bar' );

/**
 * Opening hours for Google (schema.org), on the home page and on pages that show the hours.
 */
function falcooh_schema() {
	if ( empty( falcooh_settings()['schema'] ) || is_admin() ) {
		return;
	}
	$post = get_post();
	$show = is_front_page() || ( $post && ( has_shortcode( $post->post_content, 'falco_hours' ) || has_block( 'falco-opening-hours/hours', $post ) ) );
	if ( ! $show ) {
		return;
	}
	$days = array( 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday' );
	$hm   = function ( $m ) {
		$m = (int) $m % 1440;
		return sprintf( '%02d:%02d', intdiv( $m, 60 ), $m % 60 );
	};
	foreach ( falcooh_locations() as $loc ) {
		$specs = array();
		foreach ( $loc['week'] as $d => $slots ) {
			foreach ( $slots as $s ) {
				$specs[] = array(
					'@type'     => 'OpeningHoursSpecification',
					'dayOfWeek' => $days[ $d ],
					'opens'     => $hm( $s[0] ),
					'closes'    => 1440 === (int) $s[1] ? '23:59' : $hm( $s[1] ),
				);
			}
		}
		foreach ( $loc['special'] as $sp ) {
			$slots = $sp['closed'] ? array( array( 0, 0 ) ) : $sp['slots'];
			foreach ( $slots as $s ) {
				$specs[] = array(
					'@type'        => 'OpeningHoursSpecification',
					'validFrom'    => $sp['from'],
					'validThrough' => $sp['to'],
					'opens'        => $hm( $s[0] ),
					'closes'       => $sp['closed'] ? '00:00' : $hm( $s[1] ),
				);
			}
		}
		$data = array(
			'@context'                  => 'https://schema.org',
			'@type'                     => $loc['type'],
			'name'                      => $loc['name'],
			'url'                       => home_url( '/' ),
			'openingHoursSpecification' => $specs,
		);
		if ( '' !== $loc['phone'] ) {
			$data['telephone'] = $loc['phone'];
		}
		if ( '' !== $loc['address'] || '' !== $loc['city'] ) {
			$data['address'] = array_filter(
				array(
					'@type'           => 'PostalAddress',
					'streetAddress'   => $loc['address'],
					'addressLocality' => $loc['city'],
					'postalCode'      => $loc['zip'],
					'addressCountry'  => $loc['country'],
				)
			);
		}
		wp_print_inline_script_tag( wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ), array( 'type' => 'application/ld+json' ) );
	}
}
add_action( 'wp_head', 'falcooh_schema' );

/* ---------------------------------------------------------------------------
 * Admin.
 * ------------------------------------------------------------------------- */

/**
 * Engine and editor on the plugin page.
 */
function falcooh_admin_assets_extra() {
	wp_enqueue_style( 'falco-opening-hours' );
	wp_enqueue_script( 'falco-opening-hours' );
	wp_enqueue_style( 'falco-opening-hours-oh', FALCOOH_URL . 'assets/oh-admin.css', array( 'falco-opening-hours-admin' ), FALCOOH_VERSION );
	wp_enqueue_script( 'falco-opening-hours-editor', FALCOOH_URL . 'assets/oh-admin.js', array( 'falco-opening-hours' ), FALCOOH_VERSION, true );
	$days = array();
	for ( $d = 1; $d <= 7; $d++ ) {
		$days[ $d ] = wp_date( 'l', strtotime( 'monday this week +' . ( $d - 1 ) . ' days' ) );
	}
	wp_add_inline_script(
		'falco-opening-hours-editor',
		'window.falcoohAdmin = ' . wp_json_encode(
			array(
				'days'  => $days,
				'base'  => falcooh_config( array( 'week' => array(), 'special' => array() ) ),
				'texts' => array(
					'open'     => __( 'Open', 'falco-opening-hours' ),
					'closed'   => __( 'Closed', 'falco-opening-hours' ),
					'allDay'   => __( '24 hours', 'falco-opening-hours' ),
					'addSlot'  => __( '+ time slot', 'falco-opening-hours' ),
					'remove'   => __( 'Remove', 'falco-opening-hours' ),
					'copy'     => __( 'Copy Monday to all working days', 'falco-opening-hours' ),
					'from'     => __( 'From', 'falco-opening-hours' ),
					'to'       => __( 'To', 'falco-opening-hours' ),
					'note'     => __( 'Note shown to visitors (e.g. Summer holidays)', 'falco-opening-hours' ),
					'dayOff'   => __( 'Closed all day', 'falco-opening-hours' ),
					'addDay'   => __( '+ special day or period', 'falco-opening-hours' ),
					'noDays'   => __( 'No special days. Add holidays, closures or extra openings.', 'falco-opening-hours' ),
					'holidays' => __( 'Add national holidays of this year', 'falco-opening-hours' ),
				),
				'holidays' => falcooh_holidays(),
			)
		) . ';',
		'before'
	);
}

/**
 * Fixed national holidays of the site language (this year and next), as a quick start.
 *
 * @return array [ [date, name] ]
 */
function falcooh_holidays() {
	$y    = (int) wp_date( 'Y' );
	$lang = substr( determine_locale(), 0, 2 );
	$sets = array(
		'it' => array( '01-01' => 'Capodanno', '01-06' => 'Epifania', '04-25' => 'Festa della Liberazione', '05-01' => 'Festa del Lavoro', '06-02' => 'Festa della Repubblica', '08-15' => 'Ferragosto', '11-01' => 'Ognissanti', '12-08' => 'Immacolata', '12-25' => 'Natale', '12-26' => 'Santo Stefano' ),
		'fr' => array( '01-01' => 'Jour de l’an', '05-01' => 'Fête du Travail', '05-08' => 'Victoire 1945', '07-14' => 'Fête nationale', '08-15' => 'Assomption', '11-01' => 'Toussaint', '11-11' => 'Armistice', '12-25' => 'Noël' ),
		'es' => array( '01-01' => 'Año Nuevo', '01-06' => 'Reyes', '05-01' => 'Día del Trabajo', '08-15' => 'Asunción', '10-12' => 'Fiesta Nacional', '11-01' => 'Todos los Santos', '12-06' => 'Constitución', '12-08' => 'Inmaculada', '12-25' => 'Navidad' ),
		'de' => array( '01-01' => 'Neujahr', '05-01' => 'Tag der Arbeit', '10-03' => 'Tag der Deutschen Einheit', '12-25' => '1. Weihnachtstag', '12-26' => '2. Weihnachtstag' ),
		'en' => array( '01-01' => 'New Year', '12-25' => 'Christmas', '12-26' => 'Boxing Day' ),
	);
	$set  = isset( $sets[ $lang ] ) ? $sets[ $lang ] : $sets['en'];
	$out  = array();
	$today = wp_date( 'Y-m-d' );
	foreach ( array( $y, $y + 1 ) as $year ) {
		foreach ( $set as $md => $name ) {
			$date = $year . '-' . $md;
			if ( $date >= $today && count( $out ) < 14 ) {
				$out[] = array( $date, $name );
			}
		}
	}
	return $out;
}

/**
 * Extra messages.
 *
 * @return array
 */
function falcooh_extra_messages() {
	return array(
		'loc_saved'   => __( 'Hours saved. They are already on the site.', 'falco-opening-hours' ),
		'loc_deleted' => __( 'Location deleted.', 'falco-opening-hours' ),
		'page_made'   => __( 'Page created with your hours.', 'falco-opening-hours' ),
	);
}

/**
 * Plugin page.
 */
function falcooh_render_content() {
	$all = falcooh_locations();
	$id  = isset( $_GET['loc'] ) ? sanitize_key( wp_unslash( $_GET['loc'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the location.
	$loc = falcooh_location( $id );
	if ( ! $loc ) {
		echo '<div class="fk-card fk-empty"><span class="fk-ico" aria-hidden="true">🕘</span><h2>' . esc_html__( 'Your hours are not written yet', 'falco-opening-hours' ) . '</h2><p><a class="button button-primary button-hero" href="' . esc_url( falcooh_page_url( array( 'wizard' => 1 ) ) ) . '">' . esc_html__( 'Start the 1-minute guide', 'falco-opening-hours' ) . '</a></p></div>';
		falcooh_render_general();
		return;
	}
	if ( count( $all ) > 1 ) {
		echo '<nav class="fk-tabs">';
		foreach ( $all as $l ) {
			echo '<a href="' . esc_url( falcooh_page_url( array( 'loc' => $l['id'] ) ) ) . '"' . ( $l['id'] === $loc['id'] ? ' class="on" aria-current="page"' : '' ) . '>' . esc_html( $l['name'] ) . '</a>';
		}
		echo '</nav>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" id="foh-form"><input type="hidden" name="action" value="falcooh_save_loc"><input type="hidden" name="loc" value="' . esc_attr( $loc['id'] ) . '">';
	wp_nonce_field( 'falcooh_save_loc_' . $loc['id'] );
	echo '<textarea name="falcooh_json" id="foh-json" hidden>' . esc_textarea( wp_json_encode( $loc ) ) . '</textarea>';
	echo '<div class="foh"><div class="foh-left">';
	echo '<div class="fk-card"><h2>' . esc_html__( 'Week', 'falco-opening-hours' ) . '</h2><p class="fk-sub">' . esc_html__( 'Up to 4 time slots per day. If you close after midnight, write it as it is (e.g. 19:00 - 02:00).', 'falco-opening-hours' ) . '</p><div id="foh-week"></div></div>';
	echo '<div class="fk-card"><h2>' . esc_html__( 'Holidays and special days', 'falco-opening-hours' ) . '</h2><div id="foh-special"></div></div>';
	echo '<div class="fk-card"><h2>' . esc_html__( 'Your business (for Google)', 'falco-opening-hours' ) . '</h2>';
	echo '<p class="fk-field"><label for="foh-name">' . esc_html__( 'Name', 'falco-opening-hours' ) . '</label><input type="text" id="foh-name" data-foh="name" value="' . esc_attr( $loc['name'] ) . '"></p>';
	echo '<p class="fk-field"><label for="foh-type">' . esc_html__( 'Kind of business', 'falco-opening-hours' ) . '</label><select id="foh-type" data-foh="type">';
	foreach ( falcooh_business_types() as $k => $l ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $loc['type'], $k, false ) . '>' . esc_html( $l ) . '</option>';
	}
	echo '</select></p>';
	foreach (
		array(
			'phone'   => __( 'Phone', 'falco-opening-hours' ),
			'address' => __( 'Address', 'falco-opening-hours' ),
			'city'    => __( 'Town', 'falco-opening-hours' ),
			'zip'     => __( 'Postcode', 'falco-opening-hours' ),
			'country' => __( 'Country (2 letters, e.g. IT)', 'falco-opening-hours' ),
		) as $k => $label
	) {
		echo '<p class="fk-field"><label for="foh-' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label><input type="text" id="foh-' . esc_attr( $k ) . '" data-foh="' . esc_attr( $k ) . '" value="' . esc_attr( $loc[ $k ] ) . '"></p>';
	}
	echo '<p class="fk-field fk-check"><label><input type="checkbox" data-foh="bar" value="1"' . checked( ! empty( $loc['bar'] ), true, false ) . '> ' . esc_html__( 'On closed special days, show a bar at the top of every page', 'falco-opening-hours' ) . '</label></p></div>';
	echo '</div><div class="foh-right"><div class="foh-sticky"><div class="fk-card"><h2>' . esc_html__( 'Live preview', 'falco-opening-hours' ) . '</h2><div id="foh-prev-table"></div><hr><div id="foh-prev-line"></div><hr><div id="foh-prev-status"></div></div>';
	echo '<p class="fk-row"><button class="button button-primary button-hero">' . esc_html__( 'Save', 'falco-opening-hours' ) . '</button></p>';
	echo '<div class="fk-card"><h2>' . esc_html__( 'Put them on the site', 'falco-opening-hours' ) . '</h2><p>' . esc_html__( 'Add the "Opening hours" block (also in the footer widgets), or paste:', 'falco-opening-hours' ) . '</p><p><code class="fk-code">[falco_hours location="' . esc_html( $loc['id'] ) . '"]</code></p><p><code class="fk-code">[falco_hours location="' . esc_html( $loc['id'] ) . '" style="status"]</code></p><p class="fk-sub">' . esc_html__( 'The second shows only "Open now", perfect in the header.', 'falco-opening-hours' ) . '</p></div>';
	echo '</div></div></div></form>';
	echo '<div class="fk-row">';
	echo falcooh_post_button( 'falcooh_make_page', $loc['id'], __( 'Create a page with these hours', 'falco-opening-hours' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
	echo falcooh_post_button( 'falcooh_new_loc', $loc['id'], __( 'Add another location', 'falco-opening-hours' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
	if ( count( $all ) > 1 ) {
		echo falcooh_post_button( 'falcooh_delete_loc', $loc['id'], __( 'Delete this location', 'falco-opening-hours' ), 'button-link-delete' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
	}
	echo '</div>';
	falcooh_render_general();
}

/**
 * General settings card + export.
 */
function falcooh_render_general() {
	$s = falcooh_settings();
	echo '<div class="fk-grid"><div class="fk-card"><h2>' . esc_html__( 'Settings', 'falco-opening-hours' ) . '</h2>';
	falcooh_form_start();
	falcooh_select(
		'style',
		__( 'Standard style', 'falco-opening-hours' ),
		$s['style'],
		array(
			'table'  => __( 'Table of the week', 'falco-opening-hours' ),
			'line'   => __( 'One line: today', 'falco-opening-hours' ),
			'status' => __( 'Only "Open now"', 'falco-opening-hours' ),
		)
	);
	falcooh_field( 'color', __( 'Color', 'falco-opening-hours' ), $s['color'], 'color' );
	falcooh_checkbox( 'schema', __( 'Tell Google the opening hours (structured data)', 'falco-opening-hours' ), ! empty( $s['schema'] ), __( 'Added on the home page and on the pages that show the hours.', 'falco-opening-hours' ) );
	falcooh_form_end();
	echo '</div>';
	falcooh_render_transfer();
	echo '</div>';
}

/**
 * One-button POST form.
 *
 * @param string $action Action.
 * @param string $id     Location.
 * @param string $label  Label.
 * @param string $class  Class.
 * @return string
 */
function falcooh_post_button( $action, $id, $label, $class = 'button' ) {
	return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( $action ) . '"><input type="hidden" name="loc" value="' . esc_attr( $id ) . '">' . wp_nonce_field( $action . '_' . $id, '_wpnonce', true, false ) . '<button class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button></form>';
}

/**
 * Rights + nonce.
 *
 * @param string $action Action.
 * @return string Location id.
 */
function falcooh_check( $action ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'falco-opening-hours' ), 403 );
	}
	$id = isset( $_POST['loc'] ) ? sanitize_key( wp_unslash( $_POST['loc'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified on the next line.
	check_admin_referer( $action . '_' . $id );
	return $id;
}

/**
 * Save a location.
 */
function falcooh_handle_save_loc() {
	$id  = falcooh_check( 'falcooh_save_loc' );
	$all = falcooh_locations();
	$raw = isset( $_POST['falcooh_json'] ) ? json_decode( wp_unslash( $_POST['falcooh_json'] ), true ) : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing -- JSON sanitized in falcooh_sanitize(); nonce verified in falcooh_check().
	if ( isset( $all[ $id ] ) && is_array( $raw ) ) {
		$all[ $id ] = falcooh_sanitize( $raw, $id );
		update_option( 'falcooh_locations', $all, false );
	}
	wp_safe_redirect(
		falcooh_page_url(
			array(
				'loc'         => $id,
				'falcooh_msg' => 'loc_saved',
			)
		)
	);
	exit;
}
add_action( 'admin_post_falcooh_save_loc', 'falcooh_handle_save_loc' );

/**
 * Add a location.
 */
function falcooh_handle_new_loc() {
	falcooh_check( 'falcooh_new_loc' );
	$loc = falcooh_create( 'shop', array( 'name' => __( 'New location', 'falco-opening-hours' ) ) );
	wp_safe_redirect( falcooh_page_url( array( 'loc' => $loc['id'] ) ) );
	exit;
}
add_action( 'admin_post_falcooh_new_loc', 'falcooh_handle_new_loc' );

/**
 * Delete a location.
 */
function falcooh_handle_delete_loc() {
	$id  = falcooh_check( 'falcooh_delete_loc' );
	$all = falcooh_locations();
	unset( $all[ $id ] );
	update_option( 'falcooh_locations', $all, false );
	wp_safe_redirect( falcooh_page_url( array( 'falcooh_msg' => 'loc_deleted' ) ) );
	exit;
}
add_action( 'admin_post_falcooh_delete_loc', 'falcooh_handle_delete_loc' );

/**
 * Create a page with the hours.
 *
 * @param array $loc Location.
 * @return int
 */
function falcooh_make_page( $loc ) {
	return (int) wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => __( 'Opening hours', 'falco-opening-hours' ),
			'post_content' => '<!-- wp:falco-opening-hours/hours {"location":"' . esc_attr( $loc['id'] ) . '"} /-->',
		)
	);
}

/**
 * "Create a page with these hours".
 */
function falcooh_handle_make_page() {
	$id  = falcooh_check( 'falcooh_make_page' );
	$loc = falcooh_location( $id );
	$pid = $loc ? falcooh_make_page( $loc ) : 0;
	wp_safe_redirect( $pid ? get_permalink( $pid ) : falcooh_page_url() );
	exit;
}
add_action( 'admin_post_falcooh_make_page', 'falcooh_handle_make_page' );

/**
 * Guide: pattern, business, done.
 */
function falcooh_render_wizard() {
	$step  = isset( $_GET['step'] ) ? absint( wp_unslash( $_GET['step'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the step.
	$pat   = isset( $_GET['pattern'] ) ? sanitize_key( wp_unslash( $_GET['pattern'] ) ) : 'shop'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the step.
	$made  = isset( $_GET['made'] ) ? absint( wp_unslash( $_GET['made'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only shows the result.
	$names = array(
		1 => __( 'Your hours', 'falco-opening-hours' ),
		2 => __( 'Your business', 'falco-opening-hours' ),
		3 => __( 'Done', 'falco-opening-hours' ),
	);
	echo '<ol class="fk-steps">';
	foreach ( $names as $n => $label ) {
		echo '<li class="' . ( $n === $step ? 'on' : '' ) . '"><b>' . esc_html( (string) $n ) . '</b> ' . esc_html( $label ) . '</li>';
	}
	echo '</ol>';
	if ( 1 === $step ) {
		echo '<h2>' . esc_html__( 'Which hours look most like yours?', 'falco-opening-hours' ) . '</h2><form method="get"><input type="hidden" name="page" value="falco-opening-hours"><input type="hidden" name="wizard" value="1"><input type="hidden" name="step" value="2"><div class="fk-choices">';
		$first = true;
		foreach ( falcooh_patterns() as $k => $p ) {
			echo '<label class="fk-choice"><input type="radio" name="pattern" value="' . esc_attr( $k ) . '"' . checked( $first, true, false ) . '><span class="fk-ico" aria-hidden="true">' . esc_html( $p[0] ) . '</span><b>' . esc_html( $p[1] ) . '</b><small>' . esc_html( $p[2] ) . '</small></label>';
			$first = false;
		}
		echo '</div><p class="fk-sub">' . esc_html__( 'You will change every day and time in the next screen.', 'falco-opening-hours' ) . '</p><button class="button button-primary button-hero">' . esc_html__( 'Next', 'falco-opening-hours' ) . ' &rarr;</button></form>';
	} elseif ( 2 === $step ) {
		echo '<h2>' . esc_html__( 'Your business', 'falco-opening-hours' ) . '</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="falcooh_wizard"><input type="hidden" name="pattern" value="' . esc_attr( $pat ) . '">';
		wp_nonce_field( 'falcooh_wizard' );
		echo '<p class="fk-field"><label for="fohw-name">' . esc_html__( 'Name', 'falco-opening-hours' ) . '</label><input class="fk-big" type="text" id="fohw-name" name="name" value="' . esc_attr( get_bloginfo( 'name' ) ) . '"></p>';
		echo '<p class="fk-field"><label for="fohw-phone">' . esc_html__( 'Phone', 'falco-opening-hours' ) . '</label><input class="fk-big" type="tel" id="fohw-phone" name="phone" autocomplete="tel"></p>';
		echo '<p class="fk-field"><label for="fohw-type">' . esc_html__( 'Kind of business', 'falco-opening-hours' ) . '</label><select id="fohw-type" name="type">';
		foreach ( falcooh_business_types() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( 'restaurant' === $pat ? 'Restaurant' : 'LocalBusiness', $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></p><p class="fk-field fk-check"><label><input type="checkbox" name="make_page" value="1" checked> ' . esc_html__( 'Create a page "Opening hours" for me', 'falco-opening-hours' ) . '</label></p>';
		echo '<button class="button button-primary button-hero">' . esc_html__( 'Put my hours on the site', 'falco-opening-hours' ) . ' &rarr;</button></form>';
	} else {
		$loc = falcooh_location();
		echo '<div class="fk-done"><span class="fk-ico" aria-hidden="true">🎉</span><h2>' . esc_html__( 'Your hours are on the site!', 'falco-opening-hours' ) . '</h2>';
		if ( $loc ) {
			echo '<div class="foh-done-prev" data-falco-hours="' . esc_attr( wp_json_encode( falcooh_config( $loc, 'status' ) ) ) . '"></div>';
		}
		echo '<p class="fk-big">' . esc_html__( 'Visitors see if you are open right now. Google reads your hours too.', 'falco-opening-hours' ) . '</p><p class="fk-row" style="justify-content:center">';
		if ( $made && get_permalink( $made ) ) {
			echo '<a class="button button-primary button-hero" href="' . esc_url( get_permalink( $made ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'See it on the site', 'falco-opening-hours' ) . ' ↗</a>';
		}
		echo '<a class="button button-hero" href="' . esc_url( falcooh_page_url() ) . '">' . esc_html__( 'Change days, times and holidays', 'falco-opening-hours' ) . '</a></p></div>';
	}
}

/**
 * Guide: create the location (and the page).
 */
function falcooh_handle_wizard() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'falco-opening-hours' ), 403 );
	}
	check_admin_referer( 'falcooh_wizard' );
	$loc  = falcooh_create(
		isset( $_POST['pattern'] ) ? sanitize_key( wp_unslash( $_POST['pattern'] ) ) : 'shop',
		array(
			'name'  => isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '',
			'phone' => isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '',
			'type'  => isset( $_POST['type'] ) ? sanitize_text_field( wp_unslash( $_POST['type'] ) ) : '',
		)
	);
	$page = ! empty( $_POST['make_page'] ) ? falcooh_make_page( $loc ) : 0;
	wp_safe_redirect(
		falcooh_page_url(
			array(
				'wizard' => 1,
				'step'   => 3,
				'made'   => $page,
			)
		)
	);
	exit;
}
add_action( 'admin_post_falcooh_wizard', 'falcooh_handle_wizard' );

/**
 * Export also the locations.
 *
 * @return array
 */
function falcooh_transfer_extra() {
	return array( 'falcooh_locations' );
}

/**
 * Import the locations.
 *
 * @param string $key   Option.
 * @param mixed  $value Value.
 * @return array|null
 */
function falcooh_import_option( $key, $value ) {
	if ( 'falcooh_locations' !== $key || ! is_array( $value ) ) {
		return null;
	}
	$out = array();
	foreach ( array_slice( $value, 0, 30, true ) as $id => $l ) {
		$id = sanitize_key( (string) $id );
		if ( '' !== $id && is_array( $l ) ) {
			$out[ $id ] = falcooh_sanitize( $l, $id );
		}
	}
	return $out;
}

/**
 * Suggested privacy text.
 *
 * @return string
 */
function falcooh_privacy_text() {
	return '<p>' . esc_html__( 'The opening hours are shown by a small script of this site. It does not collect personal data and does not send data to other services. If a closure bar is closed, this is remembered in the browser tab until it is closed.', 'falco-opening-hours' ) . '</p>';
}
