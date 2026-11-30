<?php
// Run with: php tests/send-check.php
function __( $value, $domain = '' ) { return $value; }
function is_email( $value ) { return filter_var( $value, FILTER_VALIDATE_EMAIL ); }
function wp_strip_all_tags( $value ) {
	return strip_tags( preg_replace( '~<(script|style)\b[^>]*>.*?</\1>~is', '', $value ) );
}
function wp_json_encode( $value ) { return json_encode( $value ); }
function wp_hash( $value, $scheme = '' ) { return hash_hmac( 'sha256', $value, 'test-key' ); }

require_once __DIR__ . '/../email-newsletter-files/class.functions.php';

class Send_Check_Test_Plugin extends Email_Newsletter_functions {
	public $newsletter = array( 'subject' => 'Test', 'from_name' => 'Example', 'from_email' => 'sender@example.org' );
	public $body = '<html><body>Hallo <a href="https://example.org">Link</a><a href="{UNSUBSCRIBE_URL}">Abmelden</a></body></html>';

	function get_newsletter_data( $id ) { return $id === 1 ? $this->newsletter : false; }
	function make_email_body( $id, $customizer = 0, $allow_state_override = true ) {
		if ( $allow_state_override ) throw new RuntimeException( 'The checklist must ignore request overrides.' );
		return $this->body;
	}
}

function expect_check( $condition, $message ) {
	if ( ! $condition ) throw new RuntimeException( $message );
}

$plugin = new Send_Check_Test_Plugin();
$valid = $plugin->get_manual_send_check( 1 );
expect_check( empty( $valid['warnings'] ), 'Valid saved content should not produce warnings.' );
expect_check( $valid['body'] === $plugin->body, 'The checked body must be available for the queue.' );
$plugin->body = '<html><body><a href="https://">broken</a></body></html>';
$invalid = $plugin->get_manual_send_check( 1 );
expect_check( count( $invalid['warnings'] ) === 2, 'Invalid links and missing unsubscribe placeholders should be reported.' );
expect_check( $invalid['digest'] !== $valid['digest'], 'Changed content must invalidate confirmation.' );
$plugin->body = '<body><img src="https://example.org/a.png" alt=""><a href="mailto:">{UNSUBSCRIBE_URL}</a></body>';
expect_check( count( $plugin->get_manual_send_check( 1 )['warnings'] ) === 2, 'Missing image descriptions and invalid email links should be reported.' );
$plugin->newsletter['subject'] = '';
$plugin->newsletter['from_email'] = 'invalid';
$plugin->body = '';
$empty = $plugin->get_manual_send_check( 1 );
expect_check( count( $empty['warnings'] ) === 4, 'Missing subject, sender, content and unsubscribe must be reported.' );
expect_check( false === $plugin->get_manual_send_check( 99 ), 'A missing newsletter must not be confirmed.' );

echo "Send checklist tests passed.\n";
