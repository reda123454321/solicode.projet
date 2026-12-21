let employes = [
    {
        id: 1, 
        name: "Ahmed", 
        salary: 5000, 
        experience: 4, 
        performance: 90,
    },
    {
        id: 2, 
        name: "Sara", 
        salary: 3500, 
        experience: 1, 
        performance: 75,
    },
    {
        id: 3, 
        name: "Youssef", 
        salary: 7000, 
        experience: 6, 
        performance: 95,
    },
    {
        id: 4, 
        name: "Meryem", 
        salary: 4500, 
        experience: 3, 
        performance: 85,
    },
    {
        id: 5, 
        name: "Omar", 
        salary: 3000, 
        experience: 1, 
        performance: 60,
    },
    {
        id: 6, 
        name: "Salma", 
        salary: 6000, 
        experience: 5, 
        performance: 80,
    },
    {
        id: 7, 
        name: "Hamza", 
        salary: 4000, 
        experience: 2, 
        performance: 70,
    },
    {
        id: 8, 
        name: "Imane", 
        salary: 5500, 
        experience: 4, 
        performance: 92,
    },
];

function analyzeemplyes(employes){
    let total_employes=employes.length;
    let performence_biger_than_80=0;
    let junior_employes=0;
    let senior_employes=0;
    let total_salaries=0;
    let highest_salary=employes[0];
    let lowest_salary=employes[0];
    let earn_plus_5000=0;
    let final_average=0;
    
    for(let employe of employes){
        if(employe.performance>=80){
            performence_biger_than_80++;
        };
        if(employe.experience<2){
            junior_employes++;
        };
        if(employe.performance >= 85 && employe.experience >= 3){
            senior_employes++;
        };
        if(employe.salary>highest_salary.salary){
            highest_salary=employe;
        };
        if(employe.salary<lowest_salary.salary){
            lowest_salary=employe;
        };
        if(employe.salary>=5000){
            earn_plus_5000++;
            
        };
        total_salaries+=employe.salary;
        final_average+=employe.salary;
    };
        final_average/=employes.length;

        return `
        =================== EMPLOYEE REPORT ===================================
        \nTotal employees: ${total_employes},\n
        High performance employees :\t ${performence_biger_than_80},\n
        Junior employees :\t ${junior_employes},\n
        Senior employees :\t ${senior_employes},\n
        Total salaries :\t ${total_salaries} MAD,\n
        Average salary :\t ${final_average} MAD,\n
        Highest salary :\t ${highest_salary.name}, ${highest_salary.salary} MAD,\n
        Lowest salary :\t ${lowest_salary.name}, ${lowest_salary.salary} MAD,\n
        Employees earning 5000+ :\t ${earn_plus_5000}.
        =======================================================================
`
};
let result=analyzeemplyes(employes);
console.log(result);