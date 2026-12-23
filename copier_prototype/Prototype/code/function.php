<?php 

function get_articles(){
    $content=file_get_contents("data.json");
    $articles=json_decode($content, true);
    return $articles;
};
if($data===null){
    return [];
}
else{
    return $data;
}

?>