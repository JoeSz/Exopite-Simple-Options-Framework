<?php if ( ! defined( 'ABSPATH' ) ) {
	die;
} // Cannot access pages directly.
/**
 *
 * Field: Image
 */
if ( ! class_exists( 'Exopite_Simple_Options_Framework_Field_image' ) ) {

	/**
	 * Class Exopite_Simple_Options_Framework_Field_image.
	 */
	class Exopite_Simple_Options_Framework_Field_image extends Exopite_Simple_Options_Framework_Fields {

		/**
		 * Constructor.
		 */
		public function __construct( $field, $value = '', $unique = '', $config = array() ) {
			parent::__construct( $field, $value, $unique, $config );
		}

		/**
		 * Get an attachment ID given a URL.
		 *
		 * @param string $url
		 *
		 * @return int Attachment ID on success, 0 on failure
		 */
		function get_attachment_id( $url ) {
			$attachment_id = 0;
			$dir           = wp_upload_dir();

			// To handle relative urls.
			if ( substr( $url, 0, strlen( '/' ) ) === '/' ) {

				$url = get_site_url() . $url;
			}
			if ( false !== strpos( $url, $dir['baseurl'] . '/' ) ) { // Is URL in uploads directory?

				$file       = basename( $url );
				$query_args = array(
					'post_type'   => 'attachment',
					'post_status' => 'inherit',
					'fields'      => 'ids',
					'meta_query'  => array(
						array(
							'value'   => $file,
							'compare' => 'LIKE',
							'key'     => '_wp_attachment_metadata',
						),
					),
				);
				$query      = new WP_Query( $query_args );
				if ( $query->have_posts() ) {
					foreach ( $query->posts as $post_id ) {
						$meta                = wp_get_attachment_metadata( $post_id );
						$original_file       = basename( $meta['file'] );
						$cropped_image_files = wp_list_pluck( $meta['sizes'], 'file' );
						if ( $original_file === $file || in_array( $file, $cropped_image_files ) ) {
							$attachment_id = $post_id;
							break;
						}
					}
				}
			}

			return $attachment_id;
		}

		/**
		 * Render the field output.
		 */
		public function output() {

			/**
			 * Open WordPress Media Uploader with PHP and JavaScript
			 *
			 * @link https://rudrastyh.com/wordpress/customizable-media-uploader.html
			 */

			echo $this->element_before();

			$preview = '';
			$value   = $this->element_value();
			$add     = ( ! empty( $this->field['add_title'] ) ) ? $this->field['add_title'] : esc_attr__( 'Add Image', 'exopite-sof' );
			$hidden  = ( empty( $value ) ) ? ' hidden' : '';
			$classes = ( isset( $this->field['class'] ) ) ? implode( ' ', explode( ' ', $this->field['class'] ) ) : '';

			if ( ! empty( $value ) ) {
				$attachment = wp_get_attachment_image_src( $this->get_attachment_id( $value ), 'thumbnail' );
				// The attachment may be deleted or the URL may point outside the media library.
				$preview = ( is_array( $attachment ) && ! empty( $attachment[0] ) ) ? $attachment[0] : '';
			}

			// No preview image: hide the preview box instead of showing a broken image.
			// The markup stays, the media uploader JS fills it on select.
			if ( '' === $preview ) {
				$hidden = ' hidden';
			}

			echo '<div class="exopite-sof-media exopite-sof-image ' . esc_attr( $classes ) . '" ' . $this->element_attributes() . '>';
			echo '<div class="exopite-sof-image-preview' . esc_attr( $hidden ) . '">';
			echo '<div class="exopite-sof-image-inner"><i class="fa fa-times exopite-sof-image-remove"></i><img src="' . esc_url( $preview ) . '" alt="preview" /></div>';
			echo '</div>';

			echo '<input type="text" name="' . $this->element_name() . '" value="' . esc_attr( $this->element_value() ) . '">';
			echo '<a href="#" class="button button-primary exopite-sof-button">' . wp_kses_post( $add ) . '</a>';
			echo '</div>';
			echo $this->element_after();
		}

		/**
		 * Enqueue the field assets.
		 */
		public static function enqueue( $args ) {

			wp_enqueue_media();
		}
	}

}
