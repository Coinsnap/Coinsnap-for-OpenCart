<?php
namespace Opencart\Admin\Controller\Extension\Coinsnap\Payment;
if(!defined('COINSNAP_SERVER_URL')){ define( 'COINSNAP_SERVER_URL', 'https://app.coinsnap.io' );}
if(!defined('COINSNAP_API_PATH')){define( 'COINSNAP_API_PATH', '/api/v1/');}
if(!defined('COINSNAP_SERVER_PATH')){define( 'COINSNAP_SERVER_PATH', 'stores' );}

require_once(DIR_EXTENSION.'coinsnap/library/loader.php');
require_once(DIR_EXTENSION.'coinsnap/system/library/coinsnap/ApiReason.php');
require_once(DIR_EXTENSION.'coinsnap/system/library/coinsnap/WebhookState.php');
use Coinsnap\Client\Webhook;

class Coinsnap extends \Opencart\System\Engine\Controller {	
	
    private $error = array();		
    // Why the payment server refused the last webhook request; shown to the merchant next to the error.
    private $webhookRefusal = '';
    public const COINSNAP_WEBHOOK_EVENTS = ['New','Expired','Settled','Processing'];
    public const BTCPAY_WEBHOOK_EVENTS = ['InvoiceCreated','InvoiceExpired','InvoiceSettled','InvoiceProcessing'];
	
