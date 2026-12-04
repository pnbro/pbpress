<?php

if(!defined('PB_DOCUMENT_PATH')){
	die( '-1' );
}

function _pb_ajax_add_to_rewrite($results_){
	$results_['ajax'] = array(
		'rewrite_handler' => "_pb_ajax_rewrite_handler",
	);

	return $results_;
};
pb_hook_add_filter('pb_rewrite_list', "_pb_ajax_add_to_rewrite");

function pb_add_ajax($name_, $func_){
	pb_hook_add_action('pb_ajax_'.$name_, $func_);	
}
function pb_ajax_url($action_ = null, $extras_ = null){
	$ajax_base_url_ = pb_home_url("ajax");

	if(strlen($action_ ?? "")){
		$ajax_base_url_ = pb_append_url($ajax_base_url_, $action_);
	}

	if(isset($extras_)){
		$ajax_base_url_ = pb_make_url($ajax_base_url_, $extras_);
	}

	return $ajax_base_url_;
}
function _pb_ajax_add_to_header_pbvar($results_){
	$results_['ajax_url'] = pb_ajax_url();

	return $results_;
};
pb_hook_add_filter('pb-admin-head-pbvar', "_pb_ajax_add_to_header_pbvar");
pb_hook_add_filter('pb-head-pbvar', "_pb_ajax_add_to_header_pbvar");

//요청토큰(CSRF) 검사가 필요한 AJAX 액션 목록 — 코어 관리자 쓰기 작업. 테마·플러그인은 pb_ajax_request_token_actions 필터로 추가
function pb_ajax_request_token_actions(){
	return (array)pb_hook_apply_filters('pb_ajax_request_token_actions', array(
		//글
		'edit-post', 'delete-post', 'update-post-slug', 'change-post-status',
		'pb-admin-restore-post-from-revision', 'pb-admin-delete-post-revision',
		'pb-admin-post-category-insert', 'pb-admin-post-category-update', 'pb-admin-post-category-delete',
		//페이지·페이지빌더
		'edit-page', 'edit-page-chunked', 'delete-page', 'update-page-slug', 'change-page-status',
		'register-front-page', 'unregister-front-page',
		'pb-admin-restore-page-from-revision', 'pb-admin-delete-page-revision',
		'admin-page-builder-save-layout', 'admin-page-builder-update-layout', 'admin-saved-layouts-delete',
		//메뉴
		'menu-editor-do-update', 'menu-editor-do-delete', 'menu-editor-do-duplicate',
		//공통코드·권한·사용자
		'pb-admin-gcode-insert', 'pb-admin-gcode-update', 'pb-admin-gcode-delete',
		'pb-admin-gcode-dtl-insert', 'pb-admin-gcode-dtl-update', 'pb-admin-gcode-dtl-delete',
		'pb-admin-authority-insert', 'pb-admin-authority-update', 'pb-admin-authority-delete', 'pb-admin-authority-task-update',
		'pb-admin-manage-user-do-update', 'pb-admin-manage-user-do-add',
		//테마·플러그인
		'admin-update-theme', 'admin-active-plugins', 'admin-deactive-plugins',
	));
}
function pb_ajax_requires_request_token($action_){
	return is_string($action_) && in_array($action_, pb_ajax_request_token_actions(), true);
}

//AJAX 처리 함수 안에서 공통 요청토큰을 확인(틀리면 JSON 오류로 종료). 목록에 없는 테마·플러그인 액션에서 직접 호출해도 됨
//$action_ 인자는 쓰이지 않음(관리자 공통 토큰 1개로 검사) — 예전 호출부 호환용으로만 받음
function pb_check_ajax_referer($action_ = null, $die_ = true){
	if(pb_verify_ajax_request_token()) return true;
	if(!$die_) return false;

	echo json_encode(array(
		'success' => false,
		'error_title' => __("에러발생"),
		'error_message' => __("요청토큰이 잘못되었습니다. 화면을 새로고침한 뒤 다시 시도하세요."),
		'request_token_invalid' => true,
	));
	pb_end();
}

function _pb_ajax_rewrite_handler($rewrite_path_, $page_data_){
	if(count($rewrite_path_) > 2) return new PBError(404, __("잘못된 접근"), __("요청값이 잘못되었습니다."));
	if(!isset($rewrite_path_[1]) || !strlen($rewrite_path_[1])){
		return new PBError(404, __("잘못된 접근"), __("요청값이 잘못되었습니다."));
	}
	return PB_DOCUMENT_PATH."includes/common/_ajax.php";
}

?>