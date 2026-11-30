<?php
/**
* Plugin functions class
**/
class Email_Newsletter_functions {

    /**
     * checks that current page is e-newsletter's page
     **/
    function is_enewsletter_page ( $page = '' ) {
        switch ( $page ) {
            case 'newsletters':
            case 'newsletters-dashboard':
            case 'newsletters-groups':
            case 'newsletters-members':
            case 'newsletters-subscribes':
            case 'newsletters-settings':
            case 'newsletters-builder-v2':
            case 'newsletters-new':
            case 'newsletters-campaigns':
            case 'newsletters-campaign-edit':
            case 'newsletters-campaign-stats':
            case 'newsletters-logs':
                return 1;
                break;
            case 'unsubscribe_page':
                if ( 1 == get_query_var( 'unsubscribe_page' ) )
                    return 1;
                else
                    return 0;
                break;
            case 'subscribe_page':
                if ( 1 == get_query_var( 'subscribe_page' ) )
                    return 1;
                else
                    return 0;
                break;
            case 'view_newsletter':
                if ( 1 == get_query_var( 'view_newsletter' ) )
                    return 1;
                else
                    return 0;
                break;
            default:
                return 0;
        }
    }

    function get_default_builder_var($type='') {
        switch($type) {
            case 'email_title':
                $return = (defined('BUILDER_DEFAULT_EMAIL_TITLE') ? BUILDER_DEFAULT_EMAIL_TITLE : 'Standard-E-Mail-Titel' );
                break;
            case 'branding_html':
                $return = ( isset( $this->settings['branding_html'] ) ? (string) $this->settings['branding_html'] : '' );
                break;
            default:
                $return = '';
                break;
        }
        return apply_filters('email_newsletter_get_default_builder_var',$return,$type);
    }

    /**
     * Generate Unsubscribe code
     **/
    function gen_unsubscribe_code($wp_only_user = 0) {
        $now = time();
        $unsubscribe_code = substr( $now, strlen( $now ) - 3, 3 ) . substr( md5( uniqid( rand(), true ) ), 0, 8 ) . substr( md5( $now . rand() ), 0, 4);

        if($wp_only_user)
            $unsubscribe_code = 'wp'.substr($unsubscribe_code, 2);

        return $unsubscribe_code;
    }

    /**
     * Checking of duplicate send
     **/
    function check_duplicate_send( $newsletter_id, $member_id = 0, $wp_only_user_id = 0, $return_results = 0 ) {
        global $wpdb;

        if(empty($member_id) && is_numeric($wp_only_user_id) && $wp_only_user_id > 0) {
            $type = 'wp_only_user_id';
            $id = $wp_only_user_id;
        }
        else {
            $type = 'member_id';
            $id = $member_id;
        }

        $result = $wpdb->get_row( $wpdb->prepare( "SELECT b.send_id FROM {$this->tb_prefix}enewsletter_send a, {$this->tb_prefix}enewsletter_send_members b WHERE a.newsletter_id = %d AND a.send_id = b.send_id AND b.{$type} = %d ", $newsletter_id, $id ), "ARRAY_A");
        if ( 0 < $result )
            if ( $return_results == 0 )
                return true;
            else
                return $result;
        else
            return false;
    }

    /**
     * Checking for x send status
     **/
    function check_bounced_send( $newsletter_id, $member_id ) {
        global $wpdb;
        $result_bounced = $wpdb->get_row( $wpdb->prepare( "SELECT b.send_id FROM {$this->tb_prefix}enewsletter_send a, {$this->tb_prefix}enewsletter_send_members b WHERE a.newsletter_id = %d AND a.send_id = b.send_id AND b.member_id = %d AND b.status = 'bounced'", $newsletter_id, $member_id ), "ARRAY_A");
        if ( $result_bounced ){
            $result_sent = $wpdb->get_row( $wpdb->prepare( "SELECT b.send_id FROM {$this->tb_prefix}enewsletter_send a, {$this->tb_prefix}enewsletter_send_members b WHERE a.newsletter_id = %d AND a.send_id = b.send_id AND b.member_id = %d AND b.status = 'sent'", $newsletter_id, $member_id ), "ARRAY_A");
            if(!$result_sent)
                return true;
        }
        else
            return false;
    }

    /**
     * Get count of sent email by newsletter_id or for all newsletters
     **/
     function get_count_stats( $newsletter_id = '' ) {
        global $wpdb;
        $stats = $wpdb->get_row( "SELECT SUM(sent) AS sent, SUM(bounced) AS bounced, SUM(opened) AS opened FROM {$this->tb_prefix}enewsletter_members", "ARRAY_A");
        return $stats;
    }

    /**
     * Get count of all groups
     **/
     function get_count_groups() {
        global $wpdb;
        $count = $wpdb->get_row( "SELECT Count(group_id) FROM {$this->tb_prefix}enewsletter_groups", "ARRAY_A");
        return $count['Count(group_id)'];
    }

    /**
     * Get count of all members
     **/
     function get_count_members() {
        global $wpdb;
        $count = $wpdb->get_row( "SELECT Count(member_id) FROM {$this->tb_prefix}enewsletter_members WHERE unsubscribe_code != ''", "ARRAY_A");
        return $count['Count(member_id)'];
    }

    /**
     * Get count send member
     **/
    function get_count_send_members( $send_id = '', $status = 'waiting_send' ) {
        global $wpdb;
        if ( '' === $send_id )
            $count = $wpdb->get_row( $wpdb->prepare( "SELECT Count(*) AS count FROM {$this->tb_prefix}enewsletter_send_members WHERE status = %s", $status ), "ARRAY_A");
        elseif ( 'by_cron' == $status )
            $count = $wpdb->get_row( $wpdb->prepare( "SELECT Count(*) AS count FROM {$this->tb_prefix}enewsletter_send_members WHERE send_id = %d AND (status = 'by_cron' OR status >0)", $send_id ), "ARRAY_A");
        else
            $count = $wpdb->get_row( $wpdb->prepare( "SELECT Count(*) AS count FROM {$this->tb_prefix}enewsletter_send_members WHERE send_id = %d AND status = %s", $send_id, $status ), "ARRAY_A");

        return $count['count'];
    }

    /**
     * Get All Sends
     **/
    function get_sends( $newsletter_id ) {
        global $wpdb;
        $query = $wpdb->prepare(
                    "SELECT
                    A.*,
                    MIN(B.status) AS 'status',
                    SUM(if(B.status = 'bounced', 1, 0)) AS 'count_bounced',
                    SUM(if(B.status = 'sent', 1, 0)) AS 'count_sent',
                    SUM(if(B.status = 'waiting_send', 1, 0)) AS 'count_send_members',
                    SUM(if(B.status = 'by_cron'  OR concat('',B.status * 1) = B.status, 1, 0)) AS 'count_send_cron',
                    SUM(if(B.opened_time > 0, 1, 0)) AS 'count_opened'
                    FROM {$this->tb_prefix}enewsletter_send A
                    LEFT JOIN {$this->tb_prefix}enewsletter_send_members B
                    ON (A.send_id = B.send_id)
                    WHERE A.newsletter_id = %d
                    GROUP BY A.send_id
                    ORDER BY start_time DESC
                    ", $newsletter_id );
        $results = $wpdb->get_results($query, "ARRAY_A");

        foreach ($results as $key => $result)
            if($result['send_id'] === NULL)
                unset($results[$key]);

        return $results;
    }

    /**
     * get member id by unsubscribe code
     **/
    function get_member_id_by_code( $code ) {
        global $wpdb;
        $member_id = $wp_only_user_id = 0;

        $is_wp = substr($code, 0, 2);
        if($is_wp == 'wp') {
            $is_wp = true;
            $result = $wpdb->get_row( $wpdb->prepare( "SELECT user_id FROM $wpdb->usermeta WHERE meta_key = 'email_newsletter_unsubscribe_code' AND meta_value = %s", $code ), "ARRAY_A" );
            $wp_only_user_id = $result['user_id'];
        }
        else {
            $is_wp = false;
            $result = $wpdb->get_row( $wpdb->prepare( "SELECT member_id FROM {$this->tb_prefix}enewsletter_members WHERE unsubscribe_code = %s", $code ), "ARRAY_A" );
            $member_id = $result['member_id'];
        }

        return array('member_id' => $member_id, 'wp_only_user_id' => $wp_only_user_id);
    }

    /**
     * get member id by unsubscribe code
     **/
    function get_member_by_join_date( $time ) {
        global $wpdb;
        $member_id = $wp_only_user_id = 0;

        $result = $wpdb->get_row( $wpdb->prepare( "SELECT member_id FROM {$this->tb_prefix}enewsletter_members WHERE join_date = %d", $time ), "ARRAY_A" );
        if(isset($result['member_id']) && $result['member_id'] > 0)
            $member_id = $result['member_id'];

        if($member_id == 0) {
            $time = date("d.m.Y H:i:s", $time);
            $result = $wpdb->get_row( $wpdb->prepare( "SELECT ID FROM $wpdb->users WHERE user_registered = %s", $time ), "ARRAY_A" );
            if(isset($result['ID']) && $result['ID'] > 0)
            $wp_only_user_id = $result['ID'];
        }

        return array('member_id' => $member_id, 'wp_only_user_id' => $wp_only_user_id);
    }

    /**
     * get member id by unsubscribe code
     **/
    function get_member_by_email( $email ) {
        global $wpdb;
        return  $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->tb_prefix}enewsletter_members WHERE member_email = %s", $email ), "ARRAY_A" );
    }

    /**
     * Get member id of wp user
     **/
    function get_members_by_wp_user_id( $wp_user_id, $blog_id = '', $subscribed = 0 ) {
        global $wpdb;

        if ( ! empty( $blog_id ) && 1 < intval( $blog_id ) ) {
            $tb_prefix = $wpdb->base_prefix . intval( $blog_id ) . '_';
        } else {
            $tb_prefix = ! empty( $this->tb_prefix ) ? $this->tb_prefix : $wpdb->base_prefix;
        }

        if ( $subscribed ) {
            $subscribed = " AND unsubscribe_code != ''";
        } else {
            $subscribed = "";
        }

        $member = $wpdb->get_row( $wpdb->prepare( "SELECT member_id FROM {$tb_prefix}enewsletter_members WHERE wp_user_id = %d" . $subscribed, $wp_user_id ), "ARRAY_A" );

        return ( is_array( $member ) && isset( $member['member_id'] ) ) ? $member['member_id'] : 0;
    }

    /**
     * Get all members of Group
     **/
    function get_members_of_group( $group_id, $limit = '', $unsubscribed = '' ) {
        global $wpdb;
        $members = NULL;
        if($unsubscribed)
            $unsubscribed = " AND B.unsubscribe_code != ''";
        $results = $wpdb->get_results( $wpdb->prepare( "SELECT A.member_id FROM {$this->tb_prefix}enewsletter_member_group A INNER JOIN {$this->tb_prefix}enewsletter_members B ON A.member_id = B.member_id WHERE A.group_id = %d" . $unsubscribed . $limit , $group_id ), "ARRAY_A" );
        foreach( $results as $member ){
            $members[] = $member['member_id'];
        }
        return $members;
    }

    /**
     * Get all subscribers of a M2 Membership.
     *
     * M2 stores subscriptions as custom post type using post-meta values.
     * So we need to have a join to the posts/postmeta tables to fetch details
     * on active subscriptions.
     **/
    function get_members_of_membership2( $membership_id, $count = 0 ) {
        if(!$count) {
            $membership_users = MS_Model_Relationship::get_subscriptions(
                array(
                    'membership_id' => $membership_id,
                    'status' 	=> 'valid',
                )
            );

            $wp_users = array();
            foreach($membership_users as $membership_user) {
                $wp_users[] = $membership_user->user_id;
            }

            return $wp_users;
        }
        else {
            $count = MS_Model_Relationship::get_subscription_count(
                array(
                    'membership_id' => $membership_id,
                    'status' 	=> 'valid',
                )
            );

            return $count;
        }
    }

    /**
     * Get all members of membership
     * @deprecated The Membership plugin was replaced by M2 (above)
     **/
    function get_members_of_membership( $level_id, $count = 0 ) {
        global $wpdb;

        if(!function_exists('membership_db_prefix'))
            return false;

        $table = membership_db_prefix($wpdb, 'membership_relationships');
        $arg['inner_join'] = "{$table} MR ON A.wp_user_id = MR.user_id";
        $arg['where'] = $wpdb->prepare('MR.level_id = %d AND A.unsubscribe_code != ""', $level_id);
        $members = $this->get_members( $arg, $count, 0);

        return $members;
    }

   /**
     * Get member by ID
     **/
    function get_member( $member_id ) {
        global $wpdb;
        $member =  $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->tb_prefix}enewsletter_members WHERE member_id = %d", $member_id ), "ARRAY_A" );

        if($member) {
            $member['member_email'] = str_replace(' ', '', $member['member_email']);
            $member['member_email'] = str_replace("\t", '', $member['member_email']);

            $member['member_nicename'] = $member['member_fname'];
            $member['member_nicename'] .= $member['member_lname'] ? ' ' . $member['member_lname'] : '';

            if ( $member['member_info'] ) {
                $member =  array_merge ( $member, unserialize( $member['member_info'] ) );
                unset( $member['member_info'] );
            }
            return $member;
        }

