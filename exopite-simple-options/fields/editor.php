<?php if ( ! defined( 'ABSPATH' ) ) {
	die;
} // Cannot access pages directly.
/**
 *
 * Field: Editor
 */
if ( ! class_exists( 'Exopite_Simple_Options_Framework_Field_editor' ) ) {

	/**
	 * Class Exopite_Simple_Options_Framework_Field_editor.
	 */
	class Exopite_Simple_Options_Framework_Field_editor extends Exopite_Simple_Options_Framework_Fields {

		/**
		 * Constructor.
		 */
		public function __construct( $field, $value = '', $unique = '', $config = array() ) {
			parent::__construct( $field, $value, $unique, $config );
		}

		/**
		 * Render the field output.
		 */
		public function output() {

			$classes = ( isset( $this->field['class'] ) ) ? explode( ' ', $this->field['class'] ) : array();
			$editor  = ( isset( $this->field['editor'] ) ) ? $this->field['editor'] : 'tinymce';

			echo $this->element_before();

			if ( 'tinymce' == $editor && isset( $this->field['sub'] ) && $this->field['sub'] ) {

				$classes[] = 'tinymce-js';
				$classes   = implode( ' ', $classes );

				// Group editors: derive the id from the field name, so the same field id in two
				// groups gives two different ids. The group JS appends an index to this base.
				$editor_id = trim( preg_replace( '/[^A-Za-z0-9_-]+/', '-', html_entity_decode( $this->element_name(), ENT_QUOTES ) ), '-' );
				if ( '' === $editor_id ) {
					$editor_id = $this->field['id'];
				}

				echo '<textarea id="' . esc_attr( $editor_id ) . '" name="' . $this->element_name() . '" class="' . esc_attr( $classes ) . '"' . $this->element_attributes() . '>' . esc_textarea( (string) $this->element_value() ) . '</textarea>';

			} elseif ( 'trumbowyg' == $editor ) {

				$classes[] = 'trumbowyg-js';
				$classes   = implode( ' ', $classes );

				echo '<textarea id="' . esc_attr( $this->field['id'] ) . '" name="' . $this->element_name() . '" data-icon-path="' . esc_url( plugin_dir_url( __DIR__ ) . 'assets/editors/trumbowyg/icons.svg' ) . '" class="' . esc_attr( $classes ) . '"' . $this->element_attributes() . '>' . esc_textarea( (string) $this->element_value() ) . '</textarea>';

			} else {

				$args = array(
					'textarea_rows' => 15,
					'editor_class'  => implode( ' ', $classes ),
					'textarea_name' => $this->element_name(),
					'teeny'         => false,
					// output the minimal editor config used in Press This.
					'dfw'           => false,
					// replace the default fullscreen with DFW (supported on the front-end in WordPress 3.4).
					'tinymce'       => true,
					// load TinyMCE, can be used to pass settings directly to TinyMCE using an array().
					'quicktags'     => true,
					// load Quicktags, can be used to pass settings directly to Quicktags using an array().
				);

				wp_editor( (string) $this->element_value(), $this->field['id'], $args );

			}

			echo $this->element_after();
		}

		/**
		 * Enqueue the field assets.
		 */
		public static function enqueue( $args ) {

			if ( isset( $args['field'] ) && isset( $args['field']['editor'] ) && is_array( $args['field']['editor'] ) ) {

				foreach ( $args['field']['editor'] as $editor ) {

					switch ( $editor ) {

						case 'trumbowyg':
							$resources = array(
								array(
									'name'       => 'trumbowyg',
									'fn'         => 'editors/trumbowyg/trumbowyg.min.css',
									'type'       => 'style',
									'dependency' => array(),
									'version'    => '2.10.0',
									'attr'       => 'all',
								),
								array(
									'name'       => 'trumbowyg-colors',
									'fn'         => 'editors/trumbowyg/trumbowyg.colors.min.css',
									'type'       => 'style',
									'dependency' => array(),
									'version'    => '2.10.0',
									'attr'       => 'all',
								),
								array(
									'name'       => 'trumbowyg-user',
									'fn'         => 'editors/trumbowyg/trumbowyg.user.min.css',
									'type'       => 'style',
									'dependency' => array(),
									'version'    => '2.10.0',
									'attr'       => 'all',
								),
								array(
									'name'       => 'trumbowyg',
									'fn'         => 'editors/trumbowyg/trumbowyg.min.js',
									'type'       => 'script',
									'dependency' => array( 'jquery' ),
									'version'    => '1.8.2',
									'attr'       => true,
								),
								array(
									'name'       => 'trumbowyg-base64',
									'fn'         => 'editors/trumbowyg/trumbowyg.base64.min.js',
									'type'       => 'script',
									'dependency' => array( 'trumbowyg' ),
									'version'    => '1.8.2',
									'attr'       => true,
								),
								array(
									'name'       => 'trumbowyg-colors',
									'fn'         => 'editors/trumbowyg/trumbowyg.colors.min.js',
									'type'       => 'script',
									'dependency' => array( 'trumbowyg' ),
									'version'    => '1.8.2',
									'attr'       => true,
								),
								array(
									'name'       => 'trumbowyg-fontfamily',
									'fn'         => 'editors/trumbowyg/trumbowyg.fontfamily.min.js',
									'type'       => 'script',
									'dependency' => array( 'trumbowyg' ),
									'version'    => '1.8.2',
									'attr'       => true,
								),
								array(
									'name'       => 'trumbowyg-fontsize',
									'fn'         => 'editors/trumbowyg/trumbowyg.fontsize.min.js',
									'type'       => 'script',
									'dependency' => array( 'trumbowyg' ),
									'version'    => '1.8.2',
									'attr'       => true,
								),
								array(
									'name'       => 'exopite-sof-trumbowyg-loader',
									'fn'         => 'loader-jquery-trumbowyg.min.js',
									'type'       => 'script',
									'dependency' => array( 'trumbowyg' ),
									'version'    => '',
									'attr'       => true,
								),

							);

							parent::do_enqueue( $resources, $args );

							break;

					}
				}
			}
		}
	}

}
