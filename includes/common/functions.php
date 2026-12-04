<?php

if(!defined('PB_DOCUMENT_PATH')){
	die( '-1' );
}

function pb_home_url($sub_path_ = "", $params_ = array()){
	return pb_hook_apply_filters('pb_home_url', pb_make_url(pb_append_url(PB_DOCUMENT_URL, $sub_path_), $params_), $sub_path_, $params_);
}
function _pb_home_url_add_to_header_pbvar($results_){
	$results_['home_url'] = pb_home_url();
	return $results_;
};
pb_hook_add_filter('pb-admin-head-pbvar', "_pb_home_url_add_to_header_pbvar");
pb_hook_add_filter('pb-head-pbvar', "_pb_home_url_add_to_header_pbvar");

function pb_admin_url($sub_path_ = "", $params_ = array()){
	return pb_make_url(pb_append_url(PB_DOCUMENT_URL."admin/", $sub_path_), $params_);
}

function pb_admin_login_url($redirect_url_ = null){
	$adminpage_login_url_ = pb_hook_apply_filters("pb_admin_login_url", pb_home_url("admin/login.php"));

	if(strlen($redirect_url_ ?? "")){
		$adminpage_login_url_ = pb_make_url($adminpage_login_url_, array(
			"redirect_url" => $redirect_url_,
		));
	}

	return $adminpage_login_url_;

}
function pb_admin_lgout_url($redirect_url_ = null){
	$admin_login_url_ = pb_admin_url("logout.php");
	$params_ = array("redirect_url" => $redirect_url_);

	//로그인 상태면 로그아웃 확인용 요청토큰을 함께 실어 기존 링크는 한 번 클릭으로 로그아웃(토큰 없는 링크는 확인 화면)
	if(function_exists('pb_is_user_logged_in') && pb_is_user_logged_in()){
		$params_['_pb_logout_token'] = pb_request_token("pb_admin_logout");
	}

	return pb_make_url($admin_login_url_, $params_);
}

//같은 사이트 주소인지 판정: '/'로 시작하는 상대경로('//'·'/\' 제외) 또는 사이트 주소(PB_DOCUMENT_URL, http/https)로 시작하는 절대주소만 허용
function pb_is_same_site_url($url_){
	if(!is_string($url_) || !strlen($url_)) return false;
	if(preg_match('/[\x00-\x20\x7F\\\\]/', $url_)) return false;

	if($url_[0] === '/'){
		return !(isset($url_[1]) && $url_[1] === '/');
	}

	$site_bases_ = array(
		PB_DOCUMENT_URL,
		'http://'.PB_DOCUMENT_DOMAIN.'/',
		'https://'.PB_DOCUMENT_DOMAIN.'/',
	);

	foreach($site_bases_ as $site_base_){
		if(stripos($url_, $site_base_) === 0 || strcasecmp($url_, rtrim($site_base_, '/')) === 0){
			return pb_hook_apply_filters('pb_is_same_site_url', true, $url_);
		}
	}

	return pb_hook_apply_filters('pb_is_same_site_url', false, $url_);
}

//테마·플러그인 폴더 이름 검사: 영숫자·점·-·_ 만 허용, 맨 앞 점·'..' 금지(경로 조작 방지)
function pb_is_valid_extension_slug($slug_){
	if(!is_string($slug_) || !strlen($slug_) || strlen($slug_) > 100) return false;
	if(strpos($slug_, '..') !== false) return false;
	return preg_match('/\A[A-Za-z0-9_-][A-Za-z0-9._-]*\z/D', $slug_) === 1;
}

//이동할 주소가 같은 사이트가 아니면 대체 주소를 돌려줌(오픈 리다이렉트 방지)
function pb_same_site_redirect_url($url_, $fallback_url_ = null){
	if(pb_is_same_site_url($url_)) return $url_;
	return strlen($fallback_url_ ?? "") ? $fallback_url_ : pb_home_url();
}

