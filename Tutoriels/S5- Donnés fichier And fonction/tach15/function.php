<?php
$students=
[
    "student1" => 
    [
        "id" => 1,
        "name" => "reda el bahi",
        "age" => 20,
        "graduated" => false,
        "formation" => "web devloppment",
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
$content=file_get_contents("data.json");
$data=json_decode($content, true);
function calculate_students($students){
    $counter=0;
    foreach($students as $student){
        $counter++;
    };
    return $counter;
};
function calculate_graduated($students){
    $counter=0;
    foreach($students as $student){
        if($student["graduated"]===true){
            $counter++;
        };
    };
    return $counter;
};
function calculate_fallen($students){
    $counter=0;
    foreach($students as $student){
        if($student["graduated"]===false){
            $counter++;
        };
    };
    return $counter;
};
function count_by_formation($students){
    $web_counter=0;
    $mobile_counter=0;
    foreach($students as $student){
        if($student["formation"]==="web devloppment"){
             $web_counter++;
             
        }
        else if($student["formation"]==="devloppment mobile"){
            $mobile_counter++;
            
        };
    };
    return [
        "web" => $web_counter,
        "mobile" => $mobile_counter
    ];
};
foreach($data as $student){
    print_r(
        "================================\n".
        ". Id :\t". $student["id"]. "\n". 
        ". Name :\t". $student["name"]. "\n". 
        ". Age :\t". $student["age"]. "\n". 
        ". Graduated :\t". ($student["graduated"] ? "true" : "false"). "\n". 
        ". Formation :\t". $student["formation"]. "\n". 
        ". Skills :\t". "\n"
    );
    foreach($student["skills"] as $skill){
        print_r(
            "\t\t-". $skill. "\n"
        );
    };
};
print_r("==================================\n");

    $result1= calculate_students($data);
    $result2= calculate_graduated($data);
    $result3= calculate_fallen($data);
    $result4= count_by_formation($data);

    print_r(
    ". Total of Students :\t". $result1. "\n". 
    ". Graduated Students :\t". $result2. "\n". 
    ". Fallen Students :\t". $result3. "\n". 
    ". Mobile Students :\t". $result4["mobile"]. "\n". 
    ". Web Students :\t". $result4['web']. "\n". 
    "====================================="
    );
?>