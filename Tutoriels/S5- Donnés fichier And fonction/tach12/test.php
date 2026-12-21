<?php  
$students=
[
    "student1" => 
    [
        "name" => "reda el bahi",
        "age" => 20,
        "skills" => ["html", "css", "js", "php", "git", "github", "prompt engineering", "vibe coding", "vs code", "json"],
        "graduated" => false
    ],
    "student2" =>
    [
        "name" => "ibrahimi youssef",
        "age" => 22,
        "skills" => ["html", "css", "js", "php", "git"],
        "graduated" => false
    ],
    "student3" =>
    [
        "name" => "bochra badirine",
        "age" => 18,
        "skills" => ["html", "css", "github", "prompt engineering", "json"],
        "graduated" => false
    ],
    "student4" => 
    [
        "name" => "khadija aoussam",
        "age" => 18,
        "skills" => ["html", "css", "js", "php", "vs code", "json"],
        "graduated" => false
    ]
];
$json=json_encode($students, JSON_PRETTY_PRINT);
file_put_contents("data.json", $json);
$content=file_get_contents("data.json");
$data=json_decode($content, true);
$found=false;
$name="reda el bahi";

foreach($data as $student){
    if(strcasecmp($name, $student["name"])===0){
        $found=true;
        print_r(
            "=====================================\n". 
            "+ Name :\t". $student["name"]. "\n". 
            "+ Age :\t". $student["age"]. "\n". 
            "+Graduated :\t". ($student["graduated"] ? "true" : "false"). "\n". 
            "+ Skills :\t". "\n"
        );
        foreach($student["skills"] as $skill){
            print_r(
                "-". $skill. "\n"
                );
                };
                };
                };
if($found===false){
    print_r(
        "===================================". "\n". 
        "Student not found!". "\n". 
        "==================================="
    );
}

?>