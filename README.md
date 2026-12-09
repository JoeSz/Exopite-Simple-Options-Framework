# Exopite-Simple-Options-Framework

Lightweight, easy to use Option Framework for WordPress Plugins and Themes and a Metabox Framework for post type meta boxes.

## Fast, easy and lightweight option/metabox form generator.

- Author: Joe Szalai and raoabid
- Version: 20261209
- Documentation: https://joesz.github.io/Exopite-Simple-Options-Framework/ (with screenshots of every field type; sources in `docs/`)
- Plugin URL: https://www.joeszalai.org/wordpress-plugins/exopite-simple-options-framework/
- GitHub URL: https://github.com/JoeSz/Exopite-Simple-Options-Framework
- Author URL: https://www.joeszalai.org
- License: GNU General Public License v3 or later
- License URI: http://www.gnu.org/licenses/gpl-3.0.html

### DESCRIPTION

WHY?
I need something fast, easy and lightweight to generate option page and/or metabox for my plugins, themes and/or post types.

I also love to create/code to have fun and learn every day something new.

This framework not designed to work on mobiles. It is however working except sorting (https://caniuse.com/#feat=dragndrop) and chosen dropdown (only design, the dropdown still working).
I do not think that plugin or theme will be managed on mobile devices, tons of settings create a very loooong page in mobile, which - in my opinion -
already make unuseable in mobile devices.

For my theme I used to use CodeStar Framework, so I created similarly. Unfortunately CodeStar Framework based on static class, can not initialize multiple times and this is required for plugins. <br>
(Ps. the new CodeStar (2.x) can be used multiple times, but only Options Frameworks are free.)

### FEATURES

- Easy field generator for plugin options for metabox for any post type.
- All field support callback on default value, content callback for content and notice field.
- Dependency handling, also for section tabs (only in tabbed=true).
- No ads, and never will.
- Files are loaded only when required.
- Minimum footprint.
- Multilang support for WPML, Polylang, WP Multilang and qTranslate-X.
- Availability to save post meta as simple (each setting has it's own custom field) instead of an array.

### Fields:
- accordion
- ACE editor
- attached (Attached files/images/etc..., multiselect, AJAX delete. Metabox only.)
- backup
- button
- button_bar
- card
- checkbox
- color  (rgb/rgba/html5)
- color_wp (rgb/rgba, WordPress Iris Color Picker, not working with clone)
- content
- date   (datepicker/html5)
- editor (Trumbowyg or WYSIWYG WordPress Editor)
- fieldset
- gallery
- group  (Dynamically add groups. Repeatable, nestable and sortable (on/off).)
- hidden
- image
- image_select
- meta
- notice
- number
- password
- radio
- range
- select (single/multiselect + posttype)
- switcher
- tab (nestable)
- tap_list
- text
- textarea
- typography
- upload (multiple, on post type -post, page, custom- you can attach uploaded to post)
- video (mp4/oembed, eg.: youtube,
  embed handled by WordPress embed,
  for complete list, see: https://codex.wordpress.org/Embeds)

#### Lightweight

No ads, Files are loaded only when required. Minimum footprint.

#### Integration

Easy to integrate with any plugin, post type or WordPress theme.

#### Open Source

Exopite Simple Options is free and available on Github. Feel free to submit patches or add more features.

### IMPORTANT
* As 2018-09-11 we have a new hooks name to meet WordPress standards.
* After multilanguage compatibility the <b>options array did changed.</b><br>
from `unique[field-id]` to `unique[current_lang][field-id]` where:<br>
if multilang plugin installed, then the selected language, otherwise WordPress installed language.<br>
You can disable this with `'multilang' => false` option.

> ### NOTE
>
> The full documentation (every configuration key, every field type with a screenshot, hooks, security) is at
> https://joesz.github.io/Exopite-Simple-Options-Framework/
>
> The Framework based on some CodeStar Framework, MetaBox.io code and design. The fields configs design also based on CodeStar Framework.

#### Why did we add options to save meta as "simple"
Simple options is stored as individual meta key, value pair, otherwise it is stored in an array.

I implemented this option because it is possible to search in serialized (array) post meta:
- https://wordpress.stackexchange.com/questions/16709/meta-query-with-meta-values-as-serialize-arrays
- https://stackoverflow.com/questions/15056407/wordpress-search-serialized-meta-data-with-custom-query
- https://www.simonbattersby.com/blog/2013/03/querying-wordpress-serialized-custom-post-data/

but there is no way to sort them with wp_query or SQL.

https://wordpress.stackexchange.com/questions/87265/order-by-meta-value-serialized-array/87268#87268<br>
> "Not in any reliable way. You can certainly ORDER BY that value but the sorting will use the whole serialized string,
> which will give * you technically accurate results but not the results you want. You can't extract part of the string
> for sorting within the query itself. Even if you wrote raw SQL, which would give you access to database functions like
> SUBSTRING, I can't think of a dependable way to do it. You'd need a MySQL function that would unserialize the value--
> you'd have to write it yourself.<br>
> Basically, if you need to sort on a meta_value you can't store it serialized. Sorry."

It is possible to get all required posts and store them in an array and then sort them as an array, but what if you want
multiple keys/value pair to be sorted?

UPDATE<br>
it is maybe possible:<br>
http://www.russellengland.com/2012/07/how-to-unserialize-data-using-mysql.html<br>
but it is waaay more complicated and less documented as meta query sort and search.
It should be not an excuse to use it, but it is not as reliable as it should be.

https://wpquestions.com/Order_by_meta_key_where_value_is_serialized/7908<br>
> "...meta info serialized is not a good idea. But you really are going to lose the ability to query your
> data in any efficient manner when serializing entries into the WP database.
>
> The overall performance saving and gain you think you are achieving by serialization is not going to be noticeable to
> any major extent. You might obtain a slightly smaller database size but the cost of SQL transactions is going to be
> heavy if you ever query those fields and try to compare them in any useful, meaningful manner.
>
> Instead, save serialization for data that you do not intend to query in that nature, but instead would only access in
> a passive fashion by the direct WP API call get_post_meta() - from that function you can unpack a serialized entry
> to access its array properties too."

### REQUIREMENTS

Server

* WordPress 5.0+
* PHP 8.2+ (Required)
* jQuery 1.9.1+

Browsers

* Modern Browsers
* Firefox, Chrome, Safari, Opera
* Tested on Firefox, Chrome, Edge
* IE is not supported anymore
* jQuery Chosen and HTML5Sortable not working on mobile devices.
https://caniuse.com/#feat=dragndrop

### INSTALLATION

The framework is a WordPress plugin. Install it once per site, every plugin and theme on the site uses it.

* Copy the `exopite-simple-options` folder to `wp-content/plugins/` (or zip it and upload it in WordPress).
* Activate "Exopite Simple Options Framework" in the plugin list.
* Your plugins and themes do not contain any copy of the framework, they only call it.

Only the `exopite-simple-options` folder goes to the live site. Everything else in this repository (`exopite-simple-options-example`, `tools`, `package.json`, `node_modules`) is for development.

#### Use it in your plugin or theme

Create the options page or metabox on the `init` hook (not directly in the main plugin file). All plugins are loaded before `init`, so the framework class exists no matter in which order WordPress loads the plugins. Themes are loaded after the plugins, so this works in `functions.php` too. The framework only runs in the admin area.

```php
add_action( 'init', 'prefix_register_options' );

function prefix_register_options() {

	if ( ! is_admin() ) {
		return;
	}

	// The framework plugin is not active.
	if ( ! class_exists( 'Exopite_Simple_Options_Framework' ) ) {
		add_action( 'admin_notices', 'prefix_framework_missing_notice' );
		return;
	}

	$config = array(
		'type'       => 'menu',               // "menu" or "metabox".
		'id'         => 'prefix_options',     // Option name in wp_options.
		'parent'     => 'options-general.php',
		'submenu'    => true,
		'title'      => 'My Plugin',
		'capability' => 'manage_options',
	);

	$fields = array(
		array(
			'name'   => 'general',
			'title'  => 'General',
			'fields' => array(
				array(
					'id'    => 'my_text',
					'type'  => 'text',
					'title' => 'My text',
				),
			),
		),
	);

	new Exopite_Simple_Options_Framework( $config, $fields );
}

function prefix_framework_missing_notice() {
	echo '<div class="notice notice-error"><p>' . esc_html__( 'Please install and activate the Exopite Simple Options Framework plugin.', 'prefix' ) . '</p></div>';
}
```

Read the values (front end and admin):

```php
$options = get_exopite_sof_option( 'prefix_options' );          // Menu options (multilang aware).
$options = get_option( 'prefix_options' );                      // Menu options, plain array.
$meta    = get_post_meta( $post_id, 'metabox_id', true );       // Metabox, saved as one array.
$value   = get_post_meta( $post_id, 'field_id', true );         // Metabox with 'options' => 'simple'.
```

On the front end check `function_exists( 'get_exopite_sof_option' )` if the framework plugin may be inactive.

Until the options page is saved the first time, the option does not exist and `get_option()` / `get_exopite_sof_option()` return `false` (the `'default'` values of the fields are only used in the admin form). Pass an array as default and merge your defaults, so `$options['field_id']` never reads an offset of `false`:

```php
$defaults = array(
	'unique_id_1' => 'yes',
	'unique_id_2' => 'no',
);
$options = wp_parse_args( (array) get_exopite_sof_option( 'prefix_options', array() ), $defaults );
```

To have the defaults in the database right away, save them on plugin activation (`register_activation_hook`): `add_option( 'prefix_options', $defaults );` (`add_option()` does nothing if the option already exists).

For dependent code:

* `Exopite_Simple_Options_Framework::VERSION` is the framework version.
* The action `exopite_sof_loaded` fires on `plugins_loaded` (priority 1).

#### Example plugin with all fields

The `exopite-simple-options-example` folder is a small plugin that uses the framework: one options page with every field type and option, plus a metabox and a "simple" metabox for posts and pages. Copy it to `wp-content/plugins/`, activate it next to the framework plugin, and open "SOF Example" in the admin menu. It is built on the WordPress Plugin Boilerplate: the framework is called on `init` (see `define_admin_hooks()` in `includes/class-exopite-simple-options-example.php`), all fields are in `admin/class-exopite-simple-options-example-admin.php`. Use its code as a template.

#### Old plugins with a bundled copy

Older plugins may still contain their own copy of the framework (`require_once .../exopite-simple-options-framework-class.php`). They keep working. If such a copy is loaded before the framework plugin, that copy is used for every plugin on the site and administrators see a notice with its path and version. Remove the bundled copy from those plugins and switch them to the pattern above.

#### More examples

The [WordPress Plugin Boilerplate Tutorial](https://github.com/JoeSz/WordPress-Plugin-Boilerplate-Tutorial) plugin uses the framework plugin too: download, install and activate it, then you will see many options and how to use them (`plugin-name/admin/class-plugin-name-admin.php`, and the files in `plugin-name/tutorials/`).

##### Create a menu and a metabox
```php
// In your plugin or theme, hooked to 'init' (see above).

/**
 * An options page below Plugins.
 * The framework also adds "Settings" to your plugin in the plugin list.
 */
$config_submenu = array(
    'type'            => 'menu',                // Required: "menu" or "metabox".
    'id'              => 'my_plugin_options',   // Required: option name, get_option( id ).
    'submenu'         => true,                  // true: sub menu of 'parent'.
    'parent'          => 'plugins.php',         // Parent menu of the sub menu page.
    'title'           => 'Demo Admin Page',     // Title of the page; in a sub menu also the menu text.
    'option_title'    => 'Demo Admin Page',     // Heading of the form, overrides 'title'.
    'menu_title'      => 'Demo Admin Page',     // Menu text of a top level page ('submenu' => false).
    'capability'      => 'manage_options',      // The capability needed to view and save the page.
    'plugin_basename' => plugin_basename( __FILE__ ), // Your main plugin file: adds the "Settings" link.
    // 'tabbed'       => false,                 // Tabs or not, default true. With only one section there are no tabs.
    // 'multilang'    => false,                 // Values per language or not, default true.
);

/*
 * A metabox for posts and pages.
 */
$config_metabox = array(
    'type'       => 'metabox',                  // Required.
    'id'         => 'my_plugin_meta',           // Required: post meta key.
    'post_types' => array( 'post', 'page' ),    // Post types to display the metabox.
    'context'    => 'advanced',                 // normal, advanced or side.
    'priority'   => 'default',
    'title'      => 'Demo Metabox',
    'capability' => 'edit_posts',               // The capability needed to save the values.
    // 'tabbed'  => false,                      // Tabs or not, default true.
    // 'options' => 'simple',                   // Save every field as its own post meta key instead of an array.
    // 'multilang' => true,                     // Only for qTranslate-X and WP Multilang (WPML and Polylang: leave it off).
);

$fields[] = array(
    'name'   => 'first',
    'title'  => 'Section First',
    'fields' => array(

        // fields...

        array(
            'id'      => 'unique_id_1',
            'type'    => 'switcher',
            'title'   => 'Field title',
            'default' => 'yes',
        ),

    ),
);

$fields[] = array(
    'name'   => 'second',
    'title'  => 'Section Second',
    'fields' => array(

        // fields...

        array(
            'id'      => 'unique_id_2',
            'type'    => 'switcher',
            'title'   => 'Field title',
            'default' => 'yes',
        ),

    ),
);

$options_panel = new Exopite_Simple_Options_Framework( $config_submenu, $fields );
$metabox_panel = new Exopite_Simple_Options_Framework( $config_metabox, $fields );
```

##### Get options:
* for "menu" use:
Eg.:
```php
$my_options = get_option( 'my_plugin_options', array() );
if ( ! empty( $my_options[ $current_lang ]['unique_id_1'] ) ) {      // With 'multilang' => true (default).
    // code...
}
```
OR
```php
// Detect language automatically.
$my_options = get_exopite_sof_option( 'my_plugin_options', array() ); // array() instead of false before the first save.
if ( ! empty( $my_options['unique_id_1'] ) ) {
    // code...
}
```
You can check if you get the right options with:
```php
var_export( $my_options );
```

* for "meta" use:
```php
$my_meta_options = get_post_meta( get_the_ID(), 'my_plugin_meta', true ); // array
// -- OR as simple --
$my_meta_options = get_post_meta( get_the_ID(), 'unique_id_1', true );    // as single, type mixed
```

![Options page with tabs](docs/img/options-page.png)
![Metabox with tabs](docs/img/metabox-exopite_sof_example_meta.png)

### SANITIZE / VALIDATE A FIELD

Every field can have its own `'sanitize'` callback (function name or callable). It gets the posted value and returns the value to save; it replaces the built-in sanitizing of the field type:

```php
array(
	'id'       => 'order_number',
	'type'     => 'text',
	'title'    => 'Order number',
	'sanitize' => function ( $value ) {
		$value = sanitize_text_field( $value );
		// Only "AB-1234" style values, otherwise save an empty value.
		return preg_match( '/^[A-Z]{2}-\d{4}$/', $value ) ? $value : '';
	},
),
```

For rules over several fields use the filter `exopite_sof_sanitize_value` (one field) or `exopite_sof_save_options` (all values of the form before they are saved). The framework shows no error message for an invalid value: return an empty or a fallback value instead.

### HOOKS

All hooks with their arguments and examples: see the documentation, chapter [Hooks](https://joesz.github.io/Exopite-Simple-Options-Framework/hooks.html). `{id}` is the id of the form, `{type}` is `menu` or `metabox`.

#### Filters
* exopite_sof_config_{id} (config)
* exopite_sof_options_{id} (fields)
* exopite_sof_filter_config_default_menu_array (defaults)
* exopite_sof_filter_config_default_metabox_array (defaults)
* exopite_sof_menu_get_options (options, unique)
* exopite-simple-options-framework-meta-get-options (meta_options, unique, post_id)
* exopite_sof_field_value (value, unique, options, field)
* exopite_sof_add_field (output, field, config)
* exopite_sof_sanitize_value (clean_value, dirty_value, field, config)
* exopite_sof_save_options (values, unique, post_id)
* exopite_sof_save_menu_options (values, unique)
* exopite_sof_save_meta_options (values, unique, post_id)
* exopite_sof_import_options (values, unique)
* exopite_sof_url (url, path) URL of the framework assets, e.g. if the framework is loaded from outside ABSPATH
* get_exopite_sof_option (options, option_slug, default)
* exopite_sof_title_language_notice (language)
* exopite_sof_websafe_fonts (fonts), exopite_sof_websafe_fonts_variants (variants)
* exopite_sof_active_multilang_plugins (plugins), exopite_sof_special_multilang_plugins (plugins), exopite_sof_language_defaults (languages)

#### Actions
* exopite_sof_loaded (file)
* exopite_sof_do_save_options (values, unique, post_id)
* exopite_sof_do_save_menu_options (values, unique)
* exopite_sof_do_save_meta_options (values, unique, post_id)
* exopite_sof_before_generate_field (field, config)
* exopite_sof_before_add_field (field, config)
* exopite_sof_after_generate_field (field, config)
* exopite_sof_after_add_field (field, config)
* exopite_simple_options_framework_form_{type}_before
* exopite_sof_form_{type}_after
* exopite_sof_display_page_header (config)
* exopite_sof_display_page_footer (config)
* exopite_sof_typography_family (family, field)

### BUILD (development only)

The minified assets are generated from `exopite-simple-options/assets/dev`. Edit the sources there, never the `.min.js` files or `assets/styles.css`.

```
npm install
npm run build
```

The script is `tools/build.js` (terser for JS, clean-css for CSS). Vendored libraries and `loader-minicolors.js` are not rebuilt.

### TODOS/KNOWN ISSUES

* An options page is saved through WordPress' `options.php`, which requires `manage_options`. For a page with a lower `capability` add the filter `option_page_capability_{id}` and return that capability (see the documentation, chapter "Options page").
* A metabox is shown to every user who can edit the post; its `capability` only limits saving.
* `color_wp` (WordPress color picker) does not work inside a repeater group; use `color` there.
* The required configuration keys are not checked; only `type` and `id` are needed, every other key has a default.

### CHANGELOG
See [Changelog](changelog.md)

### LICENSE DETAILS

The GPL license of Exopite Simple Options Framework grants you the right to use, study, share (copy), modify and (re)distribute the software, as long as these license terms are retained.

### DISCLAIMER

NO WARRANTY OF ANY KIND! USE THIS SOFTWARES AND INFORMATIONS AT YOUR OWN RISK!
[READ DISCLAIMER!](https://www.joeszalai.org/disclaimer/)
License: GNU General Public License v3

[![forthebadge](http://forthebadge.com/images/badges/built-by-developers.svg)](http://forthebadge.com) [![forthebadge](http://forthebadge.com/images/badges/for-you.svg)](http://forthebadge.com)

SUPPORT/UPDATES/CONTRIBUTIONS
-----------------------------

If you use my program(s), I would **greatly appreciate it if you kindly give me some suggestions/feedback**. If you solve some issue or fix some bugs or add a new feature, please share with me or make a pull request. (But I don't have to agree with you or necessarily follow your advice.)<br/>
**Before open an issue** please read the readme (if any :) ), use google and your brain to try to solve the issue by yourself. After all, Github is for developers.<br/>
My **updates will be irregular**, because if the current stage of the program fulfills all of my needs or I do not encounter any bugs, then I have nothing to do.<br/>
**I provide no support.** I wrote these programs for myself. For fun. For free. In my free time. It does not have to work for everyone. However, that does not mean that I do not want to help.<br/>
I've always tested my codes very hard, but it's impossible to test all possible scenarios. Most of the problem could be solved by a simple google search in a matter of minutes. I do the same thing if I download and use a plugin and I run into some errors/bugs.
