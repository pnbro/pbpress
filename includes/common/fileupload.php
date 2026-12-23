<?php

if(!defined('PB_DOCUMENT_PATH')){
	die( '-1' );
}

include_once(PB_DOCUMENT_PATH . "includes/common/fileupload.storage.php");
include_once(PB_DOCUMENT_PATH . "includes/common/fileupload.serve.php");

function pb_fileupload_url($params_ = array()){
	return pb_make_url(pb_home_url("fileupload"), $params_);
}
function pb_chunk_fileupload_url($params_ = array()){
	return pb_make_url(pb_home_url("chunkfileupload"), $params_);
}
function pb_filebase_url($file_path_ = null, $params_ = array(), $handler_ = null){
	$file_upload_handler_ = pb_fileupload_handler($handler_);
	if(!isset($file_upload_handler_) || pb_is_error($file_upload_handler_)) return null;
	return pb_hook_apply_filters('pb_filebase_url', $file_upload_handler_->filebase_url($file_path_, $params_), $file_path_, $params_);
}

//비로그인 업로드 허용 여부 — 기본 false. 비회원 첨부가 필요한 사이트는 pb-config.php 의 PB_UPLOAD_ALLOW_GUEST 또는 pb_fileupload_allow_guest 필터로 허용
function pb_fileupload_allow_guest(){
	return pb_hook_apply_filters('pb_fileupload_allow_guest', defined('PB_UPLOAD_ALLOW_GUEST') && PB_UPLOAD_ALLOW_GUEST === true) === true;
}

//업로드 허용 여부 — 로그인(또는 비로그인 허용 설정)을 기본값으로 pb_fileupload_before 필터가 최종 결정
function pb_fileupload_is_allowed(){
	$allowed_ = pb_hook_apply_filters('pb_fileupload_before', pb_is_user_logged_in() || pb_fileupload_allow_guest());
	return !pb_is_error($allowed_) && !!$allowed_;
}

function _pb_fileupload_add_to_rewrite($results_){
	$results_['fileupload'] = array(
		'page' => PB_DOCUMENT_PATH."includes/common/_fileupload.php",
	);
	$results_['chunkfileupload'] = array(
		'page' => PB_DOCUMENT_PATH."includes/common/_fileupload_chunk.php",
	);
	$results_['uploads'] = array(
		'rewrite_handler' => '_pb_filebase_rewrite_handler',
	);

	return $results_;
};
pb_hook_add_filter('pb_rewrite_list', "_pb_fileupload_add_to_rewrite");

function _pb_fileupload_add_to_header_pbvar($results_){
	$results_['fileupload_url'] = pb_fileupload_url();
	$results_['chunk_fileupload_url'] = pb_chunk_fileupload_url();
	$results_['filebase_url'] = pb_filebase_url();
	$file_upload_handler_ = pb_fileupload_handler();
	$results_['file_chunk_upload_supported'] = !pb_is_error($file_upload_handler_) && $file_upload_handler_->supports_chunk_upload();

	global $pb_config;
	$results_['file_chunksize'] = $pb_config->file_chunksize;
	$results_['text_chunk_threshold'] = defined("TEXT_CHUNK_THRESHOLD") ? TEXT_CHUNK_THRESHOLD : (512 * 1024);
	return $results_;
};
pb_hook_add_filter('pb-admin-head-pbvar', "_pb_fileupload_add_to_header_pbvar");
pb_hook_add_filter('pb-head-pbvar', "_pb_fileupload_add_to_header_pbvar");

define('PB_FILE_UPLOAD_HANDLER_DEFAULT', "PBPressFileUPloadDefaultHandler");

function pb_fileupload_handler($handler_ = null){
	global $pb_config, $pb_fileupload_handler;

	if(!strlen($handler_ ?? "")){
		$handler_ = $pb_config->file_upload_handler;
	}
	
	if(isset($pb_fileupload_handler[$handler_])){
		return $pb_fileupload_handler[$handler_];
	}

	$file_upload_handler_ = pb_hook_apply_filters('pb_fileupload_handler', $handler_);

	switch($file_upload_handler_){
		case "default" : $file_upload_handler_ = PB_FILE_UPLOAD_HANDLER_DEFAULT;
			//한 요청에서 처리기를 여러 번 불러도 클래스가 중복선언되지 않도록 1회만 로드
			require_once(PB_DOCUMENT_PATH . 'includes/common/fileuploadhandler.default.php');
			break;
	}

	if(!class_exists($file_upload_handler_)) return pb_error(500, __("잘못된 요청"), __("파일핸들러가 존재하지 않습니다."));

	$file_upload_handler_instance_ = new $file_upload_handler_;
	$initialize_result_ = $file_upload_handler_instance_->initialize();
	if(pb_is_error($initialize_result_)){
		//초기화 실패도 같은 요청 안에서는 결과를 재사용(매 호출마다 재초기화 방지)
		$pb_fileupload_handler[$handler_] = $initialize_result_;
		return $initialize_result_;
	}

	$pb_fileupload_handler[$handler_] = $file_upload_handler_instance_;
	return $file_upload_handler_instance_;
}

