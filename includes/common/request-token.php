<?php

if(!defined('PB_DOCUMENT_PATH')){
	die( '-1' );
}

//요청토큰(CSRF) — 세션별 비밀값 + 토큰이름 + 만료시각을 HMAC-SHA256 으로 서명한 "v2.{만료시각}.{서명}" 형식
//만료: 기본 24시간, pb-config.php 의 PB_REQUEST_TOKEN_TTL(초) 또는 pb_request_token_ttl 필터로 변경
define('PB_REQUEST_TOKEN_SECRET_KEY', "_PB_REQUEST_TOKEN_SECRET_");

//7.10 이하 RSA 방식 토큰용 세션 키 이름(업그레이드 직전에 발급돼 열려 있던 화면의 토큰을 같은 세션에서만 계속 인정하기 위해 유지)
define('PB_REQUEST_TOKEN_CRYPT_SHARED_KEY',"_PB_REQUEST_TOKEN_CRYPT_SHARED_KEY_");

function pb_request_token_ttl(){
	$ttl_ = defined('PB_REQUEST_TOKEN_TTL') ? (int)PB_REQUEST_TOKEN_TTL : 86400;
	return max(60, (int)pb_hook_apply_filters('pb_request_token_ttl', $ttl_));
}

function _pb_request_token_secret(){
	$secret_ = pb_session_get(PB_REQUEST_TOKEN_SECRET_KEY);
	if(is_string($secret_) && strlen($secret_) >= 64) return $secret_;

	$secret_ = bin2hex(random_bytes(32));
	pb_session_put(PB_REQUEST_TOKEN_SECRET_KEY, $secret_);
	return $secret_;
}

function _pb_request_token_sign($name_, $expires_){
	global $pb_config;
	return hash_hmac('sha256', (string)$name_."|".(string)$expires_, _pb_request_token_secret().(string)$pb_config->crypt_password);
}

function pb_request_token($name_){
	$expires_ = time() + pb_request_token_ttl();
	return "v2.".$expires_."."._pb_request_token_sign($name_, $expires_);
}

function pb_verify_request_token($name_, $chiper_){
	if(!is_string($chiper_) || !strlen($chiper_)) return false;

	$token_ = urldecode($chiper_);
	$matches_ = array();

	if(preg_match('/\Av2\.([0-9]{1,12})\.([a-f0-9]{64})\z/D', $token_, $matches_)){
		if((int)$matches_[1] < time()) return false;
		return hash_equals(_pb_request_token_sign($name_, $matches_[1]), $matches_[2]);
	}

	//예전(RSA) 형식은 이 세션에 예전 키가 이미 있을 때만 확인(새 세션에는 예전 키를 만들지 않음)
	$legacy_key_ = pb_session_get(PB_REQUEST_TOKEN_CRYPT_SHARED_KEY);
	if(!is_array($legacy_key_) || !isset($legacy_key_['private_key']) || !strlen($legacy_key_['private_key'] ?? "")) return false;

	$plain_text_ = pb_crypt_decrypt($token_, $legacy_key_['private_key']);
	if(!is_string($plain_text_)) return false;
	return hash_equals((string)$name_, $plain_text_);
}

//관리자 화면 공통 요청토큰 — 로그인 사용자의 화면에 PBVAR.request_token 으로 싣고, jQuery AJAX(같은 사이트)에 X-PB-Request-Token 헤더로 자동 첨부
define('PB_AJAX_REQUEST_TOKEN_NAME', "pb_ajax_request");

function pb_ajax_request_token(){
	return pb_request_token(PB_AJAX_REQUEST_TOKEN_NAME);
}

function pb_verify_ajax_request_token($token_ = null){
	if(!isset($token_)){
		if(isset($_SERVER['HTTP_X_PB_REQUEST_TOKEN'])){
			$token_ = $_SERVER['HTTP_X_PB_REQUEST_TOKEN'];
		}else if(isset($_POST['_pb_request_token'])){
			$token_ = $_POST['_pb_request_token'];
		}else if(isset($_GET['_pb_request_token'])){
			$token_ = $_GET['_pb_request_token'];
		}
	}
	return is_string($token_) && pb_verify_request_token(PB_AJAX_REQUEST_TOKEN_NAME, $token_);
}

function _pb_ajax_request_token_head_script(){
	if(!function_exists('pb_is_user_logged_in') || !pb_is_user_logged_in()) return;
	$token_ = pb_ajax_request_token();
?>
<script type="text/javascript">(function(token_){
	window.PBVAR = window.PBVAR || {};
	window.PBVAR['request_token'] = token_;
	if(!window.jQuery || !window.jQuery.ajaxPrefilter || window.jQuery.__pb_request_token_prefilter) return;
	window.jQuery.__pb_request_token_prefilter = true;
	window.jQuery.ajaxPrefilter(function(options_, original_options_, xhr_){
		if(options_.crossDomain || !window.PBVAR || !window.PBVAR['request_token']) return;
		xhr_.setRequestHeader('X-PB-Request-Token', window.PBVAR['request_token']);
	});
})(<?=json_encode($token_)?>);</script>
<?php
}
pb_hook_add_action('pb_head', '_pb_ajax_request_token_head_script');
pb_hook_add_action('pb_admin_head', '_pb_ajax_request_token_head_script');

?>