function pb_redirect($redirect_url_ = null){
	header('Location: '.$redirect_url_);
}
function pb_redirect_404(){
	header($_SERVER["SERVER_PROTOCOL"]." 404 Not Found", true, 404);
	include(PB_DOCUMENT_PATH."404.php");
}

function pb_redirect_error($code_, $message_ = null, $title_ = "ERROR!"){
	if(pb_is_error($code_)){
		$message_ = $code_->error_message();		
		$title_ = $code_->error_title();		
		$code_ = $code_->error_code();
	}

	if($code_ == 404){
		pb_redirect_404();
		return;
	}

	$code_ = (int)$code_;
	if($code_ < 100 || $code_ > 599) $code_ = 500;
	http_response_code($code_);

	$error_map_ = array(
		'error_code' => $code_,
		'error_message' => $message_,
		'error_title' => $title_,
	);

	extract($error_map_);
	include(PB_DOCUMENT_PATH."error.php");
}

function pb_head(){
	$pbvar_ = pb_hook_apply_filters('pb-head-pbvar', array());

	$jquery_script_url_ = pb_hook_apply_filters('pb-jquery-script-url', PB_LIBRARY_URL."js/jquery.js");

	global $pb_config;
?>
<script type="text/javascript" src="<?=$jquery_script_url_?>"></script>
<script type="text/javascript">window.PBVAR = <?=json_encode($pbvar_)?>;</script>
<script type="text/javascript" src="<?=PB_LIBRARY_URL?>comp-lib/all-main.js"></script>

<?php

	pb_hook_do_action("pb_head");
}

function pb_foot(){
	pb_hook_do_action("pb_foot");
}

function pb_end(){
	pb_hook_do_action('pb_ended');
	exit;	
}

global $_pb_includes_for_after_init;
$_pb_includes_for_after_init = array();

function __iinclude($includes_){
	global $_pb_includes_for_after_initialized, $_pb_includes_for_after_init;

	if(gettype($includes_) === "string"){
		if(!$_pb_includes_for_after_initialized){
			$_pb_includes_for_after_init[] = $includes_;
		}else{
			include($includes_);
		}
	}else{
		if(!$_pb_includes_for_after_initialized){
			$_pb_includes_for_after_init = array_merge($_pb_includes_for_after_init, $includes_);
		}else{
			foreach($includes_ as $include_){
				include($include_);
			}
			
		}
	}
}
function pb_include_after_init($include_){
	__iinclude($include_);
}

pb_hook_add_action('pb_init', '_p_hook_includes_for_after_init');
pb_hook_add_action('pb_admin_init', '_p_hook_includes_for_after_init');

function _p_hook_includes_for_after_init(){
	global $_pb_includes_for_after_initialized, $_pb_includes_for_after_init;
	$_pb_includes_for_after_initialized = true;
	foreach($_pb_includes_for_after_init as $include_){
		include($include_);
	}
}

function r_path($paths_){
	$is_string_ = gettype($paths_) === "string";
	if($is_string_){
		$paths_ = array($paths_);
	}

	$target_basepath_ = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1);
	$target_basepath_ = dirname($target_basepath_[0]['file']);

	$results_ = array();
	foreach($paths_ as $path_){
		$results_[] = $target_basepath_."/".$path_;
	}	

	return $is_string_ ? $results_[0] : $results_;
}

function r_include($includes_){
	if(gettype($includes_) === "string"){
		$includes_ = array($includes_);
	}

	$target_basepath_ = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1);
	$target_basepath_ = dirname($target_basepath_[0]['file']);

	foreach($includes_ as $include_){
		include($target_basepath_."/".$include_);
	}	
}

function r_iinclude($includes_){
	$target_basepath_ = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1);
	$target_basepath_ = dirname($target_basepath_[0]['file']);

	if(gettype($includes_) === "string"){
		__iinclude($target_basepath_."/".$includes_);	
	}else{
		foreach($includes_ as $include_){
			__iinclude($target_basepath_."/".$include_);		
		}
	}

	
}

?>
