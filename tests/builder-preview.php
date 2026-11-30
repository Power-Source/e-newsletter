<?php
// Run with: php tests/builder-preview.php
function esc_attr( $value ) {
	return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' );
}
function esc_html( $value ) {
	return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' );
}
function esc_url( $value ) {
	return esc_attr( $value );
}
function wpautop( $value ) {
	return '<p>' . $value . '</p>';
}
function sanitize_key( $value ) {
	return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $value ) );
}

require_once __DIR__ . '/../email-newsletter-files/class.builder-v2.php';

class Preview_Test_Builder extends Email_Newsletter_Builder_V2 {
	function render_module_content( $module, $global, $mode = 'storage', $context = array() ) {
		return $module['settings']['content'];
	}

	function render_full_email_document( $state, $mode = 'send', $newsletter_id = 0, $context = array() ) {
		return $this->render_state( $state, $mode, $context );
	}
}

function expect_preview( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

$builder = new Preview_Test_Builder( null );
$state = array(
	'global' => array(
		'full_width' => '0',
		'content_width' => 600,
		'background_color' => '#eeeeee',
		'content_background' => '#ffffff',
	),
	'sections' => array(
		array(
			'rows' => array(
				array(
					'columns' => array(
						array(
							'width' => 100,
							'blocks' => array(
								array( 'id' => 'block"one', 'type' => 'text', 'settings' => array( 'content' => '<p>Beispiel</p>' ) ),
								array( 'id' => 'empty', 'type' => 'text', 'settings' => array( 'content' => '' ) ),
							),
						),
					),
				),
			),
		),
	),
);

$editor = $builder->render_state_to_preview( $state );
$preview = $builder->render_full_email_document( $state, 'preview' );
$storage = $builder->render_state( $state, 'storage' );
$send = $builder->render_full_email_document( $state, 'send' );
$marker = ' data-enews-block-id="block&quot;one"';

expect_preview( 1 === substr_count( $editor, 'data-enews-block-id=' ), 'Only rendered editor blocks should have a marker.' );
expect_preview( false !== strpos( $editor, $marker ), 'Block IDs must be escaped in the editor preview.' );
expect_preview( str_replace( $marker, '', $editor ) === $preview, 'Editor markers must not change rendered email content.' );
expect_preview( false === strpos( $storage . $preview . $send, 'data-enews-block-id=' ), 'Markers must not appear in stored, ordinary preview, or sent HTML.' );

$builder->available_modules_cache = array(
	'divider' => array( 'label' => 'Trenner', 'defaults' => array( 'color' => '#d1d5db', 'thickness' => 1 ) ),
	'separator' => array( 'label' => 'Trennlinie', 'defaults' => array( 'color' => '#d1d5db', 'thickness' => 1 ), 'fields' => array() ),
);
$modules = $builder->get_client_available_modules();
expect_preview( isset( $modules['divider'], $modules['separator'] ), 'Existing blocks must remain available.' );
expect_preview( $modules['divider']['palette_duplicate_of'] === 'separator', 'Equivalent modules should share one palette entry.' );
$builder->available_modules_cache['separator']['defaults']['thickness'] = 2;
$modules = $builder->get_client_available_modules();
expect_preview( ! isset( $modules['divider']['palette_duplicate_of'] ), 'Modules with different defaults must remain separate.' );
$builder->available_modules_cache['separator']['defaults']['thickness'] = 1;
$builder->available_modules_cache['separator']['render_callback'] = 'custom_renderer';
$modules = $builder->get_client_available_modules();
expect_preview( ! isset( $modules['divider']['palette_duplicate_of'] ), 'Customized modules must remain separate.' );

$real_builder = new Email_Newsletter_Builder_V2( null );
$real_builder->available_modules_cache = array(
	'heading' => array(),
	'text' => array(),
	'button' => array(),
);
$global = array( 'font_family' => 'Arial', 'heading_color' => '#000000', 'heading_font_size' => 30, 'paragraph_color' => '#000000', 'paragraph_font_size' => 16 );
$heading = array( 'type' => 'heading', 'settings' => array( 'level' => 'h2', 'text' => 'Beispiel', 'align' => 'left' ) );
$editor_heading = $real_builder->render_module_content( $heading, $global, 'preview', array( 'editor_preview' => true ) );
$send_heading = $real_builder->render_module_content( $heading, $global, 'send' );
expect_preview( false !== strpos( $editor_heading, 'data-enews-edit-field="text"' ), 'Plain headings should expose their field in editor previews.' );
expect_preview( str_replace( ' data-enews-edit-field="text"', '', $editor_heading ) === $send_heading, 'Field markers must never change sent markup.' );
$text_module = array( 'type' => 'text', 'settings' => array( 'text' => '<strong>Format</strong>', 'align' => 'left' ) );
expect_preview( false === strpos( $real_builder->render_module_content( $text_module, $global, 'preview', array( 'editor_preview' => true ) ), 'data-enews-edit-field' ), 'Formatted text must not be offered for plain inline editing.' );
$text_module['settings']['text'] = '[shortcode]';
expect_preview( false === strpos( $real_builder->render_module_content( $text_module, $global, 'preview', array( 'editor_preview' => true ) ), 'data-enews-edit-field' ), 'Shortcodes must not be offered for plain inline editing.' );
$text_module['settings']['text'] = "Einfacher Text\nZweite Zeile";
$editor_text = $real_builder->render_module_content( $text_module, $global, 'preview', array( 'editor_preview' => true ) );
$send_text = $real_builder->render_module_content( $text_module, $global, 'send' );
expect_preview( false !== strpos( $editor_text, 'data-enews-edit-field="text"' ), 'Plain text should be editable in the preview.' );
expect_preview( str_replace( ' data-enews-edit-field="text"', '', $editor_text ) === $send_text, 'Inline text markers must not change outgoing content.' );
$text_module['settings']['text'] = 'Inhalt &amp; mehr';
expect_preview( false === strpos( $real_builder->render_module_content( $text_module, $global, 'preview', array( 'editor_preview' => true ) ), 'data-enews-edit-field' ), 'HTML entities must not be rewritten as plain text.' );
$button = array( 'type' => 'button', 'settings' => array( 'label' => 'Mehr', 'url' => 'https://example.test', 'background' => '#000', 'color' => '#fff', 'radius' => 4, 'align' => 'left' ) );
expect_preview( false !== strpos( $real_builder->render_module_content( $button, $global, 'preview', array( 'editor_preview' => true ) ), 'data-enews-edit-field="label"' ), 'Button labels should expose the correct field.' );
expect_preview( false === strpos( $real_builder->render_module_content( $button, $global, 'preview' ), 'data-enews-edit-field' ), 'Ordinary previews must not contain editor fields.' );

echo "Builder preview tests passed.\n";
