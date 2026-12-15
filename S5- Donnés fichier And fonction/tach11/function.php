<?php 
function getDerniersArticles($articles){
    return $articles;
};
$articles = [
    [
        "id" => 1,
        "titre" => "PHP pour débutants",
        "categorie" => "Programmation"
    ],
    [
        "id" => 2,
        "titre" => "Introduction à MySQL",
        "categorie" => "Database"
    ],
];
$result= getDerniersArticles($articles);
print_r($result);
?>