        return 0;
    }

    /**
     * Get all members
     **/
    function get_members( $arg = "", $count = 0, $details = 0, $tb_prefix = '') {
        global $wpdb;
        if(empty($tb_prefix))
            $tb_prefix = $this->tb_prefix;

        $where      = "";
        $orderby    = "";
        $limit      = "";
        $left_join  = "";
        $inner_join = "";

        if ( isset( $arg['where'] ) && !empty( $arg['where'] ) ) {
            $where = "WHERE ". $arg['where'];
        }

        if ( isset( $arg['inner_join'] ) && !empty( $arg['inner_join'] ) ) {
            $inner_join= "INNER JOIN ". $arg['inner_join'];
        }

        if ( isset( $arg['left_join'] ) && !empty( $arg['left_join'] ) ) {
            $inner_join= "LEFT JOIN ". $arg['left_join'];
        }

        if ( isset( $arg['limit'] ) && !empty( $arg['limit'] ) ) {
            $limit = $arg['limit'];
        }

        $allowed_order_by = array('member_email', 'member_fname', 'join_date', 'count_sent', 'count_bounced', 'count_opened', 'sent', 'bounced', 'opened');
        if ( isset( $arg['orderby'] ) && in_array($arg['orderby'], $allowed_order_by) ) {
            $orderby = "ORDER BY ". $arg['orderby'];
            if ( $arg['order'] == 'asc' || $arg['order'] == 'desc' )
                $orderby .= " ". $arg['order'];
        }
        if($count == 1)
            $select =
            "SELECT COUNT(*)";
        else
            $select =
            "SELECT A.*";

        //this seems to only be used to migrate
        if($details == 1) {
            $details = ",
            SUM(if(B.status = 'bounced', 1, 0)) AS 'count_bounced',
            SUM(if(B.status = 'sent', 1, 0)) AS 'count_sent',
            SUM(if(B.opened_time > 0, 1, 0)) AS 'count_opened'
            ";
            $left_join = "LEFT JOIN {$tb_prefix}enewsletter_send_members B ON (A.member_id = B.member_id)";
        }
        else
            $details = "";

        $query = $select." ".$details." FROM {$tb_prefix}enewsletter_members A ".$left_join." ".$inner_join." " .$where." GROUP BY A.member_id ".$orderby." " .$limit;
        $results = $wpdb->get_results($query, "ARRAY_A");

        if($count == 1)
            return (is_array($results) || $results instanceof Countable) ? count($results) : 0;
        else
            return is_array($results) ? $results : array();
    }

    /**
     * Creates or merges users
     **/
    function create_update_member_user($wp_user_id = '', $member_data = array(), $subscribe = '', $force_data = 0) {
        global $wpdb;
        $member_results = array();

        //remove spaces and tabs from email
        $member_data['member_email'] = isset($member_data['member_email']) ? str_replace(array("\n", "\r", "\t", " "), "", $member_data['member_email']) : '';

        if( is_email($member_data['member_email']) || is_numeric($wp_user_id) || ( isset($member_data['member_id']) && is_numeric($member_data['member_id']) ) ) {
            $member_possible_data = array('member_id', 'wp_user_id', 'member_fname', 'member_lname', 'member_email', 'unsubscribe_code', 'member_info');
            foreach ($member_possible_data as $data)
                if(!isset($member_data[$data]))
                    $member_data[$data] = '';

            if(is_numeric($wp_user_id)) {
                $user = get_userdata( $wp_user_id );
                $member_id = $this->get_members_by_wp_user_id( $wp_user_id );
                $member_email = $user->user_email;
                if($member_id)
                    $member_data['member_id'] = $member_id;
                if($member_email && empty($member_data['member_email']))
                    $member_data['member_email'] = $member_email;
            }
            if(is_numeric($member_data['member_id'])) {
                $member = $this->get_member($member_data['member_id']);
                if(empty($user))
                    $user = get_userdata( $member['wp_user_id'] );
            }

            if(is_email($member_data['member_email'])) {
                if(empty($user))
                    $user = get_user_by( 'email', $member_data['member_email'] );
                if(empty($member))
                    $member = $this->get_member_by_email($member_data['member_email']);
            }

            if ( !empty($member) ) {
                $member_results[] = 'member_exists';

                if(empty($member_data['wp_user_id']) && !empty($member['wp_user_id']))
                    $member_data['wp_user_id'] = $member['wp_user_id'];
                if(empty($member_data['member_fname']) && !empty($member['member_fname']))
                    $member_data['member_fname'] = $member['member_fname'];
                if(empty($member_data['member_lname']) && !empty($member['member_lname']))
                    $member_data['member_lname'] = $member['member_lname'];
                if(empty($member_data['member_email']) && !empty($member['member_email']))
                    $member_data['member_email'] = $member['member_email'];
                if(empty($member_data['member_info']) && !empty($member['member_info']))
                    $member_data['member_info'] = $member['member_info'];

                if(!empty($member['unsubscribe_code']))
                    $member_data['unsubscribe_code'] = $member['unsubscribe_code'];

                if( is_numeric($member['member_id']) )
                    $member_data['member_id'] = $member['member_id'];
            }

            if ( !empty($user) && $force_data == 0 ) {
                $member_results[] = 'user_exists';

                $member_data['wp_user_id'] = $user->ID;

                if(!empty($user->user_firstname)) {
                    $member_data['member_fname'] = $user->user_firstname;
                    if(!empty($user->user_lastname))
                        $member_data['member_lname'] = $user->user_lastname;
                }
                elseif(!empty($user->nickname)) {
                    $member_data['member_fname'] = $user->nickname;
                    $member_data['member_lname'] = '';
                }

                if(!empty($user->user_email))
                    $member_data['member_email'] = $user->user_email;

                if(isset($member['member_id']))
                    $member_data['member_id'] = $member['member_id'];
            }

            if($subscribe == 1 && $member_data['unsubscribe_code'] == '')
                $member_data['unsubscribe_code'] = $this->gen_unsubscribe_code();
            elseif($subscribe === 0)
                $member_data['unsubscribe_code'] = '';

            //if email - do the magic!
            if(is_email($member_data['member_email'])) {
                if ( is_numeric($member_data['member_id']) ) {
                    $result = $wpdb->query( $wpdb->prepare( "UPDATE {$this->tb_prefix}enewsletter_members SET
                    wp_user_id = %d,
                    member_fname = %s,
                    member_lname = %s,
                    member_email = %s,
                    member_info = %s,
                    unsubscribe_code = %s
                    WHERE member_id = %d
                    ", $member_data['wp_user_id'], $member_data['member_fname'], $member_data['member_lname'], $member_data['member_email'], $member_data['member_info'], $member_data['unsubscribe_code'], $member_data['member_id'] ) );

                    if($result)
                        $member_results[] = 'member_updated';
                    else
                        $member_results[] = 'problem_updating_member';
                }
                else {
                    $result = $wpdb->query( $wpdb->prepare( "INSERT INTO {$this->tb_prefix}enewsletter_members SET
                        wp_user_id = %d,
                        member_fname = %s,
                        member_lname = %s,
                        member_email = %s,
                        join_date = %d,
                        sent = 0,
                        opened = 0,
                        bounced = 0,
                        member_info = %s,
                        unsubscribe_code = %s
                     ", $member_data['wp_user_id'], $member_data['member_fname'], $member_data['member_lname'], $member_data['member_email'], time(), $member_data['member_info'], $member_data['unsubscribe_code'] ) );

                    if($result) {
                        $member_results[] = 'member_inserted';
                        $member_data['member_id'] = $wpdb->insert_id;
                    }
                    else
                        $member_results[] = 'problem_inserting_member';
                }
            }
        }

        if($result) {
            $member_data['results'] = $member_results;
            do_action("enewsletter_create_update_member_user", $member_data);
            return $member_data;
        }
        else
            return 0;
    }

    function plus_one_member_stats($member_id, $type) {
        global $wpdb;

        $allowed_types = array('sent', 'bounced', 'opened');
        if(in_array($type, $allowed_types)){
            $query = $wpdb->prepare(
                "UPDATE {$this->tb_prefix}enewsletter_members SET
                {$type} = {$type} + 1
                WHERE member_id = %d",
                $member_id
            );
            $result = $wpdb->query($query);
        }
    }

    function get_global_wp_user_ids() {
        global $wpdb;

        $results = $wpdb->get_results( "SELECT DISTINCT user_id FROM $wpdb->usermeta WHERE meta_key LIKE '%capabilities' AND meta_value LIKE '%administrator%' GROUP BY user_id", ARRAY_A );
        foreach ($results as $result) {
            $user_id = $result['user_id'];
            $is_unsubscribed = $wpdb->get_results( "SELECT user_id FROM $wpdb->usermeta WHERE meta_key = 'email_newsletter_unsubscribe_code' AND meta_value = 'unsubscribed' AND user_id = $user_id" );
            if(!$is_unsubscribed)
                $return[] = $user_id;
        }

        return $return;
    }

    function get_wp_user_only($wp_user_id) {
        $unsubscribe = get_user_meta($wp_user_id, 'email_newsletter_unsubscribe_code', true);
        if(empty($unsubscribe)) {
            $unsubscribe = $this->gen_unsubscribe_code(1);
            update_user_meta( $wp_user_id, 'email_newsletter_unsubscribe_code', $unsubscribe );
        }
        $return['unsubscribe_code'] = $unsubscribe;

        if($unsubscribe != 'unsubscribed') {
            $user_info = get_userdata($wp_user_id);

            $return['member_id'] = 0;
            $return['member_email'] = $user_info->user_email;
            $return['wp_user_id'] = 0;
            $return['wp_only_user_id'] = $user_info->ID;
            $return['join_date'] = strtotime($user_info->user_registered);

            if(!empty($user_info->user_firstname)) {
                $return['member_nicename'] = $user_info->user_firstname;
                if(!empty($user_info->user_lastname))
                    $return['member_nicename'] .= ' '.$user_info->user_lastname;
            }
            elseif(!empty($user_info->nickname)) {
                $return['member_nicename'] = $user_info->nickname;
            }

            return $return;
        }

        return 0;
    }
    /**
     * Get target groups
     **/
    function the_targets($single_list_echo = 1, $groups = 1, $roles = 1, $membership = 1, $selected_targets = array()) {
        global $wpdb;
        $targets = array();
        $targets_echo = array();

        if($groups) {
            $groups = $this->get_groups();

            if (is_array($groups)) {
                foreach ($groups as $group) {
                    $members = $this->get_members_of_group( $group['group_id'], '', 1 );
                    $count = is_array($members) || $members instanceof Countable ? count($members) : 0;
                    if($count) {
                        $targets['groups']['name'] = __( 'eNewsletter Groups', 'email-newsletter' );
                        $selected = isset( $selected_targets['groups'] ) && is_array( $selected_targets['groups'] ) && in_array( (string) $group['group_id'], array_map( 'strval', $selected_targets['groups'] ), true );
                        $targets['groups'][] = '<label><input type="checkbox" name="target[groups][]" value="'.esc_attr( $group['group_id'] ).'"' . checked( $selected, true, false ) . '> '.esc_html( $group['group_name'] ).' ('.$count.')</input></label>';
                    }
                }
            }
        }

        if($membership){
            if (class_exists('MS_Plugin')) {
                // Support for the Membership 2 plugin.
                $api = MS_Plugin::$api;
                $memberships = $api->list_memberships();
                if (is_array($memberships) && count($memberships)) {
                    $targets['m2'] = array();
                    $targets['m2']['name'] = __( 'Membership 2 Subscribers', 'email-newsletter' );
                    foreach ($memberships as $membership) {
                        $count = $this->get_members_of_membership2($membership->id, 1);
                        $targets['m2'][] = sprintf(
                            '<label><input type="checkbox" name="target[m2][]" value="%2$s" %4$s /> %1$s (%3$s)</label>',
                            esc_html( $membership->name ),
                            esc_attr( $membership->id ),
                            $count,
                            checked( isset( $selected_targets['m2'] ) && is_array( $selected_targets['m2'] ) && in_array( (string) $membership->id, array_map( 'strval', $selected_targets['m2'] ), true ), true, false )
                        );
                    }
                }
            } elseif (function_exists('membership_db_prefix')) {
                // Support for old Membership1 plugin (deprecated).
                $prefix = membership_db_prefix($wpdb, 'membership_levels');
                $membership_levels = $wpdb->get_results("SELECT * FROM {$prefix} WHERE level_active = 1", "ARRAY_A");
                if (is_array($membership_levels)) {
                    foreach ($membership_levels as $membership_level) {
                        $count = $this->get_members_of_membership($membership_level, 1);
                        if($count) {
                            $targets['membership_levels']['name'] = __( 'PS Membership Plugin Levels', 'email-newsletter' );
                            $selected = isset( $selected_targets['membership_levels'] ) && is_array( $selected_targets['membership_levels'] ) && in_array( (string) $membership_level['id'], array_map( 'strval', $selected_targets['membership_levels'] ), true );
                            $targets['membership_levels'][] = '<label><input type="checkbox" name="target[membership_levels][]" value="'.esc_attr( $membership_level['id'] ).'"' . checked( $selected, true, false ) . '> '.esc_html( $membership_level['level_title'] ).' ('.$count.')</input></label>';
                        }
                    }
                }
            }
        }

        if(1 == $wpdb->blogid && class_exists('ProSites') && 0 == 1) {
            $psts_levels = get_site_option( 'psts_levels' );
            foreach ($psts_levels as $psts_level_id => $psts_level) {
                $targets['psts_levels'][] = '<label><input type="checkbox" name="target[prosite_levels][]" value="'.$psts_level_id.'"> '.$psts_level['name'].'</input></label>';
            }
        }

        if($roles) {
            $roles = $this->get_roles();
            foreach ($roles as $role_id => $role) {
                $targets['roles']['name'] = __( 'ClassicPress Benutzerrollen', 'email-newsletter' );
                $selected = isset( $selected_targets['roles'] ) && is_array( $selected_targets['roles'] ) && in_array( (string) $role_id, array_map( 'strval', $selected_targets['roles'] ), true );
                $targets['roles'][] = '<label><input type="checkbox" name="target[roles][]" value="'.esc_attr( $role_id ).'"' . checked( $selected, true, false ) . '> '.esc_html( $role['name'] ).'</input></label>';
            }
        }

        if(1 == $wpdb->blogid && function_exists('is_multisite') && is_multisite()) {
            $ids = $this->get_global_wp_user_ids();
            $count = (is_array($ids) || $ids instanceof Countable) ? count($ids) : 0;
            if($count) {
                $targets['site_admins'][] = '<label><input type="checkbox" name="target[site_admins]" value="yes"' . checked( isset( $selected_targets['site_admins'] ) && 'yes' === $selected_targets['site_admins'], true, false ) . '> <strong>'.__( 'Administratoren aller Webseiten', 'email-newsletter' ).'</strong> ('.$count.')</input></label>';
            }
        }

        if($single_list_echo) {
            foreach ($targets as $type) {
                if(isset($type['name']))
                    $type['name'] = '<strong>'.$type['name'].':</strong>';
                $targets_echo[] = implode('<br/>', $type);
            }

            echo implode('<br/><br/>', $targets_echo);
        }
        else
            return $targets;
    }

    /**
     * Get user roles
     **/
    function get_roles() {
        global $wp_roles;

        $roles = $wp_roles->roles;
        foreach($roles as $role_id => $role)
            if( count(get_users(array('role' => $role_id))) == 0 )
                unset($roles[$role_id]);

        $email_newsletter_wp_roles = apply_filters('email_newsletter_wp_roles', $roles);

        return $email_newsletter_wp_roles;
    }

    /**
     * Get all data of all groups
     **/
      function get_groups($only_public = 0) {
        global $wpdb;

        $public = ($only_public) ? ' WHERE public = 1' : '';

          $groups = $wpdb->get_results( "SELECT * FROM {$this->tb_prefix}enewsletter_groups".$public, "ARRAY_A");
          $groups = apply_filters( 'email_newsletter_get_groups', $groups );

          return is_array($groups) ? $groups : array();
    }

    /**
     * Get all data of one group
     **/
     function get_group_by_id( $group_id ) {
        global $wpdb;
        $result =  $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->tb_prefix}enewsletter_groups WHERE group_id = %d", $group_id ), "ARRAY_A" );
        $result = apply_filters( 'get_group_by_id', $result );
        return $result;
    }

    /**
     * Get all groups for memeber
     **/
     function get_memeber_groups( $member_id ) {
        global $wpdb;
        $groups = array();
        $results = $wpdb->get_results( $wpdb->prepare( "SELECT group_id FROM {$this->tb_prefix}enewsletter_member_group WHERE member_id = %d", $member_id ), "ARRAY_A");
        if (is_array($results)) {
            foreach( $results as $group ){
                if (isset($group['group_id'])) {
                    $groups[] = $group['group_id'];
                }
            }
        }

        return $groups;
    }

    /**
     * Get all data of newsletter
     **/
     function get_newsletter_data( $newsletter_id ) {
        global $wpdb;
        $newsletter = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->tb_prefix}enewsletter_newsletters WHERE newsletter_id = %d", $newsletter_id ), "ARRAY_A");
        return $newsletter;
    }

	/**
     * Get a single email metakey value of a single newsletter
	 * Similar to get_post_meta()
     **/
     function get_newsletter_meta( $id, $meta_key, $default=false ) {
     	global $wpdb;
        $result = $wpdb->get_row($wpdb->prepare( "SELECT meta_value FROM {$this->tb_prefix}enewsletter_meta WHERE email_id = %d AND meta_key = %s", $id, $meta_key ), "ARRAY_A");

        if( is_array($result) && $result != false )
        	return $result['meta_value'];
		else if($default !== false)
			return $default;
		else
			return false;

	 }

	 /**
     * Get all email meta data of a single newsletter
	 * Similar to get_post_custom()
     **/
     function get_newsletter_custom( $newsletter_id ) {
     	global $wpdb;
        $newsletter = $wpdb->get_row( $wpdb->prepare( "SELECT meta_value FROM {$this->tb_prefix}enewsletter_meta WHERE email_id = %d", $newsletter_id ), "ARRAY_A");

        if(!empty($newsletter) && $newsletter != false)
        	return $newsletter;
		else
			return false;
	 }
	 /**
     * Update email meta data of a single newsletter
	 * Similar to update_post_meta()
     **/
     function update_newsletter_meta( $newsletter_id, $key, $value ) {
     	global $wpdb;

		$where = array(
			'email_id' => $newsletter_id,
			'meta_key' => $key,
		);
		$data = array(
			'email_id' => $newsletter_id,
			'meta_value' => $value,
			'meta_key' => $key
		);

		if( $this->get_newsletter_meta($newsletter_id,$key) !== false) {
			$wpdb->update( "{$this->tb_prefix}enewsletter_meta", $data, $where);
		} else {
			$wpdb->insert( "{$this->tb_prefix}enewsletter_meta", $data );
		}
	 }
	 /**
     * Delete email meta data of a single newsletter
	 * Similar to update_post_meta()
     **/
     function delete_newsletter_meta( $newsletter_id, $keys = array(), $exclude = 0 ) {
		global $wpdb;

     	if(!empty($keys)) {

			if($exclude == 1) {
				$query = $wpdb->prepare(
					"
					DELETE FROM {$this->tb_prefix}enewsletter_meta
					WHERE email_id = %d
					",
					$newsletter_id
					);
                foreach ($keys as $key) {
                    $query .= $wpdb->prepare(
                        "
                        AND meta_key != %s
                        ",
                        $key
                        );
                }
            }
			else {
				$query = $wpdb->prepare(
					"
					DELETE FROM {$this->tb_prefix}enewsletter_meta
					WHERE email_id = %d
                    ",
                    $newsletter_id
                    );
                foreach ($keys as $key) {
                    $query .= $wpdb->prepare(
                        "
                        AND meta_key == %s
                        ",
                        $key
                        );
                }
            }
		}
		else
			$query = $wpdb->prepare(
				"
				DELETE FROM {$this->tb_prefix}enewsletter_meta
				WHERE email_id = %d
				",
				$newsletter_id
				);

		$wpdb->query($query);
	 }

    /**
     * Get all data of all newsletters
     **/
    function get_newsletters( $arg = "", $count = 0, $details = 1) {
        global $wpdb;

        $where      = "";
        $orderby    = "";
        $limit      = "";
        $left_join  = "";
        $inner_join = "";

        if ( isset( $arg['where'] ) ) {
            $where = "WHERE ". $arg['where'];
        }

        if ( isset( $arg['inner_join'] ) ) {
            $inner_join = "INNER JOIN ". $arg['inner_join'];
        }

        if ( isset( $arg['left_join'] ) ) {
            $left_join = "LEFT JOIN ". $arg['left_join'];
        }

        if ( isset( $arg['limit'] ) ) {
            $limit = $arg['limit'];
        }

        $allowed_order_by = array('create_date', 'subject', 'template', 'start_time', 'newsletter_id');
        if ( isset( $arg['orderby'] ) && in_array($arg['orderby'], $allowed_order_by) ) {
            $orderby = "ORDER BY ". $arg['orderby'];
            if ( isset($arg['order']) && ($arg['order'] == 'asc' || $arg['order'] == 'desc') )
                $orderby .= " ". $arg['order'];
        }
        if($count == 1)
            $select =
            "SELECT COUNT(*)";
        else
            $select =
            "SELECT A.*, A.sent AS 'count_sent', A.opened AS 'count_opened', A.bounced AS 'count_bounced'";

        $query = $select." FROM {$this->tb_prefix}enewsletter_newsletters A ".$left_join." ".$inner_join." " .$where." GROUP BY A.newsletter_id ".$orderby." " .$limit;
        $results = $wpdb->get_results($query, "ARRAY_A");

        //lets check if we need to transfer details for newsletter
        if(!$count && $details == 1)
            $results = $this->migrate_newsletters_stats( $results );

        if($count == 1)
            return (is_array($results) || $results instanceof Countable) ? count($results) : 0;
        else
            return is_array($results) ? $results : array();
    }

    function migrate_newsletters_stats( $results ) {
        global $wpdb;

        foreach ($results as $key => $result)
            if($result['sent'] === NULL) {
                $query = $wpdb->prepare(
                "SELECT SUM(if(SM.status = 'bounced', 1, 0)) AS 'count_bounced',
                SUM(if(SM.status = 'sent', 1, 0)) AS 'count_sent',
                SUM(if(SM.opened_time > 0, 1, 0)) AS 'count_opened'
                FROM {$this->tb_prefix}enewsletter_send S
                LEFT JOIN {$this->tb_prefix}enewsletter_send_members SM ON (S.send_id = SM.send_id)
                WHERE S.newsletter_id = %d", $result['newsletter_id']);
                $details = $wpdb->get_row($query, "ARRAY_A");

                $query = $wpdb->prepare(
                    "UPDATE {$this->tb_prefix}enewsletter_newsletters 
                    SET sent = %d, opened = %d, bounced = %d
                    WHERE newsletter_id = %d",
                    $details['count_sent'], $details['count_opened'], $details['count_bounced'], $result['newsletter_id']
                );
                $wpdb->query($query);

                $results[$key] = array_merge($result, $details);
            }
        
        return $results;
    }

    function plus_one_newsletter_stats($newsletter_id, $type) {
        global $wpdb;

        $allowed_types = array('sent', 'bounced', 'opened');
        if(in_array($type, $allowed_types)){

            $query = $wpdb->prepare(
                "UPDATE {$this->tb_prefix}enewsletter_newsletters SET
                {$type} = {$type} + 1
                WHERE newsletter_id = %d",
                $newsletter_id
            );
            $result = $wpdb->query($query);
        }
    }

    /**
     * Add some periods for CRON
     **/
    function add_new_cron_time( $schedules ) {

        $schedules['2mins'] = array(
            'interval' => 2*60,
            'display' => __('every 2 min')
        );

        return $schedules;
    }

    /**
     * Add information about emails to send into db
     **/
    function get_manual_send_check( $newsletter_id ) {
        $newsletter = $this->get_newsletter_data( $newsletter_id );
        if ( ! $newsletter ) {
            return false;
        }
        $body = (string) $this->make_email_body( $newsletter_id, 0, false );
        $warnings = array();
        if ( '' === trim( (string) $newsletter['subject'] ) ) {
            $warnings[] = __( 'Der Betreff ist leer.', 'email-newsletter' );
        }
        if ( empty( $newsletter['from_name'] ) || empty( $newsletter['from_email'] ) || ! is_email( $newsletter['from_email'] ) ) {
            $warnings[] = __( 'Absendername oder Absenderadresse fehlen oder sind ungültig.', 'email-newsletter' );
        }
        $visible_body = $body;
        if ( preg_match( '~<body\b[^>]*>(.*?)</body\s*>~is', $body, $body_match ) ) {
            $visible_body = $body_match[1];
        }
        $text = trim( str_replace( "\xc2\xa0", ' ', html_entity_decode( wp_strip_all_tags( $visible_body ), ENT_QUOTES, 'UTF-8' ) ) );
        if ( '' === $text && ! preg_match( '/<img\b/i', $visible_body ) ) {
            $warnings[] = __( 'Der Newsletter enthält möglicherweise keinen sichtbaren Inhalt.', 'email-newsletter' );
        }
        if ( false === stripos( $body, '{UNSUBSCRIBE_URL}' ) && false === stripos( $body, '%7BUNSUBSCRIBE_URL%7D' ) ) {
            $warnings[] = __( 'Ein personalisierter Abmeldelink wurde nicht erkannt. Bitte prüfe die Abmeldemöglichkeit.', 'email-newsletter' );
        }
        if ( preg_match_all( '~<img\b[^>]*>~i', $visible_body, $images ) ) {
            foreach ( $images[0] as $image ) {
                if ( ! preg_match( '~\balt\s*=\s*(["\'])(.*?)\1~is', $image, $alt ) || '' === trim( $alt[2] ) ) {
                    $warnings[] = __( 'Ein Bild hat keinen Alternativtext. Bei rein dekorativen Bildern darf dieser leer sein.', 'email-newsletter' );
                    break;
                }
            }
        }
        if ( preg_match_all( '~\bhref\s*=\s*(["\'])(.*?)\1~is', $body, $matches ) ) {
            foreach ( $matches[2] as $link ) {
                $link = trim( html_entity_decode( $link, ENT_QUOTES, 'UTF-8' ) );
                if ( preg_match( '/(?:\{[^{}]+\}|%7b[^%]+%7d)/i', $link ) ) {
                    continue;
                }
                if ( '' === $link || '#' === $link || ( ! preg_match( '~^(?:https?://|mailto:|tel:|#)~i', $link ) )
                    || ( preg_match( '~^https?://~i', $link ) && ! filter_var( $link, FILTER_VALIDATE_URL ) )
                    || ( preg_match( '~^mailto:([^?]*)~i', $link, $mail_match ) && ! is_email( rawurldecode( $mail_match[1] ) ) )
                    || ( preg_match( '~^tel:~i', $link ) && ! preg_match( '~^tel:\+?[0-9() .-]{3,}$~i', $link ) ) ) {
                    $warnings[] = __( 'Mindestens ein Link ist leer oder wirkt ungültig. Es wurde nur die Form, nicht die Erreichbarkeit geprüft.', 'email-newsletter' );
                    break;
                }
            }
        }
        return array(
            'warnings' => $warnings,
            'body' => $body,
            'digest' => wp_hash( wp_json_encode( array( $newsletter_id, $newsletter['subject'], $newsletter['from_name'], $newsletter['from_email'], $body ) ), 'nonce' ),
        );
    }

    function add_send_email_info( $newsletter_id, $members_id, $wp_only_users_id, $status, $dont_send_duplicate = 1, $send_to_bounced = 0, $checked_email_body = null ) {
        global $wpdb;

        $count = 0;
        $start_time = time();

        $email_body = null === $checked_email_body ? $this->make_email_body( $newsletter_id ) : $checked_email_body;

        $wpdb->query( $wpdb->prepare( "INSERT INTO {$this->tb_prefix}enewsletter_send SET newsletter_id = %d, start_time = %d, end_time = 0, email_body = %s", $newsletter_id, $start_time, $email_body ) );
        $send_id = $wpdb->insert_id;

        if ( ! is_array( $members_id ) && is_numeric( $members_id ) ) {
            $members_id = array( intval( $members_id ) );
        } elseif ( is_array( $members_id ) ) {
            $members_id = array_values( array_unique( array_map( 'intval', $members_id ) ) );
        } else {
            $members_id = array();
        }

        if ( is_array( $members_id ) && count( $members_id ) > 0 ) {
            foreach ( $members_id as $member_id ) {
                if ( $member_id <= 0 ) {
                    continue;
                }

                if ( !( '1' === (string) $dont_send_duplicate && $this->check_duplicate_send( $newsletter_id, $member_id ) ) || ( '1' === (string) $send_to_bounced && $this->check_bounced_send( $newsletter_id, $member_id ) ) ) {
                    $result = $wpdb->query( $wpdb->prepare( "INSERT INTO {$this->tb_prefix}enewsletter_send_members SET send_id = %d, member_id = %d, status = %s ", $send_id, $member_id, $status ) );
                    if ( $result ) {
                        $count ++;
                    }
                }
            }
        }

        if ( $wp_only_users_id && ! is_array( $wp_only_users_id ) && is_numeric( $wp_only_users_id ) ) {
            $wp_only_users_id = array( intval( $wp_only_users_id ) );
        } elseif ( is_array( $wp_only_users_id ) ) {
            $wp_only_users_id = array_values( array_unique( array_map( 'intval', $wp_only_users_id ) ) );
        } else {
            $wp_only_users_id = array();
        }

        if ( is_array( $wp_only_users_id ) && count( $wp_only_users_id ) > 0 ) {
            foreach ( $wp_only_users_id as $wp_only_user_id ) {
                if ( $wp_only_user_id <= 0 ) {
                    continue;
                }

                if ( !( '1' === (string) $dont_send_duplicate && $this->check_duplicate_send( $newsletter_id, '', $wp_only_user_id ) ) || ( '1' === (string) $send_to_bounced && $this->check_bounced_send( $newsletter_id, '', $wp_only_user_id ) ) ) {
                    $result = $wpdb->query( $wpdb->prepare( "INSERT INTO {$this->tb_prefix}enewsletter_send_members SET send_id = %d, member_id = 0, wp_only_user_id = %d, status = %s ", $send_id, $wp_only_user_id, $status ) );
                    if ( $result ) {
                        $count ++;
                    }
                }
            }
        }

        $this->write_log(
            'queue.create newsletter_id=' . intval( $newsletter_id )
            . ' send_id=' . intval( $send_id )
            . ' members_inserted=' . intval( $count )
            . ' members_input=' . count( $members_id )
            . ' wp_only_input=' . count( $wp_only_users_id )
            . ' status=' . (string) $status
        );

        return array( 'count' => $count, 'send_id' => $send_id );
    }

    function set_send_email_status($status, $send_id, $member_id = 0, $wp_only_user_id = 0, $newsletter_id = 0) {
        global $wpdb;
        $extra = '';

        if($status == 'sent')
            $extra = $wpdb->prepare(", sent_time = %d", time());
        elseif($status == 'bounced')
            $extra = $wpdb->prepare(", bounce_time = %d", time());

        if($member_id) {
            $this->plus_one_member_stats($member_id, $status);
            if($newsletter_id)
                $this->plus_one_newsletter_stats($newsletter_id, $status);
        }

        return $wpdb->query( $wpdb->prepare( "UPDATE {$this->tb_prefix}enewsletter_send_members SET status = %s".$extra." WHERE send_id = %d AND member_id = %d AND wp_only_user_id = %d", $status, $send_id, $member_id, $wp_only_user_id ) );
    }

    /**
     * get email body of already sent email
     **/
    function get_sent_email( $send_id, $member_id = 0, $wp_only_user_id = 0 ) {
        global $wpdb;
        $result = $wpdb->get_row( $wpdb->prepare( "SELECT email_body FROM {$this->tb_prefix}enewsletter_send WHERE start_time = %d", $send_id ), "ARRAY_A");
        if ( 0 < $result )
            return $result;
        else {
            $result = $wpdb->get_row( $wpdb->prepare( "SELECT a.email_body FROM {$this->tb_prefix}enewsletter_send a, {$this->tb_prefix}enewsletter_send_members b WHERE a.send_id = b.send_id AND b.send_id = %d AND b.member_id = %d AND b.wp_only_user_id = %d ", $send_id, $member_id, $wp_only_user_id ), "ARRAY_A");
            if ( 0 < $result )
                return $result;
            else
                return false;
        }
    }

    /**
     * Send email
     **/
    function get_list_unsubscribe_headers( $options = array(), $email_to = '' ) {
        $headers = array();
        $list_unsubscribe_values = array();

        $unsubscribe_url = isset( $options['unsubscribe_url'] ) ? trim( (string) $options['unsubscribe_url'] ) : '';
        if ( ! empty( $unsubscribe_url ) && wp_http_validate_url( $unsubscribe_url ) ) {
            $list_unsubscribe_values[] = '<' . $unsubscribe_url . '>';
            if ( 0 === stripos( $unsubscribe_url, 'https://' ) ) {
                $headers[] = 'List-Unsubscribe-Post: List-Unsubscribe=One-Click';
            }
        }

        $mailto = '';
        if ( ! empty( $options['list_unsubscribe_mailto'] ) ) {
            $mailto = sanitize_email( $options['list_unsubscribe_mailto'] );
        } elseif ( isset( $this->settings['from_email'] ) ) {
            $mailto = sanitize_email( $this->settings['from_email'] );
        }

        if ( ! empty( $mailto ) && is_email( $mailto ) ) {
            $list_unsubscribe_values[] = '<mailto:' . $mailto . '>';
        }

        $list_unsubscribe_values = array_values( array_unique( $list_unsubscribe_values ) );
        if ( ! empty( $list_unsubscribe_values ) ) {
            $headers[] = 'List-Unsubscribe: ' . implode( ', ', $list_unsubscribe_values );
        }

        return $headers;
    }

    function normalize_smtp_connection_settings( $host, $port = 0, $security = '0' ) {
        $host = trim( (string) $host );
        $security = sanitize_key( (string) $security );
        if ( ! in_array( $security, array( '0', 'ssl', 'tls' ), true ) ) {
            $security = '0';
        }

        // Accept host values copied with URI scheme and strip it safely.
        $host = preg_replace( '#^(smtp|smtps|ssl|tls)://#i', '', $host );

        // Ignore accidental path fragments.
        if ( false !== strpos( $host, '/' ) ) {
            $host = strtok( $host, '/' );
        }

        $port = intval( $port );
        if ( $port <= 0 && preg_match( '/^\[?([^\]]+)\]?:([0-9]{1,5})$/', $host, $matches ) ) {
            $host = $matches[1];
            $port = intval( $matches[2] );
        }

        if ( $port <= 0 ) {
            if ( 'tls' === $security ) {
                $port = 587;
            } elseif ( 'ssl' === $security ) {
                $port = 465;
            } else {
                $port = 25;
            }
        }

        return array(
            'host' => $host,
            'port' => $port,
            'security' => $security,
        );
    }

    function normalize_outbound_type( $value ) {
        $value = sanitize_key( (string) $value );

        $aliases = array(
            'smtp' => 'smtp',
            'mail' => 'mail',
            'phpmail' => 'mail',
            'php_mail' => 'mail',
            'phpmailer' => 'mail',
            'wpmail' => 'wpmail',
            'wp_mail' => 'wpmail',
            'cmsmail' => 'wpmail',
            'cms_mail' => 'wpmail',
            'classicpress_mail' => 'wpmail',
        );

        if ( isset( $aliases[ $value ] ) ) {
            return $aliases[ $value ];
        }

        return 'smtp';
    }

    function send_email( $email_from_name, $email_from, $email_to, $email_subject, $email_contents, $options=array() ) {
    	global $enewsletter_send_options;

        $reply_to = isset( $options['reply_to'] ) ? sanitize_email( $options['reply_to'] ) : '';
        if ( empty( $reply_to ) && isset( $this->settings['reply_to'] ) ) {
            $reply_to = sanitize_email( $this->settings['reply_to'] );
        }
        if ( ! empty( $reply_to ) && is_email( $reply_to ) ) {
            $options['resolved_reply_to'] = $reply_to;
        }

        $return_path = isset( $options['return_path'] ) ? sanitize_email( $options['return_path'] ) : '';
        if ( empty( $return_path ) && isset( $this->settings['return_path'] ) ) {
            $return_path = sanitize_email( $this->settings['return_path'] );
        }
        if ( empty( $return_path ) && isset( $options['bounce_email'] ) ) {
            $return_path = sanitize_email( $options['bounce_email'] );
        }
        if ( empty( $return_path ) ) {
            $return_path = sanitize_email( $email_from );
        }
        if ( ! empty( $return_path ) && is_email( $return_path ) ) {
            $options['resolved_return_path'] = $return_path;
        }

        $outbound_type = $this->normalize_outbound_type( isset( $this->settings['outbound_type'] ) ? $this->settings['outbound_type'] : 'smtp' );
        $effective_outbound_type = $outbound_type;
        $prepared_email_contents = $this->add_legacy_email_attribute_fallbacks( (string) $email_contents );

        // Keep PHP mail as a true transport by default. Fallback is opt-in only.
        $allow_mail_html_fallback = apply_filters( 'email_newsletter_mail_html_fallback_to_wpmail', false, $email_contents, $options, $this );
        if ( 'mail' === $outbound_type && $this->email_body_contains_html( $prepared_email_contents ) && $allow_mail_html_fallback ) {
            $effective_outbound_type = 'wpmail';
            $this->log_event(
                'send_transport_fallback',
                'warning',
                array(
                    'reason' => 'mail_html_compat',
                    'from_transport' => $outbound_type,
                    'to_transport' => $effective_outbound_type,
                    'to' => $email_to,
                    'subject' => $email_subject,
                )
            );
        }

        $enewsletter_send_options = $options;
        $this->send_options = $enewsletter_send_options;

        if ( 'wpmail' === $effective_outbound_type ) {
            $content_type_cb = function() {
                return 'text/html';
            };
            $from_cb = function() use ( $email_from ) {
                return $email_from;
            };
            $from_name_cb = function() use ( $email_from_name ) {
                return $email_from_name;
            };

            add_filter( 'wp_mail_content_type', $content_type_cb );
            add_filter( 'wp_mail_from', $from_cb );
            if ( ! empty( $email_from_name ) ) {
                add_filter( 'wp_mail_from_name', $from_name_cb );
            }
            add_action( 'phpmailer_init', array( $this, 'wp_mail_phpmailer_init' ) );

            $headers = array();
            if ( isset( $options['resolved_reply_to'] ) ) {
                $headers[] = 'Reply-To: <' . $options['resolved_reply_to'] . '>';
            }
            $headers = array_merge( $headers, $this->get_list_unsubscribe_headers( $options, $email_to ) );

            $this->log_event(
                'send_pre_send',
                'info',
                array(
                    'transport' => $effective_outbound_type,
                    'to' => $email_to,
                    'subject' => $email_subject,
                    'content_length' => strlen( (string) $prepared_email_contents ),
                    'body_has_style' => strpos( strtolower( (string) $prepared_email_contents ), 'style=' ) !== false ? 1 : 0,
                    'body_has_table' => strpos( strtolower( (string) $prepared_email_contents ), '<table' ) !== false ? 1 : 0,
                    'style_count' => substr_count( strtolower( (string) $prepared_email_contents ), 'style=' ),
                    'legacy_bgcolor_count' => substr_count( strtolower( (string) $prepared_email_contents ), 'bgcolor=' ),
                    'legacy_font_count' => substr_count( strtolower( (string) $prepared_email_contents ), '<font ' ),
                )
            );

            $sent_status = wp_mail( $email_to, $email_subject, $prepared_email_contents, $headers );

            $this->log_event(
                'send_result',
                $sent_status ? 'info' : 'error',
                array(
                    'transport' => $outbound_type,
                    'status' => $sent_status ? 'sent' : 'failed',
                    'to' => $email_to,
                    'subject' => $email_subject,
                )
            );

            remove_filter( 'wp_mail_content_type', $content_type_cb );
            remove_filter( 'wp_mail_from', $from_cb );
            if ( ! empty( $email_from_name ) ) {
                remove_filter( 'wp_mail_from_name', $from_name_cb );
            }
            remove_action( 'phpmailer_init', array( $this, 'wp_mail_phpmailer_init' ) );

            if( ! $sent_status ) {
                $this->write_log('WP Mail send email error');
                $this->log_event(
                    'send.wp_mail_error',
                    'error',
                    array(
                        'to' => $email_to,
                        'from' => $email_from,
                        'subject' => $email_subject,
                        'transport' => 'wpmail',
                    )
                );
            }
        }
        else {
            if ( !class_exists( 'ePHPMailer' ) ) {
                require_once( $this->plugin_dir . "email-newsletter-files/phpmailer/class.phpmailer.php" );
            }

            $mail = new ePHPMailer();
            $mail->CharSet = 'UTF-8';

            //Set Sending Method
            switch( $effective_outbound_type ) {
                case 'smtp':
                    $smtp = $this->normalize_smtp_connection_settings(
                        isset( $this->settings['smtp_host'] ) ? $this->settings['smtp_host'] : '',
                        isset( $this->settings['smtp_port'] ) ? $this->settings['smtp_port'] : 0,
                        isset( $this->settings['smtp_secure_method'] ) ? $this->settings['smtp_secure_method'] : '0'
                    );
                    $mail->IsSMTP();
                    $mail->Host = $smtp['host'];

                    if( $smtp['security'] == 'tls' || $smtp['security'] == 'ssl' ) {
                        $mail->SMTPSecure = $smtp['security'];
                    }
                    if( !empty( $smtp['port'] ) ) {
                        $mail->Port = $smtp['port'];
                    }
                    $mail->Timeout = 20;

                    $mail->SMTPAuth = ( strlen( $this->settings['smtp_user'] ) > 0 );

                    if( $mail->SMTPAuth ) {
                        $mail->Username = esc_attr($this->settings['smtp_user']);
                        $mail->Password = $this->_decrypt( $this->settings['smtp_pass'] );
                    }
                    break;
                case 'mail':
                    $mail->IsMail();
                    break;

                case 'sendmail':
                    $mail->IsSendmail();
                    break;
            }

            $mail->From = $email_from;
            if( $email_from_name ) {
                $mail->FromName = $email_from_name;
            }
            $mail->Subject = $email_subject;
            $mail->isHTML( true );
            $mail_body = (string) $prepared_email_contents;
            if ( 'mail' === $effective_outbound_type ) {
                // Base64 is more robust for HTML via PHP mail() and avoids
                // style corruption from soft-wrapped quoted-printable lines.
                $mail->Encoding = 'base64';
                $mail->WordWrap = 0;
            }
            $mail->Body = $mail_body;
            $mail->AltBody = '';
            $mail->AddAddress( $email_to );

            if( isset($options['resolved_return_path']) )
                $mail->Sender = $options['resolved_return_path'];
            else
                $mail->Sender = $email_from;

            if ( isset( $options['resolved_reply_to'] ) ) {
                $mail->AddReplyTo( $options['resolved_reply_to'] );
            }

            if( isset($options['message_id']) ) {
                $mail->XMailer = $options['message_id'];
                $mail->MessageID = $options['message_id'];
            }

            $list_unsubscribe_headers = $this->get_list_unsubscribe_headers( $options, $email_to );
            if ( ! empty( $list_unsubscribe_headers ) ) {
                foreach ( $list_unsubscribe_headers as $header_line ) {
                    $parts = explode( ':', $header_line, 2 );
                    if ( count( $parts ) === 2 ) {
                        $mail->AddCustomHeader( trim( $parts[0] ), trim( $parts[1] ) );
                    }
                }
            }

            /**
             * Fires after ePHPMailer is initialized.
             *
             * @param ePHPMailer $mail The ePHPMailer instance (passed by reference).
            */
            do_action_ref_array( 'ephpmailer_init', array( &$mail ) );

            $this->log_event(
                'send_pre_send',
                'info',
                array(
                    'transport' => $effective_outbound_type,
                    'mailer' => isset( $mail->Mailer ) ? $mail->Mailer : '',
                    'content_type' => isset( $mail->ContentType ) ? $mail->ContentType : '',
                    'encoding' => isset( $mail->Encoding ) ? $mail->Encoding : '',
                    'to' => $email_to,
                    'subject' => $email_subject,
                    'content_length' => strlen( (string) $mail_body ),
                    'body_has_style' => strpos( strtolower( (string) $mail_body ), 'style=' ) !== false ? 1 : 0,
                    'body_has_table' => strpos( strtolower( (string) $mail_body ), '<table' ) !== false ? 1 : 0,
                    'style_count' => substr_count( strtolower( (string) $mail_body ), 'style=' ),
                    'legacy_bgcolor_count' => substr_count( strtolower( (string) $mail_body ), 'bgcolor=' ),
                    'legacy_font_count' => substr_count( strtolower( (string) $mail_body ), '<font ' ),
                )
            );
			
            $sent_status = $mail->Send();
            if( !$sent_status ) {
                $this->write_log( 'Send email error: '.$mail->ErrorInfo.'['.json_encode($mail->ErrorInfoRaw).']');
                $this->log_event(
                    'send.mail_error',
                    'error',
                    array(
                        'to' => $email_to,
                        'from' => $email_from,
                        'subject' => $email_subject,
                        'transport' => $effective_outbound_type,
                        'error' => $mail->ErrorInfo,
                    )
                );
                return !empty( $mail->ErrorInfoRaw ) ? json_encode( $mail->ErrorInfoRaw ) : $mail->ErrorInfo;
            }

            $this->log_event(
                'send_result',
                'info',
                array(
                    'transport' => $effective_outbound_type,
                    'status' => 'sent',
                    'to' => $email_to,
                    'subject' => $email_subject,
                )
            );
        }
        $wait_time = isset($options['cron_wait']) ? $options['cron_wait'] : 1;
        sleep( $wait_time );
        return true;
    }

    function strip_unresolved_template_tokens( $contents ) {
        $contents = (string) $contents;
        $contents = preg_replace( '/\{[A-Z][A-Z0-9_]*\}/', '', $contents );
        $contents = preg_replace( '/%7B[A-Z][A-Z0-9_]*%7D/i', '', $contents );
        return is_string( $contents ) ? $contents : '';
    }

    function email_body_contains_html( $contents ) {
        $contents = (string) $contents;
        if ( '' === trim( $contents ) ) {
            return false;
        }

        return (bool) preg_match( '/<\/?[a-z][^>]*>/i', $contents );
    }

    function build_plain_text_fallback( $contents ) {
        $contents = (string) $contents;
        if ( '' === trim( $contents ) ) {
            return '';
        }

        $text = preg_replace( '/<\s*br\s*\/?\s*>/i', "\n", $contents );
        $text = preg_replace( '/<\s*\/\s*(p|div|li|tr|h[1-6]|table)\s*>/i', "\n", $text );
        $text = wp_strip_all_tags( (string) $text );
        $text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
        $text = preg_replace( "/\r\n|\r/", "\n", $text );
        $text = preg_replace( "/\n{3,}/", "\n\n", $text );

        return trim( (string) $text );
    }

    function add_legacy_email_attribute_fallbacks( $html ) {
        $html = (string) $html;
        if ( '' === trim( $html ) ) {
            return '';
        }

        $html = preg_replace_callback(
            '/<(table|td)([^>]*?)style=("|\')(.*?)(\3)([^>]*)>/i',
            function( $matches ) {
                $tag = isset( $matches[1] ) ? $matches[1] : '';
                $before = isset( $matches[2] ) ? $matches[2] : '';
                $quote = isset( $matches[3] ) ? $matches[3] : '"';
                $style = isset( $matches[4] ) ? $matches[4] : '';
                $after = isset( $matches[6] ) ? $matches[6] : '';
                $attrs = trim( $before . ' style=' . $quote . $style . $quote . $after );

                if ( preg_match( '/\sbgcolor\s*=\s*/i', $attrs ) ) {
                    return '<' . $tag . ' ' . $attrs . '>';
                }

                if ( preg_match( '/(?:^|;)\s*background(?:-color)?\s*:\s*(#[0-9a-fA-F]{3,8})\s*(?:;|$)/i', $style, $color_match ) ) {
                    $bgcolor = strtoupper( trim( $color_match[1] ) );
                    return '<' . $tag . ' bgcolor="' . esc_attr( $bgcolor ) . '" ' . $attrs . '>';
                }

                return '<' . $tag . ' ' . $attrs . '>';
            },
            $html
        );

        $html = preg_replace_callback(
            '/<(table|td|div|p)([^>]*?)style=("|\')(.*?)(\3)([^>]*)>/i',
            function( $matches ) {
                $tag = isset( $matches[1] ) ? $matches[1] : '';
                $before = isset( $matches[2] ) ? $matches[2] : '';
                $quote = isset( $matches[3] ) ? $matches[3] : '"';
                $style = isset( $matches[4] ) ? $matches[4] : '';
                $after = isset( $matches[6] ) ? $matches[6] : '';
                $attrs = trim( $before . ' style=' . $quote . $style . $quote . $after );

                if ( preg_match( '/\salign\s*=\s*/i', $attrs ) ) {
                    return '<' . $tag . ' ' . $attrs . '>';
                }

                if ( preg_match( '/(?:^|;)\s*text-align\s*:\s*(left|center|right)\s*(?:;|$)/i', $style, $align_match ) ) {
                    $align = strtolower( trim( $align_match[1] ) );
                    return '<' . $tag . ' align="' . esc_attr( $align ) . '" ' . $attrs . '>';
                }

                return '<' . $tag . ' ' . $attrs . '>';
            },
            $html
        );

        $html = preg_replace_callback(
            '/<(table|img|td)([^>]*?)style=("|\')(.*?)(\3)([^>]*)>/i',
            function( $matches ) {
                $tag = isset( $matches[1] ) ? $matches[1] : '';
                $before = isset( $matches[2] ) ? $matches[2] : '';
                $quote = isset( $matches[3] ) ? $matches[3] : '"';
                $style = isset( $matches[4] ) ? $matches[4] : '';
                $after = isset( $matches[6] ) ? $matches[6] : '';
                $attrs = trim( $before . ' style=' . $quote . $style . $quote . $after );

                if ( preg_match( '/\swidth\s*=\s*/i', $attrs ) ) {
                    return '<' . $tag . ' ' . $attrs . '>';
                }

                if ( preg_match( '/(?:^|;)\s*width\s*:\s*(\d{2,4})px\s*(?:;|$)/i', $style, $width_match ) ) {
                    $width = intval( $width_match[1] );
                    if ( $width > 0 ) {
                        return '<' . $tag . ' width="' . $width . '" ' . $attrs . '>';
                    }
                }

                return '<' . $tag . ' ' . $attrs . '>';
            },
            $html
        );

        // Legacy webmail fallback: duplicate important typography via <font>
        // so basic formatting survives even when style attributes are stripped.
        $html = preg_replace_callback(
            '/<(p|div|span|td|th|li)([^>]*?)style=("|\')(.*?)(\3)([^>]*)>(.*?)<\/\1>/is',
            function( $matches ) {
                $tag = isset( $matches[1] ) ? $matches[1] : '';
                $before = isset( $matches[2] ) ? $matches[2] : '';
                $quote = isset( $matches[3] ) ? $matches[3] : '"';
                $style = isset( $matches[4] ) ? $matches[4] : '';
                $after = isset( $matches[6] ) ? $matches[6] : '';
                $inner = isset( $matches[7] ) ? $matches[7] : '';
                $attrs = trim( $before . ' style=' . $quote . $style . $quote . $after );

                if ( preg_match( '/<font\b/i', $inner ) ) {
                    return '<' . $tag . ' ' . $attrs . '>' . $inner . '</' . $tag . '>';
                }

                $font_attrs = array();
                if ( preg_match( '/(?:^|;)\s*color\s*:\s*(#[0-9a-fA-F]{3,8}|[a-zA-Z]+)\s*(?:;|$)/i', $style, $color_match ) ) {
                    $font_attrs[] = 'color="' . esc_attr( trim( $color_match[1] ) ) . '"';
                }

                if ( preg_match( '/(?:^|;)\s*font-family\s*:\s*([^;]+)\s*(?:;|$)/i', $style, $family_match ) ) {
                    $family = trim( $family_match[1] );
                    $family = trim( explode( ',', $family )[0] );
                    $family = trim( $family, " \t\n\r\0\x0B\"'" );
                    if ( '' !== $family ) {
                        $font_attrs[] = 'face="' . esc_attr( $family ) . '"';
                    }
                }

                if ( empty( $font_attrs ) ) {
                    return '<' . $tag . ' ' . $attrs . '>' . $inner . '</' . $tag . '>';
                }

                return '<' . $tag . ' ' . $attrs . '><font ' . implode( ' ', $font_attrs ) . '>' . $inner . '</font></' . $tag . '>';
            },
            $html
        );

        $html = $this->add_legacy_font_tag_fallbacks_dom( $html );

        return $html;
    }

    function add_legacy_font_tag_fallbacks_dom( $html ) {
        $html = (string) $html;
        if ( '' === trim( $html ) || ! class_exists( 'DOMDocument' ) ) {
            return $html;
        }

        $document = new DOMDocument( '1.0', 'UTF-8' );
        libxml_use_internal_errors( true );
        $loaded = $document->loadHTML( $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
        libxml_clear_errors();

        if ( ! $loaded ) {
            return $html;
        }

        $xpath = new DOMXPath( $document );
        $nodes = $xpath->query( '//*[@style]' );
        if ( ! $nodes instanceof DOMNodeList || 0 === $nodes->length ) {
            return $html;
        }

        $allowed_tags = array( 'p', 'div', 'span', 'td', 'th', 'li', 'a', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' );

        foreach ( $nodes as $node ) {
            if ( ! $node instanceof DOMElement ) {
                continue;
            }

            $tag_name = strtolower( $node->tagName );
            if ( ! in_array( $tag_name, $allowed_tags, true ) ) {
                continue;
            }

            $style = (string) $node->getAttribute( 'style' );
            if ( '' === $style ) {
                continue;
            }

            $font_color = '';
            $font_face = '';

            if ( preg_match( '/(?:^|;)\s*color\s*:\s*(#[0-9a-fA-F]{3,8}|[a-zA-Z]+)\s*(?:;|$)/i', $style, $color_match ) ) {
                $font_color = trim( $color_match[1] );
            }

            if ( preg_match( '/(?:^|;)\s*font-family\s*:\s*([^;]+)\s*(?:;|$)/i', $style, $family_match ) ) {
                $font_face = trim( $family_match[1] );
                $font_face = trim( explode( ',', $font_face )[0] );
                $font_face = trim( $font_face, " \t\n\r\0\x0B\"'" );
            }

            if ( '' === $font_color && '' === $font_face ) {
                continue;
            }

            $has_direct_font = false;
            foreach ( $node->childNodes as $child_node ) {
                if ( $child_node instanceof DOMElement && 'font' === strtolower( $child_node->tagName ) ) {
                    $has_direct_font = true;
                    break;
                }
            }

            if ( $has_direct_font ) {
                continue;
            }

            $font_node = $document->createElement( 'font' );
            if ( '' !== $font_color ) {
                $font_node->setAttribute( 'color', $font_color );
            }
            if ( '' !== $font_face ) {
                $font_node->setAttribute( 'face', $font_face );
            }

            while ( $node->firstChild ) {
                $font_node->appendChild( $node->firstChild );
            }
            $node->appendChild( $font_node );
        }

        return (string) $document->saveHTML();
    }

    function apply_email_body_filters_safely( $contents, $newsletter_id ) {
        $contents = (string) $contents;
        if ( '' === $contents ) {
            return '';
        }

        $filtered = apply_filters( 'email_newsletter_make_email_body', $contents, $newsletter_id );
        if ( ! is_string( $filtered ) || '' === $filtered ) {
            return $contents;
        }

        $original_style_count = substr_count( strtolower( $contents ), 'style=' );
        $filtered_style_count = substr_count( strtolower( $filtered ), 'style=' );

        if ( $original_style_count > 0 && $filtered_style_count < max( 5, intval( floor( $original_style_count * 0.6 ) ) ) ) {
            $this->write_log(
                'make_email_body.filter_fallback newsletter_id=' . intval( $newsletter_id )
                . ' original_styles=' . intval( $original_style_count )
                . ' filtered_styles=' . intval( $filtered_style_count )
            );
            return $contents;
        }

        return $filtered;
    }

    function encode_html_for_mail_transport( $contents ) {
        $contents = (string) $contents;
        return preg_replace_callback(
            '/[^\x00-\x7F]/u',
            array( $this, 'encode_mail_utf8_char_to_entity' ),
            $contents
        );
    }

    function encode_mail_utf8_char_to_entity( $match ) {
        if ( ! isset( $match[0] ) ) {
            return '';
        }

        $char = (string) $match[0];
        $codepoint = $this->utf8_ord( $char );
        if ( ! is_numeric( $codepoint ) || $codepoint < 0 ) {
            return '';
        }

        return '&#' . $codepoint . ';';
    }

    function utf8_ord( $char ) {
        if ( '' === $char ) {
            return -1;
        }

        if ( function_exists( 'mb_ord' ) ) {
            return mb_ord( $char, 'UTF-8' );
        }

        $bytes = unpack( 'C*', $char );
        if ( ! is_array( $bytes ) || empty( $bytes ) ) {
            return -1;
        }

        $b1 = (int) $bytes[1];
        if ( $b1 < 0x80 ) {
            return $b1;
        }

        if ( isset( $bytes[2] ) && ( $b1 & 0xE0 ) === 0xC0 ) {
            return ( ( $b1 & 0x1F ) << 6 ) | ( (int) $bytes[2] & 0x3F );
        }

        if ( isset( $bytes[3] ) && ( $b1 & 0xF0 ) === 0xE0 ) {
            return ( ( $b1 & 0x0F ) << 12 ) | ( ( (int) $bytes[2] & 0x3F ) << 6 ) | ( (int) $bytes[3] & 0x3F );
        }

        if ( isset( $bytes[4] ) && ( $b1 & 0xF8 ) === 0xF0 ) {
            return ( ( $b1 & 0x07 ) << 18 ) | ( ( (int) $bytes[2] & 0x3F ) << 12 ) | ( ( (int) $bytes[3] & 0x3F ) << 6 ) | ( (int) $bytes[4] & 0x3F );
        }

        return -1;
    }

    function wp_mail_phpmailer_init($phpmailer) {
    	$options = $this->send_options;

        if( isset($options['resolved_return_path']) )
            $phpmailer->Sender = $options['resolved_return_path'];
        elseif( isset($options['bounce_email']) )
            $phpmailer->Sender = $options['bounce_email'];
        elseif( isset( $this->settings['from_email'] ) )
            $phpmailer->Sender = $this->settings['from_email'];

        if ( isset( $options['resolved_reply_to'] ) ) {
            $phpmailer->ClearReplyTos();
            $phpmailer->AddReplyTo( $options['resolved_reply_to'] );
        }

        if( isset($options['message_id']) ) {
            $phpmailer->XMailer = $options['message_id'];
            $phpmailer->MessageID = $options['message_id'];
        }
    }

    /**
     * Make email body
     **/
    function make_email_body( $newsletter_id, $customizer = 0, $allow_state_override = true ) {
        $newsletter_data = $this->get_newsletter_data( $newsletter_id );

        if ( ! $newsletter_data || empty( $newsletter_data ) ) {
            return false;
        }

        if ( isset( $this->builder_v2 ) && is_object( $this->builder_v2 ) && method_exists( $this->builder_v2, 'has_saved_state' ) ) {
            $raw_builder_state = '';
            if ( $allow_state_override && isset( $_POST['builder_state_json'] ) ) {
                $raw_builder_state = wp_unslash( $_POST['builder_state_json'] );
            } elseif ( $allow_state_override && isset( $_REQUEST['builder_state_json'] ) ) {
                $raw_builder_state = wp_unslash( $_REQUEST['builder_state_json'] );
            }

            if ( '' !== $raw_builder_state ) {
                $decoded_builder_state = json_decode( $raw_builder_state, true );
                if ( is_array( $decoded_builder_state ) ) {
                    $live_state = $this->builder_v2->sanitize_state( $decoded_builder_state, intval( $newsletter_id ) );
                    $mode = $customizer ? 'preview' : 'send';
                    $contents = $this->builder_v2->render_full_email_document( $live_state, $mode, intval( $newsletter_id ) );
                    if ( ! empty( $contents ) ) {
                        $filtered_contents = $this->apply_email_body_filters_safely( $contents, $newsletter_id );
                        $this->log_event(
                            'make_email_body',
                            'info',
                            array(
                                'source' => 'builder_v2_live_state',
                                'newsletter_id' => intval( $newsletter_id ),
                                'mode' => $mode,
                                'length' => strlen( (string) $filtered_contents ),
                                'styles' => substr_count( strtolower( (string) $filtered_contents ), 'style=' ),
                                'tables' => substr_count( strtolower( (string) $filtered_contents ), '<table' ),
                            )
                        );
                        return $filtered_contents;
                    }
                }
            }

            if ( $this->builder_v2->has_saved_state( $newsletter_id ) ) {
                $mode = $customizer ? 'preview' : 'send';
                $contents = $this->builder_v2->render_newsletter_email( $newsletter_id, $mode );
                if ( ! empty( $contents ) ) {
                    $filtered_contents = $this->apply_email_body_filters_safely( $contents, $newsletter_id );
                    $this->log_event(
                        'make_email_body',
                        'info',
                        array(
                            'source' => 'builder_v2_saved_state',
                            'newsletter_id' => intval( $newsletter_id ),
                            'mode' => $mode,
                            'length' => strlen( (string) $filtered_contents ),
                            'styles' => substr_count( strtolower( (string) $filtered_contents ), 'style=' ),
                            'tables' => substr_count( strtolower( (string) $filtered_contents ), '<table' ),
                        )
                    );
                    return $filtered_contents;
                }
            }

            $this->write_log( 'make_email_body builder_v2_missing_state newsletter_id=' . intval( $newsletter_id ) );
            return '';
        }

        $this->write_log( 'make_email_body builder_v2_unavailable newsletter_id=' . intval( $newsletter_id ) );
        return '';
    }

    /**
     * Personalize email
     **/
    function personalise_email_body( $contents, $member_id, $wp_only_user_id, $join_date, $unsubscribe_code, $send_id, $changes = array() ) {
        if($member_id)
            $id = $member_id;
        elseif($wp_only_user_id)
            $id = $wp_only_user_id;
        else
            $id = 0;

        //Set up permalinks
        $changes['OPENED_TRACKER'] = '<div style="font-size: 0px; line-height:0px; visibility: hidden;"><img src="' . admin_url('admin-ajax.php?action=check_email_opened&send_id=' . $send_id . '&member_id=' . $member_id . '&wp_only_user_id=' . $wp_only_user_id) . '" width="1" height="1"/></div>';
        $unsubscribe_url = add_query_arg( array('unsubscribe_page' => '1', 'unsubscribe_code' => $unsubscribe_code, 'unsubscribe_member_id' => $id), home_url() );
        $changes['UNSUBSCRIBE_URL'] = $unsubscribe_url;
        $view_browser_url = add_query_arg( array('view_newsletter' => '1', 'view_newsletter_code' => $join_date, 'view_newsletter_send_id' => $send_id), home_url() );
        $changes['VIEW_LINK'] = $view_browser_url;

        $changes = apply_filters( 'email_newsletter/personalise_email_body', $changes, $member_id, $send_id );

        //apply all dynamic replcements to content
        foreach ($changes as $key => $value) {
            if(!empty($value)) {
                $contents = str_replace( "{".strtoupper($key)."}", $value, $contents );
                $contents = str_replace( "%7B".strtoupper($key)."%7D", $value, $contents );
            }
        }

        // Remove stale placeholder tokens from older builder/template states.
        $contents = $this->strip_unresolved_template_tokens( $contents );

        if ( method_exists( $this, 'wrap_email_click_links' ) ) {
            $contents = $this->wrap_email_click_links( $contents, $send_id, $member_id, $wp_only_user_id );
        }

        return $contents;
    }

    function register_enewsletter_themes() {
        global $wp_theme_directories;

        $added = 0;
        if(!in_array($this->template_custom_directory, $wp_theme_directories)) {
            $added = 1;
            register_theme_directory($this->template_custom_directory);
        }
        if(!in_array($this->template_directory, $wp_theme_directories)) {
            $added = 1;
            register_theme_directory($this->template_directory);
        }

        //cheating message fix
        if($added)
            wp_clean_themes_cache();
    }

    /**
     * Get theme details
     **/
    function get_selected_theme($theme_name, $newsletter_id = false) {
        global $wp_theme_directories;

        $this->register_enewsletter_themes();

        $theme = wp_get_theme($theme_name);
        if($theme->exists()) {
            $template = $this->get_theme_dir_url($theme, $theme_name);

            //load theme options - always reload to ensure constants are defined
            $this->loaded_theme_options = $template['dir'];
            if(file_exists($template['dir'] . 'functions.php'))
                require_once($template['dir'] . 'functions.php');
            elseif(file_exists($template['dir'] . 'index.php'))
                require_once($template['dir'] . 'index.php');

            $styles = $this->get_contents_elements($template['dir'], 0);

            $return = array('url' => $template['url'], 'dir' => $template['dir'], 'Stylesheet' => $theme['Stylesheet'], 'Template' => $theme['Template'], 'Status' => $theme['Status'], 'Style' => $styles['default_style'].$styles['style']);
            return $return;
        }
        else if($theme_name != 'iletter') {
            if($newsletter_id) {
                global $wpdb;
                $query = $wpdb->prepare(
                    "UPDATE {$this->tb_prefix}enewsletter_newsletters 
                    SET template = %s
                    WHERE newsletter_id = %d",
                    'iletter', $newsletter_id
                );
                $wpdb->query($query);
            }

            return $this->get_selected_theme('iletter');
        }

        return false;
    }

    function get_theme_dir_url($theme, $theme_name) {
        $theme_root_dir = $theme->theme_root.'/';

        if(strpos($theme_root_dir, 'enewsletter-custom-themes') !== FALSE) {
            $upload_dir = wp_upload_dir();
            $theme_root_url = $upload_dir['baseurl'].'/enewsletter-custom-themes/';
        }
        else
            $theme_root_url = $this->plugin_url . "email-newsletter-files/templates/";

        return array('dir' => $theme_root_dir.$theme_name.'/', 'url' => $theme_root_url.$theme_name.'/');
    }

    /**
     * Prepare inline styles
     **/
    function do_inline_styles($contents, $styles) {
        if($contents && $styles) {
            if(!class_exists('CssToInlineStyles'))
                require_once($this->plugin_dir.'email-newsletter-files/builder/lib/css-inline.php');

            $css_inline = new CssToInlineStyles($contents,$styles);
            $contents = $css_inline->convert();
        }
        return $contents;
    }

    /**
     * Converts themes pseudo variables
     **/
    function make_email_values($prepare, $contents, $newsletter_id) {
        foreach ($prepare as $type => $values) {
            foreach ($values as $name => $value) {

                $name = explode('=', $name);
                $name_big = (isset($name[1])) ? strtoupper($name[1]) : strtoupper($name[0]);
                $name = $name[0];
                $value = apply_filters('email_newsletter_make_email_'.$name, $value, $newsletter_id);

                // Security: Only create img tag for images if value is not empty
                // Fix: Check if URL is already absolute (starts with http:// or https://)
                if($type == 'images' && !empty($value)) {
                    $value = '<img src="'.$value.'"/>';
                }

                $contents = str_replace( "{".$name_big."}", $value, $contents );
                if($type == 'colors')
                    $contents = str_replace( "#".$name_big, $value, $contents);
            }
        }

        return $contents;
    }

    /**
     * Gets correct parts of newsletter
     **/
    function get_contents_elements($template_path, $get_html = 1, $get_styles = 1) {
        if($template_path) {
            $contents_parts = $build_htmls = $build_styles = array();

            if($get_html) {
                $build_htmls['header'][] = $template_path . "header.html";
                $build_htmls['content'][] = $template_path . "template.html";
                $build_htmls['footer'][] = $template_path . "footer.html";

                if(defined('BUILDER_SETTING_USE_DEFAULT_HEADER_FOOTER')) {
                    $build_htmls['header'][] = $this->template_custom_directory . "/default_header.html";
                    $build_htmls['header'][] = $this->template_directory . "/default_header.html";

                    $build_htmls['footer'][] = $this->template_custom_directory . "/default_footer.html";
                    $build_htmls['footer'][] = $this->template_directory . "/default_footer.html";
                }
            }
            if($get_styles) {
                $build_styles['style'][] = $template_path . "style.css";
                $build_styles['style_header'][] = $template_path . "style_header.css";

                if(defined('BUILDER_SETTING_USE_DEFAULT_STYLES')) {
                    $build_styles['default_style'][] = $this->template_custom_directory . "/default_style.css";
                    $build_styles['default_style'][] = $this->template_directory . "/default_style.css";

                    $build_styles['default_style_header'][] = $this->template_custom_directory . "/default_style_header.css";
                    $build_styles['default_style_header'][] = $this->template_directory . "/default_style_header.css";
                }
                else {
                    $build_styles['default_style'][] = '';
                    $build_styles['default_style'][] = '';

                    $build_styles['default_style_header'][] = '';
                    $build_styles['default_style_header'][] = '';
                }
            }
            $build_theme = array_merge($build_htmls, $build_styles);

            foreach ($build_theme as $type => $possible_files)
                foreach ($possible_files as $possible_file) {
                    if(isset($contents_parts[$type]) && !empty($contents_parts[$type]))
                        continue;
                    if(file_exists($possible_file)) {
                        $handle = fopen( $possible_file, "r" );
                        $contents_parts[$type] = fread( $handle, filesize( $possible_file ) );
                        fclose( $handle );

                        if (strpos($type, 'style') !== FALSE)
                            $contents_parts[$type] = preg_replace("/^\s*\/\*[^(\*\/)]*\*\//m","",$contents_parts[$type]);
                    }
                    if(!isset($contents_parts[$type]))
                        $contents_parts[$type] = '';
                }

            //if head missing - fix it!
            if($get_html) {
                if(strpos($contents_parts['header'].$contents_parts['content'],'<html') === false && strpos($contents_parts['content'].$contents_parts['footer'],'</html>') === false) {
                    if(strpos($contents_parts['header'].$contents_parts['content'],'<body') === false && strpos($contents_parts['content'].$contents_parts['footer'],'</body>') === false) {
                        $body_header = '<body>';
                        $body_footer = '</body>';
                    }
                    else
                        $body_header = $body_footer = '';

                    $contents_parts['header'] = '
                        <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Strict//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-strict.dtd">
                        <head>
                            <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
                            <title>{EMAIL_TITLE}</title>
                            <style type="text/css">
                                {DEFAULT_STYLE_HEADER}
                                {STYLE_HEADER}
                            </style>

                            {HEADER}
                        </head>'.$body_header.$contents_parts['header'];

                    $contents_parts['footer'] = $contents_parts['footer'].$body_footer.'
                        </html>';
                }

                //adds content header tag if missing on top
                if(strpos($contents_parts['header'].$contents_parts['content'],'{CONTENT_HEADER}') === false) {
                    if(strpos($contents_parts['content'],'<body') !== false)
                        $has_body = 'content';
                    elseif(strpos($contents_parts['header'],'<body') !== false)
                        $has_body = 'header';
                    else
                        $has_body = '';

                    if($has_body) {
                        $start = stripos($contents_parts[$has_body], '<body');
                        $end = stripos($contents_parts[$has_body], '>', $start);
                        $contents_parts[$has_body] = substr_replace($contents_parts[$has_body], "{CONTENT_HEADER}", $end+1, 0);
                    }
                }
                //adds content footer tag if missing on bottom
                if(strpos($contents_parts['content'].$contents_parts['footer'],'{CONTENT_FOOTER}') === false) {
                    if(strpos($contents_parts['content'],'</body>') !== false)
                        $has_body = 'content';
                    elseif(strpos($contents_parts['footer'],'</body>') !== false)
                        $has_body = 'footer';
                    else
                        $has_body = '';

                    if($has_body)
                        $contents_parts[$has_body] = str_replace( "</body>", "{CONTENT_FOOTER}{FOOTER}</body>", $contents_parts[$has_body]);
                }
            }

            return $contents_parts;
        }

        return array();
    }

    /**
     * Choose nicename
     **/
    function get_nicename($wp_user_id, $user_nicename) {
        if($wp_user_id == 0 ) {
            $user_name = $user_nicename;
        }
        else {
            $wp_user = ($wp_user_id == 0 ? false : get_user_by('id', $wp_user_id));
            $user_name = is_a($wp_user,'WP_User') ? $wp_user->display_name : '';
        }
        return $user_name;
    }


    /**
     * Choose firstname
     **/
    function get_firstname( $wp_user_id, $user_nicename ) {
        if($wp_user_id == 0 ) {
            $user_name = explode( ' ', $user_nicename );
            $user_name = $user_name[0];
        }
        else {
            $wp_user = ( $wp_user_id == 0 ? false : get_user_by('id', $wp_user_id ) );

            if( is_a( $wp_user,'WP_User' ) )
                $user_name = !empty( $wp_user->first_name ) ? $wp_user->first_name : $wp_user->display_name;
            else
                $user_name = '';
        }
        return $user_name;
    }

    /**
     * Choose lasttname
     **/
    function get_lastname($wp_user_id, $user_nicename) {
        $last_name = '';

        if( $wp_user_id == 0 ) {
            $last_name = explode( ' ', $user_nicename );
            $last_name = $last_name[1];
        }
        else {
            $wp_user = ( $wp_user_id == 0 ? false : get_user_by( 'id', $wp_user_id ) );

            if(is_a($wp_user,'WP_User'))
                $last_name = !empty( $wp_user->last_name ) ? $wp_user->last_name : $wp_user->display_name;
            else
                $last_name = '';
        }
        return $last_name;
    }

    function pop3_connet($email_host, $email_port = 110, $email_security = '', $email_username = '', $email_password = '' ) {
        $options = $this->settings['bounce_advanced_options'];
        $this->write_log( "Bounce: saved advanced settings: ".$options );
        if(!empty($options)) {
            $connection = imap_open( '{'.$email_host.':'.$email_port.'/pop3'.$options.$email_security.'}INBOX', $email_username, $email_password );
            $this->write_log( "Bounce: 1 connection: ".$connection );
        }

        if(!$connection) {
            $combinations = array(
                    '/notls',
                    '/norsh/notls',
                    '/novalidate-cert/notls',
                    '/norsh/novalidate-cert/notls',
                    '/norsh',
                    '/novalidate-cert',
                    '/norsh/novalidate-cert',
                    '/tls',
                    '/norsh/tls',
                    '/novalidate-cert/tls',
                    '/norsh/novalidate-cert/tls'
                );
            foreach ($combinations as $combination) {
                $connection = @imap_open( '{'.$email_host.':'.$email_port.'/pop3'.$combination.$email_security.'}INBOX', $email_username, $email_password );
                if($connection) {
                    $this->write_log( "Bounce: detected advanced settings: ".$combination );
                    $this->save_settings_array(array('bounce_advanced_options' => $combination));
                    return $connection;
                }
            }
        }
        else
            return $connection;

        $this->write_log( "Bounce: settings incorrect: ".$connection );
        return 0;
    }

    /**
     * import members
     **/
    function import_members() {
        $upload_dir = wp_upload_dir();
        $upload_dir = $upload_dir['basedir'] . '/';

        // .csv full file name
        $file = $upload_dir . $_FILES['import_members_file']['name'];

        if ( is_writable( $upload_dir ) ) {
            if ( move_uploaded_file( $_FILES['import_members_file']['tmp_name'], $file ) ) {
                $f = fopen( $file, 'rt' ) or wp_die( 'error!' );

                //Set Separation sign
                if ( isset( $_REQUEST['separ_sign'] ) &&  1 == $_REQUEST['separ_sign'] )
                    $separ_sign = ';';
                elseif ( isset( $_REQUEST['separ_sign'] ) &&  2 == $_REQUEST['separ_sign'] )
                    $separ_sign = ',';
                else
                    $separ_sign = ';';

                // read file and write all to array
                for ( $i = 0; $data = fgetcsv( $f, 1000, $separ_sign ); $i++ ) {
                    $num = count( $data );

                    for ( $c = 0; $c < $num; $c++ )
                        $a[$c] = $data[$c];

                    $import_data[] = $a;
                }
                fclose( $f );
                unlink( $file );

                //write data to member table
                if ( is_array( $import_data ) ) {
                    global $wpdb;
                    $i = 0;
                    foreach( $import_data as $data ) {
                        $unsubscribe_code = $this->gen_unsubscribe_code();
                        $email = $data[0];
                        $fname = ( isset( $data[1] ) ) ? $data[1] : '';
                        $lname = ( isset( $data[2] ) ) ? $data[2] : '';

                        if ( isset( $_REQUEST['import_groups_id'] ) && is_array( $_REQUEST['import_groups_id'] ) )
                            $import_groups_id = $_REQUEST['import_groups_id'];

                        $member_id = $wpdb->get_var( $wpdb->prepare( "SELECT member_id FROM {$this->tb_prefix}enewsletter_members WHERE member_email = %s", $email ) );

                        if ( $member_id ) {
                            if(isset($import_groups_id)) {
                                $memeber_groups = $this->get_memeber_groups( $member_id );
                                if(!$memeber_groups)
                                    $memeber_groups = array();
                                $import_and_memeber_groups_id = array_unique(array_merge($memeber_groups, $import_groups_id));
                                if($import_and_memeber_groups_id > $memeber_groups) {
                                    $this->add_members_to_groups( $member_id, $import_and_memeber_groups_id );
                                    $i++;
                                }
                                else
                                    $exist_members[] = $email;
                            }
                            else
                                $exist_members[] = $email;
                        } else {
                            if ( is_email($email) ) {
                                $member_data_ready = array(
                                        'member_fname' => $fname,
                                        'member_lname' => $lname,
                                        'member_email' => $email
                                    );
                                $result = $this->create_update_member_user('', $member_data_ready, 1);

                                $member_id = $result['member_id'];

                                if($result) {
                                    //creating new list of groups for user
                                    if ( isset( $import_groups_id ) )
                                        $this->add_members_to_groups( $member_id, $import_groups_id );

                                    $i++;
                                }
                                else
                                    $incorrect_members[] = $email;
                            }
                            else {
                                $incorrect_members[] = $email;
                            }
                        }
                    }
                }

                $message = '';

                if ( 0 < $i )
                    $message .=  __( 'Import erfolgreich abgeschlossen,', 'email-newsletter' ) . ' ' . $i . ' ' . __( 'Mitglieder wurden hinzugefügt oder zu Gruppe(n) abonniert.', 'email-newsletter' );

                if ( isset( $exist_members ) && is_array( $exist_members ) ) {
                    $message .= '<br />' . __( 'Diese E-Mails existieren bereits in der Abonnentenliste:', 'email-newsletter' ) . '<br />';
                    $exist_members_count = count($exist_members);
                    $exist_members = array_slice($exist_members, 0, 40);
                    foreach($exist_members as $exist_member )
                        $message .= $exist_member . '<br />';

                    if($exist_members_count > 40)  {
                        $exist_members_count_left = $exist_members_count-40;
                        $message .= __( '...und '.$exist_members_count_left.' mehr!', 'email-newsletter' ) . '<br />';
                    }
                }
                if ( isset( $incorrect_members ) && is_array( $incorrect_members ) ) {
                    $message .= '<br />' . __( 'Diese E-Mails sind ungültig:', 'email-newsletter' ) . '<br />';
                    $incorrect_members_count = count($incorrect_members);
                    $incorrect_members = array_slice($incorrect_members, 0, 40);
                    foreach($incorrect_members as $incorrect_member )
                        $message .= $incorrect_member . '<br />';

                    if($incorrect_members_count > 40)  {
                        $incorrect_members_count_left = $incorrect_members_count-40;
                        $message .= __( '...und '.$incorrect_members_count_left.' mehr!', 'email-newsletter' ) . '<br />';
                    }
                }

                if(empty($message)) {
                    $message .= __( 'Importfehler: Nichts zu importieren', 'email-newsletter' );
                }

                wp_redirect( add_query_arg( array( 'page' => 'newsletters-members', 'updated' => 'true', 'message' => urlencode( $message ) ), 'admin.php' ) );
                exit;

            } else {
                wp_redirect( add_query_arg( array( 'page' => 'newsletters-members', 'updated' => 'true', 'message' => urlencode( __( 'Importfehler: Problem beim Hochladen der Datei!', 'email-newsletter' ) ) ), 'admin.php' ) );
                exit;
            }
        } else {
            wp_redirect( add_query_arg( array( 'page' => 'newsletters-members', 'updated' => 'true', 'message' => urlencode( __( 'Importfehler: Bitte ändere die Berechtigung für den Ordner /wp-content/uploads/', 'email-newsletter' ) ) ), 'admin.php' ) );
            exit;
        }
    }

    /**
     * Exporting members of selected groups to csv
     **/
    function export_members( $groups = array(), $ungrouped = 0, $separate_by = ';' ) {
        global $wpdb;
        $sitename = sanitize_key( get_bloginfo( 'name' ) );
        if ( ! empty($sitename) ) $sitename .= '.';
        $groups_filename = $groups;
        if($ungrouped == 1)
            $groups_filename[] = 'ug';
        elseif(empty($groups))
            $groups_filename[] = 'all';
        $groups_filename = implode('-', $groups_filename);

        $filename = $sitename . 'wp.enewsletter.members.'.$groups_filename.'.'.date( 'Y-m-d' ) . '.csv';

        header( 'Content-Description: File Transfer' );
        header( 'Content-Disposition: attachment; filename=' . $filename );
        header( 'Content-Type: text/plain; charset=' . get_option( 'blog_charset' ), true );

        $arg = array();
        if(is_array($groups) && count($groups) > 0) {
            foreach ($groups as $key => $group)
                if(!is_numeric($group))
                    unset($groups[$key]);

            $groups_string = implode(',', $groups);

            $arg['where'] = 'group_id IN('.$groups_string.')';

            if($ungrouped == 1)
                $arg['where'] .= ' OR group_id IS NULL';
        }
        elseif($ungrouped == 1)
                $arg['where'] = 'group_id IS NULL';

        $arg['left_join'] = $this->tb_prefix.'enewsletter_member_group C ON (A.member_id = C.member_id)';

        $results = $this->get_members( $arg, 0, 0 );
        if ( $results )
            foreach( $results as $member ) {
                echo $member['member_email'].$separate_by.$member['member_fname'].$separate_by.$member['member_lname']."\r\n";
            }

        die();
    }

    /**
     * Get pagination data
     **/
    function get_pagination_data( $count, $per_page ) {
            if ( 'all' == $per_page )
                $per_page = 1000000;

            if ( is_numeric($count) && is_numeric($per_page) && $count > $per_page ) {
                $pagination_data['count'] = $count;

                if ( isset( $_REQUEST['cpage'] ) && 0 < $_REQUEST['cpage'] )
                    $pagination_data['cpage'] = $_REQUEST['cpage'];
                else
                    $pagination_data['cpage'] = 1;

                $pagination_data['cpage_str'] = '&cpage=' . $pagination_data['cpage'];
                $start = ( $pagination_data['cpage'] - 1 ) * $per_page;
                $pagination_data['limit'] = ' LIMIT ' . $start . ',' . $per_page;

                return $pagination_data;
            }

        return NULL;
    }

    /**
     * Save Settings
     **/
    function save_settings( $settings, $tb_prefix = '', $redirect = 1 ) {
        global $wpdb, $wp_roles;

        if(empty($tb_prefix))
            $tb_prefix = $this->tb_prefix;

        if( ! is_array( $settings ) )
            $settings = array();

        if( ! isset( $settings['double_opt_in'] ) ) {
            $settings['double_opt_in'] = 0;
        }

        if ( ! isset( $settings['debug_enabled'] ) ) {
            $settings['debug_enabled'] = 0;
        }
        $settings['debug_enabled'] = ( intval( $settings['debug_enabled'] ) === 1 ) ? 1 : 0;

        if ( ! isset( $settings['cp_defender_delegate_enabled'] ) ) {
            $settings['cp_defender_delegate_enabled'] = 0;
        }
        $settings['cp_defender_delegate_enabled'] = ( intval( $settings['cp_defender_delegate_enabled'] ) === 1 ) ? 1 : 0;

        // Normalize and validate incoming settings before persisting.
        $default_domain = wp_parse_url( home_url(), PHP_URL_HOST );
        $default_domain = ! empty( $default_domain ) ? $default_domain : 'localhost';

        $settings['from_name'] = isset( $settings['from_name'] ) ? sanitize_text_field( $settings['from_name'] ) : get_option( 'blogname' );
        $settings['from_email'] = isset( $settings['from_email'] ) ? sanitize_email( $settings['from_email'] ) : '';
        if ( empty( $settings['from_email'] ) || ! is_email( $settings['from_email'] ) ) {
            $settings['from_email'] = 'newsletter@' . $default_domain;
        }

        $settings['preview_email'] = isset( $settings['preview_email'] ) ? sanitize_email( $settings['preview_email'] ) : '';
        if ( ! empty( $settings['preview_email'] ) && ! is_email( $settings['preview_email'] ) ) {
            $settings['preview_email'] = '';
        }

        $settings['reply_to'] = isset( $settings['reply_to'] ) ? sanitize_email( $settings['reply_to'] ) : '';
        if ( ! empty( $settings['reply_to'] ) && ! is_email( $settings['reply_to'] ) ) {
            $settings['reply_to'] = '';
        }

        $settings['return_path'] = isset( $settings['return_path'] ) ? sanitize_email( $settings['return_path'] ) : '';
        if ( ! empty( $settings['return_path'] ) && ! is_email( $settings['return_path'] ) ) {
            $settings['return_path'] = '';
        }

        $settings['branding_html'] = isset( $settings['branding_html'] ) ? wp_kses_post( $settings['branding_html'] ) : '';
        $settings['contact_info'] = isset( $settings['contact_info'] ) ? wp_kses_post( $settings['contact_info'] ) : '';
        $settings['view_browser'] = isset( $settings['view_browser'] ) ? wp_kses_post( $settings['view_browser'] ) : '';

        $settings['double_opt_in'] = isset( $settings['double_opt_in'] ) ? 1 : 0;
        $settings['double_opt_in_subject'] = isset( $settings['double_opt_in_subject'] ) ? sanitize_text_field( $settings['double_opt_in_subject'] ) : '';
        $settings['subscribe_newsletter'] = isset( $settings['subscribe_newsletter'] ) ? max( 0, intval( $settings['subscribe_newsletter'] ) ) : 0;
        $settings['wp_user_register_subscribe'] = ( isset( $settings['wp_user_register_subscribe'] ) && intval( $settings['wp_user_register_subscribe'] ) === 0 ) ? 0 : 1;
        $settings['subscribe_page_id'] = isset( $settings['subscribe_page_id'] ) ? max( 0, intval( $settings['subscribe_page_id'] ) ) : 0;
        $settings['unsubscribe_page_id'] = isset( $settings['unsubscribe_page_id'] ) ? max( 0, intval( $settings['unsubscribe_page_id'] ) ) : 0;

        $settings['outbound_type'] = $this->normalize_outbound_type( isset( $settings['outbound_type'] ) ? $settings['outbound_type'] : 'smtp' );

        $settings['smtp_host'] = isset( $settings['smtp_host'] ) ? sanitize_text_field( $settings['smtp_host'] ) : '';
        $settings['smtp_user'] = isset( $settings['smtp_user'] ) ? sanitize_text_field( $settings['smtp_user'] ) : '';
        $settings['smtp_port'] = isset( $settings['smtp_port'] ) ? intval( $settings['smtp_port'] ) : 0;
        if ( $settings['smtp_port'] < 0 || $settings['smtp_port'] > 65535 ) {
            $settings['smtp_port'] = 0;
        }
        $settings['smtp_secure_method'] = isset( $settings['smtp_secure_method'] ) ? sanitize_key( $settings['smtp_secure_method'] ) : '0';
        if ( ! in_array( $settings['smtp_secure_method'], array( '0', 'ssl', 'tls' ), true ) ) {
            $settings['smtp_secure_method'] = '0';
        }

        $settings['cron_enable'] = ( isset( $settings['cron_enable'] ) && intval( $settings['cron_enable'] ) === 2 ) ? 2 : 1;
        $settings['send_limit'] = isset( $settings['send_limit'] ) ? max( 0, intval( $settings['send_limit'] ) ) : 0;
        $settings['cron_time'] = isset( $settings['cron_time'] ) ? intval( $settings['cron_time'] ) : 1;
        if ( ! in_array( $settings['cron_time'], array( 1, 2, 3 ), true ) ) {
            $settings['cron_time'] = 1;
        }
        $settings['cron_wait'] = isset( $settings['cron_wait'] ) ? max( 0, min( 60, intval( $settings['cron_wait'] ) ) ) : 1;

        $settings['send_window_enabled'] = isset( $settings['send_window_enabled'] ) ? 1 : 0;
        $settings['send_window_start'] = isset( $settings['send_window_start'] ) ? max( 0, min( 23, intval( $settings['send_window_start'] ) ) ) : 0;
        $settings['send_window_end'] = isset( $settings['send_window_end'] ) ? max( 0, min( 23, intval( $settings['send_window_end'] ) ) ) : 0;

        $settings['non_public_group_access'] = isset( $settings['non_public_group_access'] ) ? sanitize_key( $settings['non_public_group_access'] ) : 'registered';
        if ( ! in_array( $settings['non_public_group_access'], array( 'registered', 'nobody' ), true ) ) {
            $settings['non_public_group_access'] = 'registered';
        }

        $settings['bounce_email'] = isset( $settings['bounce_email'] ) ? sanitize_email( $settings['bounce_email'] ) : '';
        if ( ! empty( $settings['bounce_email'] ) && ! is_email( $settings['bounce_email'] ) ) {
            $settings['bounce_email'] = '';
        }
        $settings['bounce_host'] = isset( $settings['bounce_host'] ) ? sanitize_text_field( $settings['bounce_host'] ) : '';
        $settings['bounce_port'] = isset( $settings['bounce_port'] ) ? max( 0, min( 65535, intval( $settings['bounce_port'] ) ) ) : 110;
        $settings['bounce_username'] = isset( $settings['bounce_username'] ) ? sanitize_text_field( $settings['bounce_username'] ) : '';
        $settings['bounce_security'] = isset( $settings['bounce_security'] ) ? sanitize_text_field( $settings['bounce_security'] ) : '';
        if ( ! in_array( $settings['bounce_security'], array( '', '/ssl' ), true ) ) {
            $settings['bounce_security'] = '';
        }

        if(isset($settings['email_caps'])) {
            $caps = $settings['email_caps'];
            unset($settings['email_caps']);

            foreach($wp_roles->get_names() as $name => $obj) {
                if($name == 'administrator') continue;
                $role_obj = get_role($name);
                if($role_obj) {
                    foreach($this->capabilities as $cap => $label) {
                        if(isset($caps[$cap][$name])) {
                            $role_obj->add_cap($cap);
                        } else {
                            $role_obj->remove_cap($cap);
                        }
                    }
                }
            }
        }

        //change time for CRON
        if ( isset($settings['cron_enable']) && 1 == $settings['cron_enable'] ) {
            if ( wp_next_scheduled( $this->cron_send_name ) )
                wp_clear_scheduled_hook( $this->cron_send_name );

            wp_schedule_event( time(), '2mins', $this->cron_send_name );
        }
        else {
            if ( wp_next_scheduled( $this->cron_send_name ) )
                wp_clear_scheduled_hook( $this->cron_send_name );
        }

        //Encrypt SMTP password
        if ( isset( $settings['smtp_pass'] ) && '********' == $settings['smtp_pass'] )
            unset( $settings['smtp_pass'] );
        elseif( isset( $settings['smtp_pass'] ) && '' != $settings['smtp_pass'] )
            $settings['smtp_pass'] = $this->_encrypt( $settings['smtp_pass'] );
        else
            $settings['smtp_pass'] = '';

        //Encrypt POP3 password
        if ( isset( $settings['bounce_password'] ) && '********' == $settings['bounce_password'] )
            unset( $settings['bounce_password'] );
        elseif( isset( $settings['bounce_password'] ) && '' != $settings['bounce_password'] )
            $settings['bounce_password'] = $this->_encrypt( $settings['bounce_password'] );
        else
            $settings['bounce_password'] = '';

        if (isset( $settings['subscribe_groups']))
            $settings['subscribe_groups'] = implode(',', $settings['subscribe_groups']);
        else {
            $settings['subscribe_groups'] = '';
        }


        foreach( $settings as $key => $item ) {
            if ( is_array( $item ) || is_object( $item ) ) {
                $item = wp_json_encode( $item );
            }
            $item = is_string( $item ) ? wp_unslash( $item ) : strval( $item );
            $result = $wpdb->query( $wpdb->prepare( "REPLACE INTO {$tb_prefix}enewsletter_settings SET `key` = %s, `value` = %s", $key, $item ) );
        }

        // Clear settings cache
        $cache_key = 'enewsletter_settings_' . md5($tb_prefix);
        delete_transient($cache_key);

        if ( isset($_REQUEST['mode']) && "install" == $_REQUEST['mode']) {
            // first setup of plugin
            wp_redirect( add_query_arg( array( 'page' => 'newsletters-dashboard', 'updated' => 'true', 'message' => urlencode( __( 'Das Plugin ist installiert!', 'email-newsletter' ) ) ), 'admin.php' ) );
            exit;
        } elseif($redirect == 1) {
            $newsletter_setting_page = (isset($_REQUEST['newsletter_setting_page'])) ? $_REQUEST['newsletter_setting_page'] : '';
            wp_redirect( add_query_arg( array( 'page' => 'newsletters-settings', 'tab' => $newsletter_setting_page, 'updated' => 'true', 'message' => urlencode( __( 'Die Einstellungen wurden gespeichert!', 'email-newsletter' ) ) ), 'admin.php' ) );
            exit;
        }
    }

    /**
     * Simply saves array of settings
     **/
    function save_settings_array( $settings, $tb_prefix = '' ) {
       global $wpdb;

        if(empty($tb_prefix))
            $tb_prefix = $this->tb_prefix;

        if( ! is_array( $settings ) )
            $settings = array();

        foreach( $settings as $key => $item )
             $result = $wpdb->query( $wpdb->prepare( "REPLACE INTO {$tb_prefix}enewsletter_settings SET `key` = %s, `value` = %s", $key, stripslashes( $item ) ) );

        // Clear settings cache
        $cache_key = 'enewsletter_settings_' . md5($tb_prefix);
        delete_transient($cache_key);

        return $result;
    }

    /**
     * Get Settings
     **/
    function get_settings($tb_prefix = '') {
        global $wpdb;

        if(empty($tb_prefix))
            $tb_prefix = $this->tb_prefix;

        // Performance: Check cache first
        $cache_key = 'enewsletter_settings_' . md5($tb_prefix);
        $cached_settings = get_transient($cache_key);
        if (false !== $cached_settings) {
            return $cached_settings;
        }

        if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_settings'" ) == "{$tb_prefix}enewsletter_settings" ) {
            $results = $wpdb->get_results( "SELECT * FROM {$tb_prefix}enewsletter_settings ORDER BY `key`", "ARRAY_A" );

            if ( $results ) {
                foreach( $results as $setting )
                    $this->settings[$setting['key']] = $setting['value'];

                //Set date format
                $date_format = get_option( 'date_format' );
                if ( $date_format )
                    $this->settings['date_format'] = $date_format;
                else
                    $this->settings['date_format'] = "Y-m-d";

                // Cache settings for 1 hour
                set_transient($cache_key, $this->settings, HOUR_IN_SECONDS);

                return $this->settings;
            }
        }
        return false;
    }

    /**
     * Install of plugin - creating tables in DB
     **/
    function install( $blog_id = '' ) {
        global $wpdb;

        if ( function_exists( 'is_multisite' ) && is_multisite() && 0 !== $blog_id && isset( $_GET['networkwide'] ) && $_GET['networkwide'] == 1 ) {
                $blogids = $wpdb->get_col( "SELECT blog_id FROM $wpdb->blogs" );
        } else {
            if ( 0 !== $blog_id )
                $blogids[] = $wpdb->blogid;
            else
                $blogids[] = $blog_id;
        }

        foreach ( $blogids as $blog_id ) {
            //Checking DB prefix
            if ( 1 < $blog_id )
                $tb_prefix = $wpdb->base_prefix . $blog_id . '_';
            else
                $tb_prefix = $wpdb->base_prefix;

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_newsletters'" ) != "{$tb_prefix}enewsletter_newsletters" ) {

                $enewsletter_table = "CREATE TABLE `{$tb_prefix}enewsletter_newsletters` (
                    `newsletter_id` int(11) NOT NULL auto_increment,
                    `create_date` int(11) NOT NULL,
                    `template` varchar(100) NOT NULL,
                    `subject` varchar(255) NOT NULL,
                    `from_name` varchar(255) NOT NULL,
                    `from_email` varchar(255) NOT NULL,
                    `content` text NOT NULL,
                    `contact_info` text NOT NULL,
                    `bounce_email` varchar(255) NOT NULL,
                    `sent` int(11) DEFAULT '0',
                    `opened` int(11) DEFAULT '0',
                    `bounced` int(11) DEFAULT '0',
                    PRIMARY KEY (`newsletter_id`)
                ) DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;";

                $result = $wpdb->query( $enewsletter_table );
            }

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_send'" ) != "{$tb_prefix}enewsletter_send" ) {

                $enewsletter_table = "CREATE TABLE `{$tb_prefix}enewsletter_send` (
                    `send_id` int(11) NOT NULL auto_increment,
                    `newsletter_id` int(11) NOT NULL,
                    `start_time` int(11) DEFAULT '0',
                    `end_time` int(11) DEFAULT '0',
                    `email_body` text,
                    PRIMARY KEY (`send_id`)
                ) DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;";

                $result = $wpdb->query( $enewsletter_table );
            }

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_send_members'" ) != "{$tb_prefix}enewsletter_send_members" ) {

                $enewsletter_table = "CREATE TABLE `{$tb_prefix}enewsletter_send_members` (
                    `send_id` int(11) NOT NULL,
                    `member_id` int(11) NOT NULL,
                    `wp_only_user_id` int(11) NOT NULL DEFAULT  '0',
                    `status` varchar(15),
                    `opened_time` int(11) DEFAULT '0',
                    `bounce_time` int(11) DEFAULT '0',
                    `sent_time` int(11)
                ) DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;";

                $result = $wpdb->query( $enewsletter_table );
            }

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_groups'" ) != "{$tb_prefix}enewsletter_groups" ) {

                $enewsletter_table = "CREATE TABLE `{$tb_prefix}enewsletter_groups` (
                    `group_id` int(11) NOT NULL auto_increment,
                    `group_name` varchar(255) NOT NULL,
                    `public` varchar(1) NOT NULL,
                    PRIMARY KEY (`group_id`)
                ) DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;";

                $result = $wpdb->query( $enewsletter_table );
            }

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_member_group'" ) != "{$tb_prefix}enewsletter_member_group" ) {

                $enewsletter_table = "CREATE TABLE `{$tb_prefix}enewsletter_member_group` (
                    `member_id` int(11) NOT NULL,
                    `group_id` int(11) NOT NULL
                ) DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;";

                $result = $wpdb->query( $enewsletter_table );
            }

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_members'" ) != "{$tb_prefix}enewsletter_members" ) {

                $enewsletter_table = "CREATE TABLE `{$tb_prefix}enewsletter_members` (
                    `member_id` int(11) NOT NULL auto_increment,
                    `wp_user_id` int(11) DEFAULT '0',
                    `member_fname` varchar(255),
                    `member_lname` varchar(255),
                    `member_email` varchar(255) NOT NULL,
                    `join_date` int(11) NOT NULL,
                    `member_info` text,
                    `sent` int(11) DEFAULT '0',
                    `opened` int(11) DEFAULT '0',
                    `bounced` int(11) DEFAULT '0',
                    `unsubscribe_code` varchar(20),
                    PRIMARY KEY (`member_id`)
                ) DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;";
                $result = $wpdb->query( $enewsletter_table );

                //Sync exist wp users
                $arg = array (
                    'blog_id' => $blog_id
                );
                $users = get_users( $arg );
                if ( $users )
                    foreach( $users as $user ) {
                        $unsubscribe_code = $this->gen_unsubscribe_code();
                        $result = $wpdb->query( $wpdb->prepare( "INSERT INTO {$tb_prefix}enewsletter_members SET
                            wp_user_id = %d,
                            member_fname = %s,
                            member_email = %s,
                            join_date = %d,
                            unsubscribe_code = '%s'
                         ", $user->ID, $user->user_nicename, $user->user_email, time(), $unsubscribe_code ) );
                    }

            }

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_settings'" ) != "{$tb_prefix}enewsletter_settings" ) {

                $enewsletter_table = "CREATE TABLE `{$tb_prefix}enewsletter_settings` (
                    `key` varchar(255) NOT NULL,
                    `value` text NOT NULL,
                    PRIMARY KEY (`key`)
                ) DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;";

                $result = $wpdb->query( $enewsletter_table );
            }

			// Added in v2.0
			if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_meta'" ) != "{$tb_prefix}enewsletter_meta" ) {

                $enewsletter_table = "CREATE TABLE `{$tb_prefix}enewsletter_meta` (
                    `meta_id` int(11) NOT NULL auto_increment,
                    `email_id` int(11) NOT NULL,
                    `meta_key` varchar(255),
                    `meta_value` longtext,
                    PRIMARY KEY (`meta_id`)
                ) DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;";

                $result = $wpdb->query( $enewsletter_table );
            }

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_campaigns'" ) != "{$tb_prefix}enewsletter_campaigns" ) {

                $enewsletter_table = "CREATE TABLE `{$tb_prefix}enewsletter_campaigns` (
                    `campaign_id` int(11) NOT NULL auto_increment,
                    `entity_type` varchar(20) NOT NULL,
                    `title` varchar(255) NOT NULL,
                    `status` varchar(20) NOT NULL,
                    `newsletter_id` int(11) NOT NULL,
                    `settings` longtext,
                    `targets` longtext,
                    `last_run` int(11) DEFAULT '0',
                    `next_run` int(11) DEFAULT '0',
                    `created_at` int(11) NOT NULL,
                    `updated_at` int(11) NOT NULL,
                    `created_by` int(11) DEFAULT '0',
                    PRIMARY KEY (`campaign_id`)
                ) DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;";

                $result = $wpdb->query( $enewsletter_table );
            }

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_campaign_runs'" ) != "{$tb_prefix}enewsletter_campaign_runs" ) {

                $enewsletter_table = "CREATE TABLE `{$tb_prefix}enewsletter_campaign_runs` (
                    `run_id` int(11) NOT NULL auto_increment,
                    `campaign_id` int(11) NOT NULL,
                    `run_key` varchar(191) NOT NULL,
                    `send_id` int(11) DEFAULT '0',
                    `source_post_id` int(11) DEFAULT '0',
                    `scheduled_at` int(11) DEFAULT '0',
                    `started_at` int(11) DEFAULT '0',
                    `finished_at` int(11) DEFAULT '0',
                    `status` varchar(20) NOT NULL,
                    `queued` int(11) DEFAULT '0',
                    `sent` int(11) DEFAULT '0',
                    `opened` int(11) DEFAULT '0',
                    `clicked` int(11) DEFAULT '0',
                    `bounced` int(11) DEFAULT '0',
                    `failed` int(11) DEFAULT '0',
                    `meta` longtext,
                    PRIMARY KEY (`run_id`),
                    UNIQUE KEY `run_key` (`run_key`)
                ) DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;";

                $result = $wpdb->query( $enewsletter_table );
            }

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_campaign_clicks'" ) != "{$tb_prefix}enewsletter_campaign_clicks" ) {

                $enewsletter_table = "CREATE TABLE `{$tb_prefix}enewsletter_campaign_clicks` (
                    `click_id` int(11) NOT NULL auto_increment,
                    `run_id` int(11) NOT NULL,
                    `campaign_id` int(11) NOT NULL,
                    `send_id` int(11) NOT NULL,
                    `member_key` varchar(32) NOT NULL,
                    `target_url` text,
                    `target_hash` char(32) NOT NULL,
                    `click_count` int(11) DEFAULT '1',
                    `first_clicked` int(11) DEFAULT '0',
                    `last_clicked` int(11) DEFAULT '0',
                    PRIMARY KEY (`click_id`),
                    UNIQUE KEY `run_member_target` (`run_id`,`member_key`,`target_hash`),
                    KEY `run_id` (`run_id`),
                    KEY `campaign_id` (`campaign_id`),
                    KEY `send_id` (`send_id`)
                ) DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;";

                $result = $wpdb->query( $enewsletter_table );
            }

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_campaign_dedupe'" ) != "{$tb_prefix}enewsletter_campaign_dedupe" ) {

                $enewsletter_table = "CREATE TABLE `{$tb_prefix}enewsletter_campaign_dedupe` (
                    `dedupe_id` int(11) NOT NULL auto_increment,
                    `campaign_id` int(11) NOT NULL,
                    `dedupe_key` varchar(191) NOT NULL,
                    `created_at` int(11) NOT NULL,
                    PRIMARY KEY (`dedupe_id`),
                    UNIQUE KEY `campaign_dedupe` (`campaign_id`,`dedupe_key`)
                ) DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;";

                $result = $wpdb->query( $enewsletter_table );
            }

			//create folder for custom themes
			$custom_theme_dir = $this->get_custom_theme_dir();

			if (!is_dir($custom_theme_dir)) {
				mkdir($custom_theme_dir);
			}

        }
    }

	function upgrade( $prev, $blog_id = '' ) {
		global $wpdb;

		if ( $this->is_plugin_active_for_network(plugin_basename($this->plugin_main_file)) ) {
                $blogids = $wpdb->get_col( "SELECT blog_id FROM $wpdb->blogs" );
        } else {
            if ( 0 !== $blog_id )
                $blogids[] = $wpdb->blogid;
            else
                $blogids[] = $blog_id;
        }

        foreach ( $blogids as $blog_id ) {
        	//Checking DB prefix
            if ( 1 < $blog_id )
                $tb_prefix = $wpdb->base_prefix . $blog_id . '_';
            else
                $tb_prefix = $wpdb->base_prefix;

            if($prev < 2.01) {
                if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_meta'" ) != $tb_prefix.'enewsletter_meta' ) {

                    $enewsletter_table = "CREATE TABLE `{$tb_prefix}enewsletter_meta` (
                        `meta_id` int(11) NOT NULL auto_increment,
                        `email_id` int(11) NOT NULL,
                        `meta_key` varchar(255),
                        `meta_value` longtext,
                        PRIMARY KEY (`meta_id`)
                    ) DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;";

                    $result = $wpdb->query( $enewsletter_table );
                }

    			//Take care of pop3 encryption
    			$settings = $this->get_settings($tb_prefix);
    			if(isset($settings['bounce_password']) && strlen($settings['bounce_password']) != 44) {
    				$new_settings['bounce_password'] = $this->_encrypt($settings['bounce_password']);
    				$this->save_settings($new_settings, $tb_prefix, 0);
    			}
            }

            if($prev < 2.3) {
                if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_send_members'" ) == $tb_prefix.'enewsletter_send_members' ) {
                    if ( !$wpdb->get_var( "SHOW COLUMNS FROM `{$tb_prefix}enewsletter_send_members` LIKE 'wp_only_user_id'" )) {
                        $enewsletter_table = "ALTER TABLE  `{$tb_prefix}enewsletter_send_members` ADD  `wp_only_user_id` INT( 11 ) NOT NULL DEFAULT  '0' AFTER  `member_id`";
                        $result = $wpdb->query( $enewsletter_table );
                    }
                }
            }
            if($prev < 2.5) {
                if($wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_settings'" ) == $tb_prefix.'enewsletter_settings') {
                    //allow for longer texts
                    $result = $wpdb->query("ALTER TABLE {$tb_prefix}enewsletter_settings MODIFY value text");
                }
                if($wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_meta'" ) == $tb_prefix.'enewsletter_meta') {
                    $result = $wpdb->query("DELETE a FROM {$tb_prefix}enewsletter_meta a LEFT JOIN {$tb_prefix}enewsletter_newsletters b ON a.email_id = b.newsletter_id WHERE b.newsletter_id IS NULL");
                }
            }
            if($prev < 2.51) {
                if($wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_members'" ) == $tb_prefix.'enewsletter_members') {
                    if ( !$wpdb->get_var( "SHOW COLUMNS FROM `{$tb_prefix}enewsletter_members` LIKE 'bounced'" ))
                        $result = $wpdb->query( "ALTER TABLE  `{$tb_prefix}enewsletter_members` ADD  `bounced` INT( 11 ) NULL AFTER `join_date`" );
                    if ( !$wpdb->get_var( "SHOW COLUMNS FROM `{$tb_prefix}enewsletter_members` LIKE 'opened'" ))
                        $result = $wpdb->query( "ALTER TABLE  `{$tb_prefix}enewsletter_members` ADD  `opened` INT( 11 ) NULL AFTER `join_date`" );
                    if ( !$wpdb->get_var( "SHOW COLUMNS FROM `{$tb_prefix}enewsletter_members` LIKE 'sent'" ))
                        $result = $wpdb->query( "ALTER TABLE  `{$tb_prefix}enewsletter_members` ADD  `sent` INT( 11 ) NULL AFTER `join_date`" );
                }
            }
            if($prev < 2.67) {
                if($wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_newsletters'" ) == $tb_prefix.'enewsletter_newsletters') {
                    //allow for longer texts
                    $result = $wpdb->query("ALTER TABLE {$tb_prefix}enewsletter_newsletters MODIFY contact_info text");
                }
            }
            if($prev < 2.703) {
                if($wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_newsletters'" ) == $tb_prefix.'enewsletter_newsletters') {
                    if ( !$wpdb->get_var( "SHOW COLUMNS FROM `{$tb_prefix}enewsletter_newsletters` LIKE 'bounced'" )) 
                        $result = $wpdb->query( "ALTER TABLE  `{$tb_prefix}enewsletter_newsletters` ADD  `bounced` INT( 11 ) NULL AFTER `bounce_email`" );
                    if ( !$wpdb->get_var( "SHOW COLUMNS FROM `{$tb_prefix}enewsletter_newsletters` LIKE 'opened'" ))
                        $result = $wpdb->query( "ALTER TABLE  `{$tb_prefix}enewsletter_newsletters` ADD  `opened` INT( 11 ) NULL AFTER `bounce_email`" );
                    if ( !$wpdb->get_var( "SHOW COLUMNS FROM `{$tb_prefix}enewsletter_newsletters` LIKE 'sent'" ))
                        $result = $wpdb->query( "ALTER TABLE  `{$tb_prefix}enewsletter_newsletters` ADD  `sent` INT( 11 ) NULL AFTER `bounce_email`" );
                }
            }
            if($prev < 2.704) {
                if($wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_send_members'" ) == $tb_prefix.'enewsletter_send_members') {
                    $result = $wpdb->query( "ALTER TABLE  `{$tb_prefix}enewsletter_send_members` DROP PRIMARY KEY" );
                }
            }
            if($prev < 2.705) {
                if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_members'" ) != "{$tb_prefix}enewsletter_members" ) {

                    $enewsletter_table = "CREATE TABLE `{$tb_prefix}enewsletter_members` (
                        `member_id` int(11) NOT NULL auto_increment,
                        `wp_user_id` int(11) DEFAULT '0',
                        `member_fname` varchar(255),
                        `member_lname` varchar(255),
                        `member_email` varchar(255) NOT NULL,
                        `join_date` int(11) NOT NULL,
                        `member_info` text,
                        `sent` int(11) DEFAULT '0',
                        `opened` int(11) DEFAULT '0',
                        `bounced` int(11) DEFAULT '0',
                        `unsubscribe_code` varchar(20),
                        PRIMARY KEY (`member_id`)
                    ) DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;";
                    $result = $wpdb->query( $enewsletter_table );

                    //Sync exist wp users
                    $arg = array (
                        'blog_id' => $blog_id
                    );
                    $users = get_users( $arg );
                    if ( $users )
                        foreach( $users as $user ) {
                            $unsubscribe_code = $this->gen_unsubscribe_code();
                            $result = $wpdb->query( $wpdb->prepare( "INSERT INTO {$tb_prefix}enewsletter_members SET
                                wp_user_id = %d,
                                member_fname = %s,
                                member_email = %s,
                                join_date = %d,
                                unsubscribe_code = '%s'
                             ", $user->ID, $user->user_nicename, $user->user_email, time(), $unsubscribe_code ) );
                        }

                }
            }
            if($prev < 2.729) {
                if(function_exists( 'mcrypt_decrypt' ) ) {
                    $settings = $this->get_settings($tb_prefix);
                    $new_settings = array();
                    
                    if(isset($settings['bounce_password'])) {
                        $settings['bounce_password'] = trim( @mcrypt_decrypt( MCRYPT_RIJNDAEL_256, DB_PASSWORD, base64_decode( $settings['bounce_password'] ), MCRYPT_MODE_ECB ) );
                    }
                    if(isset($settings['smtp_pass'])) {
                        $new_settings['smtp_pass'] = trim( @mcrypt_decrypt( MCRYPT_RIJNDAEL_256, DB_PASSWORD, base64_decode( $settings['smtp_pass'] ), MCRYPT_MODE_ECB ) );
                    }

                    if($new_settings)
                        $this->save_settings($new_settings, $tb_prefix, 0);
                }
            }
		}

        if($prev < 2.51) {
            //turns on stats migration
            if($this->is_plugin_active_for_network(plugin_basename($this->plugin_main_file))) {
                update_site_option('email_newsletter_upgraded_cron', 0);
                update_site_option('email_newsletter_upgraded_cron_migrate_stats', 0);
            }
            else {
                update_option('email_newsletter_upgraded_cron', 0);
                update_option('email_newsletter_upgraded_cron_migrate_stats', 0);
            }
        }
	}

    function upgrade_cron() {
        global $wpdb;
        @set_time_limit( 0 );

        if ( $this->is_plugin_active_for_network(plugin_basename($this->plugin_main_file)) ) {
            $blogids = $wpdb->get_col( "SELECT blog_id FROM $wpdb->blogs" );
        } else
            $blogids[] = $wpdb->blogid;

        if($this->is_plugin_active_for_network(plugin_basename($this->plugin_main_file)))
            $upgraded_cron_migrate_stats = get_site_option('email_newsletter_upgraded_cron_migrate_stats', 1);
        else
            $upgraded_cron_migrate_stats = get_option('email_newsletter_upgraded_cron_migrate_stats', 1);

        $total = $count = $count_all = $count_blogs = 0;
        foreach ( $blogids as $blog_id ) {
            $count_blogs ++;
            //Checking DB prefix
            if ( 1 < $blog_id )
                $tb_prefix = $wpdb->base_prefix . $blog_id . '_';
            else
                $tb_prefix = $wpdb->base_prefix;

            if(!$upgraded_cron_migrate_stats && $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_members'" ) == $tb_prefix.'enewsletter_members' && $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_send_members'" ) == $tb_prefix.'enewsletter_send_members') {
                $arg['where'] = 'sent IS NULL';
                $members = $this->get_members( $arg, 0, 1, $tb_prefix );
                $members = is_array($members) ? $members : array();

                $total = $total + count($members);
                $count = 0;
                foreach ($members as $member) {
                    $count_all ++;
                    $count ++;
                    if(empty($member['count_sent']))
                        $member['count_sent'] = 0;
                    if(empty($member['count_opened']))
                        $member['count_opened'] = 0;
                    if(empty($member['count_bounced']))
                        $member['count_bounced'] = 0;

                    $result = $wpdb->query( $wpdb->prepare( "UPDATE {$tb_prefix}enewsletter_members SET sent = %d WHERE member_id = %d", $member['count_sent'], $member['member_id'] ) );
                    $result = $wpdb->query( $wpdb->prepare( "UPDATE {$tb_prefix}enewsletter_members SET opened = %d WHERE member_id = %d", $member['count_opened'], $member['member_id'] ) );
                    $result = $wpdb->query( $wpdb->prepare( "UPDATE {$tb_prefix}enewsletter_members SET bounced = %d WHERE member_id = %d", $member['count_bounced'], $member['member_id'] ) );
                }
                if($count == count($members)) {
                    $result = $wpdb->query("DELETE a FROM {$tb_prefix}enewsletter_send_members a LEFT JOIN {$tb_prefix}enewsletter_send b ON a.send_id = b.send_id WHERE b.send_id IS NULL");
                }
            }
        }

        if(!$upgraded_cron_migrate_stats && $total == $count_all && count($blogids) == $count_blogs) {
            if($this->is_plugin_active_for_network(plugin_basename($this->plugin_main_file))) {
                update_site_option('email_newsletter_upgraded_cron', 1);
                update_site_option('email_newsletter_upgraded_cron_migrate_stats', 1);
            }
            else {
                update_option('email_newsletter_upgraded_cron', 1);
                update_option('email_newsletter_upgraded_cron_migrate_stats', 1);
            }
        }

        die();
    }

    /**
     * Deleting tables from DB
     **/
    function uninstall( $blog_id = '' ) {
        global $wpdb, $wp_roles;

        $remove_from_network = false;
        $deleting_specific_site = $blog_id ? true : false;

        if ( $remove_from_network ) {
                $blogids = $wpdb->get_col( "SELECT blog_id FROM $wpdb->blogs" );
        } else {
            $blogids = array();
            if ( $deleting_specific_site )
                $blogids[] = $blog_id;
            else
                $blogids[] = $wpdb->blogid;
        }

        foreach ( $blogids as $blog_id ) {
            //Checking DB prefix
            if ( 1 < $blog_id )
                $tb_prefix = $wpdb->base_prefix . $blog_id . '_';
            else
                $tb_prefix = $wpdb->base_prefix;          

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_newsletters'" ) == "{$tb_prefix}enewsletter_newsletters" )
                $wpdb->query("DROP TABLE IF EXISTS {$tb_prefix}enewsletter_newsletters");

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_send'" ) == "{$tb_prefix}enewsletter_send" )
                $wpdb->query( "DROP TABLE IF EXISTS {$tb_prefix}enewsletter_send" );

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_send_members'" ) == "{$tb_prefix}enewsletter_send_members" )
                $wpdb->query( "DROP TABLE IF EXISTS {$tb_prefix}enewsletter_send_members" );

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_groups'" ) == "{$tb_prefix}enewsletter_groups" )
                $wpdb->query( "DROP TABLE IF EXISTS {$tb_prefix}enewsletter_groups" );

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_member_group'" ) == "{$tb_prefix}enewsletter_member_group" )
                $wpdb->query( "DROP TABLE IF EXISTS {$tb_prefix}enewsletter_member_group" );

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_members'" ) == "{$tb_prefix}enewsletter_members" )
                $wpdb->query( "DROP TABLE IF EXISTS {$tb_prefix}enewsletter_members" );

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_settings'" ) == "{$tb_prefix}enewsletter_settings" )
                $wpdb->query( "DROP TABLE IF EXISTS {$tb_prefix}enewsletter_settings" );

            //added in 2.0
            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_meta'" ) == "{$tb_prefix}enewsletter_meta" )
                $wpdb->query( "DROP TABLE IF EXISTS {$tb_prefix}enewsletter_meta" );

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_campaign_dedupe'" ) == "{$tb_prefix}enewsletter_campaign_dedupe" )
                $wpdb->query( "DROP TABLE IF EXISTS {$tb_prefix}enewsletter_campaign_dedupe" );

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_campaign_runs'" ) == "{$tb_prefix}enewsletter_campaign_runs" )
                $wpdb->query( "DROP TABLE IF EXISTS {$tb_prefix}enewsletter_campaign_runs" );

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_campaign_clicks'" ) == "{$tb_prefix}enewsletter_campaign_clicks" )
                $wpdb->query( "DROP TABLE IF EXISTS {$tb_prefix}enewsletter_campaign_clicks" );

            if ( $wpdb->get_var( "SHOW TABLES LIKE '{$tb_prefix}enewsletter_campaigns'" ) == "{$tb_prefix}enewsletter_campaigns" )
                $wpdb->query( "DROP TABLE IF EXISTS {$tb_prefix}enewsletter_campaigns" );

            //if we are deleting entire site, we dont need to deal with it.
            if(!$deleting_specific_site) {
                foreach($wp_roles->get_names() as $name => $obj) {
                    if($name == 'administrator') continue;
                    $role_obj = get_role($name);
                    if($role_obj) {
                        foreach($this->capabilities as $cap => $label) {
                            $role_obj->remove_cap($cap);
                        }
                    }
                }

                //Delete all CRON actions
                if ( wp_next_scheduled( $this->cron_send_name ) )
                    wp_clear_scheduled_hook( $this->cron_send_name );

                if ( wp_next_scheduled( 'e_newsletter_cron_check_bounces_' . $wpdb->blogid .'_1' ) )
                    wp_clear_scheduled_hook( 'e_newsletter_cron_check_bounces_' . $wpdb->blogid .'_1' );

                if ( wp_next_scheduled( 'e_newsletter_cron_check_bounces_' . $wpdb->blogid .'_2' ) )
                    wp_clear_scheduled_hook( 'e_newsletter_cron_check_bounces_' . $wpdb->blogid .'_2' );

                delete_option( 'enewsletter_cron_send_run' );
                delete_option('email_newsletter_install_dismissed');
                delete_option('email_newsletter_version');
            }
        }

		//remove folder for custom themes
        if($remove_from_network) {
    		$custom_theme_dir = $this->get_custom_theme_dir();
    		if (is_dir($custom_theme_dir)) {
    			$this->delete_dir($custom_theme_dir);
    		}
        }

        //remove data about site options
        if($remove_from_network)
            delete_site_option('email_newsletter_version');
    }

    /**
     * Get path to custom theme directory
     **/
    function get_custom_theme_dir() {
		$enewsletter_themes_dir = wp_upload_dir();
		$enewsletter_themes_dir = $enewsletter_themes_dir['basedir'];
		//$enewsletter_themes_dir = substr($enewsletter_themes_dir, 0, strpos($enewsletter_themes_dir, '/uploads'));

		if(!empty($enewsletter_themes_dir)) {
			$enewsletter_themes_dir = $enewsletter_themes_dir.'/enewsletter-custom-themes';
			return $enewsletter_themes_dir;
		}

		return false;
    }

    /**
     * Deletes whole dir
     **/
    function delete_dir($src) {
		$dir = opendir($src);
		while(false !== ( $file = readdir($dir)) ) {
			if (( $file != '.' ) && ( $file != '..' )) {
				if ( is_dir($src . '/' . $file) ) {
					$this->delete_dir($src . '/' . $file);
				}
				else {
					unlink($src . '/' . $file);
				}
			}
		}
		rmdir($src);
		closedir($dir);
    }

    /**
     * Check if network active
     **/
    function is_plugin_active_for_network( $plugin ) {
        if ( !is_multisite() )
            return false;

        $plugins = get_site_option( 'active_sitewide_plugins');
        if ( isset($plugins[$plugin]) )
            return true;

        return false;
    }

    /**
     * Encrypt text (SMTP & POP password)
     **/
    protected function _encrypt( $text ) {
        if  ( function_exists( 'mcrypt_encrypt' ) ) {
            return base64_encode( @mcrypt_encrypt( MCRYPT_RIJNDAEL_256, md5(DB_PASSWORD), $text, MCRYPT_MODE_ECB ) );
        } else {
            return $text;
        }
    }

    /**
     * Decrypt password (SMTP & POP password)
     **/
    protected function _decrypt( $text ) {
        if ( function_exists( 'mcrypt_decrypt' ) ) {
            return trim( @mcrypt_decrypt( MCRYPT_RIJNDAEL_256, md5(DB_PASSWORD), base64_decode( $text ), MCRYPT_MODE_ECB ) );
        } else {
            return $text;
        }
    }

    /**
     * Build safe structured log payload.
     **/
    function normalize_log_context( $context ) {
        $result = array();
        if ( ! is_array( $context ) ) {
            return $result;
        }

        foreach ( $context as $key => $value ) {
            $key = sanitize_key( (string) $key );
            if ( '' === $key ) {
                continue;
            }

            if ( in_array( $key, array( 'password', 'pass', 'pwd', 'smtp_pass', 'bounce_password', 'token', 'secret', 'api_key' ), true ) ) {
                $result[ $key ] = '[redacted]';
                continue;
            }

            if ( is_scalar( $value ) || null === $value ) {
                $result[ $key ] = $value;
                continue;
            }

            if ( is_array( $value ) ) {
                $result[ $key ] = $this->normalize_log_context( $value );
                continue;
            }

            $result[ $key ] = '[object]';
        }

        return $result;
    }

    /**
     * Structured log helper.
     **/
    function log_event( $event, $level = 'info', $context = array() ) {
        $level = sanitize_key( (string) $level );
        if ( ! in_array( $level, array( 'debug', 'info', 'warning', 'error' ), true ) ) {
            $level = 'info';
        }

        $event = sanitize_key( str_replace( '-', '_', (string) $event ) );
        if ( '' === $event ) {
            $event = 'event';
        }

        $payload = array(
            'level' => $level,
            'event' => $event,
            'context' => $this->normalize_log_context( $context ),
        );

        $this->write_log( wp_json_encode( $payload ) );
    }

    /**
     * Get debug log file path.
     **/
    function get_debug_log_file_path() {
        $uploads = wp_upload_dir();
        $base_dir = ! empty( $uploads['basedir'] ) ? $uploads['basedir'] : WP_CONTENT_DIR . '/uploads';

        return trailingslashit( $base_dir ) . 'e-newsletter/debug.log';
    }

    /**
     * Get max debug log file size before rotation.
     **/
    function get_debug_log_max_bytes() {
        $default = 5 * 1024 * 1024;
        $value = apply_filters( 'email_newsletter_debug_log_max_bytes', $default );
        $value = intval( $value );
        return $value > 0 ? $value : $default;
    }

    /**
     * Rotate debug log file when max size is reached.
     **/
    function rotate_debug_log_if_needed() {
        $file = $this->get_debug_log_file_path();
        if ( ! file_exists( $file ) ) {
            return;
        }

        $max_size = $this->get_debug_log_max_bytes();
        $size = @filesize( $file );
        if ( false === $size || $size < $max_size ) {
            return;
        }

        $rotated = $file . '.1';
        if ( file_exists( $rotated ) ) {
            @unlink( $rotated );
        }

        @rename( $file, $rotated );
        @file_put_contents( $file, '' );
    }

    /**
     * Download-friendly debug log file name.
     **/
    function get_debug_log_download_name() {
        return 'enewsletter-debug-' . date_i18n( 'Ymd-His' ) . '.log';
    }

    /**
     * Parse one debug log line.
     **/
    function parse_debug_log_line( $line ) {
        $line = (string) $line;
        $entry = array(
            'time' => '',
            'level' => 'legacy',
            'event' => 'legacy',
            'message' => trim( $line ),
            'context' => array(),
        );

        if ( preg_match( '/^\[(.*?)\](.*)$/', $line, $matches ) ) {
            $entry['time'] = trim( $matches[1] );
            $entry['message'] = trim( $matches[2] );
        }

        $decoded = json_decode( $entry['message'], true );
        if ( is_array( $decoded ) && isset( $decoded['event'] ) ) {
            $entry['level'] = isset( $decoded['level'] ) ? sanitize_key( (string) $decoded['level'] ) : 'info';
            $entry['event'] = sanitize_key( (string) $decoded['event'] );
            $entry['context'] = isset( $decoded['context'] ) && is_array( $decoded['context'] ) ? $decoded['context'] : array();
            $entry['message'] = isset( $decoded['message'] ) ? (string) $decoded['message'] : '';
        }

        return $entry;
    }

    /**
     * Return parsed debug log entries.
     **/
    function get_debug_log_entries( $limit = 200, $level_filter = '', $event_filter = '', $search = '' ) {
        $file = $this->get_debug_log_file_path();
        if ( ! file_exists( $file ) ) {
            return array();
        }

        $raw_lines = @file( $file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES );
        if ( ! is_array( $raw_lines ) ) {
            return array();
        }

        $entries = array();
        $level_filter = sanitize_key( (string) $level_filter );
        $event_filter = sanitize_key( (string) $event_filter );
        $search = strtolower( trim( (string) $search ) );

        foreach ( $raw_lines as $line ) {
            $entry = $this->parse_debug_log_line( $line );

            if ( $level_filter && $entry['level'] !== $level_filter ) {
                continue;
            }

            if ( $event_filter && $entry['event'] !== $event_filter ) {
                continue;
            }

            if ( $search ) {
                $haystack = strtolower( $entry['message'] . ' ' . wp_json_encode( $entry['context'] ) . ' ' . $entry['event'] . ' ' . $entry['level'] );
                if ( false === strpos( $haystack, $search ) ) {
                    continue;
                }
            }

            $entries[] = $entry;
        }

        $entries = array_reverse( $entries );
        $limit = max( 1, min( 1000, intval( $limit ) ) );
        return array_slice( $entries, 0, $limit );
    }

    /**
     * Clear debug log file.
     **/
    function clear_debug_log() {
        $file = $this->get_debug_log_file_path();
        if ( ! file_exists( $file ) ) {
            return true;
        }

        return false !== @file_put_contents( $file, '' );
    }

    /**
     * Write log for CRON
     **/
    function write_log( $message ) {
        if ( empty( $this->debug ) ) {
            return false;
        }

        $file = $this->get_debug_log_file_path();
        $this->rotate_debug_log_if_needed();

        $dir = dirname( $file );
        if ( ! is_dir( $dir ) ) {
            @mkdir( $dir, 0777, true );
        }

        $handle = fopen( $file, 'ab' );
        if ( ! $handle ) {
            return false;
        }
        if ( is_array( $message ) || is_object( $message ) ) {
            $message = wp_json_encode( $message );
        }

        $data = date( "[d.m.Y H:i:s]" ) . (string) $message . "\r\n";
        fwrite( $handle, $data );
        fclose( $handle );

        return true;
    }
}