
<?php

function get_products(){
    $content=file_get_contents("data.json");
    $data=json_decode($content, true);
    return $data;
};
if($data===null){
    return [];
}
else{
    return $data;
}



?>
