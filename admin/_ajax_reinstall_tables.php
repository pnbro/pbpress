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

if(!pb_verify_request_token("pbpress_manage_site", _POST('request_chip'))){
	echo json_encode(array(
		'success' => false,
		'error_title' => __('에러발생'),
		'error_message' => __('요청토큰이 잘못되었습니다.'),
	));
	pb_admin_end();	
}

global $pbdb;
$pbdb->install_tables();

if(!$pbdb->exists_table("options")){
	echo json_encode(array(
		'success' => false,
		'error_title' => __('에러발생'),
		'error_message' => __('테이블 설치 중, 에러가 발생했습니다.'),
	));
	pb_admin_end();
}

echo json_encode(array(
	'success' => true,
	'redirect_url' => pb_admin_url("manage-site"),
));

pb_admin_end();

?>