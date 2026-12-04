<?php

define('__PB_VERSION', '7.11.0');
define('__PB_SCRIPT_VERSION', '7.11.0');

//check exists config file
if(!file_exists(dirname( __FILE__ )."/pb-config.php")){
	die("config file not found");
}

define("PB_DOCUMENT_PATH", str_replace(DIRECTORY_SEPARATOR, "/",  dirname( __FILE__ ))."/");

//설정 파일을 먼저 읽어 PB_SITE_URL·PB_ALLOWED_HOSTS·PB_HTTPS 를 반영(설정 파일에서는 PB_DOCUMENT_PATH 만 사용 가능)
include(dirname( __FILE__ )."/pb-config.php");

if(!defined('PB_HTTPS')){
	$https_ = false;
	if(isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on'){
		$https_ = true;
	}else if(!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] == 'https' || !empty($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] == 'on'){
		$https_ = true;
	}
	define('PB_HTTPS', $https_);
}

//허용 Host 목록(PB_ALLOWED_HOSTS, 배열 또는 쉼표 구분 문자열)이 있으면 그 밖의 Host 요청은 400으로 중단(Host 헤더 위조로 절대주소·메일 링크가 오염되는 것 방지)
if(defined('PB_ALLOWED_HOSTS') && PHP_SAPI !== 'cli' && isset($_SERVER['HTTP_HOST']) && strlen((string)$_SERVER['HTTP_HOST'])){
	$pb_allowed_hosts_ = is_array(PB_ALLOWED_HOSTS) ? PB_ALLOWED_HOSTS : explode(",", (string)PB_ALLOWED_HOSTS);
	$pb_allowed_hosts_ = array_filter(array_map(function($host_){ return strtolower(trim((string)$host_)); }, $pb_allowed_hosts_), 'strlen');
	$pb_request_host_ = strtolower(trim((string)$_SERVER['HTTP_HOST']));
	$pb_request_host_only_ = preg_replace('/:\d+\z/', '', $pb_request_host_);
	if(count($pb_allowed_hosts_) && !in_array($pb_request_host_, $pb_allowed_hosts_, true) && !in_array($pb_request_host_only_, $pb_allowed_hosts_, true)){
		http_response_code(400);
		header("Content-Type: text/plain; charset=UTF-8");
		echo "Bad Request";
		exit;
	}
	unset($pb_allowed_hosts_, $pb_request_host_, $pb_request_host_only_);
}

//사이트 주소 고정(PB_SITE_URL, 예: https://www.example.com/ 또는 https://example.com/sub/) — 있으면 Host 헤더 대신 이 값으로 절대주소를 만든다
$pb_site_url_parts_ = (defined('PB_SITE_URL') && strlen((string)PB_SITE_URL)) ? parse_url((string)PB_SITE_URL) : false;
if(is_array($pb_site_url_parts_) && isset($pb_site_url_parts_['scheme']) && isset($pb_site_url_parts_['host']) && in_array(strtolower($pb_site_url_parts_['scheme']), array('http', 'https'), true)){
	$pb_site_domain_ = strtolower($pb_site_url_parts_['host']).(isset($pb_site_url_parts_['port']) ? ':'.(int)$pb_site_url_parts_['port'] : '');
	$pb_site_domain_ .= isset($pb_site_url_parts_['path']) ? rtrim($pb_site_url_parts_['path'], "/") : '';
	define("PB_DOCUMENT_DOMAIN", rtrim($pb_site_domain_, "/"));
	define("PB_DOCUMENT_URL", strtolower($pb_site_url_parts_['scheme']) . '://' . PB_DOCUMENT_DOMAIN.'/');
	unset($pb_site_domain_);
}else{
	define("PB_DOCUMENT_DOMAIN", rtrim((isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '') . str_replace((isset($_SERVER["DOCUMENT_ROOT"]) ? $_SERVER["DOCUMENT_ROOT"] : ''), "", PB_DOCUMENT_PATH), "/"));
	define("PB_DOCUMENT_URL", (PB_HTTPS ? 'https' : 'http') . '://' . PB_DOCUMENT_DOMAIN.'/');
}
unset($pb_site_url_parts_);

//웹서버 종류: apache(기본, .htaccess 사용) 또는 nginx(서버 설정 파일에 rewrite 규칙 직접 작성, nginx.conf.sample 참고)
if(!defined('PB_SERVER_TYPE')){
	define('PB_SERVER_TYPE', 'apache');
}

if(defined("PB_DEV") && PB_DEV){
	define('PB_VERSION', __PB_VERSION."_".time());
	define('PB_SCRIPT_VERSION', __PB_SCRIPT_VERSION."_".time());
	define("PB_LIBRARY_PATH", PB_DOCUMENT_PATH."lib/dev/");
	define("PB_LIBRARY_URL", PB_DOCUMENT_URL."lib/dev/");

}else{
	define('PB_VERSION', __PB_VERSION);
	define('PB_SCRIPT_VERSION', __PB_SCRIPT_VERSION);
	define("PB_LIBRARY_PATH", PB_DOCUMENT_PATH."lib/dist/");
	define("PB_LIBRARY_URL", PB_DOCUMENT_URL."lib/dist/");
}

if(!defined('OPENSSL_CONF_PATH')){
	define('OPENSSL_CONF_PATH', null);
}

?>
