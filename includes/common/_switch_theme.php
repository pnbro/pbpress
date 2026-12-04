<?php

//예전 버전(7.9 이하)의 서버 내부 테마 전환용 파일 — 현재 코어는 사용하지 않음(pb_switch_theme 가 직접 전환)
//1회용 키(_theme_switch_key_)가 저장돼 있고 요청 토큰이 정확히 일치할 때만 동작하며, 설치된 테마만 허용한다
require(dirname( __FILE__ ) . '/../../defined.php');
require(PB_DOCUMENT_PATH . 'includes/initialize.php');

global $pb_config;

header("Content-Type:application/json; charset=".$pb_config->charset);

$_pb_switch_theme_authorized = false;

set_error_handler('_pb_exceptions_switch_theme_error_handler');
function _pb_exceptions_switch_theme_error_handler($severity_, $message_, $filename_, $lineno_){
	//@ 억제 판정 : PHP 8부터 @ 사용 중에도 error_reporting()이 0이 아니므로 비트 비교로 판정
	if(!(error_reporting() & $severity_)){
		return true;
	}

	//PHP 버젼업에 따른 사용중단 예고(Deprecated)는 테마전환을 중단하지 않고 로그만 남김
	if(pb_log_deprecated_error($severity_, $message_, $filename_, $lineno_)){
		return true;
	}
	global $pb_config, $_pb_switch_theme_authorized;
	header("Content-Type:application/json; charset=".$pb_config->charset);
	echo json_encode(array(
		'success' => false,
		'error_title' => __("에러발생"),
		'error_message' => pb_error_response_message($severity_, $message_, $filename_, $lineno_),
	));
	//인증된 전환 도중의 오류일 때만 테마를 비움(인증 전 오류로 사이트 테마가 지워지지 않도록)
	if($_pb_switch_theme_authorized){
		pb_option_update(PB_OPTION_THEME_NAME, null);
	}
	pb_end();
}

function _pb_switch_theme_reject(){
	echo json_encode(array(
		'success' => false,
		'error_title' => __("에러발생"),
		'error_message' => __("잘못된 요청입니다."),
	));
	pb_end();
}

$theme_ = isset($_POST['theme']) ? $_POST['theme'] : null;
$request_token_ = isset($_POST['request_token']) ? $_POST['request_token'] : null;
$switch_key_ = pb_option_value("_theme_switch_key_");

//키가 비었거나(미설정) 요청 토큰이 없거나 다르면 무조건 거부
if(!is_string($theme_) || !is_string($request_token_) || !is_string($switch_key_)
	|| !strlen($switch_key_) || !strlen($request_token_) || !hash_equals($switch_key_, $request_token_)){
	_pb_switch_theme_reject();
}

//키는 1회용 — 확인 즉시 폐기
pb_option_update("_theme_switch_key_", null);

//설치된 테마(themes 아래 폴더, 이름 규칙 충족)만 허용
if(!pb_theme_exists($theme_)){
	_pb_switch_theme_reject();
}

$_pb_switch_theme_authorized = true;
$switch_result_ = pb_switch_theme($theme_);

if(pb_is_error($switch_result_)){
	echo json_encode(array(
		'success' => false,
		'error_title' => $switch_result_->error_title(),
		'error_message' => $switch_result_->error_message(),
	));
	pb_end();
}

echo json_encode(array(
	'success' => true,
));
pb_end();
	
?>