//업로드 하위폴더(upload_dir) 허용목록 — 기본 null(제한 없음, 처리기의 형식 검사만: 기존 동작).
//pb_upload_allowed_dirs 필터로 서버가 쓰는 이름 배열을 돌려주면 그 밖의 upload_dir 요청은 거부(빈 값=기본 폴더는 항상 허용)
function pb_fileupload_upload_dir_allowed($upload_dir_){
	if(!isset($upload_dir_) || $upload_dir_ === "") return true;
	if(!is_string($upload_dir_)) return false;

	$allowed_dirs_ = pb_hook_apply_filters('pb_upload_allowed_dirs', null);
	if(!is_array($allowed_dirs_)) return true;
	return in_array($upload_dir_, array_map('strval', $allowed_dirs_), true);
}

//계정별 용량·횟수 상한 확인 지점 — pb_fileupload_check_quota 필터(기본 true=통과)
//인자: (true, 들어올 바이트 수, 현재 사용자 ID, 상황 배열['type' => 'file'|'chunk', ...]) / false 또는 PBError 를 돌려주면 거부
function pb_fileupload_check_quota($incoming_size_, $context_ = array()){
	$result_ = pb_hook_apply_filters('pb_fileupload_check_quota', true, (int)$incoming_size_, pb_current_user_id(), $context_);
	if(pb_is_error($result_)) return $result_;
	if($result_ === false) return new PBError(-413, __("업로드실패"), __("업로드 가능한 용량을 초과했습니다."));
	return true;
}

function pb_fileupload_handle($files_, $options_ = array()){
	$handler_ = pb_fileupload_handler((isset($options_['handler']) ? $options_['handler'] : null));
	if(pb_is_error($handler_)) return $handler_;

	if(!pb_fileupload_upload_dir_allowed(isset($options_['upload_dir']) ? $options_['upload_dir'] : null)){
		return new PBError(-400, __("업로드실패"), __("업로드 경로가 올바르지 않습니다."));
	}

	$incoming_size_ = 0;
	if(isset($files_['size'])){
		foreach((array)$files_['size'] as $file_size_){
			$incoming_size_ += max(0, (int)$file_size_);
		}
	}
	$quota_result_ = pb_fileupload_check_quota($incoming_size_, array('type' => 'file', 'files' => $files_, 'options' => $options_));
	if(pb_is_error($quota_result_)) return $quota_result_;

	global $pb_config;
	pb_hook_do_action('pb_fileupload_before_handle', $files_, $options_, $handler_);
	
	return pb_hook_apply_filters('pb_fileupload_handle_results', $handler_->handle($files_, $options_));
}
function pb_fileupload_handle_chunk($chunk_, $data_, $options_ = array()){
	$handler_ = pb_fileupload_handler((isset($options_['handler']) ? $options_['handler'] : null));
	if(pb_is_error($handler_)) return $handler_;

	//청크 업로드는 첫 조각에서 선언된 전체 크기(조각 수 x 조각 크기)로 1회 확인
	if(isset($data_['chunk_current']) && is_scalar($data_['chunk_current']) && (string)$data_['chunk_current'] === "0"){
		$chunk_length_ = isset($data_['chunk_length']) && is_scalar($data_['chunk_length']) ? max(0, (int)$data_['chunk_length']) : 0;
		$chunk_size_ = isset($data_['chunk_size']) && is_scalar($data_['chunk_size']) ? max(0, (int)$data_['chunk_size']) : 0;
		$quota_result_ = pb_fileupload_check_quota($chunk_length_ * $chunk_size_, array('type' => 'chunk', 'data' => $data_, 'options' => $options_));
		if(pb_is_error($quota_result_)) return $quota_result_;
	}

	global $pb_config;
	pb_hook_do_action('pb_fileupload_before_handle_chunk', $chunk_, $data_, $options_, $handler_);
	
	return pb_hook_apply_filters('pb_fileupload_handle_chunk_results', $handler_->handle_chunk($chunk_, $data_, $options_));
}

abstract class PBPressFileUPloadHandler{
	abstract function initialize();
	abstract function filebase_url($file_path_ = null, $params_ = array());
	
	abstract function handle($files_, $options_ = array());
	function handle_chunk($chunk_, $data_, $options_ = array()){
		return new PBError(-400, __('업로드실패'), __('이 파일핸들러는 청크 업로드를 지원하지 않습니다.'));
	}
	function post_process($result_, $options_ = array()){
		return $result_;
	}
	function supports_chunk_upload(){
		return false;
	}
}

// include(PB_DOCUMENT_PATH . "includes/common/fileupload.resource.php");

include(PB_DOCUMENT_PATH . "includes/common/chunk-text.php");

?>
