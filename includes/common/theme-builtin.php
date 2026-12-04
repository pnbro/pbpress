<?php

if(!defined('PB_DOCUMENT_PATH')){
	die( '-1' );
}

function _pb_theme_install_tables(){
	global $pbdb;
	$query_list_ = pb_hook_apply_filters("pb_install_theme_tables", array());

	foreach($query_list_ as $query_){
		$pbdb->query($query_);
	}

	pb_hook_do_action("pb_installed_theme_tables");
}
pb_hook_add_action('pb_installed_tables', "_pb_theme_install_tables");

function _pb_theme_hook_register_adminpage_list($results_){
	$results_['manage-theme'] = array(
		'name' => __('테마설정'),
		'type' => 'menu',
		'directory' => 'common',
		'page' => PB_DOCUMENT_PATH."includes/common/views/manage-theme.php",
		'authority_task' => 'manage_site',
		'subpath' => null,
		'sort' => 3,
	);
	return $results_;
}
pb_hook_add_filter('pb_adminpage_list', "_pb_theme_hook_register_adminpage_list");

function _pb_theme_ajax_do_update(){
	if(!pb_user_has_authority_task(pb_current_user_id(), "manage_site")){
		echo json_encode(array(
			'success' => false,
			'error_title' => __('권한없음'),
			'error_message' => __('사이트관리 권한이 없습니다.'),
		));
		pb_end();	
	}


	global $pb_config;

	$theme_data_ = _POST('theme_data');

	if(!isset($theme_data_) || !is_array($theme_data_)){
		echo json_encode(array(
			'success' => false,
			'error_title' => __('에러발생'),
			'error_message' => __('요청값이 잘못되었습니다.'),
		));
		pb_end();	
	}

	if(!pb_verify_request_token("pbpress_manage_theme", $theme_data_['_request_chip'])){
		echo json_encode(array(
			'success' => false,
			'error_title' => __('에러발생'),
			'error_message' => __('요청토큰이 잘못되었습니다.'),
		));
		pb_end();	
	}

	$before_theme_ = pb_current_theme();
	$target_theme_ = isset($theme_data_['theme']) ? $theme_data_['theme'] : null;

	//설치된 테마(themes 아래 폴더, 이름 규칙 충족)만 허용
	if(!pb_theme_exists($target_theme_)){
		echo json_encode(array(
			'success' => false,
			'error_title' => __('에러발생'),
			'error_message' => __('설치된 테마가 아닙니다.'),
		));
		pb_end();
	}

	if($before_theme_ !== $target_theme_){
		$switch_result_ = pb_switch_theme($target_theme_);
		if(pb_is_error($switch_result_)){
			echo json_encode(array(
				'success' => false,
				'error_title' => $switch_result_->error_title(),
				'error_message' => $switch_result_->error_message(),
			));
			pb_end();
		}
	}

	echo json_encode(array(
		'success' => true,
		'redirect_url' => pb_admin_url("manage-theme"),
	));
	pb_end();
}
pb_add_ajax('admin-update-theme', '_pb_theme_ajax_do_update');

?>