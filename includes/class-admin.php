<?php
/**
 * Settings screen.
 *
 * @package Nxt_Block_Editor_Enhancements
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin UI.
 */
class Nxt_Bee_Admin {

	/**
	 * Hook the menu.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( NXT_BEE_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Settings link on Plugins screen.
	 *
	 * @param array<string, string> $links Existing action links.
	 * @return array<string, string>
	 */
	public static function action_links( array $links ): array {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $links;
		}

		$url = admin_url( 'options-general.php?page=nxt-block-editor-enhancements' );

		$settings_link = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( $url ),
			esc_html__( 'Settings', 'nxt-block-editor-enhancements' )
		);

		return array_merge( array( 'settings' => $settings_link ), $links );
	}

	/**
	 * Enqueue admin assets on the settings screen only.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public static function enqueue_assets( string $hook_suffix ): void {
		if ( 'settings_page_nxt-block-editor-enhancements' !== $hook_suffix ) {
			return;
		}

		$style_path = NXT_BEE_PATH . 'assets/css/admin-settings.css';
		$version    = is_readable( $style_path ) ? (string) filemtime( $style_path ) : NXT_BEE_VERSION;

		wp_enqueue_style(
			'nxt-block-editor-enhancements-admin',
			NXT_BEE_URL . 'assets/css/admin-settings.css',
			array(),
			$version
		);
	}

	/**
	 * Add Settings submenu.
	 *
	 * @return void
	 */
	public static function add_page(): void {
		add_options_page(
			__( 'Block Editor Enhancements', 'nxt-block-editor-enhancements' ),
			__( 'Block Editor Enhancements', 'nxt-block-editor-enhancements' ),
			'manage_options',
			'nxt-block-editor-enhancements',
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Field groups for the settings form.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function field_groups(): array {
		return array(
			'padding' => array(
				'label'       => __( 'Padding', 'nxt-block-editor-enhancements' ),
				'description' => __( 'Inner spacing controls in the block inspector under Design → Dimensions.', 'nxt-block-editor-enhancements' ),
				'visual'      => 'padding',
				'fields'      => array(
					'expand_padding' => array(
						'label' => __( 'Show padding controls', 'nxt-block-editor-enhancements' ),
						'help'  => __( 'Reveal padding in the inspector without opening the Dimensions options menu.', 'nxt-block-editor-enhancements' ),
						'icon'  => 'dimensions',
					),
					'unlink_padding' => array(
						'label' => __( 'Unlink padding sides', 'nxt-block-editor-enhancements' ),
						'help'  => __( 'Show Top, Right, Bottom and Left as separate padding inputs.', 'nxt-block-editor-enhancements' ),
						'icon'  => 'unlink',
					),
				),
			),
			'margin'  => array(
				'label'       => __( 'Margin', 'nxt-block-editor-enhancements' ),
				'description' => __( 'Outer spacing controls in the block inspector under Design → Dimensions.', 'nxt-block-editor-enhancements' ),
				'visual'      => 'margin',
				'fields'      => array(
					'expand_margin' => array(
						'label' => __( 'Show margin controls', 'nxt-block-editor-enhancements' ),
						'help'  => __( 'Reveal margin in the inspector without opening the Dimensions options menu.', 'nxt-block-editor-enhancements' ),
						'icon'  => 'dimensions',
					),
					'unlink_margin' => array(
						'label' => __( 'Unlink margin sides', 'nxt-block-editor-enhancements' ),
						'help'  => __( 'Show Top, Right, Bottom and Left as separate margin inputs.', 'nxt-block-editor-enhancements' ),
						'icon'  => 'unlink',
					),
				),
			),
			'layout'  => array(
				'label'       => __( 'Layout', 'nxt-block-editor-enhancements' ),
				'description' => __( 'Content width controls in the block inspector under Design → Layout (Group, Cover, and other layout-capable blocks).', 'nxt-block-editor-enhancements' ),
				'visual'      => 'layout',
				'fields'      => array(
					'expand_layout' => array(
						'label' => __( 'Show layout width controls', 'nxt-block-editor-enhancements' ),
						'help'  => __( 'Enable inner content width when needed, then reveal Content width, Wide width and Justification without the Layout options menu.', 'nxt-block-editor-enhancements' ),
						'icon'  => 'content-width',
					),
					'equal_grid_height' => array(
						'label' => __( 'Equal grid item height', 'nxt-block-editor-enhancements' ),
						'help'  => __( 'For Group blocks with Grid layout: add a toggle to stretch all items to the same height.', 'nxt-block-editor-enhancements' ),
						'icon'  => 'content-width',
					),
				),
			),
		);
	}

	/**
	 * Inline SVG icon markup.
	 *
	 * @param string $name Icon slug.
	 * @return string
	 */
	private static function icon_markup( string $name, string $class = '' ): string {
		$icons = array(
			'unlink'         => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M17.031 4.703 15.576 4l-1.56 3H14v.03l-2.324 4.47H9.5V13h1.396l-1.502 2.889h-.95a3.694 3.694 0 0 1 0-7.389H10V7H8.444a5.194 5.194 0 1 0 0 10.389h.17L7.5 19.53l1.416.719L15.049 8.5h.507a3.694 3.694 0 0 1 0 7.39H14v1.5h1.556a5.194 5.194 0 0 0 .273-10.383l1.202-2.304Z"></path></svg>',
			'dimensions'     => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M7.5 6h9v-1.5h-9zm0 13.5h9v-1.5h-9zm-3-3h1.5v-9h-1.5zm13.5-9v9h1.5v-9z" opacity="0.25"></path><path d="m16.5 6h-9v-1.5h9zm0 13.5h-9v-1.5h9z"></path></svg>',
			'content-width'  => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M19 5.5H5V4h14v1.5ZM19 20H5v-1.5h14V20ZM5 9h14v6H5V9Z"></path></svg>',
			'wide-width'     => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M16 5.5H8V4h8v1.5ZM16 20H8v-1.5h8V20ZM5 9h14v6H5V9Z"></path></svg>',
		);

		if ( ! isset( $icons[ $name ] ) ) {
			return '';
		}

		return '<span class="nxt-bee-admin__icon' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '">' . $icons[ $name ] . '</span>';
	}

	/**
	 * Box-model sketch for padding or margin.
	 *
	 * @param string $highlight Layer to hatch: padding|margin.
	 * @return string
	 */
	private static function box_model_markup( string $highlight ): string {
		if ( ! in_array( $highlight, array( 'padding', 'margin' ), true ) ) {
			return '';
		}

		$is_padding    = 'padding' === $highlight;
		$margin_class  = $is_padding ? '' : ' is-highlight';
		$padding_class = $is_padding ? ' is-highlight' : '';
		$label         = $is_padding
			? esc_html__( 'Inner spacing', 'nxt-block-editor-enhancements' )
			: esc_html__( 'Outer spacing', 'nxt-block-editor-enhancements' );

		ob_start();
		?>
		<div class="nxt-bee-box-model nxt-bee-box-model--<?php echo esc_attr( $highlight ); ?>" aria-hidden="true">
			<div class="nxt-bee-box-model__layer nxt-bee-box-model__margin<?php echo esc_attr( $margin_class ); ?>">
				<?php if ( ! $is_padding ) : ?>
					<span class="nxt-bee-box-model__tag"><?php echo esc_html( $label ); ?></span>
				<?php endif; ?>
				<div class="nxt-bee-box-model__layer nxt-bee-box-model__border">
					<div class="nxt-bee-box-model__layer nxt-bee-box-model__padding<?php echo esc_attr( $padding_class ); ?>">
						<?php if ( $is_padding ) : ?>
							<span class="nxt-bee-box-model__tag"><?php echo esc_html( $label ); ?></span>
						<?php endif; ?>
						<div class="nxt-bee-box-model__content"></div>
					</div>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Layout width icons for the layout card.
	 *
	 * @return string
	 */
	private static function layout_width_icons_markup(): string {
		$content = esc_html__( 'Content width', 'nxt-block-editor-enhancements' );
		$wide    = esc_html__( 'Wide width', 'nxt-block-editor-enhancements' );

		ob_start();
		?>
		<div class="nxt-bee-layout-icons" aria-hidden="true">
			<div class="nxt-bee-layout-icons__item">
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG from plugin.
				echo self::icon_markup( 'content-width', 'nxt-bee-admin__icon--visual' );
				?>
				<span class="nxt-bee-layout-icons__label"><?php echo esc_html( $content ); ?></span>
			</div>
			<div class="nxt-bee-layout-icons__item">
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG from plugin.
				echo self::icon_markup( 'wide-width', 'nxt-bee-admin__icon--visual' );
				?>
				<span class="nxt-bee-layout-icons__label"><?php echo esc_html( $wide ); ?></span>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Card illustration markup.
	 *
	 * @param string $visual Visual type slug.
	 * @return string
	 */
	private static function card_visual_markup( string $visual ): string {
		if ( 'padding' === $visual ) {
			return self::box_model_markup( 'padding' );
		}

		if ( 'margin' === $visual ) {
			return self::box_model_markup( 'margin' );
		}

		if ( 'layout' === $visual ) {
			return self::layout_width_icons_markup();
		}

		return '';
	}

	/**
	 * Render one settings option row.
	 *
	 * @param string               $key      Setting key.
	 * @param array<string, mixed> $field    Field config.
	 * @param array<string, bool>  $settings Current values.
	 * @return void
	 */
	private static function render_option( string $key, array $field, array $settings ): void {
		$icon = isset( $field['icon'] ) ? self::icon_markup( (string) $field['icon'] ) : '';
		?>
		<li class="nxt-bee-admin__option">
			<label class="nxt-bee-admin__option-label" for="nxt-bee-<?php echo esc_attr( $key ); ?>">
				<input
					type="checkbox"
					id="nxt-bee-<?php echo esc_attr( $key ); ?>"
					name="<?php echo esc_attr( Nxt_Bee_Settings::OPTION_KEY ); ?>[<?php echo esc_attr( $key ); ?>]"
					value="1"
					<?php checked( ! empty( $settings[ $key ] ) ); ?>
				>
				<span class="nxt-bee-admin__option-head">
					<?php
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG from plugin.
					echo $icon;
					?>
					<span class="nxt-bee-admin__option-title"><?php echo esc_html( (string) $field['label'] ); ?></span>
				</span>
				<span class="nxt-bee-admin__option-help"><?php echo esc_html( (string) $field['help'] ); ?></span>
			</label>
		</li>
		<?php
	}

	/**
	 * Render settings page.
	 *
	 * @return void
	 */
	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = Nxt_Bee_Settings::get();
		?>
		<div class="wrap nxt-bee-admin">
			<h1><?php echo esc_html( __( 'Block Editor Enhancements', 'nxt-block-editor-enhancements' ) ); ?></h1>
			<p class="nxt-bee-admin__intro"><?php echo esc_html( __( 'Toggle inspector helpers individually.', 'nxt-block-editor-enhancements' ) ); ?></p>
			<form action="options.php" method="post">
				<?php settings_fields( 'nxt_block_editor_enhancements' ); ?>
				<div class="nxt-bee-admin__cards">
					<?php foreach ( self::field_groups() as $group ) : ?>
						<section class="nxt-bee-admin__card">
							<div class="nxt-bee-admin__card-visual">
								<?php
								// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plugin markup helpers.
								echo self::card_visual_markup( (string) $group['visual'] );
								?>
							</div>
							<div class="nxt-bee-admin__card-body">
								<h2 class="nxt-bee-admin__card-title"><?php echo esc_html( (string) $group['label'] ); ?></h2>
								<?php if ( ! empty( $group['description'] ) ) : ?>
									<p class="nxt-bee-admin__card-desc"><?php echo esc_html( (string) $group['description'] ); ?></p>
								<?php endif; ?>
								<ul class="nxt-bee-admin__options">
									<?php foreach ( $group['fields'] as $key => $field ) : ?>
										<?php self::render_option( (string) $key, $field, $settings ); ?>
									<?php endforeach; ?>
								</ul>
							</div>
						</section>
					<?php endforeach; ?>
				</div>
				<?php submit_button( null, 'primary', 'submit', true, array( 'class' => 'nxt-bee-admin__submit' ) ); ?>
			</form>
		</div>
		<?php
	}
}
