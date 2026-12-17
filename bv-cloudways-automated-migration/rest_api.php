<?php

if (!defined('ABSPATH')) exit;

if (!class_exists('CWSRestAPI')) :
class CWSRestAPI {
  public $bvinfo;
  public $siteinfo;

  public function __construct($bvinfo, $siteinfo) {
    $this->bvinfo = $bvinfo;
    $this->siteinfo = $siteinfo;
    add_action('rest_api_init', array($this, 'registerRoutes'));
  }

  public function registerRoutes() {
    register_rest_route('cloudways-migrator/v1', '/connection-key', array(
      'methods' => WP_REST_Server::READABLE,
      'permission_callback' => array($this, 'checkPermissions'),
      'callback' => array($this, 'getConnectionKey'),
    ));
  }

  public function checkPermissions() {
    // WordPress authenticates application passwords before this check.
    $required_capability = is_multisite() ? 'manage_network_options' : 'manage_options';
    if (current_user_can($required_capability)) {
      return true;
    }

    return new WP_Error(
      'cloudways_connection_key_forbidden',
      'You do not have permission to access the connection key.',
      array('status' => rest_authorization_required_code())
    );
  }

  public function getConnectionKey($request) {
    $connection_key = $this->bvinfo->getConnectionKey();
    if (empty($connection_key)) {
      return new WP_Error(
        'cloudways_connection_key_unavailable',
        'Unable to generate the connection key.',
        array('status' => 500)
      );
    }

    $response = new WP_REST_Response(array(
      'connection_key' => $connection_key,
      'site_url' => $this->siteinfo->siteurl(),
    ), 200);
    $response->header('Cache-Control', 'private, no-store, no-cache, must-revalidate');
    return $response;
  }
}
endif;
