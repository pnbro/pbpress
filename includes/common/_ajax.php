<?php

if(!defined('PB_DOCUMENT_PATH')){
	die( '-1' );
}

global $pb_config;

header("Content-Type:application/json; charset=".$pb_config->charset);

set_error_handler('_pb_exceptions_ajax_error_handler');

function _pb_exceptions_ajax_error_handler($severity_, $message_, $filename_, $lineno_){
	//@ 억제 판정 : PHP 8부터 @ 사용 중에도 error_reporting()이 0이 아니므로 비트 비교로 판정
	if(!(error_reporting() & $severity_)){
		return true;
	}

	//PHP 버젼업에 따른 사용중단 예고(Deprecated)는 요청을 중단하지 않고 로그만 남김
	if(pb_log_deprecated_error($severity_, $message_, $filename_, $lineno_)){
		return true;
	}

	@ob_clean();
	
	global $pb_config;
	header("Content-Type:application/json; charset=".$pb_config->charset);
	pb_hook_do_action('pb_ajax_error_occurred', $severity_, $message_, $filename_, $lineno_);
	echo json_encode(array(
		'success' => false,
		'error_title' => __("에러발생"),
		'error_message' => pb_error_response_message($severity_, $message_, $filename_, $lineno_),
	));
	pb_end();
}

function pb_ajax_success($data_ = array()){
	$results_ = array_merge($data_, array(
		'success' => true,
	));

	echo json_encode($results_);

	global $__pb_ajax_refuse_die;
	if(!$__pb_ajax_refuse_die) pb_end();
}
function pb_ajax_error($arg_ = null, $error_message_ = null){
	if(pb_is_error($arg_)){
		$error_message_ = $arg_->error_message();
		$arg_ = $arg_->error_title();
	}

	echo json_encode(array(
		'success' => false,
		'error_title' => $arg_,
		'error_message' => $error_message_,
	));
	global $__pb_ajax_refuse_die;
	if(!$__pb_ajax_refuse_die) pb_end();
}

function pb_ajax_override_call($key_){
	global $__pb_ajax_refuse_die;

	$__pb_ajax_refuse_die = true;
	ob_start();
	pb_hook_do_action('pb_ajax_'.$key_);	

	$results_ = ob_get_clean();	

	$__pb_ajax_refuse_die = false;

	$result_json_ = @json_decode($results_, true);

	if(!isset($result_json_) || $result_json_['success'] !== true){
		echo $results_;
		pb_end();
		return false;
	}

	return true;
}

$rewrite_slug_ = pb_current_slug();
$rewrite_path_ = pb_rewrite_path();

if($rewrite_slug_ !== "ajax" || count($rewrite_path_) < 2){
	pb_redirect_404();
	pb_end();
}

$ajax_action_ = $rewrite_path_[1];

//요청토큰(CSRF)이 필요한 액션 — 코어 관리자 쓰기 작업. 테마·플러그인은 pb_ajax_request_token_actions 필터로 추가 가능
//토큰은 로그인 화면의 PBVAR.request_token 이 jQuery AJAX 에 X-PB-Request-Token 헤더로 자동 첨부됨(POST _pb_request_token 도 허용)
if(pb_ajax_requires_request_token($ajax_action_)){
	pb_check_ajax_referer($ajax_action_);
}

pb_hook_do_action('pb_ajax_' . $ajax_action_);
pb_end();
	
?>