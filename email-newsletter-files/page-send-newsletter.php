<?php
    $siteurl = get_option( 'siteurl' );
    $check_key = wp_create_nonce('newsletter_send');
    $admin_action_nonce = wp_create_nonce( 'enewsletter_admin_action' );

    $newsletter_data = $this->get_newsletter_data( $_REQUEST['newsletter_id'] );

    $groups = $this->get_groups();
    $rejected_send = ! empty( $this->send_check_error ) && 'POST' === $_SERVER['REQUEST_METHOD'];
    $selected_targets = array();
    if ( $rejected_send && isset( $_POST['target'] ) && is_array( $_POST['target'] ) ) {
        $posted_targets = wp_unslash( $_POST['target'] );
        foreach ( array( 'groups', 'roles', 'm2', 'membership_levels' ) as $target_type ) {
            if ( isset( $posted_targets[ $target_type ] ) && is_array( $posted_targets[ $target_type ] ) ) {
                $selected_targets[ $target_type ] = array_map( 'strval', array_filter( $posted_targets[ $target_type ], 'is_scalar' ) );
            }
        }
        if ( isset( $posted_targets['site_admins'] ) && is_string( $posted_targets['site_admins'] ) ) {
            $selected_targets['site_admins'] = $posted_targets['site_admins'];
        }
    }

    //Display status message
    if ( isset( $_GET['updated'] ) ) {
        ?><div id="message" class="updated fade"><p><?php echo urldecode( $_GET['message'] ); ?></p></div><?php
    }

