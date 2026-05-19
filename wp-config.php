<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'proekt' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', '' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

define( 'WP_HOME', 'http://localhost:3000/proekt1/wordpress' );
define( 'WP_SITEURL', 'http://localhost:3000/proekt1/wordpress' );
/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',         'cltX``a`Rq4SXnGmTwF(HuA0]aIFM7iNMr|E+NNJ7oV~*qzewtsfUuW4XAn;v{N;' );
define( 'SECURE_AUTH_KEY',  '{IlJzQ=n.rB_kOGbdw=+]6Mlk0;7/tJW?;?}rx] %P]F;*65G_/<[sU%JuR2CHSU' );
define( 'LOGGED_IN_KEY',    '2keONj(EYI}ADFGO@k_QzBbl-<AB)1#BHfk<?i9PiEJh}:tM7%&d_=X,R%T3c fx' );
define( 'NONCE_KEY',        '7{M=<Q;^yh%;FVZgl,H0MLxpQ#y1#/L* ]wd`gykt?N=;DjSO >]J(8?*9vB.4Hd' );
define( 'AUTH_SALT',        '|Y5]d7~dRMhI7?F<7MYEMW.7ir?K{zlA].X[KrGFS=*<8nuSBZyJfeB~}h4EYt}e' );
define( 'SECURE_AUTH_SALT', '7Q=lrq>hX?kh)h0}fC3 ^oSW/%O{RUTpcS>2NDb^$u?{JP ]KHQi6#iAC pdSb1;' );
define( 'LOGGED_IN_SALT',   'v^,Oevf556{JYoWE,#ih*ar]YH<_vfU_=U@|+;@}C=<5j;QB>otC[n2,933QjygF' );
define( 'NONCE_SALT',       '><F0;L^;^uFhEl?NW@Ey*@axe _Y(,:R1D%lKZ0~ML!pg9;dEnx?XTF1%hRNT1=V' );

/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 *
 * At the installation time, database tables are created with the specified prefix.
 * Changing this value after WordPress is installed will make your site think
 * it has not been installed.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'wp_';

/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
/* Add any custom values between this line and the "stop editing" line. */
define('FS_METHOD', 'direct');

define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', true);

define('SCRIPT_DEBUG', true);
define('GRAPHQL_DEBUG', true);

@ini_set('display_errors', 1);
@ini_set('log_errors', 1);

/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
    define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
