<?php
return array(
	'label' => __( 'HTML', 'email-newsletter' ),
	'icon' => '</>',
	'defaults' => array(
		'html' => '',
	),
	'fields' => array(
		array( 'key' => 'html', 'label' => 'HTML / Shortcode', 'type' => 'textarea' ),
	),
);