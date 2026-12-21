let students = [
    {
        id: 1, 
        name: "Ahmed", 
        grade: 16, 
        attendance: 90,
    },
    {
        id: 2, 
        name: "Sara", 
        grade: 8, 
        attendance: 95,
    },
    {
        id: 3, 
        name: "Youssef", 
        grade: 14, 
        attendance: 65,
    },
    {
        id: 4, 
        name: "Meryem", 
        grade: 18, 
        attendance: 85,
    },
    {
        id: 5, 
        name: "Omar", 
        grade: 9, 
        attendance: 70,
    },
    {
        id: 6, 
        name: "Salma", 
        grade: 12, 
        attendance: 80,
    },
    {
        id: 7, 
        name: "Hamza", 
        grade: 7, 
        attendance: 90,
    },
    {
        id: 8, 
        name: "Imane", 
        grade: 15, 
        attendance: 75,
    },
];

function analyzestudents(students){
    let result=null;
    let total_students=students.length;
    let passed_students=0;
    let failed_students=0;
    let students_with_good_attendance=0;
    let highest_grade=students[0];
    let lowest_grade=students[0];
    let average_grade=0;
    let average_final=0;

    for(let student of students){
        if(student.grade>=10){
            if(student.attendance>=80){
                result="passed with good attendence";
            }
            else{
                result="passed";
            };
        }
        else if(student.grade<10){
            result="failed"
        }
        if(result==="passed" || result==="passed with good attendence"){
            passed_students++;
        };
        if(result==="failed"){
            failed_students++;
        };
        if( (result==="passed" || result==="passed with good attendence") && student.attendance>=80){
            students_with_good_attendance++;
        };
        if(student.grade>highest_grade.grade){
            highest_grade=student;
        };
        if(student.grade<lowest_grade.grade){
            lowest_grade=student;
        };
        average_grade+=student.grade;
        average_final=average_grade/students.length;

    };

    return `\nTotal students :\t ${total_students},\n
    Passed students :\t ${passed_students},\n
    Failed students :\t ${failed_students},\n
    Passed + good attendance :\t ${students_with_good_attendance},\n
    Highest grade :\t ${highest_grade.name}, ${highest_grade.grade},\n
    Lowest grade :\t ${lowest_grade.name}, ${lowest_grade.grade},\n
    Average grade :\t ${average_final}`;
};
let resultgen=analyzestudents(students);
console.log(resultgen);