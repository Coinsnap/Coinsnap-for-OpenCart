<?php

$_['heading_title']		= 'Coinsnap';

// Text
$_['text_payment']		= 'Payment';
$_['text_success']		= 'Coinsnap configuration is saved.';
$_['text_incomplete']	= 'Coinsnap configuration is incomplete ';
$_['text_all_zones']	= 'All zones';
$_['text_extension']        = 'Extensions';

$_['text_order_amount'] = 'Min order amount is';
$_['error_connection'] = 'API connection is not established';
$_['error_no_payment_method'] = 'No payment method is configured';

// Entry
$_['entry_geo_zone']     		= 'Geo Zone';
$_['entry_status']       		= 'Status';
$_['entry_sort_order']   		= 'Sort order';
$_['entry_method_name']   		= 'Method name';
$_['entry_coinsnap_status'] = 'Module status';

$_['entry_settings_title']  = 'Connection settings';
$_['entry_status_title']  = 'Payment status';
$_['entry_discount_title']  = 'Bitcoin discount settings';
$_['entry_other_title']  = 'Other settings';

$_['entry_provider']        = 'Provider';

$_['entry_store_id']  			= 'Coinsnap Store ID';
$_['entry_api_key']   			= 'Coinsnap API Key';

$_['entry_btcpay_server_url']  			= 'BTCPay server URL';
$_['entry_btcpay_store_id']  			= 'BTCPay Store ID';
$_['entry_btcpay_api_key']  			= 'BTCPay API Key';

$_['entry_autoredirect']    = 'Redirect after payment';
$_['entry_returnurl']       = 'Return URL after payment';

$_['entry_discount_enabled']       = 'Discount enabled';
$_['entry_discount_type']       = 'Discount type';
$_['entry_discount_type_fixed']       = 'Fixed';
$_['entry_discount_type_percentage'] = 'Percentage';

$_['entry_discount_amount']       = 'Discount amount';
$_['entry_discount_amount_limit']       = 'Max discount amount, %';
$_['entry_discount_percentage']       = 'Discount amount, %';

$_['entry_new_status']     = 'New Status';
$_['entry_expired_status']     = 'Expired Status';
$_['entry_settled_status']     = 'Settled Status';
$_['entry_processing_status']     = 'Processing Status';
$_['error_btcpay_server_url'] = 'Enter the BTCPay server URL, starting with https://';
$_['error_btcpay_api_key_scope'] = 'The BTCPay API key was refused. Create a key limited to this store, with only the store permissions this extension needs (create and view invoices, view store settings, modify webhooks).';
$_['error_webhook']     = 'Unable to register Webhook URL, check Store ID and API Key';
$_['text_saved_not_connected'] = 'The settings are saved, but the webhook is not connected%s Payments are refused until it is connected. Save again to retry.';
$_['text_saved_not_checked'] = 'The settings are saved, but the webhook could not be checked%s Save again to retry.';
$_['text_webhook_not_connected'] = 'The webhook is not connected: payments are refused. Save the settings to connect it.';
$_['coinsnap_logo']        = '<a href="http://coinsnap.io" target="_blank"><img src="../extension/coinsnap/admin/view/image/logo.png" alt="coinsnap" title="coinsnap"  /></a>';
$_['coinsnap_description']  = 'Coinsnap - Bitcoin + Lightning Payments';
$_['text_edit']             = 'Edit Coinsnap Payment Extension';




$_['fieldset_coinsnap_module']			= 'Settings';

// Help
$_['help_geo_zone']     	= '';
$_['help_coinsnap_status']   = '';
$_['help_sort_order']   	= '';
$_['help_method_name']   	= 'Name of the method displayed to the customer at payment method selection (checkout step 5)';

$_['help_store_id']  	= 'Enter Store ID Given by Coinsnap';
$_['help_api_key']   	= 'Enter API Key Given by Coinsnap';

$_['help_btcpay_server_url']   	= 'Enter BTCPay server URL';
$_['help_btcpay_store_id']  	= 'Enter Store ID on BTCPay server';
$_['help_btcpay_api_key']   	= 'Enter API Key for BTCPay server';

$_['help_returnurl']   = 'Custom return URL after successful payment (default URL if blank)';
$_['help_discount_type']   = 'Choose discount type: amount or percents';

$_['help_discount_amount']       = 'Discount amount';
$_['help_discount_amount_limit']       = 'Max discount amount for fixed discount, %';
$_['help_discount_percentage']       = 'Discount amount in percents (%)';

// Error
$_['error_permission']				= 'You do not have permission to modify Coinsnap payment module';

$_['required_method_name']			= $_['entry_method_name'].' required';
$_['required_store_id']			= $_['entry_store_id'].' required';
$_['required_api_key']			= $_['entry_api_key'].' required';

$_['required_btcpay_server_url']			= $_['entry_btcpay_server_url'].' required';
$_['required_btcpay_store_id']			= $_['entry_btcpay_store_id'].' required';
$_['required_btcpay_api_key']			= $_['entry_btcpay_api_key'].' required';

$_['error_config']					= 'Your Coinsnap configuration is wrong';


?>