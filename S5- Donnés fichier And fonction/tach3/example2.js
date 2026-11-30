function analyzenumber(numbers){
    let positivecounter=0;
    let negativecounter=0;
    let zawjicounter=0;
    let fardicounter=0;
    let totalpositive=0;
    let totalaveragenumber=0;
    let averagenumber=0;
    let min=numbers[0];
    let max=numbers[0];
    for(let number of numbers){
        if(number>0){
            positivecounter++;
            totalpositive+=number;
        };
        if(number<0){
            negativecounter++;
        };
        if(number%2===0){
            zawjicounter++;
        
        };
        if(number%2===1){
            fardicounter++;
            
        };
        if(number<min){
            min=number;
            
        };
        if(number>max){
            max=number;
            
        };
        totalaveragenumber+=number;
        
        
    };
    averagenumber=totalaveragenumber/numbers.length;
    return `positive numbers: ${positivecounter},\n 
    total of positive numbers: ${totalpositive},\n
    negative numbers :${negativecounter},\n
    ar9am zawjya :${zawjicounter},\n
    ar9am fardya :${fardicounter},\n 
    min number :${min},\n 
    max number :${max},\n
    average number : ${averagenumber},`;

    
}
let result=analyzenumber([10, -5, 20, -10, 5, 0]);
console.log(result);