    public function index() {
        $this->load->language('extension/coinsnap/payment/coinsnap');
        $this->document->setTitle($this->language->get('heading_title'));
        $this->document->addScript('/extension/coinsnap/admin/view/javascript/admin.js');
	$this->load->model('setting/setting');		
				
		
        $this->load->model('localisation/order_status');
	$data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();
		
		/*
		 * labels and fieldsets
		 */
		$data['heading_title']					= $this->language->get('heading_title');
		$data['text_enabled']						= $this->language->get('text_enabled');
		$data['text_disabled']					= $this->language->get('text_disabled');		
		$data['text_all_zones']					= $this->language->get('text_all_zones');
		
		
		$data['fieldset_payment_coinsnap_module']			= $this->language->get('fieldset_payment_coinsnap_module');		
		$data['fieldset_coinsnap']			= $this->language->get('fieldset_coinsnap');
		
		/*
		 * Module settings
		 */
		$data['entry_payment_coinsnap_status']	= $this->language->get('entry_payment_coinsnap_status');
		$data['entry_geo_zone']		= $this->language->get('entry_geo_zone');
		$data['entry_sort_order']		= $this->language->get('entry_sort_order');
		$data['entry_method_name']	= $this->language->get('entry_method_name');
		
		//helps
		$data['help_method_name']		= $this->language->get('help_method_name');
		$data['help_payment_coinsnap_status']	= $this->language->get('help_payment_coinsnap_status');
		$data['help_geo_zone']		= $this->language->get('help_geo_zone');
		$data['help_sort_order']		= $this->language->get('help_sort_order');
		$data['help_sort_order']		= $this->language->get('help_sort_order');		
		
			
		

		if (isset($this->request->post['payment_coinsnap_status'])) {
			$data['payment_coinsnap_status'] = $this->request->post['payment_coinsnap_status'];
		} else {
			$data['payment_coinsnap_status'] = $this->config->get('payment_coinsnap_status');
		}

                if (isset($this->request->post['payment_coinsnap_autoredirect'])) {
			$data['payment_coinsnap_autoredirect'] = $this->request->post['payment_coinsnap_autoredirect'];
		} else {
			$data['payment_coinsnap_autoredirect'] = $this->config->get('payment_coinsnap_autoredirect');
		}
                
                if (isset($this->request->post['payment_coinsnap_discount_enabled'])) {
			$data['payment_coinsnap_discount_enabled'] = $this->request->post['payment_coinsnap_discount_enabled'];
		} else {
			$data['payment_coinsnap_discount_enabled'] = $this->config->get('payment_coinsnap_discount_enabled');
		}
                
                
		$this->load->model('localisation/geo_zone');
		$data['geo_zones'] = $this->model_localisation_geo_zone->getGeoZones();

		if (isset($this->request->post['payment_coinsnap_geo_zone_id'])) {
			$data['payment_coinsnap_geo_zone_id'] = $this->request->post['payment_coinsnap_geo_zone_id'];
		} else {
			$data['payment_coinsnap_geo_zone_id'] = $this->config->get('payment_coinsnap_geo_zone_id');
		}
		if (isset($this->request->post['payment_coinsnap_sort_order'])) {
			$data['payment_coinsnap_sort_order'] = $this->request->post['payment_coinsnap_sort_order'];
		} else {
			$data['payment_coinsnap_sort_order'] = $this->config->get('payment_coinsnap_sort_order');
		}
		
		
		if (isset($this->error['method_name'])) {
			$data['error_method_name'] = $this->error['method_name'];
		} else {
			$data['error_method_name'] = '';
		}
		
		/*
		 * Coinsnap 
		 */
                $data['entry_settings_title'] = $this->language->get('entry_settings_title');
                $data['entry_status_title'] = $this->language->get('entry_status_title');
                $data['entry_discount_title'] = $this->language->get('entry_discount_title');
                $data['entry_other_title'] = $this->language->get('entry_other_title');
                
		$data['entry_store_id']	= $this->language->get('entry_store_id');		
		$data['entry_api_key']	= $this->language->get('entry_api_key');
                
                $data['entry_btcpay_server_url']= $this->language->get('entry_btcpay_server_url');
                $data['entry_btcpay_store_id']	= $this->language->get('entry_btcpay_store_id');		
		$data['entry_btcpay_api_key']	= $this->language->get('entry_btcpay_api_key');
                
		$data['entry_new_status']	= $this->language->get('entry_new_status');		
		$data['entry_expired_status']	= $this->language->get('entry_expired_status');				
		$data['entry_settled_status']	= $this->language->get('entry_settled_status');		
		$data['entry_processing_status']= $this->language->get('entry_processing_status');	
                
                $data['entry_autoredirect']     = $this->language->get('entry_autoredirect');
		$data['entry_returnurl']        = $this->language->get('entry_returnurl');
                
                $data['entry_discount_enabled']         = $this->language->get('entry_discount_enabled');
		$data['entry_discount_type']            = $this->language->get('entry_discount_type');
		$data['entry_discount_type_fixed']      = $this->language->get('entry_discount_type_fixed');
		$data['entry_discount_type_percentage'] = $this->language->get('entry_discount_type_percentage');
                
                $data['entry_discount_amount']          = $this->language->get('entry_discount_amount');
                $data['entry_discount_amount_limit']    = $this->language->get('entry_discount_amount_limit');
                $data['entry_discount_percentage']      = $this->language->get('entry_discount_percentage');
		
		$data['help_store_id']		= $this->language->get('help_store_id');		
		$data['help_api_key']		= $this->language->get('help_api_key');	
                
                $data['help_btcpay_server_url'] = $this->language->get('help_btcpay_server_url');
                $data['help_btcpay_store_id']  	= $this->language->get('help_btcpay_store_id');
                $data['help_btcpay_api_key']   	= $this->language->get('help_btcpay_api_key');

                $data['help_returnurl']   =     $this->language->get('help_returnurl');
		$data['help_discount_type'] =   $this->language->get('help_discount_type');
                
                $data['help_discount_amount']       = $this->language->get('help_discount_amount');
                $data['help_discount_amount_limit']       = $this->language->get('help_discount_amount_limit');
                $data['help_discount_percentage']       = $this->language->get('help_discount_percentage');
		
		//errors
		
		if (isset($this->error['store_id'])) {
			$data['error_store_id'] = $this->error['store_id'];
		} else {
			$data['error_store_id'] = '';
		}
		if (isset($this->error['api_key'])) {
			$data['error_api_key'] = $this->error['api_key'];
		} else {
			$data['error_api_key'] = '';
		}
		
		if (isset($this->request->post['payment_coinsnap_provider'])) {
			$data['payment_coinsnap_provider'] = $this->request->post['payment_coinsnap_provider'];
		} else {
			$data['payment_coinsnap_provider'] = $this->config->get('payment_coinsnap_provider');
		}
		
		if (isset($this->request->post['payment_coinsnap_store_id'])) {
			$data['payment_coinsnap_store_id'] = $this->request->post['payment_coinsnap_store_id'];
		} else {
			$data['payment_coinsnap_store_id'] = $this->config->get('payment_coinsnap_store_id');
		}
		
		// Only a hint of the stored key reaches the page, never the key.
		$data['payment_coinsnap_api_key_hint'] = $this->secretHint((string)$this->config->get('payment_coinsnap_api_key'));
                
                if (isset($this->request->post['payment_coinsnap_btcpay_server_url'])) {
			$data['payment_coinsnap_btcpay_server_url'] = $this->request->post['payment_coinsnap_btcpay_server_url'];
		} else {
			$data['payment_coinsnap_btcpay_server_url'] = $this->config->get('payment_coinsnap_btcpay_server_url');
		}
		
		if (isset($this->request->post['payment_coinsnap_btcpay_store_id'])) {
			$data['payment_coinsnap_btcpay_store_id'] = $this->request->post['payment_coinsnap_btcpay_store_id'];
		} else {
			$data['payment_coinsnap_btcpay_store_id'] = $this->config->get('payment_coinsnap_btcpay_store_id');
		}
		
		// Only a hint of the stored key reaches the page, never the key.
		$data['payment_coinsnap_btcpay_api_key_hint'] = $this->secretHint((string)$this->config->get('payment_coinsnap_btcpay_api_key'));
                
                if (isset($this->request->post['payment_coinsnap_returnurl'])) {
			$data['payment_coinsnap_returnurl'] = $this->request->post['payment_coinsnap_returnurl'];
		} else {
			$data['payment_coinsnap_returnurl'] = $this->config->get('payment_coinsnap_returnurl');
		}
                
                if (isset($this->request->post['payment_coinsnap_discount_type'])) {
			$data['payment_coinsnap_discount_type'] = $this->request->post['payment_coinsnap_discount_type'];
		} else {
			$data['payment_coinsnap_discount_type'] = $this->config->get('payment_coinsnap_discount_type');
		}
		
		if (isset($this->request->post['payment_coinsnap_discount_amount'])) {
			$data['payment_coinsnap_discount_amount'] = $this->request->post['payment_coinsnap_discount_amount'];
		} else {
			$data['payment_coinsnap_discount_amount'] = $this->config->get('payment_coinsnap_discount_amount');
		}
                
                if (isset($this->request->post['payment_coinsnap_discount_amount_limit'])) {
			$data['payment_coinsnap_discount_amount_limit'] = $this->request->post['payment_coinsnap_discount_amount_limit'];
		} else {
			$data['payment_coinsnap_discount_amount_limit'] = $this->config->get('payment_coinsnap_discount_amount_limit');
		}
                
                if (isset($this->request->post['payment_coinsnap_discount_percentage'])) {
			$data['payment_coinsnap_discount_percentage'] = $this->request->post['payment_coinsnap_discount_percentage'];
		} else {
			$data['payment_coinsnap_discount_percentage'] = $this->config->get('payment_coinsnap_discount_percentage');
		}
		

		if (isset($this->request->post['payment_coinsnap_new_status'])) {			
			$data['payment_coinsnap_new_status'] = $this->request->post['payment_coinsnap_new_status'];
		} else {
			$new_status = $this->config->get('payment_coinsnap_new_status');			
			$data['payment_coinsnap_new_status'] = (!empty($new_status)) ? $new_status : '1';
		}	
		
		
		if (isset($this->request->post['payment_coinsnap_expired_status'])) {			
			$data['payment_coinsnap_expired_status'] = $this->request->post['payment_coinsnap_expired_status'];
		} else {
			$expired_status = $this->config->get('payment_coinsnap_expired_status');			
			$data['payment_coinsnap_expired_status'] = (!empty($expired_status)) ? $expired_status : '14';
		}
                
                if (isset($this->request->post['payment_coinsnap_settled_status'])) {			
			$data['payment_coinsnap_settled_status'] = $this->request->post['payment_coinsnap_settled_status'];
		} else {
			$settled_status = $this->config->get('payment_coinsnap_settled_status');			
			$data['payment_coinsnap_settled_status'] = (!empty($settled_status)) ? $settled_status : '2';
		}

		if (isset($this->request->post['payment_coinsnap_processing_status'])) {
			$data['payment_coinsnap_processing_status'] = $this->request->post['payment_coinsnap_processing_status'];
		} else {
			$processing_status = $this->config->get('payment_coinsnap_processing_status'); 			
			$data['payment_coinsnap_processing_status'] = (!empty($processing_status)) ? $processing_status : '2';
		}		
		

		if (isset($this->request->post['payment_coinsnap_method_name'])) {
			$data['payment_coinsnap_method_name'] = $this->request->post['payment_coinsnap_method_name'];
		} else {
			$method_name = $this->config->get('payment_coinsnap_method_name'); 			
			$data['payment_coinsnap_method_name'] = (!empty($method_name)) ? $method_name : 'Bitcoin + Lightning';
		}
                
                if (isset($this->request->post['payment_coinsnap_discount_type'])) {
                    $data['payment_coinsnap_discount_type'] = $this->request->post['payment_coinsnap_discount_type'];
		} else {
                    $method_name = $this->config->get('payment_coinsnap_method_name');
		}
		

		/*
		 * Buttons
		 */
		$data['button_save']    = $this->language->get('button_save');
		$data['button_cancel']	= $this->language->get('button_cancel');
		$data['button_search']	= $this->language->get('button_search');		

			

		
		if (isset($this->error['warning'])) {
			$data['error_warning'] = $this->error['warning'];
		} else {
			$data['error_warning'] = '';
		}
		// Configured, but without the webhook of this provider and store: the storefront refuses payments.
		if ($data['error_warning'] === '' && (string) $this->getStoreId() !== ''
			&& !\CoinsnapOpencart\WebhookState::connected($this->config->get('payment_coinsnap_webhook'), $this->getProvider(), (string) $this->getStoreId())) {
			$data['error_warning'] = $this->language->get('text_webhook_not_connected');
		}
		
		/*
		 * Navigation
		 */
		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment')
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/coinsnap/payment/coinsnap', 'user_token=' . $this->session->data['user_token'])
		];
		
