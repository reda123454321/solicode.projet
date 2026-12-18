<?php
$students=
[
    "student1" => 
    [
        "id" => 1,
        "name" => "reda el bahi",
        "age" => 20,
        "graduated" => false,
        "formation" => "web devloppement",
        "skills" => ["html", "css", "js", "php"]
    ],
    "student2" =>
    [
        "id" => 2,
        "name" => "ibrahim taib amrani",
        "age" => 21,
        "graduated" => false,
        "formation" => "web devloppment",
        "skills" => ["html", "css", "js", "php", "git", "github"]
    ],
    "student3" =>
    [
        "id" => 3,
        "name" => "mounir maimouni",
        "age" => 20,
        "graduated" => true,
        "formation" => "devloppment mobile",
        "skills" => ["html", "css", "js", "php", "git", "github", "react", "json"],
    ],
    "student4" =>
    [
        "id" => 4,
        "name" => "yassir maerof",
        "age" => 22,
        "graduated" => true,
        "formation" => "devloppment mobile",
        "skills" => ["html", "css", "js", "php", "git", "github", "react", "json", "vibe coding"]
    ],
    "student5" =>
    [
        "id" => 5,
        "name" => "youssef ibrahimi",
        "age" => 21,
        "graduated" => false,
        "formation" => "web devloppment",
        "skills" => ["html", "css", "js", "php", "git", "github"]
    ]
];
$json=json_encode($students, JSON_PRETTY_PRINT);
file_put_contents("data.json", $json);
$contents=file_get_contents("data.json");
$data=json_decode($contents, true);
$found=false;
$setuation=true;
$graduation_counter=0;
$faillen_counter=0;


foreach($data as $student){
    if($student["graduated"]===$setuation){
        $found=true;
        $graduation_counter++;
        print_r(
        "==================================". "\n". 
        ". Id :\t". $student["id"]. "\n". 
        ". Name :\t". $student["name"]. "\n". 
        ". Age :\t". $student["age"]. "\n". 
        ". Formation :\t". $student["formation"]. "\n". 
        ". 1st year graduating :\t". ($student["graduated"] ? "true" : "false"). "\n". 
        ". Skills :\n"
    );
    foreach($student["skills"] as $skill){
        print_r(
            "\t\t-". $skill. "\n"
        );
    };
    print_r(
        "================================="
    );
    };
};
print_r(
    "=============================\n". 
    ". Graduated students :\t". $graduation_counter. "\n". 
    "====================================="
);
if($found===false){
    print_r(
        "===================================\n". 
        "no graduated students found!\n". 
        "==================================="
    );
};
?>