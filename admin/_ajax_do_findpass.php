<?php

include(dirname( __FILE__ ) . "/includes.php");

header("Content-Type:application/json; charset=UTF-8");

$user_email_ = _POST('user_email');

if(!is_string($user_email_) || !strlen($user_email_)){
	echo json_encode(array(
		'success' => false,
		'error_title' => __('에러발생'),
		'error_message' => __('요청값이 잘못되었습니다.'),
	));
	pb_admin_end();	
}

$user_data_ = pb_user_by_user_email($user_email_);

//가입 여부·재발송 제한과 관계없이 응답은 같게 한다(발송 실패는 서버 로그에만 남김)
if(isset($user_data_) && pb_user_findpass_can_resend($user_data_)){
	$send_result_ = pb_user_send_email_for_findpass($user_email_);

	if(pb_is_error($send_result_) || $send_result_ === false){
		//발송하지 못한 키는 지워 바로 다시 요청할 수 있게 함
		pb_user_remove_findpass_validation_key($user_data_['id']);
		error_log("[admin-findpass] 비밀번호 재설정 메일을 발송하지 못했습니다.");
	}
}

echo json_encode(array(
	'success' => true,
));

pb_admin_end();

?>