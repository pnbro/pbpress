<?php

include(dirname( __FILE__ ) . "/includes.php");

//사이트설정 변경은 사이트관리(manage_site) 권한자만(관리자화면 접근 권한만으로는 불가)
if(!pb_user_has_authority_task(pb_current_user_id(), "manage_site")){
	echo json_encode(array(
		'success' => false,
		'error_title' => __('권한없음'),
		'error_message' => __('사이트관리 권한이 없습니다.'),
	));
	pb_admin_end();	
}


global $pb_config;

header("Content-Type:application/json; charset=".$pb_config->charset);

$settings_data_ = _POST('settings_data');

if(!isset($settings_data_) || !is_array($settings_data_)){
	echo json_encode(array(
		'success' => false,
		'error_title' => __('에러발생'),
		'error_message' => __('요청값이 잘못되었습니다.'),
	));
	pb_admin_end();	
}

if(!pb_verify_request_token("pbpress_manage_site", isset($settings_data_['_request_chip']) ? $settings_data_['_request_chip'] : null)){
	echo json_encode(array(
		'success' => false,
		'error_title' => __('에러발생'),
		'error_message' => __('요청토큰이 잘못되었습니다.'),
	));
	pb_admin_end();	
}

$crypted_columns_ = _POST('crypted_columns', array());

foreach($crypted_columns_ as $crypted_column_){
	$settings_data_[$crypted_column_] = pb_crypt_decrypt($settings_data_[$crypted_column_]);
}

$site_name_ = $settings_data_['site_name'];
$site_desc_ = $settings_data_['site_desc'];

pb_option_update("site_name", $site_name_);
pb_option_update("site_desc", $site_desc_);


pb_hook_do_action('pb-admin-update-site-settings', $settings_data_);

echo json_encode(array(
	'success' => true,
	'redirect_url' => pb_admin_url("manage-site"),
));

pb_admin_end();

?>