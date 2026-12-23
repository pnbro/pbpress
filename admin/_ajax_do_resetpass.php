<?php

include(dirname( __FILE__ ) . "/includes.php");

header("Content-Type:application/json; charset=UTF-8");

$request_data_ = _POST('request_data');

if(!is_array($request_data_)
	|| !isset($request_data_['_request_chip'], $request_data_['user_email'], $request_data_['vkey'], $request_data_['user_pass'])
	|| !is_string($request_data_['_request_chip']) || !is_string($request_data_['user_email'])
	|| !is_string($request_data_['vkey']) || !is_string($request_data_['user_pass'])){
	echo json_encode(array(
		'success' => false,
		'error_title' => __('에러발생'),
		'error_message' => __('요청값이 잘못되었습니다.'),
	));
	pb_admin_end();	
}

if(!pb_verify_request_token("pbpress_admin_resetpass", $request_data_['_request_chip'])){
	echo json_encode(array(
		'success' => false,
		'error_title' => __('에러발생'),
		'error_message' => __('요청토큰이 잘못되었습니다.'),
	));
	pb_admin_end();	
}

$user_email_ = $request_data_['user_email'];
$vkey_ = $request_data_['vkey'];
$user_pass_ = pb_crypt_decrypt($request_data_['user_pass']);

$user_data_ = pb_user_by_user_email($user_email_);

if(!isset($user_data_)){
	echo json_encode(array(
		'success' => false,
		'error_title' => __('잘못된 인증키'),
		'error_message' => __('비밀번호인증키가 잘못되었습니다.'),
	));
	pb_admin_end();	
}

$check_vkey_ = pb_user_check_findpass_validation_key($user_data_['id'], $vkey_);

if(pb_is_error($check_vkey_)){
	echo json_encode(array(
		'success' => false,
		'error_title' => $check_vkey_->error_title(),
		'error_message' => $check_vkey_->error_message(),
	));
	pb_admin_end();		
}

//새 비밀번호를 읽지 못했거나 비었으면 저장하지 않음(인증키는 그대로 두어 다시 시도 가능)
if(!is_string($user_pass_) || !strlen(trim($user_pass_))){
	echo json_encode(array(
		'success' => false,
		'error_title' => __("비밀번호 재설정 실패"),
		'error_message' => __("비밀번호를 입력하세요"),
	));
	pb_admin_end();
}

pb_user_change_password($user_data_['id'], $user_pass_);

echo json_encode(array(
	'success' => true,
	'redirect_url' => pb_admin_login_url(),
));

pb_admin_end();

?>