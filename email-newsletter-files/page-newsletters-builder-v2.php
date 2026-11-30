<?php
$newsletter_id = isset( $_REQUEST['newsletter_id'] ) ? intval( $_REQUEST['newsletter_id'] ) : 0;
$message = '';
$message_type = 'updated';
$default_back_url = admin_url( 'admin.php?page=newsletters' );
$return_url = isset( $_REQUEST['return'] ) ? wp_unslash( $_REQUEST['return'] ) : '';
$back_url = $return_url ? wp_validate_redirect( $return_url, $default_back_url ) : $default_back_url;

if ( ! current_user_can( 'save_newsletter' ) ) {
	wp_die( __( 'Dazu hast Du keine Berechtigung.', 'email-newsletter' ) );
}

if ( isset( $_GET['updated'] ) ) {
	$raw_message = isset( $_GET['message'] ) ? wp_unslash( $_GET['message'] ) : '';
	$message = $raw_message ? urldecode( $raw_message ) : __( 'Newsletter gespeichert.', 'email-newsletter' );
	$message_type = 'true' === sanitize_text_field( wp_unslash( $_GET['updated'] ) ) ? 'updated' : 'error';
}

$newsletter = $newsletter_id ? $this->get_newsletter_data( $newsletter_id ) : false;
?>
<div class="wrap enews-builder-v2-page" style="max-width:none;width:100%;margin:0;">
	<h1><?php _e( 'Newsletter Builder', 'email-newsletter' ); ?></h1>
	<?php if ( ! empty( $message ) ) : ?>
		<div class="notice <?php echo 'error' === $message_type ? 'notice-error' : 'notice-success'; ?> is-dismissible"><p><?php echo esc_html( $message ); ?></p></div>
	<?php endif; ?>

	<?php if ( ! $newsletter_id || ! $newsletter ) : ?>
		<div class="notice notice-warning"><p><?php _e( 'Wähle zuerst einen vorhandenen Newsletter aus der Liste aus.', 'email-newsletter' ); ?></p></div>
		<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=newsletters' ) ); ?>"><?php _e( 'Zur Newsletter-Liste', 'email-newsletter' ); ?></a></p>
	<?php else : ?>
		<p class="description">
			<?php printf( __( 'Du bearbeitest Newsletter #%1$d: %2$s', 'email-newsletter' ), intval( $newsletter['newsletter_id'] ), esc_html( $newsletter['subject'] ) ); ?>
		</p>

		<form method="post" action="<?php echo esc_url( add_query_arg( array( 'page' => 'newsletters-builder-v2', 'newsletter_id' => intval( $newsletter_id ), 'return' => $back_url ), admin_url( 'admin.php' ) ) ); ?>" id="enews-builder-v2-form" novalidate>
			<?php wp_nonce_field( 'enews_builder_v2_save_' . $newsletter_id ); ?>
			<input type="hidden" name="enews_builder_v2_action" value="save" />
			<input type="hidden" name="builder_state_json" id="builder_state_json" value="" />
			<input type="hidden" name="recovery_base" id="enews-recovery-base" value="<?php echo esc_attr( $this->builder_v2_recovery_base( $newsletter_id ) ); ?>" />
			<input type="hidden" name="recovery_id" id="enews-recovery-id" value="" />
			<input type="hidden" name="recovery_restored_id" id="enews-recovery-restored-id" value="" />
			<input type="hidden" name="recovery_restored_revision" id="enews-recovery-restored-revision" value="" />

			<div class="enews-builder-v2-recovery">
				<p class="description" id="enews-recovery-status" role="status" aria-live="polite"><?php esc_html_e( 'Änderungen werden separat als Wiederherstellungsentwurf gesichert.', 'email-newsletter' ); ?></p>
				<button type="button" class="button" id="enews-recovery-retry" hidden><?php esc_html_e( 'Erneut sichern', 'email-newsletter' ); ?></button>
				<div id="enews-recovery-available" hidden>
					<label for="enews-recovery-list"><?php esc_html_e( 'Vorhandene Wiederherstellungsentwürfe:', 'email-newsletter' ); ?></label>
					<select id="enews-recovery-list"></select>
					<button type="button" class="button" id="enews-recovery-restore"><?php esc_html_e( 'Wiederherstellen', 'email-newsletter' ); ?></button>
					<button type="button" class="button" id="enews-recovery-discard"><?php esc_html_e( 'Verwerfen', 'email-newsletter' ); ?></button>
				</div>
				<button type="button" class="button-link" id="enews-recovery-refresh"><?php esc_html_e( 'Entwürfe aktualisieren', 'email-newsletter' ); ?></button>
			</div>

			<div class="enews-builder-v2-toolbar">
				<a class="button button-secondary" href="<?php echo esc_url( $back_url ); ?>"><?php _e( 'Zurück zur Liste', 'email-newsletter' ); ?></a>
				<button type="button" class="button" id="enews-builder-v2-toggle-palette" aria-controls="enews-builder-v2-sidebar-left" aria-expanded="true"><?php _e( 'Bausteine ausblenden', 'email-newsletter' ); ?></button>
				<div class="enews-builder-v2-toolbar-history">
					<button type="button" class="button" id="enews-builder-v2-undo"><?php _e( 'Rückgängig', 'email-newsletter' ); ?></button>
					<button type="button" class="button" id="enews-builder-v2-redo"><?php _e( 'Wiederholen', 'email-newsletter' ); ?></button>
				</div>
				<div class="enews-builder-v2-toolbar-view">
					<button type="button" class="button is-active" id="enews-builder-v2-view-desktop"><?php _e( 'Desktop', 'email-newsletter' ); ?></button>
					<button type="button" class="button" id="enews-builder-v2-view-mobile"><?php _e( 'Mobil', 'email-newsletter' ); ?></button>
				</div>
				<label for="enews-builder-v2-subject" class="screen-reader-text"><?php _e( 'E-Mail-Betreff', 'email-newsletter' ); ?></label>
				<input type="text" id="enews-builder-v2-subject" value="<?php echo esc_attr( $newsletter['subject'] ); ?>" placeholder="<?php esc_attr_e( 'E-Mail-Betreff', 'email-newsletter' ); ?>" style="min-width:280px;" />
				<button type="submit" class="button button-primary"><?php _e( 'Newsletter speichern', 'email-newsletter' ); ?></button>
				<div class="enews-builder-v2-toolbar-test">
					<input type="email" id="enews-builder-v2-preview-email" value="<?php echo esc_attr( isset( $this->settings['preview_email'] ) && ! empty( $this->settings['preview_email'] ) ? $this->settings['preview_email'] : $this->settings['from_email'] ); ?>" placeholder="<?php esc_attr_e( 'Test-E-Mail-Adresse', 'email-newsletter' ); ?>" />
					<button type="button" class="button" id="enews-builder-v2-send-test"><?php _e( 'Test-Mail (Live)', 'email-newsletter' ); ?></button>
					<span class="description" id="enews-builder-v2-send-test-status"></span>
				</div>
			</div>

			<div id="enews-builder-v2-app" class="enews-builder-v2-app">
				<div id="enews-builder-v2-sidebar-left" class="enews-builder-v2-sidebar enews-builder-v2-sidebar-left">
					<div class="enews-builder-v2-panel enews-builder-v2-panel-sticky">
						<div class="enews-builder-v2-panel-head">
							<div>
								<h3><?php _e( 'Bausteine', 'email-newsletter' ); ?></h3>
							</div>
						</div>
						<p class="description"><?php _e( 'Klicken zum Hinzufügen oder in die geöffnete Struktur ziehen.', 'email-newsletter' ); ?></p>
						<details class="enews-builder-v2-disclosure">
							<summary><?php _e( 'Vorlagen', 'email-newsletter' ); ?></summary>
							<p class="description"><?php _e( 'Eine Vorlage ersetzt die aktuelle Struktur.', 'email-newsletter' ); ?></p>
							<div class="enews-builder-v2-preset-actions">
								<button type="button" class="button button-secondary" id="enews-builder-v2-save-preset"><?php _e( 'Als Vorlage speichern', 'email-newsletter' ); ?></button>
								<button type="button" class="button" id="enews-builder-v2-delete-preset"><?php _e( 'Vorlage löschen', 'email-newsletter' ); ?></button>
							</div>
							<div id="enews-builder-v2-presets" class="enews-builder-v2-presets"></div>
						</details>
						<label for="enews-builder-v2-module-search" class="screen-reader-text"><?php _e( 'Bausteine durchsuchen', 'email-newsletter' ); ?></label>
						<input type="search" id="enews-builder-v2-module-search" class="enews-builder-v2-module-search" placeholder="<?php esc_attr_e( 'Bausteine suchen ...', 'email-newsletter' ); ?>" />
						<div id="enews-builder-v2-palette" class="enews-builder-v2-palette"></div>
					</div>
				</div>

				<div class="enews-builder-v2-canvas-wrap">
					<div class="enews-builder-v2-preview-wrap">
						<h2><?php _e( 'Vorschau', 'email-newsletter' ); ?></h2>
						<p class="description"><?php _e( 'Wähle einen Baustein in der Vorschau aus. Einfache Texte kannst Du per Doppelklick oder Eingabetaste direkt bearbeiten; formatierte Inhalte bleiben in den Einstellungen bearbeitbar. Leere Bausteine findest Du in der Struktur.', 'email-newsletter' ); ?></p>
						<div id="enews-builder-v2-preview" class="enews-builder-v2-preview enews-builder-v2-preview-desktop"></div>
					</div>
					<details class="enews-builder-v2-disclosure enews-builder-v2-structure">
						<summary><?php _e( 'Struktur und Spalten bearbeiten', 'email-newsletter' ); ?></summary>
						<p class="description"><?php _e( 'Hier kannst Du Abschnitte und Spalten anordnen und Bausteine per Drag-and-drop verschieben.', 'email-newsletter' ); ?></p>
						<div id="enews-builder-v2-canvas" class="enews-builder-v2-canvas"></div>
					</details>
				</div>

				<div class="enews-builder-v2-sidebar enews-builder-v2-sidebar-right">
					<div class="enews-builder-v2-panel enews-builder-v2-panel-sticky">
						<div class="enews-builder-v2-panel-head">
							<div>
								<h3><?php _e( 'Einstellungen', 'email-newsletter' ); ?></h3>
							</div>
						</div>
						<p id="enews-builder-v2-selection-meta" class="description enews-builder-v2-selection-meta"><?php _e( 'Wähle einen Baustein in der Vorschau oder in der Struktur aus.', 'email-newsletter' ); ?></p>
						<div id="enews-builder-v2-settings-panel" class="enews-builder-v2-settings-panel"></div>
					</div>
				</div>

			</div>
		</form>
	<?php endif; ?>
</div>