		$data['action'] = $this->url->link('extension/coinsnap/payment/coinsnap|save', 'user_token=' . $this->session->data['user_token']);
		$data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=payment');
		

		$data['user_token'] = $this->session->data['user_token'];

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');		
			
        $this->response->setOutput($this->load->view('extension/coinsnap/payment/coinsnap', $data));
    }

    public function save(): void {
	
        $this->load->language('extension/coinsnap/payment/coinsnap');
	$json = [];
		
	$this->load->model('setting/setting');
	$this->keepStoredApiKeys();
	if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate() && $this->btcpayKeyAccepted()) {			
			
            if($this->model_setting_setting->getValue('payment_coinsnap_webhook') !== null){
                $this->request->post['payment_coinsnap_webhook'] = $this->model_setting_setting->getValue('payment_coinsnap_webhook');
            }
            else {
                $this->request->post['payment_coinsnap_webhook'] = '';
            }
            
            // The catalog cannot know the admin folder; invoices link to the order with it.
            $this->request->post['payment_coinsnap_admin_url'] = HTTP_SERVER;

            $this->model_setting_setting->editSetting('payment_coinsnap', $this->request->post);
            
            $provider = ($this->request->post['payment_coinsnap_provider'] === 'btcpay')? 'btcpay' : 'coinsnap';
            $api_url =  ($provider === 'btcpay')? $this->request->post['payment_coinsnap_btcpay_server_url'] : COINSNAP_SERVER_URL;
            $store_id = ($provider === 'btcpay')? $this->request->post['payment_coinsnap_btcpay_store_id'] : $this->request->post['payment_coinsnap_store_id'];			
            $api_key =  ($provider === 'btcpay')? $this->request->post['payment_coinsnap_btcpay_api_key'] : $this->request->post['payment_coinsnap_api_key'];
                    
            try {
                $webhookExists = $this->webhookExists($api_url, $api_key, $store_id, $provider);
            } catch (\Throwable $e) {
                // An API error is not "no webhook": registering now would replace a working secret.
                $webhookExists = null;
                $this->logWebhookRefusal('webhook check failed', $e);
                $webhookProblem = 'text_saved_not_checked';
            }
            if ($webhookExists === false) {
                if (! $this->registerWebhook($api_url, $api_key, $store_id, $provider)) {
                    // The server has no webhook of ours for this store, so a stored one is of no use any more.
                    $this->model_setting_setting->editValue('payment_coinsnap', 'payment_coinsnap_webhook', '');
                    $webhookProblem = 'text_saved_not_connected';
                }
                else {
                    $json['info'] = 'Webhook is successfully registered';
                }
            }
            elseif ($webhookExists === true) {
                $json['info'] = 'Webhook exists';
            }
            // The storefront starts payments only with the webhook of this provider and store.
            if (!\CoinsnapOpencart\WebhookState::connected($this->model_setting_setting->getValue('payment_coinsnap_webhook'), $provider, (string) $store_id)) {
                $webhookProblem = 'text_saved_not_connected';
            }
            
            $client = new \Coinsnap\Client\Invoice($api_url, $api_key);
            $store = new \Coinsnap\Client\Store($api_url, $api_key);
            $currency = $this->model_setting_setting->getValue('config_currency');
            if(!isset($currency) || $currency === null){
                $currency = 'EUR';
            }

            $connectionData = '';

            if ($this->request->post['payment_coinsnap_provider'] === 'btcpay') {

                    try {
                        $storePaymentMethods = $store->getStorePaymentMethods($store_id);

                        if ($storePaymentMethods['code'] === 200) {
                            if ($storePaymentMethods['result']['onchain'] && !$storePaymentMethods['result']['lightning']) {
                                $checkInvoice = $client->checkPaymentData(0, $currency, 'bitcoin', 'calculation');
                            } elseif ($storePaymentMethods['result']['lightning']) {
                                $checkInvoice = $client->checkPaymentData(0, $currency, 'lightning', 'calculation');
                            }
                        }
                    } catch (\Exception $e) {
                        $errorMessage = $this->language->get('error_connection');
                    }

            }
            else {
                    $checkInvoice = $client->checkPaymentData(0, $currency, 'coinsnap', 'calculation');
            }

            if (isset($checkInvoice) && $checkInvoice['result']) {
                    $connectionData = $this->language->get('text_order_amount') .' '. $checkInvoice['min_value'].' '.$currency;
            } else {
                    $connectionData = $this->language->get('error_no_payment_method');
            }
                    
            // One outcome: never a success message next to a webhook error.
            if (isset($webhookProblem)) {
                $json['error'] = sprintf($this->language->get($webhookProblem), $this->webhookReason());
            }
            else {
                $json['success'] = $this->language->get('text_success') . ' '. $connectionData;
            }
        }
        else {							
            $json['error'] = $this->error['warning'] ?? '';
        }

        $this->response->addHeader('Content-Type: application/json');
	$this->response->setOutput(json_encode($json));
    }
	
    private function validate() {
		
        $exit = false;
        
        //  Modify permission check
        if (!$this->user->hasPermission('modify', 'extension/coinsnap/payment/coinsnap')) {			
            $this->error['warning'] = $this->language->get('error_permission');
            $exit = true;
        }
	
        //  Payment method name
        if (!$this->request->post['payment_coinsnap_method_name']) {
            $this->error['warning'] = $this->language->get('required_method_name');			
            $exit = true;
	}
	
        
        if ($this->request->post['payment_coinsnap_provider'] === 'coinsnap' && !$this->request->post['payment_coinsnap_store_id']) {
			
			$this->error['warning'] = $this->language->get('required_store_id');			
			$exit = true;
		}
		if ($this->request->post['payment_coinsnap_provider'] === 'coinsnap' && !$this->request->post['payment_coinsnap_api_key']) {
			
			$this->error['warning'] = $this->language->get('required_api_key');			
			$exit = true;
		}
		
		if ($this->request->post['payment_coinsnap_provider'] === 'btcpay' && !$this->request->post['payment_coinsnap_btcpay_server_url']) {
			
			$this->error['warning'] = $this->language->get('required_btcpay_server_url');			
			$exit = true;
		}
		if ($this->request->post['payment_coinsnap_provider'] === 'btcpay' && !$this->request->post['payment_coinsnap_btcpay_store_id']) {
			
			$this->error['warning'] = $this->language->get('required_btcpay_store_id');			
			$exit = true;
		}
		if ($this->request->post['payment_coinsnap_provider'] === 'btcpay' && !$this->request->post['payment_coinsnap_btcpay_api_key']) {
			
			$this->error['warning'] = $this->language->get('required_btcpay_api_key');			
			$exit = true;
		}
                
        if (null === $this->config->get('payment_coinsnap_webhook')){
            $this->request->post['payment_coinsnap_webhook'] = [];
        }
                
		
        if ($exit) {
            return false;
	}
	$exit = false;
		
        if (!$exit) {
            return true;
	} else {
            return false;
        }
    }	
	
    public function getWebhookUrl(){
        return $webhook_url = HTTP_CATALOG . 'index.php?route=extension/coinsnap/payment/coinsnap.webhook';
    }
    
    public function getProvider() {
        return ($this->config->get('payment_coinsnap_provider') === 'btcpay') ? 'btcpay' : 'coinsnap';
    }        
            
    public function getApiUrl() {
        return ($this->getProvider() === 'btcpay')? $this->config->get('payment_coinsnap_btcpay_server_url') : COINSNAP_SERVER_URL;
    }	

    public function getStoreId() {
        return ($this->getProvider() === 'btcpay')? $this->config->get('payment_coinsnap_btcpay_store_id') : $this->config->get('payment_coinsnap_store_id');
    }	
    
    public function getApiKey() {
        return ($this->getProvider() === 'btcpay')? $this->config->get('payment_coinsnap_btcpay_api_key') : $this->config->get('payment_coinsnap_api_key');
    }

    public function webhookExists(string $apiUrl, string $apiKey, string $storeId, string $provider): bool{
        
        $whClient = new \Coinsnap\Client\Webhook($apiUrl, $apiKey);
        $storedWebhook = json_decode((string)$this->model_setting_setting->getValue('payment_coinsnap_webhook'),true);
        // The stored secret belongs to one provider and store. One saved before 1.3.0 (no provider) is replaced,
        // so the secret rotates once after the upgrade.
        if (!is_array($storedWebhook) || ($storedWebhook['provider'] ?? '') !== $provider || (string)($storedWebhook['store_id'] ?? '') !== $storeId) {
            $storedWebhook = null;
        }
        $isWebhook = false;

        // Throws when the API can't be asked; the caller must not treat that as "no webhook".
        foreach ($whClient->getWebhooks($storeId) as $webhook) {
            if (strpos($webhook->getData()['url'], $this->getWebhookUrl()) === false) {
                continue;
            }
            if ($storedWebhook && is_array($storedWebhook) && $webhook->getData()['id'] === $storedWebhook['id']){
                $isWebhook = true;
                continue;
            }
            try {
                $whClient->deleteWebhook($storeId, $webhook->getData()['id']);
            } catch (\Throwable $e) {
                $this->log->write('Coinsnap: stale webhook could not be deleted');
            }
        }

        return $isWebhook;
    }
	
    public function registerWebhook(string $apiUrl, string $apiKey, string $storeId, string $provider){
        $this->load->language('extension/coinsnap/payment/coinsnap');
        $this->load->model('setting/setting');
        try {
            $whClient = new Webhook($apiUrl, $apiKey);
            $webhook_events = ($provider === 'btcpay') ? self::BTCPAY_WEBHOOK_EVENTS : self::COINSNAP_WEBHOOK_EVENTS;
            $webhook = $whClient->createWebhook(
                $storeId,   //$storeId
                $this -> getWebhookUrl(), //$url
                $webhook_events,   //$specificEvents
                null    //$secret
            );
            
            $webhook_data = [
                    'id' => $webhook->getData()['id'],
                    'secret' => $webhook->getData()['secret'],
                    'url' => $webhook->getData()['url'],
                    'provider' => $provider,
                    'store_id' => $storeId
            ];
            
            
            $this->model_setting_setting->editValue('payment_coinsnap', 'payment_coinsnap_webhook', json_encode($webhook_data));
            
            return $webhook;

        } catch (\Throwable $e) {
            // No echo and no stored webhook in the message: it holds the secret.
            $this->logWebhookRefusal('webhook could not be registered', $e);
            return false;
        }
    }

    // Logs the HTTP status and the server's reason only: never keys, secrets, headers or request bodies.
    private function logWebhookRefusal(string $what, \Throwable $e): void {
        $this->webhookRefusal = \CoinsnapOpencart\ApiReason::of($e);
        $this->log->write('Coinsnap: '.$what.' (status '.(int)$e->getCode().')'.($this->webhookRefusal !== '' ? ': '.$this->webhookRefusal : ''));
    }

    // ": <the server's reason>." or "." for the message; the page inserts it as HTML, so the reason is escaped.
    private function webhookReason(): string {
        if ($this->webhookRefusal === '') {
            return '.';
        }
        return ': '.rtrim(htmlspecialchars($this->webhookRefusal, ENT_QUOTES, 'UTF-8'), '.').'.';
    }

    // Empty key fields keep the stored keys; a changed BTCPay URL never gets the stored BTCPay key.
    private function keepStoredApiKeys(): void {
        $post =& $this->request->post;
        if (($post['payment_coinsnap_api_key'] ?? '') === '') {
            $post['payment_coinsnap_api_key'] = (string)$this->config->get('payment_coinsnap_api_key');
        }
        $btcpayUrlUnchanged = (string)($post['payment_coinsnap_btcpay_server_url'] ?? '') === (string)$this->config->get('payment_coinsnap_btcpay_server_url');
        if (($post['payment_coinsnap_btcpay_api_key'] ?? '') === '' && $btcpayUrlUnchanged) {
            $post['payment_coinsnap_btcpay_api_key'] = (string)$this->config->get('payment_coinsnap_btcpay_api_key');
        }
    }

    // A BTCPay key is saved only if BTCPay says every permission it has is a store permission for the configured
    // store: an unrestricted key controls the merchant's whole server. Checked when the key, URL or store changes.
    private function btcpayKeyAccepted(): bool {
        $post = $this->request->post;
        if (($post['payment_coinsnap_provider'] ?? '') !== 'btcpay') {
            return true;
        }
        $url = rtrim((string)($post['payment_coinsnap_btcpay_server_url'] ?? ''), '/');
        $storeId = (string)($post['payment_coinsnap_btcpay_store_id'] ?? '');
        $apiKey = (string)($post['payment_coinsnap_btcpay_api_key'] ?? '');
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true) || !parse_url($url, PHP_URL_HOST)) {
            $this->error['warning'] = $this->language->get('error_btcpay_server_url');
            return false;
        }
        $unchanged = $this->config->get('payment_coinsnap_provider') === 'btcpay'
            && $url === rtrim((string)$this->config->get('payment_coinsnap_btcpay_server_url'), '/')
            && $storeId === (string)$this->config->get('payment_coinsnap_btcpay_store_id')
            && $apiKey === (string)$this->config->get('payment_coinsnap_btcpay_api_key');
        if ($unchanged) {
            return true;
        }
        try {
            $response = (new \Coinsnap\Http\CurlClient())->request('GET', $url . '/api/v1/api-keys/current', [
                'Accept' => 'application/json',
                'Authorization' => 'token ' . $apiKey,
            ]);
            $key = $response->getStatus() === 200 ? json_decode($response->getBody(), true) : null;
        } catch (\Throwable $e) {
            $key = null;
        }
        $permissions = is_array($key) && is_array($key['permissions'] ?? null) ? $key['permissions'] : null;
        if ($permissions === null || !self::btcpayKeyIsAcceptable($permissions, $storeId)) {
            $this->log->write('Coinsnap: BTCPay API key refused (not limited to the configured store, or not readable)');
            $this->error['warning'] = $this->language->get('error_btcpay_api_key_scope');
            return false;
        }
        return true;
    }

    // Every permission must be "btcpay.store.<name>:<storeId>"; one without a store ID works for all stores.
    public static function btcpayKeyIsAcceptable(array $permissions, string $storeId): bool {
        if ($permissions === [] || $storeId === '') {
            return false;
        }
        foreach ($permissions as $permission) {
            [$policy, $scope] = array_pad(explode(':', (string)$permission, 2), 2, '');
            if (strpos($policy, 'btcpay.store.') !== 0 || $scope !== $storeId) {
                return false;
            }
        }
        return true;
    }

    private function secretHint(string $value): string {
        return $value === '' ? '' : '••••••••' . substr($value, -4);
    }
}