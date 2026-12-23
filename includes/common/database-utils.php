<?php

if(!defined('PB_DOCUMENT_PATH')){
	die( '-1' );
}

//조건 문자열에 값을 직접 넣어야 할 때 쓰는 함수(따옴표 안에 넣어 사용). 가능하면 add_custom_condition() 등의 값 바인딩을 우선 사용
//저장·바인딩용 값에는 쓰지 않는다(값이 두 번 변환됨)
if(!function_exists('pb_database_escape_literal')){
	function pb_database_escape_literal($str_){
		if($str_ === null || !is_scalar($str_)) return "";

		global $pb_db_connection;
		$str_ = $pb_db_connection->escape_literal((string)$str_);

		//값에 자리표시자와 같은 글자가 있어도 자리표시자로 처리되지 않도록 나눔(DB는 같은 글자로 읽음)
		return str_replace(PBDB_PARAM_MAP_STR, substr(PBDB_PARAM_MAP_STR, 0, -1)."\\:", $str_);
	}
}

//조건 문자열에 넣을 값 1개 — 문자열은 따옴표로 감싸고, 숫자형($is_str_ = false)은 숫자 형식이 아니면 NULL
if(!function_exists('pb_query_in_literal')){
	function pb_query_in_literal($value_, $is_str_ = true){
		if($is_str_) return "'".pb_database_escape_literal($value_)."'";
		if(is_bool($value_)) return $value_ ? "1" : "0";
		return (is_scalar($value_) && preg_match('/\A-?\d+(\.\d+)?\z/', trim((string)$value_))) ? trim((string)$value_) : "NULL";
	}
}

//IN 조건을 값 바인딩으로 만들 때 사용 — array(조건문, 바인딩할 값) 반환. add_custom_condition() 에 그대로 넘긴다
//값이 비어 있을 때의 처리는 pb_query_in_fields() 와 같다
if(!function_exists('pb_query_in_params')){
	function pb_query_in_params($data_, $column_name_, $empty_replace_ = "1"){
		if(!is_array($data_)){
			$data_ = is_scalar($data_) ? trim((string)$data_) : "";
			$data_ = strlen($data_) ? array($data_) : array();
		}

		$values_ = array();
		foreach($data_ as $value_){
			$values_[] = is_scalar($value_) ? (string)$value_ : "";
		}

		if(count($values_) <= 0) return array(" {$empty_replace_} ", null);
		return array(" {$column_name_} IN (".implode(", ", array_fill(0, count($values_), PBDB_PARAM_MAP_STR)).") ", $values_);
	}
}

function pb_query_keyword_search($fields_, $keyword_, $full_search_ = true, $case_ignore_ = false){
	$query_where_keyword_ = "";
	$keyword_first_ = true;
	foreach($fields_ as $field_){
		if(!$keyword_first_){
			$query_where_keyword_ .= " OR ";
		}

		if($case_ignore_){
			$query_where_keyword_ .= " LOWER({$field_}) LIKE '".($full_search_ ? "%" : "").pb_database_escape_literal(strtolower((string)$keyword_))."%'  ";
		}else{
			$query_where_keyword_ .= " {$field_} LIKE '".($full_search_ ? "%" : "").pb_database_escape_literal($keyword_)."%'  ";
		}
		
		$keyword_first_ = false;
	}

	return " ({$query_where_keyword_}) ";
}


function pb_format_mapping($map_, $data_){
	$converted_data_ = array();
	$converted_format_ = array();
	foreach($data_ as $key_ => $value_){
		if(isset($map_[$key_])){
			
			if($value_ !== null){
				$converted_data_[$key_] = $value_;
				$converted_format_[] = $map_[$key_];
			}else{
				$converted_data_[$key_] = null;
				$converted_format_[] = PBDB::TYPE_NUMBER;
			}
		}
	}
	
	return array('data' => $converted_data_, 'format' => $converted_format_);
}

function pb_query_in_fields($data_, $column_name_, $empty_replace_ = "1", $is_str_ = true, $trim_ = true){
	$query_ = "";

	if(gettype($data_) !== "array"){

		if($trim_){
			$data_ = trim((string)$data_);
		}

		if(strlen((string)$data_) > 0){
			$data_ = array($data_);	
		}else $data_ = array();
	}

	$data_ = array_values($data_);

	if(count($data_) == 1){
		return " {$column_name_} = ".pb_query_in_literal($data_[0], $is_str_)." ";
	}

	for($index_=1;$index_ < count($data_); ++$index_){
		$query_ .= ", ".pb_query_in_literal($data_[$index_], $is_str_)." ";
	}

	if(count($data_) > 0){
		return " {$column_name_} IN ( ".pb_query_in_literal($data_[0], $is_str_)." ".$query_.") ";
	}else return " {$empty_replace_} ";
}

?>