?>
    <div class="wrap">
        <h2><?php _e( 'Newsletter senden:', 'email-newsletter' ) ?> "<?php echo htmlspecialchars( $newsletter_data['subject'] );?>" <a href="<?php echo esc_url( add_query_arg( array( 'page' => 'newsletters-builder-v2', 'newsletter_id' => intval( $newsletter_data['newsletter_id'] ), 'return' => wp_unslash( $_SERVER['REQUEST_URI'] ) ), admin_url( 'admin.php' ) ) ); ?>" class="add-new-h2"><?php _e( 'Edit', 'email-newsletter' ) ?></a></h2>

        <p><?php _e( 'Auf dieser Seite kannst Du den Newsletter an die ausgewählten Gruppen senden.', 'email-newsletter' ) ?></p>
        <?php if ( $rejected_send ) : ?>
            <div class="notice notice-error" role="alert"><p><?php echo esc_html( $this->send_check_error ); ?></p></div>
        <?php endif; ?>

        <?php

        if ( isset( $_REQUEST['send_id'] ) && 0 < $_REQUEST['send_id'] ) {
            $send_id        = $_REQUEST['send_id'];
            $newsletter_id  = $_REQUEST['newsletter_id'];

            $count_send_members = intval( $this->get_count_send_members( $send_id ) );
            $count_sent = intval( $this->get_count_send_members( $send_id, 'sent' ) );
            $count_bounced = intval( $this->get_count_send_members( $send_id, 'bounced' ) );
            $count_cron = intval( $this->get_count_send_members( $send_id, 'by_cron' ) );
            $count_total = $count_send_members + $count_sent + $count_bounced + $count_cron;
        ?>
            <center>
                <p aria-live="polite">
                    <?php esc_html_e( 'Gesendet:', 'email-newsletter' ); ?> <span id="count_sent"><?php echo $count_sent; ?></span> |
                    <?php esc_html_e( 'Unzustellbar:', 'email-newsletter' ); ?> <span id="count_bounced"><?php echo $count_bounced; ?></span> |
                    <?php esc_html_e( 'Manuell wartend:', 'email-newsletter' ); ?> <span id="count_waiting"><?php echo $count_send_members; ?></span> |
                    <?php esc_html_e( 'Für CRON vorgemerkt:', 'email-newsletter' ); ?> <span id="count_cron"><?php echo $count_cron; ?></span>
                </p>
                <p id="send_error" class="notice notice-error" role="alert" hidden></p>
                <div class="enewsletter_progressbar">
                    <div id="progressbar" style="position: relative; width: 100%; max-width: 400px; margin: 20px auto;">
                        <progress id="progressbar_value" value="<?php echo $count_total ? esc_attr( ( $count_sent + $count_bounced ) * 100 / $count_total ) : 0; ?>" max="100" style="width: 100%; height: 30px; border: 1px solid #ccc; border-radius: 4px;"></progress>
                        <span id="progressbar_text" style="position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%); font-weight: bold; color: #333; pointer-events: none;">
                            <?php echo _e( "Senden", 'email-newsletter' ) ?>
                        </span>
                    </div>
                </div>
                <form method="post" action="" id="sending_form" >
                    <input type="hidden" name="_wpnonce" value="<?php echo esc_attr( $admin_action_nonce ); ?>">
                    <input type="hidden" name="newsletter_id" value="<?php echo $newsletter_id; ?>">
                    <input type="hidden" name="send_id" value="<?php echo $send_id; ?>">
                    <input type="hidden" name="action" value="send_newsletter">
                    <input type="hidden" name="cron" value="add_to_cron" />
					<p class="submit">
                    <input class="button button-secondary" type="button" id="send_pause" value="<?php echo _e( 'Pause', 'email-newsletter' ) ?>" />
                    <input class="button button-secondary" type="button" id="send_cron" value="<?php echo _e( 'Pause, und sende per WP-CRON', 'email-newsletter' ) ?>" />
                    <input class="button button-secondary" type="button" id="send_cancel" value="<?php echo _e( 'Zurück', 'email-newsletter' ) ?>" />
					</p>
                </form>
            </center>

            <script type="text/javascript">
                jQuery( document ).ready( function() {
                    var pause = 0;
                    var inFlight = false;

                    jQuery( '#send_cron' ).on('click', function () {
                        pause = 1;
                        jQuery( '#sending_form' ).submit();
                    });

                    jQuery( '#send_cancel' ).on('click', function () {
                        pause = 1;
                        window.location.href = <?php echo wp_json_encode( wp_nonce_url( add_query_arg( array( 'page' => $_REQUEST['page'], 'newsletter_action' => 'send_newsletter', 'newsletter_id' => $newsletter_id, 'check_key' => $check_key ), admin_url( 'admin.php' ) ), 'enewsletter_admin_action' ) ); ?>;
                    });

                    jQuery( '#send_pause' ).on('click', function () {
                        if ( 1 == pause ) {
                            pause = 0;
                            jQuery( "#progressbar_text" ).html( '<?php echo _e( 'Senden', 'email-newsletter' ) ?>' );
                            jQuery( this ).val( '<?php echo _e( "Pause", 'email-newsletter' ) ?>' );
                            jQuery( this ).send_email();
                        } else {
                            pause = 1;
                            jQuery( "#progressbar_text" ).html( '<?php echo _e( 'Pause', 'email-newsletter' ) ?>' );
                            jQuery( this ).val( '<?php echo _e( "Fortsetzen", 'email-newsletter' ) ?>' );
                        }

                    });

                    function stopOnError(message) {
                        pause = 1;
                        jQuery('#send_pause, #send_cron').prop('disabled', true);
                        jQuery('#progressbar_text').text(<?php echo wp_json_encode( __( 'Versand angehalten', 'email-newsletter' ) ); ?>);
                        jQuery('#send_error').text(message + ' ' + <?php echo wp_json_encode( __( 'Der letzte Versandstatus kann unklar sein. Bitte prüfe die Versandliste und die Einstellungen, bevor Du fortsetzt.', 'email-newsletter' ) ); ?>).prop('hidden', false);
                    }

                    jQuery.fn.send_email = function ( ) {
                        if (inFlight) return;
                        inFlight = true;
                        jQuery('#send_cron').prop('disabled', true);
                        jQuery.ajax({
                            type: 'POST',
                            url: ajaxurl,
                            dataType: 'json',
                            data: { action: 'send_email_to_member', send_id: <?php echo intval( $send_id ); ?>, check_key: <?php echo wp_json_encode( isset( $_REQUEST['check_key'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['check_key'] ) ) : '' ); ?>, response_format: 'json' },
                            success: function( response ){
                                inFlight = false;
                                jQuery('#send_cron').prop('disabled', false);
                                if (!response || !response.success || !response.data) {
                                    stopOnError(response && response.data && response.data.message ? response.data.message : <?php echo wp_json_encode( __( 'Der Versand konnte nicht fortgesetzt werden.', 'email-newsletter' ) ); ?>);
                                    return;
                                }
                                var counts = response.data;
                                var total = counts.sent + counts.bounced + counts.waiting + counts.cron;
                                jQuery('#count_sent').text(counts.sent);
                                jQuery('#count_bounced').text(counts.bounced);
                                jQuery('#count_waiting').text(counts.waiting);
                                jQuery('#count_cron').text(counts.cron);
                                jQuery('#progressbar_value').val(total ? (counts.sent + counts.bounced) * 100 / total : 0);
                                if ( !counts.done ) {
                                    if ( 1 != pause )
                                        jQuery( this ).send_email();
                                } else {
                                     jQuery( "#send_pause" ).hide();
                                     jQuery( "#send_cron" ).hide();
                                     jQuery( "#progressbar_text" ).text(<?php echo wp_json_encode( __( 'Manuelle Warteschlange abgeschlossen', 'email-newsletter' ) ); ?>);
									 jQuery( "#send_cancel" ).val(<?php echo wp_json_encode( __( 'Zurück', 'email-newsletter' ) ); ?>);
                                }
                            },
                            error: function() {
                                inFlight = false;
                                stopOnError(<?php echo wp_json_encode( __( 'Die Verbindung zum Server ist fehlgeschlagen.', 'email-newsletter' ) ); ?>);
                            }
                        });
                    };

                    jQuery( this ).send_email();

                });

            </script>

        <?php
        } else {
        $send_check = $this->get_manual_send_check( intval( $newsletter_data['newsletter_id'] ) );
        ?>

        <form action="" method="post" id="send_form">
            <input type="hidden" name="_wpnonce" value="<?php echo esc_attr( $admin_action_nonce ); ?>">
            <input type="hidden" name="newsletter_id" value="<?php echo $newsletter_data["newsletter_id"];?>">
            <input type="hidden" name="cron" id="cron" value="<?php echo $rejected_send && isset( $_POST['cron'] ) && 'cron' === $_POST['cron'] ? 'cron' : ''; ?>">
            <input type="hidden" name="cron_time" id="cron_time" value="<?php echo $rejected_send && isset( $_POST['cron_time'] ) && 'cron_time' === $_POST['cron_time'] ? 'cron_time' : ''; ?>" />
            <input type="hidden" name="check_key" id="check_key" value="<?php echo $check_key; ?>">
            <input type="hidden" name="action" value="send">
            <?php if ( $send_check ) : ?>
                <input type="hidden" name="send_check_digest" value="<?php echo esc_attr( $send_check['digest'] ); ?>">
                <section class="notice notice-info" aria-labelledby="enews-send-check-heading">
                    <h3 id="enews-send-check-heading"><?php esc_html_e( 'Checkliste vor dem Versand', 'email-newsletter' ); ?></h3>
                    <p><?php esc_html_e( 'Geprüft wird der gespeicherte Newsletter. Bitte prüfe auch Empfänger, Vorschau, Test-Mail und Versandzeitpunkt.', 'email-newsletter' ); ?></p>
                    <p class="description"><?php esc_html_e( 'Der Inhalt wird beim Start übernommen; Betreff und Absender werden beim tatsächlichen Versand aus dem Newsletter gelesen.', 'email-newsletter' ); ?></p>
                    <p><?php esc_html_e( 'Betreff:', 'email-newsletter' ); ?> <strong><?php echo esc_html( $newsletter_data['subject'] ); ?></strong><br>
                        <?php esc_html_e( 'Absender:', 'email-newsletter' ); ?> <?php echo esc_html( $newsletter_data['from_name'] . ' <' . $newsletter_data['from_email'] . '>' ); ?></p>
                    <?php if ( $send_check['warnings'] ) : ?>
                        <ul>
                            <?php foreach ( $send_check['warnings'] as $warning ) : ?>
                                <li>⚠ <?php echo esc_html( $warning ); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else : ?>
                        <p><?php esc_html_e( 'Bei den automatischen Prüfungen wurden keine Hinweise gefunden. Links wurden nicht auf Erreichbarkeit geprüft.', 'email-newsletter' ); ?></p>
                    <?php endif; ?>
                    <p><label><input type="checkbox" name="send_check_confirmed" value="1" required> <?php esc_html_e( 'Ich habe die Checkliste und gegebenenfalls die Hinweise geprüft und möchte den Versand starten.', 'email-newsletter' ); ?></label></p>
                </section>
            <?php endif; ?>
            <table cellpadding="10" cellspacing="10" class="widefat post table_slim">
				<thead>
					<tr>
						<th>
							<?php _e( 'Wähle die Gruppen aus, an die Du die Nachricht senden möchtest:', 'email-newsletter' ) ?>
						</th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td>
    						<p>
                                <label><input type="checkbox" name="all_members" value="1" <?php checked( $rejected_send && isset( $_POST['all_members'] ) && '1' === $_POST['all_members'] ); ?> /> <strong><?php _e( 'Alle aktiven Mitglieder', 'email-newsletter' ) ?></strong> (<?php echo $this->get_count_members();?>)</label>
    						</p>
                            <p>
    							<?php
                                    $this->the_targets( 1, 1, 1, 1, $selected_targets );
                                ?>
                            </p>
                            <p class="description">
                                <?php _e( 'Bitte beachte, dass E-Mails nicht an abgemeldete Benutzer gesendet werden.', 'email-newsletter' ) ?>
                            </p>
                            <p>
                                <label>
                                    <input type="checkbox" name="dont_send_duplicate" value="1" <?php checked( ! $rejected_send || isset( $_POST['dont_send_duplicate'] ) ); ?> />
                                    <?php _e( "Sende nicht erneut an Personen, die diesen Newsletter bereits erhalten haben.", 'email-newsletter' ); ?>
                                </label>

                                <label>
                                    <input type="checkbox" name="send_to_bounced" value="1" <?php checked( $rejected_send && isset( $_POST['send_to_bounced'] ) ); ?> />
                                    <?php _e( "Sende an zurückgeprallte Mitglieder.", 'email-newsletter' ); ?>
                                </label>
                            </p>
						</td>
					</tr>
					<tr>
						<td>
                            <p>
                                <input class="button button-primary" type="submit" name="send" value="<?php echo _e( 'Newsletter jetzt senden', 'email-newsletter' ) ?>" />
                                <input class="button button-secondary" type="button" name="send" id="add_cron" value="<?php echo _e( 'Im Hintergrund senden (per CRON)', 'email-newsletter' ) ?>" />
                                <span id="timestamp">
                                    <?php _e( "Senden:", 'email-newsletter' ); ?> <b><?php _e( "So schnell wie möglich.", 'email-newsletter' ); ?></b>
                                </span>
                                <a href="#edit_timestamp" class="edit-timestamp" style="display: inline;">Bearbeiten</a>
                            </p>
                                <div id="timestampdiv">
                                    <div class="timestamp-wrap">
                                        <?php
                                        global $wp_locale;

                                        $time_adj = current_time('timestamp');
                                        $cur_jj = gmdate( 'd', $time_adj );
                                        $cur_mm = gmdate( 'm', $time_adj );
                                        $cur_aa = gmdate( 'Y', $time_adj );
                                        $cur_hh = gmdate( 'H', $time_adj );
                                        $cur_mn = gmdate( 'i', $time_adj );
                                        if ( $rejected_send ) {
                                            $cur_jj = isset( $_POST['jj'] ) ? zeroise( intval( $_POST['jj'] ), 2 ) : $cur_jj;
                                            $cur_mm = isset( $_POST['mm'] ) ? zeroise( intval( $_POST['mm'] ), 2 ) : $cur_mm;
                                            $cur_aa = isset( $_POST['aa'] ) ? intval( $_POST['aa'] ) : $cur_aa;
                                            $cur_hh = isset( $_POST['hh'] ) ? zeroise( intval( $_POST['hh'] ), 2 ) : $cur_hh;
                                            $cur_mn = isset( $_POST['mn'] ) ? zeroise( intval( $_POST['mn'] ), 2 ) : $cur_mn;
                                        }

                                        $month = "";
                                        for ( $i = 1; $i < 13; $i = $i +1 ) {
                                            $monthnum = zeroise($i, 2);
                                            $month .= "\t\t\t" . '<option value="' . $monthnum . '"';
                                            if ( $i == $cur_mm )
                                                $month .= ' selected="selected"';
                                            /* translators: 1: month number (01, 02, etc.), 2: month abbreviation */
                                            $month .= '>' . sprintf( __( '%1$s-%2$s' ), $monthnum, $wp_locale->get_month_abbrev( $wp_locale->get_month( $i ) ) ) . "</option>\n";
                                        }
                                        ?>
                                        <select id="mm" name="mm">
                                            <?php echo $month; ?>
                                        </select>
                                        <input type="text" id="jj" name="jj" value="<?php echo $cur_jj; ?>" size="2" maxlength="2" autocomplete="off">,
                                        <input type="text" id="aa" name="aa" value="<?php echo $cur_aa; ?>" size="4" maxlength="4" autocomplete="off"> @
                                        <input type="text" id="hh" name="hh" value="<?php echo $cur_hh; ?>" size="2" maxlength="2" autocomplete="off"> :
                                        <input type="text" id="mn" name="mn" value="<?php echo $cur_mn; ?>" size="2" maxlength="2" autocomplete="off">
                                    </div>
                                    <p>
                                        <a href="#edit_timestamp" class="save-timestamp button"><?php _e( "Setzen", 'email-newsletter' ); ?></a>
                                        <a href="#edit_timestamp" class="cancel-timestamp"><?php _e( "Abbrechen/Zurücksetzen", 'email-newsletter' ); ?></a>
                                    </p>
                                </div>
                        </td>
                    </tr>
				</tbody>
            </table>

        </form>

        <?php
            $sends = $this->get_sends( $_REQUEST['newsletter_id'] );
            $total = array ( 'send' => 0, 'cron' => 0, 'sent' => 0, 'bounced' => 0, 'opened' => 0 );
        ?>

        <h3><?php _e( 'Vorheriges Senden:', 'email-newsletter' ) ?></h3>

        <table width="700px" class="widefat post" id="send_list" style="width:95%;">
            <thead>
                <tr>
                    <th>
                        <?php _e( 'Startdatum', 'email-newsletter' ) ?>
                    </th>
                    <th>
                        <?php _e( 'Warten auf Versand (manuell)', 'email-newsletter' ) ?>
                    </th>
                    <th>
                        <?php _e( 'Warten auf Versand (cron)', 'email-newsletter' ) ?>
                    </th>
                    <th>
                        <?php _e( 'Gesendet an', 'email-newsletter' ) ?>
                    </th>
                    <th>
                        <?php _e( 'Geöffnet', 'email-newsletter' ) ?>
                    </th>
                    <th>
                        <?php _e( 'Unzustellbar', 'email-newsletter' ) ?>
                    </th>
                    <th>
                        <?php _e( 'Aktionen', 'email-newsletter' ) ?>
                    </th>
                </tr>
            </thead>
        <?php
        $i = 0;
        if ( $sends ) {
		?>
			<tbody>
		<?php
            foreach( $sends as $send ) {
                if ( $i % 2 == 0 )
                    echo "<tr class='alternate'>";
                else
                    echo "<tr class='' >";

                $i++;
        ?>
                <td style="vertical-align: middle;">
                   <?php echo get_date_from_gmt(date('d.m.Y H:i:s', $send['start_time'])); ?>
                </td>
                <td style="vertical-align: middle;">
                    <?php
                        echo $send['count_send_members'];
                        $total['send'] += $send['count_send_members'];
                    ?>
                </td>
                <td style="vertical-align: middle;">
                    <?php
                        echo $send['count_send_cron'];
                        if(is_numeric($send['status']))
                            echo ' <small>('.get_date_from_gmt(date('d.m.Y H:i:s', $send['status'])).')</small>';
                        $total['cron'] += $send['count_send_cron'];
                    ?>
                </td>
                <td style="vertical-align: middle;">
                    <?php
                        echo $send['count_sent'];
                        $total['sent'] += $send['count_sent'];
                    ?>
                </td>
                <td style="vertical-align: middle;">
                    <?php
                        echo $send['count_opened'];
                        $total['opened'] += $send['count_opened'];
                    ?>
                </td>
                <td style="vertical-align: middle;">
                    <?php
                        echo $send['count_bounced'];
                        $total['bounced'] += $send['count_bounced'];
                    ?>
                </td>
                <td style="vertical-align: middle; width: 250px;">
                <?php
                    if ( 0 < $send['count_send_cron'] ) :
                ?>
                        <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'page' => $_REQUEST['page'], 'newsletter_action' => 'send_newsletter', 'cron' => 'remove_from_cron', 'newsletter_id' => $newsletter_data["newsletter_id"], 'send_id' => $send['send_id'] ), admin_url( 'admin.php' ) ), 'enewsletter_admin_action' ) ); ?>">
                            <input class="button button-secondary" type="button" value="<?php echo _e( "Aus der CRON-Liste entfernen", 'email-newsletter' ) ?>" />
                        </a>
                <?php
                    endif;

                    if ( 0 < $send['count_send_members'] ) :
                ?>
                        <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'page' => $_REQUEST['page'], 'newsletter_action' => 'send_newsletter', 'cron' => 'add_to_cron', 'newsletter_id' => $newsletter_data["newsletter_id"], 'send_id' => $send['send_id'] ), admin_url( 'admin.php' ) ), 'enewsletter_admin_action' ) ); ?>">
                            <input class="button button-secondary" type="button" value="<?php echo _e( "Zur CRON-Liste hinzufügen", 'email-newsletter' ) ?>" />
                        </a>
                        <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'page' => $_REQUEST['page'], 'newsletter_action' => 'send_newsletter', 'newsletter_id' => $newsletter_data["newsletter_id"], 'send_id' => $send['send_id'], 'check_key' => $check_key ), admin_url( 'admin.php' ) ), 'enewsletter_admin_action' ) ); ?>">
                            <input class="button button-primary" type="button" value="<?php _e( 'Weiter mit dem Versand', 'email-newsletter' ) ?>" />
                        </a>
                <?php
                    endif;
                ?>
                </td>
            </tr>
        <?php
            }
		?>
			</tbody>
		<?php
		}
        ?>
            <thead>
                <tr>
                    <th>
                        <?php _e( 'Gesamt:', 'email-newsletter' ) ?>
                    </th>
                    <th>
                        <?php echo $total['send']; ?>
                    </th>
                    <th>
                       <?php echo $total['cron']; ?>
                    </th>
                    <th>
                        <?php echo $total['sent']; ?>
                    </th>
                    <th>
                        <?php echo $total['opened']; ?>
                    </th>
                    <th>
                        <?php echo $total['bounced']; ?>
                    </th>
                    <th>
                    </th>
                </tr>
            </thead>
        </table>

        <?php } ?>

    </div><!--/wrap-->